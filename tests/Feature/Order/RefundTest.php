<?php

namespace Tests\Feature\Order;

use App\Domain\Payment\Refund;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('FR-29')]
class RefundTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    public function test_refund_completion_updates_payment_status(): void
    {
        $this->seedShipping();
        $admin = User::factory()->admin()->create();
        $o = $this->placedOrder('vietqr', paid: true);
        $o->update(['payment_status' => 'refund_pending']);
        $half = Refund::query()->create(['order_id' => $o->id, 'amount' => 100000, 'status' => 'pending', 'reason' => 'Hoàn một phần']);
        $rest = Refund::query()->create(['order_id' => $o->id, 'amount' => $o->total_amount - 100000, 'status' => 'pending', 'reason' => 'Hoàn phần còn lại']);

        $this->actingAs($admin)->getJson('/api/v1/admin/refunds?status=pending')->assertOk()->assertJsonCount(2, 'data');
        $this->actingAs($admin)->postJson("/api/v1/admin/refunds/{$half->id}/complete", ['reference_code' => 'MOMO-RF1', 'note' => 'Đã hoàn qua MoMo'])
            ->assertOk()->assertJsonPath('data.status', 'completed');
        $this->assertSame('partially_refunded', $o->fresh()->payment_status->value);

        $this->actingAs($admin)->postJson("/api/v1/admin/refunds/{$rest->id}/complete", [])->assertUnprocessable()->assertJsonValidationErrors(['reference_code', 'note']);
        $this->actingAs($admin)->postJson("/api/v1/admin/refunds/{$rest->id}/complete", ['reference_code' => 'MOMO-RF2', 'note' => 'Xong'])->assertOk();
        $this->assertSame('refunded', $o->fresh()->payment_status->value);
        $this->actingAs($admin)->postJson("/api/v1/admin/refunds/{$rest->id}/complete", ['reference_code' => 'X', 'note' => 'lặp'])->assertUnprocessable();
    }

    public function test_failed_refund_requires_note(): void
    {
        $this->seedShipping();
        $o = $this->placedOrder('vietqr', paid: true);
        $r = Refund::query()->create(['order_id' => $o->id, 'amount' => 1000, 'status' => 'pending', 'reason' => 'x']);
        $this->actingAs(User::factory()->admin()->create())->postJson("/api/v1/admin/refunds/{$r->id}/fail", [])->assertUnprocessable()->assertJsonValidationErrors('note');
    }
}
