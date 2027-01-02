<?php

namespace Tests\Feature\Order;

use App\Domain\Inventory\StockMovement;
use App\Domain\Order\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** UC-22..UC-24, BPM-11, BPM-18; INV-13, RET-01..RET-09 */
#[Group('FR-16')]
#[Group('FR-29')]
#[Group('FR-34')]
class AdminOrderFlowTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShipping();
        $this->admin = User::factory()->admin()->create();
    }

    private function act(string $code, string $action, array $body = [])
    {
        return $this->actingAs($this->admin)->postJson("/api/v1/admin/orders/{$code}/{$action}", $body);
    }

    private function toShipping($o): void
    {
        if ($o->fresh()->status->value === 'pending_confirmation') {
            $this->act($o->order_code, 'confirm')->assertOk(); // đơn trả trước đã tự xác nhận khi nhận tiền
        }
        $this->act($o->order_code, 'process')->assertOk();
        $this->act($o->order_code, 'ship', ['tracking_code' => 'VTP123'])->assertOk()->assertJsonPath('data.status', 'shipping');
    }

    public function test_online_order_cannot_be_confirmed_unpaid(): void
    {
        $o = $this->placedOrder('vietqr');
        $o->update(['status' => 'pending_confirmation']); // giả lập trạng thái sai lệch
        $this->act($o->order_code, 'confirm')->assertUnprocessable()->assertJsonPath('code', 'payment_required');
    }

    public function test_ship_commits_stock_once(): void
    {
        $o = $this->placedOrder('cod', 5, 2);
        $this->toShipping($o);
        $this->assertSame(['on_hand' => 3, 'reserved' => 0], $this->stockOf($o));
        $this->assertSame('VTP123', $o->fresh()->tracking_code);
    }

    public function test_inv13_redeliver_does_not_commit_again(): void
    {
        $o = $this->placedOrder('cod', 5, 2);
        $this->toShipping($o);
        $this->act($o->order_code, 'delivery-failed', ['reason' => 'Không liên lạc được người nhận'])->assertOk()->assertJsonPath('data.status', 'delivery_failed');
        $this->act($o->order_code, 'redeliver')->assertOk()->assertJsonPath('data.status', 'shipping');

        $this->assertSame(['on_hand' => 3, 'reserved' => 0], $this->stockOf($o));
        $this->assertSame(1, StockMovement::query()->where('type', 'commit')->where('reference_id', $o->id)->count());
        $this->assertDatabaseHas('delivery_failures', ['order_id' => $o->id, 'decision' => 'redeliver']);
    }

    public function test_ret07_only_sellable_qty_restocked(): void
    {
        $o = $this->placedOrder('cod', 5, 2);
        $this->toShipping($o);
        $this->act($o->order_code, 'delivery-failed', ['reason' => 'Khách từ chối nhận'])->assertOk();
        $this->act($o->order_code, 'return-to-stock')->assertOk()->assertJsonPath('data.status', 'returning');
        $vid = $o->items()->first()->variant_id;
        $this->act($o->order_code, 'receive-return', ['lines' => [['variant_id' => $vid, 'sellable_qty' => 1, 'damaged_qty' => 1]], 'note' => 'Một gói rách'])
            ->assertOk()->assertJsonPath('data.status', 'returned');

        $this->assertSame(['on_hand' => 4, 'reserved' => 0], $this->stockOf($o));
    }

    public function test_receive_return_rejects_more_than_ordered(): void
    {
        $o = $this->placedOrder('cod', 5, 2);
        $this->toShipping($o);
        $this->act($o->order_code, 'delivery-failed', ['reason' => 'Sai địa chỉ'])->assertOk();
        $this->act($o->order_code, 'return-to-stock')->assertOk();
        $vid = $o->items()->first()->variant_id;
        $this->act($o->order_code, 'receive-return', ['lines' => [['variant_id' => $vid, 'sellable_qty' => 3, 'damaged_qty' => 0]], 'note' => 'x'])
            ->assertUnprocessable()->assertJsonValidationErrors('lines');
    }

    public function test_return_received_twice_restocks_once(): void
    {
        $o = $this->placedOrder('cod', 5, 2);
        $this->toShipping($o);
        $this->act($o->order_code, 'delivery-failed', ['reason' => 'Khách đi vắng'])->assertOk();
        $this->act($o->order_code, 'return-to-stock')->assertOk();
        $vid = $o->items()->first()->variant_id;
        $body = ['lines' => [['variant_id' => $vid, 'sellable_qty' => 2, 'damaged_qty' => 0]], 'note' => 'Đủ hàng'];
        $this->act($o->order_code, 'receive-return', $body)->assertOk();
        $this->act($o->order_code, 'receive-return', $body)->assertUnprocessable()->assertJsonPath('code', 'invalid_transition');

        $this->assertSame(5, $this->stockOf($o)['on_hand']);
    }

    public function test_paid_order_returned_creates_refund(): void
    {
        $o = $this->placedOrder('vietqr', paid: true);
        $this->toShipping($o);
        $this->act($o->order_code, 'delivery-failed', ['reason' => 'Khách từ chối nhận'])->assertOk();
        $this->act($o->order_code, 'return-to-stock')->assertOk();
        $vid = $o->items()->first()->variant_id;
        $this->act($o->order_code, 'receive-return', ['lines' => [['variant_id' => $vid, 'sellable_qty' => 2, 'damaged_qty' => 0]], 'note' => 'Đủ'])->assertOk();

        $this->assertDatabaseHas('refunds', ['order_id' => $o->id, 'amount' => $o->total_amount, 'status' => 'pending']);
    }

    public function test_cod_delivery_marks_paid_and_completed(): void
    {
        $o = $this->placedOrder('cod');
        $this->toShipping($o);
        $this->act($o->order_code, 'deliver')->assertOk()->assertJsonPath('data.status', 'completed')->assertJsonPath('data.payment_status', 'paid');

        $o->refresh();
        $this->assertNotNull($o->delivery_completed_at);
        $this->assertDatabaseHas('payments', ['order_id' => $o->id, 'method' => 'cod', 'status' => 'succeeded', 'received_amount' => $o->total_amount]);
        $this->assertSame(4, $o->histories()->count() - 1);
    }

    public function test_admin_lists_and_filters_orders(): void
    {
        $o = $this->placedOrder('cod');
        $this->placedOrder('vietqr');
        $this->actingAs($this->admin)->getJson('/api/v1/admin/orders?status=pending_confirmation')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.order_code', $o->order_code);
        $this->actingAs($this->admin)->getJson('/api/v1/admin/orders?q='.$o->order_code)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/admin/orders?q[]=a')->assertOk();
        $this->actingAs($this->admin)->getJson("/api/v1/admin/orders/{$o->order_code}")->assertOk()->assertJsonPath('data.customer.email', $o->user->email);
        $this->assertSame(OrderStatus::PendingConfirmation, $o->fresh()->status);
    }

    public function test_customer_cannot_use_admin_order_actions(): void
    {
        $o = $this->placedOrder('cod');
        $this->actingAs($o->user)->postJson("/api/v1/admin/orders/{$o->order_code}/confirm")->assertForbidden();
    }

    public function test_order_list_returns_counts_per_status(): void
    {
        $this->placedOrder('cod');
        $paid = $this->placedOrder('vietqr', paid: true);
        $this->actingAs($this->admin)->getJson('/api/v1/admin/orders')->assertOk()
            ->assertJsonPath('counts.pending_confirmation', 1)
            ->assertJsonPath('counts.'.$paid->fresh()->status->value, $paid->fresh()->status->value === 'pending_confirmation' ? 2 : 1);
    }
}
