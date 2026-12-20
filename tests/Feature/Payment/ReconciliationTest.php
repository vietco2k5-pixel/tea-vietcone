<?php

namespace Tests\Feature\Payment;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Payment\PaymentService;
use App\Domain\Payment\Reconciliation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** UC-37; PAY-14 */
#[Group('FR-18')]
#[Group('FR-33')]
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

    /** Rà soát cuối 3a: IPN muộn trả đủ tiền thì tự đóng hồ sơ "hết hạn chưa rõ", không để admin kết luận ngược. */
    public function test_late_success_closes_open_expired_reconciliation(): void
    {
        $o = $this->onlineOrder('momo', ['status' => 'pending_verification', 'payment_status' => 'pending_verification']);
        $p = $this->payment($o);
        $r = app(PaymentService::class)->reconcile($o, $p, 'expired_unverified');
        app(PaymentService::class)->recordSuccess($p, $o->total_amount, 'TX-LATE', []);

        $this->assertSame('resolved', $r->fresh()->status);
        $this->assertSame('paid', $r->fresh()->result);
        $this->assertSame(OrderStatus::PendingConfirmation, $o->fresh()->status);
    }

    /** Rà soát cuối 3b/3c: đã có tiền về thì không được kết luận "chưa thanh toán". */
    public function test_unpaid_refused_when_money_was_received(): void
    {
        $o = $this->onlineOrder('momo');
        $p = $this->payment($o);
        app(PaymentService::class)->recordSuccess($p, $o->total_amount - 5000, 'TX-SHORT', []); // lệch tiền → đối soát
        $r = Reconciliation::query()->where('reason', 'amount_mismatch')->sole();

        $this->actingAs(User::factory()->admin()->create())->postJson("/api/v1/admin/reconciliations/{$r->id}/resolve", ['result' => 'unpaid', 'note' => 'x'])
            ->assertUnprocessable();
        $this->assertSame('pending', $r->fresh()->status);
    }

    /** Rà soát cuối 3b: hoàn tiền cho đơn chưa hủy thì hủy đơn và trả hàng về kho, không để đơn treo. */
    public function test_refund_on_open_order_cancels_and_releases_stock(): void
    {
        $o = $this->onlineOrder('momo');
        $p = $this->payment($o);
        app(PaymentService::class)->recordSuccess($p, $o->total_amount - 5000, 'TX-SHORT2', []);
        $r = Reconciliation::query()->where('reason', 'amount_mismatch')->sole();

        $this->actingAs(User::factory()->admin()->create())->postJson("/api/v1/admin/reconciliations/{$r->id}/resolve", ['result' => 'refund', 'note' => 'Khách chuyển thiếu, hủy và hoàn'])
            ->assertOk();
        $o->refresh();
        $this->assertSame(OrderStatus::Cancelled, $o->status);
        $this->assertSame('refund_pending', $o->payment_status->value);
        $this->assertDatabaseHas('refunds', ['order_id' => $o->id, 'amount' => $o->total_amount - 5000]);
    }
}
