<?php

namespace Tests\Feature\Payment;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Payment\PaymentService;
use App\Domain\Payment\Reconciliation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC-37; PAY-14 */
class ReconciliationTest extends TestCase
{
    use PaymentTestHelpers, RefreshDatabase;

    public function test_admin_resolves_verification_as_paid(): void
    {
        $admin = User::factory()->admin()->create();
        $o = $this->onlineOrder('vietqr', ['status' => 'pending_verification', 'payment_status' => 'pending_verification']);
        $p = $this->payment($o, ['request_id' => $o->order_code]);
        $r = app(PaymentService::class)->reconcile($o, $p, 'expired_unverified');

        $this->actingAs($admin)->getJson('/api/v1/admin/reconciliations?status=pending')->assertOk()
            ->assertJsonPath('data.0.order.order_code', $o->order_code);
        $this->actingAs($admin)->postJson("/api/v1/admin/reconciliations/{$r->id}/resolve", [
            'result' => 'paid', 'verified_amount' => $o->total_amount, 'reference_code' => 'FT2612240001', 'note' => 'Đã đối chiếu sao kê',
        ])->assertOk()->assertJsonPath('data.status', 'resolved');

        $o->refresh();
        $this->assertSame(OrderStatus::PendingConfirmation, $o->status);
        $this->assertSame('paid', $o->payment_status->value);
        $this->assertSame($admin->id, $p->fresh()->verified_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'reconciliation.resolved', 'actor_id' => $admin->id]);
    }

    public function test_resolve_requires_note(): void
    {
        $o = $this->onlineOrder('vietqr', ['status' => 'pending_verification']);
        $r = app(PaymentService::class)->reconcile($o, null, 'expired_unverified');
        $this->actingAs(User::factory()->admin()->create())->postJson("/api/v1/admin/reconciliations/{$r->id}/resolve", ['result' => 'paid'])
            ->assertUnprocessable()->assertJsonValidationErrors('note');
    }

    public function test_resolve_unpaid_cancels_order(): void
    {
        $o = $this->onlineOrder('vietqr', ['status' => 'pending_verification', 'payment_status' => 'pending_verification']);
        $p = $this->payment($o, ['request_id' => $o->order_code]);
        $r = app(PaymentService::class)->reconcile($o, $p, 'expired_unverified');
        $this->actingAs(User::factory()->admin()->create())->postJson("/api/v1/admin/reconciliations/{$r->id}/resolve", ['result' => 'unpaid', 'note' => 'Không thấy tiền trong sao kê'])
            ->assertOk();
        $this->assertSame(OrderStatus::Cancelled, $o->fresh()->status);
        $this->assertNotNull($p->fresh()->invalidated_at);
    }

    public function test_paid_after_cancel_resolved_as_refund(): void
    {
        $o = $this->onlineOrder('momo', ['status' => 'cancelled']);
        $p = $this->payment($o);
        app(PaymentService::class)->recordSuccess($p, $o->total_amount, 'TX9', []);
        $r = Reconciliation::query()->firstOrFail();
        $this->actingAs(User::factory()->admin()->create())->postJson("/api/v1/admin/reconciliations/{$r->id}/resolve", ['result' => 'refund', 'note' => 'Hoàn lại cho khách'])
            ->assertOk();
        $this->assertDatabaseHas('refunds', ['order_id' => $o->id, 'amount' => $o->total_amount, 'status' => 'pending']);
        $this->assertSame('refund_pending', $o->fresh()->payment_status->value);
    }

    public function test_customer_cannot_resolve(): void
    {
        $o = $this->onlineOrder('vietqr');
        $r = app(PaymentService::class)->reconcile($o, null, 'expired_unverified');
        $this->actingAs($o->user)->postJson("/api/v1/admin/reconciliations/{$r->id}/resolve", ['result' => 'paid', 'note' => 'x'])->assertForbidden();
    }
}
