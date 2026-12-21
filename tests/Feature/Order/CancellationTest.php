<?php

namespace Tests\Feature\Order;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Payment\ExpireOverduePayments;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** UC-09, UC-23; CAN-01..CAN-10 */
#[Group('FR-10')]
#[Group('FR-16')]
class CancellationTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedShipping();
        $this->admin = User::factory()->admin()->create();
    }

    private function request($o, array $body = ['reason_code' => 'dat_nham'])
    {
        return $this->actingAs($o->user)->postJson("/api/v1/orders/{$o->order_code}/cancel-request", $body);
    }

    private const REFUND_TO = ['refund_bank' => '970436', 'refund_account_no' => '0123456789', 'refund_account_name' => 'nguyen van a'];

    public function test_reason_must_be_a_fixed_option_and_other_needs_text(): void
    {
        $o = $this->placedOrder();
        $this->request($o, ['reason_code' => 'tu_che'])->assertUnprocessable()->assertJsonValidationErrors('reason_code');
        $this->request($o, ['reason' => 'Lý do tự do'])->assertUnprocessable()->assertJsonValidationErrors('reason_code');
        $this->request($o, ['reason_code' => 'khac'])->assertUnprocessable()->assertJsonValidationErrors('reason_note');
        $this->request($o, ['reason_code' => 'khac', 'reason_note' => 'Gia đình đã mua rồi'])->assertCreated()
            ->assertJsonPath('data.reason', 'Khác: Gia đình đã mua rồi');
    }

    public function test_fixed_reason_is_stored_as_label(): void
    {
        $o = $this->placedOrder();
        $this->request($o, ['reason_code' => 'doi_phuong_thuc', 'reason_note' => 'bị bỏ qua'])->assertCreated()
            ->assertJsonPath('data.reason', 'Muốn đổi phương thức thanh toán');
        $this->assertDatabaseHas('order_cancellation_requests', ['order_id' => $o->id, 'reason_code' => 'doi_phuong_thuc', 'refund_account_no' => null]);
        $this->actingAs($o->user)->getJson('/api/v1/cancel-options')->assertOk()->assertJsonPath('data.reasons.6.value', 'khac');
    }

    public function test_paid_order_requires_refund_account_and_refund_carries_it(): void
    {
        $o = $this->placedOrder('vietqr', paid: true);
        $this->request($o, ['reason_code' => 'khong_con_nhu_cau'])->assertUnprocessable()
            ->assertJsonValidationErrors(['refund_bank', 'refund_account_no', 'refund_account_name']);
        $this->request($o, ['reason_code' => 'khong_con_nhu_cau', 'refund_account_no' => '12ab'] + self::REFUND_TO)->assertUnprocessable()
            ->assertJsonValidationErrors('refund_account_no');
        $this->request($o, ['reason_code' => 'khong_con_nhu_cau'] + self::REFUND_TO)->assertCreated();
    }

    public function test_approved_paid_cancel_gives_admin_refund_qr(): void
    {
        $o = $this->placedOrder('vietqr', paid: true);
        $id = $this->request($o, ['reason_code' => 'tim_duoc_thay_the'] + self::REFUND_TO)->assertCreated()->json('data.id');
        $this->actingAs($this->admin)->getJson('/api/v1/admin/cancellation-requests')
            ->assertJsonPath('data.0.refund_account', 'Vietcombank · 0123456789 · NGUYEN VAN A');
        $this->actingAs($this->admin)->postJson("/api/v1/admin/cancellation-requests/{$id}/approve")->assertOk();

        $this->assertDatabaseHas('refunds', ['order_id' => $o->id, 'kind' => 'order', 'bank' => '970436', 'account_no' => '0123456789', 'account_name' => 'NGUYEN VAN A']);
        $row = $this->actingAs($this->admin)->getJson('/api/v1/admin/refunds')->assertOk()->json('data.0');
        $this->assertStringStartsWith('https://img.vietqr.io/image/970436-0123456789-compact2.png?amount='.$o->total_amount, $row['qr_url']);
        $this->assertStringContainsString('addInfo=HOAN%20'.$o->order_code, $row['qr_url']);
        $this->assertSame('HOAN '.$o->order_code, $row['transfer_content']);
        // khách thấy khoản hoàn ở trang đơn của mình (số tài khoản bị che)
        $this->actingAs($o->user)->getJson("/api/v1/orders/{$o->order_code}")->assertJsonPath('data.refunds.0.status', 'pending')
            ->assertJsonPath('data.refunds.0.account', 'Vietcombank · ****6789');
    }

    public function test_can01_cannot_request_cancel_after_confirmed(): void
    {
        $o = $this->placedOrder();
        $this->actingAs($this->admin)->postJson("/api/v1/admin/orders/{$o->order_code}/confirm")->assertOk();
        $this->request($o)->assertUnprocessable()->assertJsonPath('code', 'cancel_not_allowed');
    }

    public function test_can02_only_one_pending_request(): void
    {
        $o = $this->placedOrder();
        $this->request($o)->assertCreated();
        $this->request($o)->assertUnprocessable()->assertJsonPath('code', 'cancel_request_pending');
        $this->assertSame(OrderStatus::PendingConfirmation, $o->fresh()->status); // CAN-04
    }

    public function test_can03_confirm_blocked_while_cancel_pending(): void
    {
        $o = $this->placedOrder();
        $this->request($o)->assertCreated();
        $this->actingAs($this->admin)->postJson("/api/v1/admin/orders/{$o->order_code}/confirm")
            ->assertUnprocessable()->assertJsonPath('code', 'cancel_request_pending');
    }

    public function test_can06_reject_requires_note(): void
    {
        $o = $this->placedOrder();
        $id = $this->request($o)->json('data.id');
        $this->actingAs($this->admin)->postJson("/api/v1/admin/cancellation-requests/{$id}/reject", [])
            ->assertUnprocessable()->assertJsonValidationErrors('admin_note');
        $this->actingAs($this->admin)->postJson("/api/v1/admin/cancellation-requests/{$id}/reject", ['admin_note' => 'Hàng đã đóng gói'])
            ->assertOk()->assertJsonPath('data.status', 'rejected');
    }

    public function test_can07_approve_releases_stock(): void
    {
        $o = $this->placedOrder('cod', 5, 2);
        $this->assertSame(2, $this->stockOf($o)['reserved']);
        $id = $this->request($o)->json('data.id');
        $this->actingAs($this->admin)->postJson("/api/v1/admin/cancellation-requests/{$id}/approve")->assertOk();

        $this->assertSame(OrderStatus::Cancelled, $o->fresh()->status);
        $this->assertSame(0, $this->stockOf($o)['reserved']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.cancel_approved']);
    }

    public function test_can08_approving_paid_order_creates_refund(): void
    {
        $o = $this->placedOrder('vietqr', paid: true);
        $id = $this->request($o, ['reason_code' => 'khong_con_nhu_cau'] + self::REFUND_TO)->assertCreated()->json('data.id');
        $this->actingAs($this->admin)->postJson("/api/v1/admin/cancellation-requests/{$id}/approve")->assertOk();

        $this->assertDatabaseHas('refunds', ['order_id' => $o->id, 'amount' => $o->total_amount, 'status' => 'pending']);
        $this->assertSame('refund_pending', $o->fresh()->payment_status->value);
    }

    public function test_can09_cannot_approve_while_payment_unverified(): void
    {
        $o = $this->placedOrder('vietqr');
        $id = $this->request($o)->assertCreated()->json('data.id');
        $o->update(['status' => 'pending_verification', 'payment_status' => 'pending_verification']); // hết hạn, chờ đối soát
        $this->actingAs($this->admin)->postJson("/api/v1/admin/cancellation-requests/{$id}/approve")
            ->assertUnprocessable()->assertJsonPath('code', 'reconcile_first');
        $this->assertSame(OrderStatus::PendingVerification, $o->fresh()->status);
    }

    public function test_can10_pending_cancel_request_closed_on_expiry(): void
    {
        $o = $this->placedOrder('vietqr');
        $id = $this->request($o)->json('data.id');
        $this->travel(31)->minutes();
        app(ExpireOverduePayments::class)->run();

        $this->assertDatabaseHas('order_cancellation_requests', ['id' => $id, 'status' => 'closed', 'admin_note' => 'Đơn tự hủy do hết hạn thanh toán']);
    }

    public function test_pending_cancel_blocks_payment_retry(): void
    {
        $o = $this->placedOrder('vietqr');
        $this->request($o)->assertCreated();
        $this->actingAs($o->user)->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'vietqr'])
            ->assertUnprocessable()->assertJsonPath('code', 'cancel_request_pending');
    }
}
