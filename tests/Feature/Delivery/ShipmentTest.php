<?php

namespace Tests\Feature\Delivery;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Order;
use App\Domain\Order\OrderFulfillment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\Feature\Order\OrderTestHelpers;
use Tests\TestCase;

#[Group('FR-09')]
#[Group('FR-15')]
class ShipmentTest extends TestCase
{
    use OrderTestHelpers;
    use RefreshDatabase;

    private const BASE = 'https://partnerdev.viettelpost.vn/v2';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Cache::flush();
        $this->seedShipping();
        $this->admin = User::factory()->admin()->create();
        config(['viettelpost.base_url' => self::BASE, 'viettelpost.username' => 'shop-dev', 'viettelpost.password' => 'mat-khau-dev', 'viettelpost.webhook_secret' => 'bi-mat-webhook', 'viettelpost.service' => 'VCN']);
    }

    private function processingOrder(string $method = 'cod'): Order
    {
        $o = $this->placedOrder($method, paid: $method !== 'cod');
        $flow = app(OrderFulfillment::class);
        if ($o->fresh()->status === OrderStatus::PendingConfirmation) {
            $flow->confirm($o, $this->admin); // đơn trả trước đã tự xác nhận khi nhận tiền
        }
        $flow->process($o, $this->admin);

        return $o->fresh();
    }

    private function fakeVtp(array $create = ['status' => 200, 'error' => false, 'message' => 'OK', 'data' => ['ORDER_NUMBER' => 'VTP0001', 'MONEY_TOTAL' => 30000]]): void
    {
        Http::fake([
            self::BASE.'/user/Login' => Http::response(['status' => 200, 'error' => false, 'data' => ['token' => 'tok-123']]),
            self::BASE.'/user/ownerconnect' => Http::response(['status' => 200, 'error' => false, 'data' => ['token' => 'tok-long']]),
            self::BASE.'/order/createOrderNlp' => Http::response($create),
        ]);
    }

    private function ship(Order $o, array $body = [])
    {
        return $this->actingAs($this->admin)->postJson("/api/v1/admin/orders/{$o->order_code}/ship", $body);
    }

    private function webhook(string $tracking, int $status, string $token = 'bi-mat-webhook', string $date = '20/12/2026 10:15:00')
    {
        return $this->postJson('/webhooks/viettelpost', ['DATA' => ['ORDER_NUMBER' => $tracking, 'ORDER_REFERENCE' => 'x', 'ORDER_STATUS' => $status, 'STATUS_NAME' => "Trạng thái {$status}", 'ORDER_STATUSDATE' => $date, 'NOTE' => 'ghi chú'], 'TOKEN' => $token]);
    }

    public function test_ship_creates_viettelpost_order_with_cod_amount(): void
    {
        $this->fakeVtp();
        $o = $this->processingOrder('cod');
        $this->ship($o)->assertOk()->assertJsonPath('data.status', 'shipping')->assertJsonPath('data.tracking_code', 'VTP0001')
            ->assertJsonPath('data.shipment.carrier', 'viettelpost');

        Http::assertSent(fn (Request $r) => $r->url() === self::BASE.'/user/Login' && $r['USERNAME'] === 'shop-dev' && $r['PASSWORD'] === 'mat-khau-dev');
        Http::assertSent(function (Request $r) use ($o) {
            if ($r->url() !== self::BASE.'/order/createOrderNlp') {
                return false;
            }

            return $r->header('Token')[0] === 'tok-long' && $r['ORDER_NUMBER'] === $o->order_code && $r['ORDER_PAYMENT'] === 3
                && $r['MONEY_COLLECTION'] === $o->total_amount && $r['PRODUCT_PRICE'] === $o->subtotal && $r['ORDER_SERVICE'] === 'VCN'
                && $r['RECEIVER_FULLNAME'] === $o->recipient_name && $r['RECEIVER_PHONE'] === $o->recipient_phone
                && str_contains($r['RECEIVER_ADDRESS'], $o->shipping_address) && $r['PRODUCT_WEIGHT'] > 0 && $r['PRODUCT_QUANTITY'] === 2;
        });
        $this->assertDatabaseHas('shipments', ['order_id' => $o->id, 'carrier' => 'viettelpost', 'tracking_code' => 'VTP0001', 'fee' => 30000]);
    }

    public function test_prepaid_order_collects_nothing(): void
    {
        $this->fakeVtp();
        $o = $this->processingOrder('vietqr');
        $this->ship($o)->assertOk();
        Http::assertSent(fn (Request $r) => $r->url() === self::BASE.'/order/createOrderNlp' && $r['ORDER_PAYMENT'] === 1 && $r['MONEY_COLLECTION'] === 0);
    }

    public function test_login_token_is_cached(): void
    {
        Http::fake([
            self::BASE.'/user/Login' => Http::response(['status' => 200, 'error' => false, 'data' => ['token' => 'tok-123']]),
            self::BASE.'/user/ownerconnect' => Http::response(['status' => 500]),
            self::BASE.'/order/createOrderNlp' => Http::sequence()
                ->push(['status' => 200, 'error' => false, 'data' => ['ORDER_NUMBER' => 'VTP0001']])
                ->push(['status' => 200, 'error' => false, 'data' => ['ORDER_NUMBER' => 'VTP0002']]),
        ]);
        $this->ship($this->processingOrder())->assertOk()->assertJsonPath('data.tracking_code', 'VTP0001');
        $this->ship($this->processingOrder())->assertOk()->assertJsonPath('data.tracking_code', 'VTP0002');
        $this->assertSame(1, Http::recorded()->filter(fn ($pair) => str_ends_with($pair[0]->url(), '/user/Login'))->count());
        $this->assertSame(2, Http::recorded()->filter(fn ($pair) => str_ends_with($pair[0]->url(), '/order/createOrderNlp'))->count());
    }

    public function test_carrier_error_keeps_order_processing(): void
    {
        $this->fakeVtp(['status' => 205, 'error' => true, 'message' => 'Địa chỉ người nhận không hợp lệ']);
        $o = $this->processingOrder();
        $this->ship($o)->assertStatus(422)->assertJsonPath('code', 'carrier_error')
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'Địa chỉ người nhận không hợp lệ'));
        $this->assertSame(OrderStatus::Processing, $o->fresh()->status);
        $this->assertDatabaseCount('shipments', 0);
        $this->assertSame(0, DB::table('stock_movements')->where('type', 'commit')->count());
    }

    public function test_manual_tracking_code_skips_carrier(): void
    {
        $o = $this->processingOrder();
        $this->ship($o, ['tracking_code' => 'TAY123'])->assertOk()->assertJsonPath('data.tracking_code', 'TAY123');
        Http::assertNothingSent();
        $this->assertDatabaseHas('shipments', ['order_id' => $o->id, 'carrier' => 'manual', 'tracking_code' => 'TAY123']);
    }

    public function test_without_credentials_uses_simulated_carrier(): void
    {
        config(['viettelpost.username' => null, 'viettelpost.password' => null]);
        $o = $this->processingOrder();
        $this->ship($o)->assertOk()->assertJsonPath('data.tracking_code', 'MP'.$o->order_code)
            ->assertJsonPath('data.shipment.simulated', true);
        Http::assertNothingSent();
    }

    public function test_handover_twice_creates_one_shipment(): void
    {
        $this->fakeVtp();
        $o = $this->processingOrder();
        $this->ship($o)->assertOk();
        $this->ship($o)->assertStatus(422);
        $this->assertDatabaseCount('shipments', 1);
        Http::assertSentCount(3); // đăng nhập, đổi token dài hạn, tạo vận đơn
    }

    public function test_webhook_delivered_completes_order_and_records_cod_payment(): void
    {
        $this->fakeVtp();
        $o = $this->processingOrder('cod');
        $this->ship($o)->assertOk();

        $this->webhook('VTP0001', 501)->assertOk();
        $o->refresh();
        $this->assertSame(OrderStatus::Completed, $o->status);
        $this->assertSame('paid', $o->payment_status->value);
        $this->assertDatabaseHas('payments', ['order_id' => $o->id, 'method' => 'cod', 'status' => 'succeeded']);
        $this->assertDatabaseHas('shipments', ['tracking_code' => 'VTP0001', 'status_code' => '501']);
    }

    public function test_webhook_failed_delivery_marks_order(): void
    {
        $this->fakeVtp();
        $o = $this->processingOrder('cod');
        $this->ship($o)->assertOk();
        $this->webhook('VTP0001', 505)->assertOk();
        $this->assertSame(OrderStatus::DeliveryFailed, $o->fresh()->status);
        $this->assertDatabaseHas('delivery_failures', ['order_id' => $o->id]);
    }

    public function test_return_approval_waits_for_goods_and_destroyed_is_flagged(): void
    {
        $this->fakeVtp();
        $o = $this->processingOrder('cod');
        $this->ship($o)->assertOk();
        $this->webhook('VTP0001', 515)->assertOk();
        $this->assertSame(OrderStatus::DeliveryFailed, $o->fresh()->status);
        $this->webhook('VTP0001', 503, date: '20/12/2026 12:00:00')->assertOk();
        $this->assertSame(OrderStatus::DeliveryFailed, $o->fresh()->status);
        $this->actingAs($this->admin)->getJson("/api/v1/admin/orders/{$o->order_code}")
            ->assertOk()->assertJsonPath('data.shipment_admin.voided', true);
    }

    public function test_delivered_after_failed_completes_order(): void
    {
        $this->fakeVtp();
        $o = $this->processingOrder('cod');
        $this->ship($o)->assertOk();
        $this->webhook('VTP0001', 506, date: '20/12/2026 10:00:00')->assertOk();
        $this->assertSame(OrderStatus::DeliveryFailed, $o->fresh()->status);
        $this->webhook('VTP0001', 501, date: '21/12/2026 09:00:00')->assertOk();
        $this->assertSame(OrderStatus::Completed, $o->fresh()->status);
        $this->assertSame('paid', $o->fresh()->payment_status->value);
        $this->assertDatabaseHas('delivery_failures', ['order_id' => $o->id, 'decision' => 'redeliver']);
    }

    #[Group('security')]
    public function test_webhook_rejects_non_scalar_fields(): void
    {
        $this->postJson('/webhooks/viettelpost', ['DATA' => ['ORDER_NUMBER' => 'VTP0001', 'ORDER_STATUS' => 501], 'TOKEN' => ['bi-mat-webhook']])->assertForbidden();
        $this->postJson('/webhooks/viettelpost', ['DATA' => ['ORDER_NUMBER' => ['VTP0001'], 'ORDER_STATUS' => 501], 'TOKEN' => 'bi-mat-webhook'])->assertUnprocessable();
        $this->postJson('/webhooks/viettelpost', ['DATA' => 'chuoi', 'TOKEN' => 'bi-mat-webhook'])->assertUnprocessable();
    }

    public function test_resend_without_date_recorded_once(): void
    {
        $this->fakeVtp();
        $o = $this->processingOrder('cod');
        $this->ship($o)->assertOk();
        $payload = ['DATA' => ['ORDER_NUMBER' => 'VTP0001', 'ORDER_STATUS' => 200, 'STATUS_NAME' => 'Nhận hàng'], 'TOKEN' => 'bi-mat-webhook'];
        $this->postJson('/webhooks/viettelpost', $payload)->assertOk();
        $this->travel(5)->minutes();
        $this->postJson('/webhooks/viettelpost', $payload)->assertOk();
        $this->assertDatabaseCount('shipment_events', 2);
    }

    public function test_late_event_does_not_rewind_status(): void
    {
        $this->fakeVtp();
        $o = $this->processingOrder('cod');
        $this->ship($o)->assertOk();
        $this->webhook('VTP0001', 501, date: '20/12/2026 10:00:00')->assertOk();
        $this->webhook('VTP0001', 500, date: '20/12/2026 09:00:00')->assertOk();
        $this->assertDatabaseCount('shipment_events', 3);
        $this->assertSame('501', (string) $o->fresh()->shipment->status_code);
    }

    public function test_handover_holds_lock(): void
    {
        $this->fakeVtp();
        $o = $this->processingOrder('cod');
        $lock = Cache::lock("handover:{$o->id}", 30);
        $this->assertTrue($lock->get());
        $this->ship($o)->assertStatus(409)->assertJsonPath('message', 'Đơn đang được bàn giao, thử lại sau.');
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'createOrder'));
        $lock->release();
        $this->ship($o)->assertOk();
    }

    public function test_duplicate_webhook_recorded_once(): void
    {
        $this->fakeVtp();
        $o = $this->processingOrder('cod');
        $this->ship($o)->assertOk();
        $this->webhook('VTP0001', 200)->assertOk();
        $this->webhook('VTP0001', 200)->assertOk();
        $this->assertDatabaseCount('shipment_events', 2);
    }

    #[Group('security')]
    public function test_webhook_bad_secret_403(): void
    {
        $this->webhook('VTP0001', 501, 'sai')->assertForbidden();
        config(['viettelpost.webhook_secret' => null]);
        $this->webhook('VTP0001', 501, '')->assertForbidden();
    }

    public function test_webhook_status_not_applicable_only_logged(): void
    {
        $this->fakeVtp();
        $o = $this->processingOrder('cod');
        $this->ship($o)->assertOk();
        $this->webhook('VTP0001', 501, date: '20/12/2026 10:00:00')->assertOk();
        // Đơn đã hoàn thành: báo "giao không thành công" sau đó chỉ ghi sự kiện.
        $this->webhook('VTP0001', 505, date: '20/12/2026 11:00:00')->assertOk();
        $this->assertSame(OrderStatus::Completed, $o->fresh()->status);
        $this->assertDatabaseCount('shipment_events', 3); // tạo vận đơn + 2 sự kiện hãng
        // Mã vận đơn lạ: bỏ qua, không lỗi.
        $this->webhook('KHONGCO', 501)->assertOk();
    }

    public function test_simulate_only_for_simulated_carrier(): void
    {
        $o = $this->processingOrder();
        $this->ship($o, ['tracking_code' => 'TAY1'])->assertOk();
        $this->actingAs($this->admin)->postJson("/api/v1/admin/orders/{$o->order_code}/shipment/simulate", ['status_code' => 501])->assertStatus(422);

        config(['viettelpost.username' => null]);
        $sim = $this->processingOrder();
        $this->ship($sim)->assertOk();
        $this->actingAs($this->admin)->postJson("/api/v1/admin/orders/{$sim->order_code}/shipment/simulate", ['status_code' => 999])->assertUnprocessable();
        $this->actingAs($this->admin)->postJson("/api/v1/admin/orders/{$sim->order_code}/shipment/simulate", ['status_code' => 501])->assertOk()
            ->assertJsonPath('data.status', 'completed');
        $customer = User::factory()->create();
        $this->actingAs($customer)->postJson("/api/v1/admin/orders/{$sim->order_code}/shipment/simulate", ['status_code' => 501])->assertForbidden();
    }

    public function test_customer_sees_tracking_events(): void
    {
        config(['viettelpost.username' => null]);
        $o = $this->processingOrder();
        $this->ship($o)->assertOk();
        $this->actingAs($this->admin)->postJson("/api/v1/admin/orders/{$o->order_code}/shipment/simulate", ['status_code' => 505])->assertOk();

        $this->actingAs($o->user)->getJson("/api/v1/orders/{$o->order_code}")->assertOk()
            ->assertJsonPath('data.shipment.tracking_code', 'MP'.$o->order_code)
            ->assertJsonPath('data.shipment.simulated', true)
            ->assertJsonPath('data.shipment.carrier_label', 'Viettel Post (mô phỏng)')
            ->assertJsonPath('data.shipment.events.0.status_code', '100')
            ->assertJsonPath('data.shipment.events.1.status_code', '505');
    }

    private function simulate(Order $o, string $code)
    {
        return $this->actingAs($this->admin)->postJson("/api/v1/admin/orders/{$o->order_code}/shipment/simulate", ['status_code' => $code]);
    }

    public function test_fixed_token_skips_login(): void
    {
        config(['viettelpost.token' => 'tok-dai-han', 'viettelpost.username' => null, 'viettelpost.password' => null]);
        Http::fake([self::BASE.'/order/createOrderNlp' => Http::response(['status' => 200, 'error' => false, 'data' => ['ORDER_NUMBER' => 'VTP0009']])]);
        $this->ship($this->processingOrder())->assertOk()->assertJsonPath('data.tracking_code', 'VTP0009');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r->header('Token')[0] === 'tok-dai-han');
    }

    public function test_sandbox_viettelpost_shipment_can_walk_the_journey(): void
    {
        config(['viettelpost.sandbox' => true]);
        $this->fakeVtp();
        $o = $this->processingOrder('cod');
        $this->ship($o)->assertOk()->assertJsonPath('data.shipment_admin.simulation.next.code', '105')
            ->assertJsonPath('data.shipment.sandbox', true)->assertJsonPath('data.carrier.code', 'viettelpost');
        foreach (['105', '200', '300', '400', '500'] as $code) {
            $this->simulate($o, 'next')->assertOk()->assertJsonPath('data.shipment.status_code', $code)->assertJsonPath('data.status', 'shipping');
        }
        $this->simulate($o, 'next')->assertOk()->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.shipment.status_name', 'Phát thành công')->assertJsonPath('data.payment_status', 'paid');
    }

    public function test_simulation_refused_for_real_viettelpost_environment(): void
    {
        config(['viettelpost.sandbox' => false]);
        $this->fakeVtp();
        $o = $this->processingOrder();
        $this->ship($o)->assertOk()->assertJsonPath('data.shipment_admin.simulation', null);
        $this->simulate($o, '501')->assertStatus(422)->assertJsonPath('code', 'not_simulated');
    }

    public function test_carrier_return_moves_order_to_returning_and_redeliver_resumes(): void
    {
        config(['viettelpost.username' => null]);
        $o = $this->processingOrder('cod');
        $this->ship($o)->assertOk();
        $this->simulate($o, '506')->assertOk()->assertJsonPath('data.status', 'delivery_failed');
        $this->simulate($o, '508')->assertOk()->assertJsonPath('data.status', 'shipping');
        $this->simulate($o, '504')->assertOk()->assertJsonPath('data.status', 'returning')
            ->assertJsonPath('data.actions', ['receive-return']);
        $this->assertSame(['redeliver', 'return'], $o->deliveryFailures()->pluck('decision')->all());
    }

    public function test_admin_sees_carrier_setup_and_can_check_connection(): void
    {
        $this->actingAs($this->admin)->getJson('/api/v1/admin/carrier')->assertOk()
            ->assertJsonPath('data.configured', true)->assertJsonPath('data.auth', 'password')
            ->assertJsonPath('data.webhook_url', url('/webhooks/viettelpost'))->assertJsonMissingPath('data.password');
        Http::fake([self::BASE.'/user/Login' => Http::response(['status' => 200, 'error' => true, 'message' => 'Sai mật khẩu'])]);
        $this->actingAs($this->admin)->postJson('/api/v1/admin/carrier/check')->assertOk()
            ->assertJsonPath('data.ok', false)->assertJsonPath('data.message', fn ($m) => str_contains($m, 'Sai mật khẩu'));
        $this->actingAs(User::factory()->create())->getJson('/api/v1/admin/carrier')->assertForbidden();
    }
}
