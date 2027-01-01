<?php

namespace Tests\Feature\Catalog;

use App\Domain\Ai\Kb\KbCatalog;
use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Truy xuất nguồn gốc ở trang sản phẩm. */
#[Group('FR-04')]
class TraceabilityTest extends TestCase
{
    use RefreshDatabase;

    private function visibleProduct(array $attrs = []): Product
    {
        $p = Product::factory()->create(['status' => 'active'] + $attrs);
        ProductVariant::factory()->for($p)->create();

        return $p;
    }

    public function test_admin_saves_traceability_and_shop_shows_only_filled_parts(): void
    {
        $p = $this->visibleProduct();
        $image = $this->actingAs(User::factory()->admin()->create())
            ->postJson('/api/v1/admin/product-image-library', ['image' => UploadedFile::fake()->image('doi-che.jpg')])->assertCreated()->json('data');

        $this->patchJson("/api/v1/admin/products/{$p->id}", ['traceability' => [
            'certificates' => ['VietGAP', ' '],
            'material' => ['region' => ' Đồi Hồng Thái ', 'water' => '', 'address' => 'Xã Tân Cương', 'steps' => ['Bón phân hữu cơ', ''], 'images' => [$image['ref'], 'media:999', '../.env'], 'la' => 'x'],
            'facility' => ['name' => null, 'steps' => []],
            'processing' => ['steps' => ['Diệt men', 'Vò', 'Sao khô'], 'note' => 'Làm trong ngày.'],
        ]])->assertOk();

        $this->assertSame([
            'certificates' => ['VietGAP'],
            'material' => ['region' => 'Đồi Hồng Thái', 'address' => 'Xã Tân Cương', 'steps' => ['Bón phân hữu cơ'], 'images' => [$image['ref']]],
            'processing' => ['note' => 'Làm trong ngày.', 'steps' => ['Diệt men', 'Vò', 'Sao khô']],
        ], $p->fresh()->traceability);

        $this->getJson("/api/v1/admin/products/{$p->id}")->assertOk()->assertJsonPath('data.traceability_images', [$image['ref'] => $image['url']]);
        $t = $this->getJson("/api/v1/products/{$p->slug}")->assertOk()->json('data.traceability');
        $this->assertSame(['Nguồn nguyên liệu', 'Kỹ thuật chế biến'], array_column($t['sections'], 'title'));
        $this->assertSame(['Vùng trồng', 'Địa chỉ vùng trồng'], array_column($t['sections'][0]['rows'], 'label'));
        $this->assertSame([$image['url']], $t['sections'][0]['images']);

        $doc = collect(app(KbCatalog::class)->documents())->firstWhere('source_id', $p->id);
        $this->assertStringContainsString("## Kỹ thuật chế biến\nQuy trình sản xuất: 1. Diệt men; 2. Vò; 3. Sao khô", $doc['content']);
        $this->get("/san-pham/{$p->slug}")->assertOk()->assertSee('Đồi Hồng Thái');
    }

    public function test_empty_traceability_is_null_and_updates_without_it_keep_it(): void
    {
        $p = $this->visibleProduct(['traceability' => ['material' => ['region' => 'Đồi A']]]);
        $this->actingAs(User::factory()->admin()->create());

        $this->patchJson("/api/v1/admin/products/{$p->id}", ['name' => 'Tên mới'])->assertOk();
        $this->assertSame('Đồi A', $p->fresh()->traceability['material']['region']);

        $this->patchJson("/api/v1/admin/products/{$p->id}", ['traceability' => ['certificates' => [], 'material' => ['region' => '']]])->assertOk();
        $this->assertNull($p->fresh()->traceability);
        $this->getJson("/api/v1/products/{$p->slug}")->assertOk()->assertJsonPath('data.traceability', null);
    }

    public function test_too_long_values_are_reported_with_field_name(): void
    {
        $cat = Category::factory()->create();
        $r = $this->actingAs(User::factory()->admin()->create())->postJson('/api/v1/admin/products', [
            'category_id' => $cat->id, 'name' => 'Chè', 'tea_type' => 'moc_cau', 'taste' => 'dam', 'status' => 'draft',
            'traceability' => ['facility' => ['name' => str_repeat('a', 301)]],
        ])->assertUnprocessable()->assertJsonValidationErrors('traceability.facility.name');
        $this->assertStringContainsStringIgnoringCase('tên cơ sở chế biến', $r->json('errors')['traceability.facility.name'][0]);
    }
}
