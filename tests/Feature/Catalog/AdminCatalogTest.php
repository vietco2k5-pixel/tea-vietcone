<?php

namespace Tests\Feature\Catalog;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Order\Order;
use App\Domain\Returns\ReturnRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-13; UC-15, UC-16 */
#[Group('FR-13')]
class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_customer_cannot_access_admin_catalog(): void
    {
        $this->getJson('/api/v1/admin/products')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/api/v1/admin/products')->assertForbidden();
    }

    public function test_admin_creates_category_with_generated_slug(): void
    {
        $this->actingAs($this->admin())->postJson('/api/v1/admin/categories', ['name' => 'Chè Nõn Tôm'])
            ->assertCreated()->assertJsonPath('data.slug', 'che-non-tom');
    }

    public function test_admin_creates_product_with_generated_slug_and_audit_log(): void
    {
        $admin = $this->admin();
        $cat = Category::factory()->create();

        $res = $this->actingAs($admin)->postJson('/api/v1/admin/products', [
            'category_id' => $cat->id,
            'name' => 'Móc câu đặc biệt',
            'tea_type' => 'moc_cau',
            'taste' => 'dam',
            'astringency' => 4,
            'purposes' => ['uong_hang_ngay'],
            'status' => 'active',
        ])->assertCreated()->assertJsonPath('data.slug', 'moc-cau-dac-biet');

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id, 'action' => 'product.created', 'subject_id' => $res->json('data.id'),
        ]);
    }

    public function test_slug_is_kept_when_name_changes(): void
    {
        $p = Product::factory()->create(['name' => 'Cũ', 'slug' => 'cu']);
        $this->actingAs($this->admin())->patchJson("/api/v1/admin/products/{$p->id}", ['name' => 'Tên mới'])
            ->assertOk()->assertJsonPath('data.slug', 'cu');
    }

    public function test_duplicate_slug_gets_suffix(): void
    {
        $cat = Category::factory()->create();
        Product::factory()->create(['slug' => 'moc-cau']);
        $this->actingAs($this->admin())->postJson('/api/v1/admin/products', [
            'category_id' => $cat->id, 'name' => 'Móc câu', 'tea_type' => 'moc_cau', 'taste' => 'dam', 'status' => 'draft',
        ])->assertCreated()->assertJsonPath('data.slug', 'moc-cau-2');
    }

    public function test_admin_adds_variant_and_duplicate_sku_is_rejected(): void
    {
        $p = Product::factory()->create();
        ProductVariant::factory()->create(['sku' => 'TC001']);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson("/api/v1/admin/products/{$p->id}/variants", [
            'sku' => 'TC001', 'weight_g' => 200, 'packaging' => 'goi', 'price' => 60000,
        ])->assertUnprocessable()->assertJsonValidationErrors('sku');

        $this->actingAs($admin)->postJson("/api/v1/admin/products/{$p->id}/variants", [
            'sku' => 'TC050', 'weight_g' => 200, 'packaging' => 'goi', 'price' => 60000,
        ])->assertCreated()->assertJsonPath('data.sku', 'TC050');
    }

    public function test_variant_price_must_be_positive_integer(): void
    {
        $p = Product::factory()->create();
        $this->actingAs($this->admin())->postJson("/api/v1/admin/products/{$p->id}/variants", [
            'sku' => 'TC051', 'weight_g' => 200, 'packaging' => 'goi', 'price' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors('price');
    }

    public function test_remove_deletes_unsold_products_and_deactivates_sold_ones(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/a.jpg', 'x');
        $unsold = Product::factory()->create(['status' => 'active']);
        ProductVariant::factory()->for($unsold)->create();
        $unsold->images()->create(['disk' => 'public', 'path' => 'products/a.jpg', 'is_primary' => true, 'sort_order' => 1]);
        $sold = Product::factory()->create(['status' => 'active']);
        $variant = ProductVariant::factory()->for($sold)->create();
        $order = Order::factory()->create();
        $order->items()->create([
            'variant_id' => $variant->id, 'product_name' => $sold->name, 'variant_label' => 'Gói 100g', 'sku' => $variant->sku,
            'unit_price' => 100000, 'quantity' => 1, 'line_total' => 100000,
        ]);

        $this->actingAs(User::factory()->create())->postJson('/api/v1/admin/products/remove', ['ids' => [$unsold->id]])->assertForbidden();
        $this->actingAs($this->admin())->postJson('/api/v1/admin/products/remove', ['ids' => [$unsold->id, $sold->id]])
            ->assertOk()->assertJsonPath('data', ['deleted' => 1, 'deactivated' => 1]);

        $this->assertModelMissing($unsold);
        Storage::disk('public')->assertMissing('products/a.jpg');
        $this->assertSame('inactive', $sold->fresh()->status->value);
        $this->assertSame($variant->id, $order->items()->first()->variant_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.deleted']);
    }

    public function test_permanent_remove_deletes_sold_products_but_keeps_old_orders_and_protects_live_ones(): void
    {
        $sell = function (array $order): array {
            $variant = ProductVariant::factory()->for(Product::factory()->create(['status' => 'active']))->create();
            $o = Order::factory()->create();
            $o->forceFill($order)->save();
            $o->items()->create(['variant_id' => $variant->id, 'product_name' => 'Chè cũ', 'variant_label' => 'Gói 100g', 'sku' => $variant->sku,
                'unit_price' => 100000, 'quantity' => 2, 'line_total' => 200000]);

            return [$variant->product, $o];
        };
        $old = ['status' => 'completed', 'completed_at' => now()->subDays(10), 'delivery_completed_at' => now()->subDays(10)];
        $gone = [
            $sell($old),
            $sell(['status' => 'cancelled']),
            $sell(['status' => 'shipping', 'user_id' => User::factory()->create(['email' => 'kh01@example.invalid'])->id]),
        ];
        $returning = $sell($old);
        ReturnRequest::query()->create(['order_id' => $returning[1]->id, 'user_id' => $returning[1]->user_id, 'reason' => 'san_pham_loi', 'items' => [], 'status' => 'pending']);
        $kept = [
            $sell(['status' => 'shipping', 'idempotency_key' => 'seed-gia-mao']),
            $sell(['status' => 'completed', 'completed_at' => now()->subDay(), 'delivery_completed_at' => now()->subDay()]),
            $returning,
        ];
        $ids = array_map(fn ($p) => $p[0]->id, [...$gone, ...$kept]);

        $this->actingAs($this->admin())->postJson('/api/v1/admin/products/remove', ['ids' => $ids, 'permanent' => true])
            ->assertOk()->assertJsonPath('data', ['deleted' => 3, 'deactivated' => 3]);

        foreach ($gone as [$product, $order]) {
            $this->assertModelMissing($product);
            $item = $order->items()->sole();
            $this->assertNull($item->variant_id);
            $this->assertSame(['Chè cũ', 200000], [$item->product_name, $item->line_total]);
            $this->getJson("/api/v1/admin/orders/{$order->order_code}")->assertOk();
        }
        foreach ($kept as [$product, $order]) {
            $this->assertSame('inactive', $product->fresh()->status->value);
            $this->assertNotNull($order->items()->sole()->variant_id);
        }
        $this->getJson('/api/v1/admin/reports')->assertSuccessful();
    }

    public function test_admin_picks_product_image_from_repo_library(): void
    {
        $p = Product::factory()->create();
        $admin = $this->admin();
        $name = 'kiem-thu-'.uniqid().'.jpg';
        $file = public_path('images/products/'.$name);
        copy(public_path('images/chia-se.jpg'), $file);
        $this->beforeApplicationDestroyed(fn () => @unlink($file));
        // Ảnh cũ đã gỡ khỏi repo: không hiện ở đâu và nhường chỗ ảnh chính cho ảnh mới.
        $old = $p->images()->create(['disk' => 'static', 'path' => 'products/da-go.jpg', 'is_primary' => true, 'sort_order' => 1]);
        $this->actingAs($admin)->getJson("/api/v1/admin/products/{$p->id}")->assertOk()->assertJsonPath('data.image', null)->assertJsonPath('data.images', []);

        $first = collect($this->getJson('/api/v1/admin/product-image-library')->assertOk()->json('data'))->firstWhere('ref', 'products/'.$name);
        $this->assertMatchesRegularExpression('/\?v=[0-9a-f]{8}$/', $first['url']);

        $url = "/api/v1/admin/products/{$p->id}/images";
        $this->postJson($url, ['library' => $first['ref']])->assertCreated()->assertJsonPath('data.url', $first['url'])->assertJsonPath('data.is_primary', true);
        $this->assertModelMissing($old);
        $this->postJson($url, ['library' => $first['ref']])->assertUnprocessable();
        $this->postJson($url, ['library' => 'products/../../index.php'])->assertUnprocessable();
        $this->postJson($url, [])->assertUnprocessable();
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $cat = Category::factory()->create();
        Product::factory()->for($cat)->create();
        $this->actingAs($this->admin())->deleteJson("/api/v1/admin/categories/{$cat->id}")->assertUnprocessable();

        $empty = Category::factory()->create();
        $this->actingAs($this->admin())->deleteJson("/api/v1/admin/categories/{$empty->id}")->assertNoContent();
    }

    public function test_admin_uploads_image_and_first_becomes_primary(): void
    {
        Storage::fake('public');
        config(['filesystems.product_images' => 'public']);
        $p = Product::factory()->create();

        $this->actingAs($this->admin())->post("/api/v1/admin/products/{$p->id}/images", [
            'image' => UploadedFile::fake()->image('che.jpg', 800, 800),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.is_primary', true);

        $this->assertCount(1, Storage::disk('public')->allFiles('products'));
    }

    public function test_upload_rejects_non_image(): void
    {
        Storage::fake('public');
        $p = Product::factory()->create();
        $this->actingAs($this->admin())->post("/api/v1/admin/products/{$p->id}/images", [
            'image' => UploadedFile::fake()->create('virus.php', 10, 'application/x-php'),
        ], ['Accept' => 'application/json'])->assertUnprocessable();
    }

    public function test_admin_list_includes_inactive_products(): void
    {
        Product::factory()->create(['status' => 'inactive']);
        Product::factory()->create(['status' => 'draft']);
        $this->actingAs($this->admin())->getJson('/api/v1/admin/products')->assertOk()->assertJsonCount(2, 'data');
    }
}
