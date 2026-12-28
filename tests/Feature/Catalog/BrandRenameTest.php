<?php

namespace Tests\Feature\Catalog;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Migration đổi tên cửa hàng trong nội dung đã lưu. */
class BrandRenameTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_content_is_renamed_but_places_and_traceability_stay(): void
    {
        $cat = Category::factory()->create(['description' => 'Chè xanh Tân Cương sao suốt.']);
        $trace = ['material' => ['address' => 'Đồi chè Tân Cương']];
        $p = Product::factory()->for($cat)->create([
            'name' => 'Chè đinh Tân Cương', 'slug' => 'che-dinh-tan-cuong', 'origin' => 'Tân Cương, Thái Nguyên', 'traceability' => $trace,
            'description' => 'Của Chè Việt Tân Cương, từ vùng chè Tân Cương, Thái Nguyên. Hái ở xã Tân Cương. Chè Việt Nam.',
        ]);

        (require database_path('migrations/2026_12_28_110000_rename_brand_to_che_thai_nguyen.php'))->up();

        $p->refresh();
        $this->assertSame(['Chè đinh Thái Nguyên', 'che-dinh-tan-cuong', 'Thái Nguyên, Việt Nam'], [$p->name, $p->slug, $p->origin]);
        $this->assertSame('Của Chè Thái Nguyên, từ vùng chè Thái Nguyên. Hái ở xã Tân Cương. Chè Việt Nam.', $p->description);
        $this->assertSame('che dinh thai nguyen', $p->name_search);
        $this->assertSame($trace, $p->traceability);
        $this->assertSame('Chè xanh Thái Nguyên sao suốt.', $cat->fresh()->description);
    }
}
