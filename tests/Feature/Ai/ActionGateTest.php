<?php

namespace Tests\Feature\Ai;

use App\Domain\Ai\Actions\AiActionRequest;
use App\Domain\Order\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('AI-HITL')]
class ActionGateTest extends TestCase
{
    use AiTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seedShipping();
        $this->enableLlm();
        config(['services.sepay.bank' => '970436', 'services.sepay.account_no' => '0123456789', 'services.sepay.account_name' => 'CHE VIET',
            'ai.hitl' => ['max_total' => 3_000_000, 'cod_max_total' => 1_500_000, 'line_quantity' => 10, 'total_quantity' => 20]]);
    }

    /** Đổi người dùng giữa các request trong cùng một test. */
    private function as(User $u): static
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        return $this->actingAs($u);
    }

    /** Khách nhờ đặt hàng: agent gọi propose_order, trả thẻ đề xuất. */
    private function propose(User $u, array $args): array
    {
        $this->fakeLlm(self::toolCall('propose_order', $args), self::answer('Bạn kiểm tra thẻ rồi bấm Xác nhận đặt hàng nhé.'));
        $res = $this->as($u)->postJson('/api/v1/advisor/messages', ['message' => 'đặt giúp mình'])->assertOk();

        return $res->json('data.cards.0');
    }

    public function test_proposal_does_not_write_order_until_customer_confirms(): void
    {
        $u = $this->customerWithAddress();
        $v = $this->stockedVariant(5, 100000);
        $card = $this->propose($u, ['items' => [['variant_id' => $v->id, 'quantity' => 2]], 'payment_method' => 'cod']);

        $this->assertSame('action', $card['type']);
        $this->assertSame('awaiting_confirmation', $card['status']);
        $this->assertSame(215000, $card['preview']['total']);
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, $v->stock->fresh()->reserved);

        $res = $this->as($u)->postJson("/api/v1/advisor/actions/{$card['id']}/confirm")->assertOk();
        $res->assertJsonPath('data.status', 'executed')->assertJsonPath('data.order.status', 'pending_confirmation');
        $order = Order::query()->firstOrFail();
        $this->assertSame(215000, $order->total_amount);
        $this->assertSame('ai-action-'.$card['id'], $order->idempotency_key);
        $this->assertSame(2, $v->stock->fresh()->reserved);

        // Bấm lại không tạo đơn thứ hai.
        $this->as($u)->postJson("/api/v1/advisor/actions/{$card['id']}/confirm")->assertOk()->assertJsonPath('data.status', 'executed');
        $this->assertSame(1, Order::query()->count());
    }

    public function test_vietqr_order_shows_sepay_qr_in_chat(): void
    {
        $u = $this->customerWithAddress();
        $v = $this->stockedVariant(5, 100000);
        $card = $this->propose($u, ['items' => [['variant_id' => $v->id, 'quantity' => 1]], 'payment_method' => 'vietqr']);

        $res = $this->as($u)->postJson("/api/v1/advisor/actions/{$card['id']}/confirm")->assertOk();
        $res->assertJsonPath('data.order.status', 'pending_payment')->assertJsonPath('data.order.qr.amount', 115000);
        $code = $res->json('data.order.code');
        $this->assertStringContainsString('des='.$code, $res->json('data.order.qr.image_url'));
        $this->assertSame($code, $res->json('data.order.qr.content'));
    }

    public function test_high_value_order_waits_for_admin_then_admin_approves(): void
    {
        $u = $this->customerWithAddress();
        $v = $this->stockedVariant(50, 400000);
        $card = $this->propose($u, ['items' => [['variant_id' => $v->id, 'quantity' => 8]], 'payment_method' => 'vietqr']);
        $this->assertSame(['Giá trị đơn lớn'], $card['review_reasons']);

        $this->as($u)->postJson("/api/v1/advisor/actions/{$card['id']}/confirm")->assertOk()->assertJsonPath('data.status', 'awaiting_admin_approval');
        $this->assertSame(0, Order::query()->count());

        $admin = User::factory()->create(['role' => 'admin']);
        $this->as($admin)->getJson('/api/v1/admin/ai/actions?status=awaiting_admin_approval')->assertOk()
            ->assertJsonPath('data.0.id', $card['id'])->assertJsonPath('data.0.customer.email', $u->email);
        $this->as($admin)->getJson('/api/v1/admin/ai/overview')->assertOk()->assertJsonPath('data.actions.awaiting_admin', 1);

        $this->as($admin)->postJson("/api/v1/admin/ai/actions/{$card['id']}/approve", ['note' => 'Đã gọi khách xác nhận'])
            ->assertOk()->assertJsonPath('data.status', 'executed');
        $order = Order::query()->firstOrFail();
        $this->assertSame($u->id, $order->user_id);
        $this->assertSame(3_215_000 - 15000, $order->total_amount); // đơn ≥ 500k miễn phí ship
        $this->assertDatabaseHas('audit_logs', ['action' => 'ai.action.approve']);

        $this->as($u)->getJson("/api/v1/advisor/actions/{$card['id']}")->assertOk()->assertJsonPath('data.order.code', $order->order_code);
    }

    public function test_admin_can_reject_with_reason_and_customer_sees_it(): void
    {
        $u = $this->customerWithAddress();
        $v = $this->stockedVariant(50, 100000);
        $card = $this->propose($u, ['items' => [['variant_id' => $v->id, 'quantity' => 2]], 'payment_method' => 'cod', 'note' => 'Xuất hóa đơn VAT công ty ABC']);
        $this->as($u)->postJson("/api/v1/advisor/actions/{$card['id']}/confirm")->assertJsonPath('data.status', 'awaiting_admin_approval');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->as($admin)->postJson("/api/v1/admin/ai/actions/{$card['id']}/reject", ['note' => ''])->assertStatus(422);
        $this->as($admin)->postJson("/api/v1/admin/ai/actions/{$card['id']}/reject", ['note' => 'Cửa hàng chưa xuất được VAT'])->assertOk();

        $this->as($u)->getJson("/api/v1/advisor/actions/{$card['id']}")->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.message', 'Cửa hàng chưa xuất được VAT');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_other_customer_cannot_see_or_confirm_proposal(): void
    {
        $u = $this->customerWithAddress();
        $v = $this->stockedVariant(5);
        $card = $this->propose($u, ['items' => [['variant_id' => $v->id, 'quantity' => 1]], 'payment_method' => 'cod']);
        $other = $this->customerWithAddress();

        $this->as($other)->getJson("/api/v1/advisor/actions/{$card['id']}")->assertNotFound();
        $this->as($other)->postJson("/api/v1/advisor/actions/{$card['id']}/confirm")->assertNotFound();
        $this->as($other)->postJson("/api/v1/admin/ai/actions/{$card['id']}/approve")->assertForbidden();
    }

    public function test_expired_or_dismissed_proposal_cannot_be_confirmed(): void
    {
        $u = $this->customerWithAddress();
        $v = $this->stockedVariant(5);
        $card = $this->propose($u, ['items' => [['variant_id' => $v->id, 'quantity' => 1]], 'payment_method' => 'cod']);
        $this->travel(31)->minutes();
        $this->as($u)->postJson("/api/v1/advisor/actions/{$card['id']}/confirm")->assertJsonPath('data.status', 'expired');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_price_change_after_proposal_fails_safely(): void
    {
        $u = $this->customerWithAddress();
        $v = $this->stockedVariant(5, 100000);
        $card = $this->propose($u, ['items' => [['variant_id' => $v->id, 'quantity' => 1]], 'payment_method' => 'cod']);
        $v->update(['price' => 120000]);

        $this->as($u)->postJson("/api/v1/advisor/actions/{$card['id']}/confirm")->assertJsonPath('data.status', 'failed');
        $this->assertSame(0, Order::query()->count());
    }

    public function test_order_from_cart_clears_ordered_lines(): void
    {
        $u = $this->customerWithAddress();
        $v = $this->stockedVariant(5);
        $this->fillCart($u, [$v->id => 2]);
        $card = $this->propose($u, ['from_cart' => true, 'payment_method' => 'cod']);
        $this->assertSame(2, $card['preview']['lines'][0]['quantity']);

        $this->as($u)->postJson("/api/v1/advisor/actions/{$card['id']}/confirm")->assertJsonPath('data.status', 'executed');
        $this->assertDatabaseMissing('cart_items', ['user_id' => $u->id, 'variant_id' => $v->id]);
    }

    public function test_customer_without_address_gets_link_card(): void
    {
        $u = User::factory()->create();
        $v = $this->stockedVariant(5);
        $card = $this->propose($u, ['items' => [['variant_id' => $v->id, 'quantity' => 1]], 'payment_method' => 'cod']);
        $this->assertSame('link', $card['type']);
        $this->assertSame('/tai-khoan/dia-chi', $card['url']);
        $this->assertSame(0, AiActionRequest::query()->count());
    }

    public function test_cancel_proposal_creates_cancellation_request_after_confirm(): void
    {
        $order = $this->placedOrder();
        $u = $order->user;
        $this->fakeLlm(self::toolCall('propose_cancel_order', ['order_code' => $order->order_code, 'reason_code' => 'dat_nham']), self::answer('Bạn bấm Gửi yêu cầu hủy trên thẻ nhé.'));
        $card = $this->as($u)->postJson('/api/v1/advisor/messages', ['message' => 'hủy đơn giúp mình, đặt nhầm'])->json('data.cards.0');
        $this->assertSame('cancel_order', $card['kind']);
        $this->assertDatabaseCount('order_cancellation_requests', 0);

        $this->as($u)->postJson("/api/v1/advisor/actions/{$card['id']}/confirm")->assertJsonPath('data.status', 'executed');
        $this->assertDatabaseHas('order_cancellation_requests', ['order_id' => $order->id, 'reason_code' => 'dat_nham', 'status' => 'pending']);
    }

    public function test_admin_kb_sync_and_tool_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->as($admin)->postJson('/api/v1/admin/ai/kb/sync')->assertOk()->assertJsonPath('data.embedding_model', null);
        $this->as($admin)->getJson('/api/v1/admin/ai/overview')->assertOk()->assertJsonPath('data.llm.configured', true);
        $this->as($admin)->getJson('/api/v1/admin/ai/tool-logs')->assertOk();
        $this->as($this->customerWithAddress())->postJson('/api/v1/admin/ai/kb/sync')->assertForbidden();
    }
}
