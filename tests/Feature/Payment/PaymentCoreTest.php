<?php

namespace Tests\Feature\Payment;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Order\Enums\PaymentStatus;
use App\Domain\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** PAY-06, PAY-10, PAY-15, PAY-16 */
#[Group('FR-08')]
class PaymentCoreTest extends TestCase
{
    use PaymentTestHelpers, RefreshDatabase;

    public function test_pay10_success_recorded_once(): void
    {
        $o = $this->onlineOrder('momo');
        $p = $this->payment($o);
        $svc = app(PaymentService::class);
        $svc->recordSuccess($p, $o->total_amount, 'TX1', ['a' => 1]);
        $svc->recordSuccess($p->fresh(), $o->total_amount, 'TX1', ['a' => 1]);

        $o->refresh();
        $this->assertSame(OrderStatus::PendingConfirmation, $o->status);
        $this->assertSame(PaymentStatus::Paid, $o->payment_status);
        $this->assertSame(1, $o->histories()->where('to_status', 'pending_confirmation')->count());
        $this->assertSame('succeeded', $p->fresh()->status->value);
        $this->assertDatabaseCount('payment_reconciliations', 0);
    }

    public function test_pay16_amount_mismatch_goes_to_reconciliation(): void
    {
        $o = $this->onlineOrder('momo');
        $p = $this->payment($o);
        app(PaymentService::class)->recordSuccess($p, $o->total_amount - 1000, 'TX2', []);

        $o->refresh();
        $this->assertSame(OrderStatus::PendingVerification, $o->status);
        $this->assertSame(PaymentStatus::PendingVerification, $o->payment_status);
        $this->assertDatabaseHas('payment_reconciliations', ['order_id' => $o->id, 'payment_id' => $p->id, 'reason' => 'amount_mismatch', 'status' => 'pending']);
        $this->assertSame($o->total_amount - 1000, $p->fresh()->received_amount);
    }

    public function test_pay15_payment_after_cancel_is_recorded_not_restoring_order(): void
    {
        $o = $this->onlineOrder('momo', ['status' => 'cancelled', 'cancelled_at' => now()]);
        $p = $this->payment($o);
        app(PaymentService::class)->recordSuccess($p, $o->total_amount, 'TX3', []);

        $this->assertSame(OrderStatus::Cancelled, $o->fresh()->status);
        $this->assertSame('succeeded', $p->fresh()->status->value);
        $this->assertDatabaseHas('refunds', ['order_id' => $o->id, 'amount' => $o->total_amount, 'status' => 'pending', 'kind' => 'order']);
    }

    public function test_legacy_momo_order_cannot_start_payment(): void
    {
        $o = $this->onlineOrder('momo');
        $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'momo'])
            ->assertUnprocessable()->assertJsonValidationErrors('method');
        $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payment-method", ['method' => 'momo'])
            ->assertUnprocessable()->assertJsonValidationErrors('method');
    }

    public function test_failure_invalidates_transaction_and_keeps_order_waiting(): void
    {
        $o = $this->onlineOrder('momo', ['payment_status' => 'pending']);
        $p = $this->payment($o);
        app(PaymentService::class)->recordFailure($p, 'failed', ['resultCode' => 1006]);

        $this->assertNotNull($p->fresh()->invalidated_at);
        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
        $this->assertSame(PaymentStatus::Unpaid, $o->fresh()->payment_status);
    }

    public function test_order_detail_lists_payments(): void
    {
        $o = $this->onlineOrder('momo');
        $this->payment($o);
        $this->actingAs($this->owner($o))->getJson("/api/v1/orders/{$o->order_code}")
            ->assertOk()->assertJsonCount(1, 'data.payments')->assertJsonPath('data.payments.0.status', 'pending');
    }
}
