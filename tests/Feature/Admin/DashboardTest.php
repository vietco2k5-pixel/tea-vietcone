<?php

namespace Tests\Feature\Admin;

use App\Domain\Catalog\ProductVariant;
use App\Domain\Contact\ContactMessage;
use App\Domain\Inventory\InventoryService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** FR-17 (tổng quan quản trị, đợt 1: catalog, tồn kho, khách hàng). */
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
}
