<?php

namespace Tests\Feature;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Inventory\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    private function product(array $attributes = []): Product
    {
        $p = Product::factory()->create($attributes + ['name' => 'Chè móc câu thử', 'slug' => 'che-moc-cau-thu', 'short_description' => 'Vị đậm, hậu ngọt.']);
        $v = ProductVariant::factory()->for($p)->create(['price' => 120000, 'sku' => 'SEO100']);
        app(InventoryService::class)->receive($v, 5, 'Nhập thử', null);
        ProductVariant::factory()->for($p)->create(['price' => 200000, 'sku' => 'SEO200', 'weight_g' => 500]);

        return $p;
    }

    /** @return list<array<string, mixed>> */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(fn ($j) => json_decode($j, true, flags: JSON_THROW_ON_ERROR), $m[1]);
    }

    public function test_product_page_has_own_meta_and_structured_data(): void
    {
        config(['seo.site_url' => 'https://che.test']);
        $this->product();
        $res = $this->get('/san-pham/che-moc-cau-thu')->assertOk()
            ->assertSee('<title>Chè móc câu thử | Chè Việt Tân Cương</title>', false)
            ->assertSee('<meta name="description" content="Vị đậm, hậu ngọt. Giá từ 120.000 đ, giao toàn quốc.">', false)
            ->assertSee('<link rel="canonical" href="https://che.test/san-pham/che-moc-cau-thu">', false)
            ->assertDontSee('noindex');

        [$product, $breadcrumb] = $this->jsonLd($res->getContent());
        $this->assertSame(['https://schema.org', 'Product'], [$product['@context'], $product['@type']]);
        $this->assertSame([['SEO100', 120000, 'https://schema.org/InStock'], ['SEO200', 200000, 'https://schema.org/OutOfStock']],
            array_map(fn ($o) => [$o['sku'], $o['price'], $o['availability']], $product['offers']));
        $this->assertCount(3, $breadcrumb['itemListElement']);
    }

    public function test_product_text_cannot_break_out_of_script_tag(): void
    {
        $this->product(['description' => '</script><script>alert(1)</script>']);
        $html = $this->get('/san-pham/che-moc-cau-thu')->assertDontSee('<script>alert(1)', false)->getContent();
        $this->assertSame('</script><script>alert(1)</script>', $this->jsonLd($html)[0]['description']);
    }

    public function test_missing_or_hidden_pages_return_404_with_spa_shell(): void
    {
        $this->product(['status' => 'inactive']);
        foreach (['/san-pham/che-moc-cau-thu', '/san-pham/khong-co', '/khong-co-trang-nay'] as $path) {
            $this->get($path)->assertNotFound()->assertSee('id="app"', false)->assertSee('noindex');
        }
    }

    public function test_private_and_search_pages_are_not_indexed(): void
    {
        foreach (['/quan-tri/don-hang', '/gio-hang', '/tai-khoan/don-hang/CV1', '/dang-nhap', '/san-pham?q=che'] as $path) {
            $this->get($path)->assertOk()->assertSee('noindex');
        }
    }

    public function test_category_has_own_canonical_and_other_filters_point_to_plain_list(): void
    {
        $slug = $this->product()->category->slug;
        $this->get("/san-pham?category={$slug}&sort=price_asc")->assertSee('rel="canonical" href="'.url("/san-pham?category={$slug}").'"', false);
        $this->get('/san-pham?sort=price_asc')->assertSee('rel="canonical" href="'.url('/san-pham').'"', false);
    }

    public function test_sitemap_and_robots(): void
    {
        config(['seo.site_url' => 'https://che.test/']);
        $this->product();
        $hidden = Product::factory()->create(['slug' => 'an-di', 'status' => 'inactive']);
        ProductVariant::factory()->for($hidden)->create();
        $xml = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
        $locs = array_map(fn ($u) => (string) $u->loc, iterator_to_array($xml->url, false));
        $this->assertContains('https://che.test/', $locs);
        $this->assertContains('https://che.test/san-pham/che-moc-cau-thu', $locs);
        $this->assertNotContains('https://che.test/san-pham/an-di', $locs);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://che.test/sitemap.xml');
    }

    /** Thêm trang mới trong Vue mà quên khai báo ở config/seo.php thì trang đó sẽ trả mã 404. */
    public function test_every_spa_route_is_known_to_server(): void
    {
        preg_match_all("/\\{ path: '([a-z-]+)(?:\\/:?[a-z]+)?'/", explode("path: '/',", File::get(resource_path('js/router/index.ts')))[1], $m);
        $known = array_map(fn ($p) => explode('/', trim($p, '/'))[0], [...array_keys(config('seo.pages')), ...config('seo.private')]);
        $accountChildren = ['ho-so', 'mat-khau', 'dia-chi', 'don-hang'];
        $this->assertGreaterThan(12, count(array_unique($m[1])));
        $this->assertSame([], array_values(array_diff(array_unique($m[1]), $known, $accountChildren)));
    }
}
