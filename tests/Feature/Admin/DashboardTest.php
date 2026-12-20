<?php

namespace Tests\Feature\Admin;

use App\Domain\Catalog\ProductVariant;
use App\Domain\Contact\ContactMessage;
use App\Domain\Inventory\InventoryService;
use App\Domain\Order\CancellationRequest;
use App\Domain\Order\Order;
use App\Domain\Payment\PaymentService;
use App\Domain\Payment\Refund;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-17 (tổng quan quản trị, đợt 1: catalog, tồn kho, khách hàng). */
#[Group('FR-17')]
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_low_stock_variants(): void
    {
        $inv = app(InventoryService::class);
        $inv->receive(ProductVariant::factory()->create(), 3, null, null);
        $inv->receive(ProductVariant::factory()->create(), 50, null, null);
        $admin = User::factory()->admin()->create();
        User::factory()->count(2)->create();
        User::factory()->create(['created_at' => now()->subDays(30)]);
        ContactMessage::create(['name' => 'A', 'email' => 'a@example.com', 'message' => 'Xin tư vấn giúp mình.']);

        $this->actingAs($admin)->getJson('/api/v1/admin/dashboard')->assertOk()
            ->assertJsonPath('data.variants_low_stock', 1)
            ->assertJsonPath('data.products_active', 2)
            ->assertJsonPath('data.customers_total', 3)
            ->assertJsonPath('data.customers_new_7d', 2)
            ->assertJsonPath('data.contact_messages_new', 1);
    }

    public function test_admin_lists_contact_messages_and_marks_handled(): void
    {
        $admin = User::factory()->admin()->create();
        $m = ContactMessage::create(['name' => 'A', 'email' => 'a@example.com', 'message' => 'Xin tư vấn giúp mình.']);

        $this->actingAs($admin)->getJson('/api/v1/admin/contact-messages')->assertOk()->assertJsonPath('data.0.id', $m->id);
        $this->actingAs($admin)->postJson("/api/v1/admin/contact-messages/{$m->id}/handled")->assertOk()->assertJsonPath('data.status', 'handled');
    }

    public function test_dashboard_revenue_counts_only_completed_orders(): void
    {
        $admin = User::factory()->admin()->create();
        $done = Order::factory()->create(['status' => 'completed', 'payment_status' => 'paid', 'total_amount' => 300000, 'completed_at' => now()->subDays(2)]);
        $done->items()->create(['variant_id' => null, 'sku' => 'A1', 'product_name' => 'Chè móc câu', 'variant_label' => 'Gói 200g', 'unit_price' => 150000, 'quantity' => 2, 'line_total' => 300000]);
        Order::factory()->create(['status' => 'completed', 'payment_status' => 'paid', 'total_amount' => 999000, 'completed_at' => now()->subDays(40)]);
        Order::factory()->create(['status' => 'shipping', 'total_amount' => 500000]);
        Order::factory()->create(['status' => 'cancelled', 'total_amount' => 700000]);

        $res = $this->actingAs($admin)->getJson('/api/v1/admin/dashboard')->assertOk()
            ->assertJsonPath('data.revenue_30d', 300000)
            ->assertJsonPath('data.orders_by_status.completed', 2)
            ->assertJsonPath('data.top_products.0.product_name', 'Chè móc câu')
            ->assertJsonPath('data.top_products.0.quantity', 2);
        $this->assertCount(14, $res->json('data.revenue_14d'));
        $this->assertSame(300000, collect($res->json('data.revenue_14d'))->sum('revenue'));
    }

    public function test_dashboard_pending_actions_counts(): void
    {
        $admin = User::factory()->admin()->create();
        $o = Order::factory()->create(['status' => 'pending_confirmation']);
        CancellationRequest::query()->create(['order_id' => $o->id, 'user_id' => $o->user_id, 'reason' => 'x', 'status' => 'pending']);
        app(PaymentService::class)->reconcile($o, null, 'expired_unverified');
        Refund::query()->create(['order_id' => $o->id, 'amount' => 1000, 'status' => 'pending', 'reason' => 'x']);

        $this->actingAs($admin)->getJson('/api/v1/admin/dashboard')->assertOk()
            ->assertJsonPath('data.pending_actions', ['confirm' => 1, 'cancel_requests' => 1, 'reconciliations' => 1, 'refunds' => 1, 'returns' => 0]);
    }
}
