<?php

namespace Tests\Feature\Seed;

use App\Domain\Account\Address;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductImage;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\StockMovement;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\CustomerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PI 4.2: dữ liệu thử nghiệm */
class CatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_48_products_with_own_code_images_and_full_information(): void
    {
        $this->seed(CatalogSeeder::class);

        $products = Product::with(['variants', 'images'])->get();
        $this->assertCount(48, $products);
        $this->assertSame(48, StockMovement::where('type', 'receive')->count());
        $this->assertSame(104, ProductImage::count());
        $this->assertCount(0, ProductImage::all()->filter->isMissing());
        foreach ($products as $p) {
            $sku = $p->variants->sole()->sku;
            $this->assertNotEmpty($p->images, $sku);
            $this->assertSame(1, $p->images->where('is_primary', true)->count(), $sku);
            foreach ($p->images as $i) {
                $this->assertStringStartsWith("products/{$sku}-", $i->path);
            }
            foreach (['short_description', 'description', 'brewing_guide', 'storage_guide', 'purposes'] as $f) {
                $this->assertNotEmpty($p->$f, "{$sku} {$f}");
            }
            $this->assertDoesNotMatchRegularExpression('/Hảo Đạt|Tiến Yên|Đại Gia|Hải Trà|ung thư|phóng xạ/u', $p->name.$p->description);
        }
        $v = ProductVariant::where('sku', 'TC001')->with('stock')->sole();
        $this->assertSame(60000, $v->price);
        $this->assertSame(91, $v->stock->on_hand);
        $this->assertSame(1350000, ProductVariant::where('sku', 'TC046')->sole()->price);
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(CatalogSeeder::class);
        $counts = [Product::count(), ProductVariant::count(), StockMovement::count(), ProductImage::count()];
        $this->seed(CatalogSeeder::class);

        $this->assertSame($counts, [Product::count(), ProductVariant::count(), StockMovement::count(), ProductImage::count()]);
    }

    public function test_seeded_products_are_publicly_visible(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->getJson('/api/v1/products?per_page=48')->assertOk()->assertJsonCount(Product::count(), 'data');
        $this->getJson('/api/v1/products?q=moc cau')->assertOk()->assertJsonPath('data.0.tea_type', 'moc_cau');
    }

    public function test_customer_seeder_creates_80_verified_customers(): void
    {
        $this->seed(CustomerSeeder::class);
        $this->seed(CustomerSeeder::class);

        $customers = User::where('email', 'like', '%@example.invalid')->get();
        $this->assertCount(80, $customers);
        $this->assertTrue($customers->every(fn ($u) => $u->hasVerifiedEmail() && ! $u->isAdmin()));
        $this->assertSame(80, Address::where('is_default', true)->count());
    }

    public function test_grant_admin_command(): void
    {
        $user = User::factory()->create(['email' => 'quantri@example.test']);
        $this->artisan('shop:grant-admin', ['email' => 'quantri@example.test'])->assertSuccessful();
        $this->assertTrue($user->fresh()->isAdmin());
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.granted_admin', 'subject_id' => $user->id]);
        $this->artisan('shop:grant-admin', ['email' => 'khongco@example.test'])->assertFailed();
    }
}
