<?php

namespace Tests\Feature\Inventory;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\InventoryService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-14; UC-19 */
#[Group('FR-14')]
class AdminInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_receives_adjusts_and_sees_movements(): void
    {
        $admin = User::factory()->admin()->create();
        $v = ProductVariant::factory()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/inventory/{$v->id}/receive", ['quantity' => 12, 'note' => 'Nhập lô tháng 12'])
            ->assertOk()->assertJsonPath('data.on_hand', 12);
        $this->actingAs($admin)->postJson("/api/v1/admin/inventory/{$v->id}/adjust", ['on_hand' => 10, 'reason' => 'Kiểm kê'])
            ->assertOk()->assertJsonPath('data.on_hand', 10);
        $this->actingAs($admin)->postJson("/api/v1/admin/inventory/{$v->id}/issue", ['quantity' => 1, 'note' => 'Hư hỏng'])
            ->assertOk()->assertJsonPath('data.available', 9);

        $this->actingAs($admin)->getJson("/api/v1/admin/inventory/{$v->id}/movements")->assertOk()
            ->assertJsonCount(3, 'data')->assertJsonPath('data.0.type', 'issue');
        $this->assertDatabaseHas('audit_logs', ['action' => 'inventory.adjust', 'actor_id' => $admin->id]);
    }

    public function test_adjust_requires_reason(): void
    {
        $v = ProductVariant::factory()->create();
        $this->actingAs(User::factory()->admin()->create())
            ->postJson("/api/v1/admin/inventory/{$v->id}/adjust", ['on_hand' => 3])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
    }

    public function test_low_stock_filter(): void
    {
        $inv = app(InventoryService::class);
        $low = ProductVariant::factory()->create(['sku' => 'LOW1']);
        $ok = ProductVariant::factory()->create(['sku' => 'OK1']);
        $inv->receive($low, 3, null, null);
        $inv->receive($ok, 50, null, null);

        $res = $this->actingAs(User::factory()->admin()->create())->getJson('/api/v1/admin/inventory?low_stock=1')->assertOk();
        $this->assertSame(['LOW1'], collect($res->json('data'))->pluck('sku')->all());
    }

    public function test_public_detail_shows_available_per_variant(): void
    {
        $p = Product::factory()->create(['slug' => 'che-a']);
        $v = ProductVariant::factory()->for($p)->create();
        $inv = app(InventoryService::class);
        $inv->receive($v, 5, null, null);
        $inv->reserve([$v->id => 3], User::factory()->create());

        $this->getJson('/api/v1/products/che-a')->assertJsonPath('data.variants.0.available', 2);
    }

    public function test_customer_cannot_adjust_inventory(): void
    {
        $v = ProductVariant::factory()->create();
        $this->actingAs(User::factory()->create())->postJson("/api/v1/admin/inventory/{$v->id}/receive", ['quantity' => 5])->assertForbidden();
    }
}
