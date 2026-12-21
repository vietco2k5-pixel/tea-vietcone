<?php

namespace Tests\Feature\Payment;

use App\Domain\Order\CancellationService;
use App\Domain\Order\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Quản trị viên xác nhận chuyển khoản VietQR khi thấy tiền trong sao kê, không phải chờ hết 30 phút (PAY-09: người xác nhận, không phải trình duyệt). */
#[Group('FR-18')]
class ConfirmTransferTest extends TestCase
{
    use PaymentTestHelpers, RefreshDatabase;

    private function issued(): array
    {
        $this->configureVietQr();
        $o = $this->onlineOrder('vietqr');
        $this->actingAs($this->owner($o))->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])->assertOk();

        return [$o, User::factory()->admin()->create()];
    }

    public function test_admin_confirms_vietqr_transfer_before_deadline(): void
    {
        [$o, $admin] = $this->issued();
        $this->actingAs($admin)->getJson("/api/v1/admin/orders/{$o->order_code}")->assertJsonPath('data.actions', ['confirm-transfer']);

        $this->actingAs($admin)->postJson("/api/v1/admin/orders/{$o->order_code}/confirm-transfer", [
            'amount' => $o->total_amount, 'reference_code' => 'FT2612240002', 'note' => 'Sao kê 10:05 đúng nội dung',
        ])->assertOk()->assertJsonPath('data.status', 'pending_confirmation')->assertJsonPath('data.actions', ['confirm']);

        $o->refresh();
        $this->assertSame('paid', $o->payment_status->value);
        $p = $o->payments()->sole();
        $this->assertSame($admin->id, $p->verified_by);
        $this->assertSame('FT2612240002', $p->transaction_code);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.transfer_confirmed', 'actor_id' => $admin->id]);
    }

    public function test_confirm_transfer_with_different_amount_goes_to_reconciliation(): void
    {
        [$o, $admin] = $this->issued();
        $this->actingAs($admin)->postJson("/api/v1/admin/orders/{$o->order_code}/confirm-transfer", [
            'amount' => $o->total_amount - 5000, 'reference_code' => 'FT2612240003', 'note' => 'Khách chuyển thiếu',
        ])->assertOk()->assertJsonPath('data.status', 'pending_verification');
        $this->assertDatabaseHas('payment_reconciliations', ['order_id' => $o->id, 'reason' => 'amount_mismatch']);
    }

    public function test_duplicate_reference_is_422(): void
    {
        [$o, $admin] = $this->issued();
        $this->actingAs($admin)->postJson("/api/v1/admin/orders/{$o->order_code}/confirm-transfer", [
            'amount' => $o->total_amount, 'reference_code' => 'FT-TRUNG-01', 'note' => 'Sao kê',
        ])->assertOk();
        [$o2] = $this->issued();
        $this->actingAs($admin)->postJson("/api/v1/admin/orders/{$o2->order_code}/confirm-transfer", [
            'amount' => $o2->total_amount, 'reference_code' => 'FT-TRUNG-01', 'note' => 'Sao kê',
        ])->assertUnprocessable()->assertJsonPath('message', 'Mã tham chiếu đã được dùng cho giao dịch khác.');
        $this->assertNotSame('paid', $o2->fresh()->payment_status->value);
    }

    public function test_confirm_transfer_needs_reference_and_note(): void
    {
        [$o, $admin] = $this->issued();
        $this->actingAs($admin)->postJson("/api/v1/admin/orders/{$o->order_code}/confirm-transfer", ['amount' => $o->total_amount])
            ->assertUnprocessable()->assertJsonValidationErrors(['reference_code', 'note']);
    }

    public function test_confirm_transfer_refused_without_issued_vietqr(): void
    {
        $o = $this->onlineOrder('vietqr');
        $this->actingAs(User::factory()->admin()->create())->postJson("/api/v1/admin/orders/{$o->order_code}/confirm-transfer", [
            'amount' => $o->total_amount, 'reference_code' => 'FT1', 'note' => 'x',
        ])->assertUnprocessable()->assertJsonPath('code', 'transfer_not_confirmable');
        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
    }

    public function test_customer_cannot_confirm_transfer(): void
    {
        [$o] = $this->issued();
        $this->actingAs($this->owner($o))->postJson("/api/v1/admin/orders/{$o->order_code}/confirm-transfer", [
            'amount' => $o->total_amount, 'reference_code' => 'FT1', 'note' => 'x',
        ])->assertForbidden();
    }

    /** PAY-15: tiền VietQR về sau khi đơn đã hủy vẫn ghi nhận được, tự tạo yêu cầu hoàn tiền, không khôi phục đơn. */
    public function test_late_vietqr_transfer_after_cancel_creates_refund(): void
    {
        [$o, $admin] = $this->issued();
        $req = app(CancellationService::class)->request($o->fresh(), $this->owner($o), 'Đổi ý');
        app(CancellationService::class)->approve($req, $admin);
        $this->assertSame(OrderStatus::Cancelled, $o->fresh()->status);

        $this->actingAs($admin)->getJson("/api/v1/admin/orders/{$o->order_code}")->assertJsonPath('data.actions', ['confirm-transfer']);
        $this->actingAs($admin)->postJson("/api/v1/admin/orders/{$o->order_code}/confirm-transfer", [
            'amount' => $o->total_amount, 'reference_code' => 'FT-LATE', 'note' => 'Sao kê có tiền sau khi hủy',
        ])->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertDatabaseHas('refunds', ['order_id' => $o->id, 'kind' => 'order', 'amount' => $o->total_amount, 'status' => 'pending', 'source_reference' => 'FT-LATE']);
        $this->assertSame('refund_pending', $o->fresh()->payment_status->value);
        $this->assertSame('FT-LATE', $o->payments()->sole()->transaction_code);
    }
}
