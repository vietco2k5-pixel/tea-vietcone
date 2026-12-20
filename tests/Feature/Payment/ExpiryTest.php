<?php

namespace Tests\Feature\Payment;

use App\Domain\Inventory\InventoryService;
use App\Domain\Inventory\StockLevel;
use App\Domain\Inventory\StockMovement;
use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Order;
use App\Domain\Payment\ExpireOverduePayments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\Feature\Order\OrderTestHelpers;
use Tests\TestCase;

/** BPM-21; PAY-11, PAY-12, PAY-13 */
#[Group('FR-26')]
class ExpiryTest extends TestCase
{
    use OrderTestHelpers, PaymentTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShipping();
        $this->configureVietQr();
        Carbon::setTestNow('2026-12-24 10:00:00');
    }

    private function placedOnline(string $method): Order
    {
        $u = $this->customerWithAddress();
        $v = $this->stockedVariant(5);
        $this->fillCart($u, [$v->id => 2]);
        $code = $this->placeOrder($u, [$v->id], $method, key: uniqid())->assertCreated()->json('data.order_code');

        return Order::query()->where('order_code', $code)->firstOrFail();
    }

    private function reserved(Order $o): int
    {
        return (int) StockLevel::query()->where('variant_id', $o->items()->first()->variant_id)->value('reserved');
    }

    public function test_pay11_qr_never_opened_is_cancelled_and_released(): void
    {
        $o = $this->placedOnline('vietqr');
        Carbon::setTestNow('2026-12-24 10:31:00');

        $r = app(ExpireOverduePayments::class)->run();
        $this->assertSame(['cancelled' => 1, 'verification' => 0, 'paid' => 0], $r);
        $this->assertSame(OrderStatus::Cancelled, $o->fresh()->status);
        $this->assertSame(0, $this->reserved($o));
    }

    public function test_expired_vietqr_goes_to_verification_and_keeps_stock(): void
    {
        $o = $this->placedOnline('vietqr');
        $this->actingAs($o->user)->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])->assertOk();
        Carbon::setTestNow('2026-12-24 10:31:00');

        app(ExpireOverduePayments::class)->run();
        $o->refresh();
        $this->assertSame(OrderStatus::PendingVerification, $o->status);
        $this->assertSame('pending_verification', $o->payment_status->value);
        $this->assertSame(2, $this->reserved($o));
        $this->assertNull($o->payments()->first()->invalidated_at);
        $this->assertDatabaseHas('payment_reconciliations', ['order_id' => $o->id, 'reason' => 'expired_unverified', 'status' => 'pending']);
    }

    public function test_legacy_momo_unfinished_goes_to_verification(): void
    {
        Http::preventStrayRequests(); // MoMo đã ngừng: không còn gọi cổng nào
        $o = $this->onlineOrder('momo');
        $this->payment($o, ['status' => 'pending']);
        Carbon::setTestNow('2026-12-24 10:31:00');

        $this->assertSame(1, app(ExpireOverduePayments::class)->run()['verification']);
        $this->assertSame(OrderStatus::PendingVerification, $o->fresh()->status);
    }

    public function test_sepay_money_after_expiry_closes_verification(): void
    {
        config(['services.sepay.api_key' => 'khoa-thu']);
        $o = $this->placedOnline('vietqr');
        $this->actingAs($o->user)->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])->assertOk();
        Carbon::setTestNow('2026-12-24 10:31:00');
        app(ExpireOverduePayments::class)->run();
        $this->assertSame(OrderStatus::PendingVerification, $o->fresh()->status);

        $this->withHeader('Authorization', 'Apikey khoa-thu')->postJson('/webhooks/sepay', [
            'id' => 1, 'transferType' => 'in', 'transferAmount' => $o->total_amount, 'content' => $o->order_code, 'referenceCode' => 'FT1',
        ])->assertOk()->assertExactJson(['success' => true]);
        $this->assertSame(OrderStatus::PendingConfirmation, $o->fresh()->status);
        $this->assertDatabaseHas('payment_reconciliations', ['order_id' => $o->id, 'reason' => 'expired_unverified', 'status' => 'resolved', 'result' => 'paid']);
    }

    public function test_expiry_is_idempotent(): void
    {
        $o = $this->placedOnline('vietqr');
        Carbon::setTestNow('2026-12-24 10:31:00');
        app(ExpireOverduePayments::class)->run();
        app(ExpireOverduePayments::class)->run();
        app(InventoryService::class)->release($o);

        $this->assertSame(1, StockMovement::query()->where('type', 'release')->where('reference_id', $o->id)->count());
        $this->assertSame(1, $o->histories()->where('to_status', 'cancelled')->count());
    }

    public function test_not_yet_expired_is_untouched(): void
    {
        $o = $this->placedOnline('vietqr');
        Carbon::setTestNow('2026-12-24 10:29:00');
        app(ExpireOverduePayments::class)->run();
        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
    }

    public function test_pay13_verification_order_cannot_retry_or_change_method(): void
    {
        $o = $this->onlineOrder('vietqr', ['status' => 'pending_verification', 'payment_status' => 'pending_verification']);
        $this->actingAs($o->user)->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])->assertUnprocessable();
        $this->actingAs($o->user)->postJson("/api/v1/orders/{$o->order_code}/payment-method", ['method' => 'cod'])->assertUnprocessable();
    }

    public function test_cron_endpoint_requires_token(): void
    {
        config(['shop.cron_token' => 'bi-mat']);
        $this->get('/cron/payments/expire')->assertNotFound();
        $this->get('/cron/payments/expire?token=sai')->assertNotFound();
        $this->get('/cron/payments/expire?token=bi-mat')->assertOk()->assertJsonPath('cancelled', 0);
        $this->withHeader('X-Cron-Token', 'bi-mat')->post('/cron/payments/expire')->assertOk();

        config(['shop.cron_token' => '']);
        $this->get('/cron/payments/expire?token=')->assertNotFound();
    }

    public function test_lazy_expiry_on_order_view(): void
    {
        $o = $this->placedOnline('vietqr');
        Carbon::setTestNow('2026-12-24 10:31:00');
        $this->actingAs($o->user)->getJson("/api/v1/orders/{$o->order_code}")->assertOk()->assertJsonPath('data.status', 'cancelled');
    }
}
