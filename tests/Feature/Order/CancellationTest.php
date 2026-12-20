<?php

namespace Tests\Feature\Order;

use App\Domain\Order\Enums\OrderStatus;
use App\Domain\Payment\ExpireOverduePayments;
use App\Domain\Payment\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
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

    private function request($o, string $reason = 'Đặt nhầm loại chè')
    {
        return $this->actingAs($o->user)->postJson("/api/v1/orders/{$o->order_code}/cancel-request", ['reason' => $reason]);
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
        $o = $this->placedOrder('momo', paid: true);
        $id = $this->request($o)->assertCreated()->json('data.id');
        $this->actingAs($this->admin)->postJson("/api/v1/admin/cancellation-requests/{$id}/approve")->assertOk();

        $this->assertDatabaseHas('refunds', ['order_id' => $o->id, 'amount' => $o->total_amount, 'status' => 'pending']);
        $this->assertSame('refund_pending', $o->fresh()->payment_status->value);
    }

    public function test_can09_cannot_approve_while_payment_unverified(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $o = $this->placedOrder('momo');
        Payment::query()->create(['order_id' => $o->id, 'method' => 'momo', 'request_id' => $o->order_code.'-1',
            'expected_amount' => $o->total_amount, 'status' => 'pending']);
        $id = $this->request($o)->assertCreated()->json('data.id');
        $this->actingAs($this->admin)->postJson("/api/v1/admin/cancellation-requests/{$id}/approve")
            ->assertUnprocessable()->assertJsonPath('code', 'reconcile_first');
        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
    }

    public function test_can10_pending_cancel_request_closed_on_expiry(): void
    {
        $o = $this->placedOrder('momo');
        $id = $this->request($o)->json('data.id');
        $this->travel(31)->minutes();
        app(ExpireOverduePayments::class)->run();

        $this->assertDatabaseHas('order_cancellation_requests', ['id' => $id, 'status' => 'closed', 'admin_note' => 'Đơn tự hủy do hết hạn thanh toán']);
    }

    public function test_pending_cancel_blocks_payment_retry(): void
    {
        $o = $this->placedOrder('momo');
        $this->request($o)->assertCreated();
        $this->actingAs($o->user)->postJson("/api/v1/orders/{$o->order_code}/payments", ['method' => 'momo'])
            ->assertUnprocessable()->assertJsonPath('code', 'cancel_request_pending');
    }
}
