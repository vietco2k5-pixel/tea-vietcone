<?php

namespace Tests\Feature\Catalog;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\MediaImage;
use App\Domain\Catalog\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** Kho ảnh tải lên, dùng lại cho nhiều sản phẩm. */
#[Group('FR-13')]
class ImageLibraryTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/admin/product-image-library';

    protected function setUp(): void
    {
        parent::setUp();
        config(['filesystems.product_images' => 'database']);
    }

    /** @return array{ref: string, url: string} */
    private function upload(UploadedFile $file): array
    {
        return $this->postJson(self::URL, ['image' => $file])->assertCreated()->json('data');
    }

    public function test_uploaded_image_is_stored_served_and_reused(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $file = UploadedFile::fake()->image('Chè nõn.png', 700, 500);
        $a = $this->upload($file);
        $this->assertSame($a['ref'], $this->upload($file)['ref']);

        $res = $this->get($a['url'])->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame(file_get_contents($file->getRealPath()), $res->getContent());
        $this->assertStringContainsString('immutable', $res->headers->get('Cache-Control'));
        $this->assertSame([], $res->headers->getCookies());

        $b = $this->upload(UploadedFile::fake()->image('b.jpg', 300, 300));
        $id = $this->postJson('/api/v1/admin/products', [
            'category_id' => Category::factory()->create()->id, 'name' => 'Chè mới', 'tea_type' => 'moc_cau', 'taste' => 'dam', 'status' => 'draft',
            'images' => [$b['ref'], $a['ref']],
        ])->assertCreated()->json('data.id');
        $images = $this->getJson("/api/v1/admin/products/{$id}")->json('data.images');
        $this->assertSame([[$b['url'], true], [$a['url'], false]], array_map(fn ($i) => [$i['url'], $i['is_primary']], $images));
    }

    public function test_unknown_image_creates_no_product(): void
    {
        $this->actingAs(User::factory()->admin()->create())->postJson('/api/v1/admin/products', [
            'category_id' => Category::factory()->create()->id, 'name' => 'Chè', 'tea_type' => 'moc_cau', 'taste' => 'dam', 'status' => 'draft', 'images' => ['media:99'],
        ])->assertUnprocessable()->assertJsonValidationErrors('library');
        $this->assertSame(0, Product::count());
    }

    public function test_image_in_use_cannot_be_deleted_and_stays_when_product_is_removed(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $img = $this->upload(UploadedFile::fake()->image('a.jpg', 300, 300));
        $media = MediaImage::sole();
        $p = Product::factory()->create();
        $this->postJson("/api/v1/admin/products/{$p->id}/images", ['library' => $img['ref']])->assertCreated();
        $traced = Product::factory()->create(['traceability' => ['facility' => ['images' => [$img['ref']]]]]);

        $this->deleteJson(self::URL."/{$media->id}")->assertUnprocessable();
        $this->postJson('/api/v1/admin/products/remove', ['ids' => [$p->id]])->assertOk();
        $this->get($img['url'])->assertOk();
        $this->deleteJson(self::URL."/{$media->id}")->assertUnprocessable();

        $traced->delete();
        $this->deleteJson(self::URL."/{$media->id}")->assertNoContent();
        $this->get($img['url'])->assertNotFound();
    }

    public function test_only_admin_uploads_and_only_real_images(): void
    {
        $this->actingAs(User::factory()->create())->postJson(self::URL, ['image' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        // File thật trên đĩa, vì file giả đoán loại theo tên chứ không theo nội dung.
        foreach (['a.jpg' => '<script>alert(1)</script>', 'a.svg' => '<svg xmlns="http://www.w3.org/2000/svg"/>'] as $name => $content) {
            $path = tempnam(sys_get_temp_dir(), 'anh');
            file_put_contents($path, $content);
            $this->postJson(self::URL, ['image' => new UploadedFile($path, $name, 'image/jpeg', null, true)])->assertUnprocessable();
            unlink($path);
        }
    }
}
