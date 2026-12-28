<?php

namespace App\Support\Seo;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductQuery;
use App\Domain\Catalog\ProductVariant;
use App\Domain\Catalog\Traceability;
use App\Domain\TeaGuide\TeaKnowledge;
use App\Support\StaticImage;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Thẻ mô tả, dữ liệu có cấu trúc và nội dung không cần JavaScript cho trang mà máy chủ trả về.
 * Phần nhìn thấy vẫn do Vue dựng; ở đây là thứ Google, Facebook, Zalo đọc trong HTML gốc.
 */
class PageSeo
{
    public function __construct(private ProductQuery $products) {}

    public static function siteUrl(string $path = '/'): string
    {
        $base = rtrim(config('seo.site_url') ?: request()->getSchemeAndHttpHost(), '/');

        return $base.($path === '/' ? '/' : '/'.ltrim($path, '/'));
    }

    /** JSON an toàn để đặt trong thẻ script. Không viết khóa "@context" trong Blade vì đó là tên một chỉ thị của Blade. */
    public static function encodeJsonLd(array $data): string
    {
        return json_encode(['@context' => 'https://schema.org'] + $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * @return array{status: int, title: string, heading: string, description: string, canonical: ?string, index: bool, type: string,
     *     image: string, json_ld: list<array<string, mixed>>, paragraphs: list<string>, links: list<array{url: string, text: string}>}
     */
    public function forRequest(Request $request): array
    {
        $path = '/'.trim($request->path(), '/');
        try {
            return $this->resolve($path, $request);
        } catch (\Throwable $e) {
            // CSDL lỗi thì trang vẫn phải mở được, chỉ thiếu phần mô tả riêng.
            Log::warning('seo.page_failed', ['path' => $path, 'reason' => $e->getMessage()]);

            return $this->page(['title' => config('seo.site_name'), 'description' => config('seo.pages./.description')], null);
        }
    }

    /** @return array<string, mixed> */
    private function resolve(string $path, Request $request): array
    {
        if (preg_match('#^/san-pham/([^/]+)$#', $path, $m)) {
            $product = $this->products->base()->where('products.slug', rawurldecode($m[1]))->with('images')->first();

            return $product ? $this->product($product) : $this->notFound();
        }
        if ($page = config('seo.pages')[$path] ?? null) {
            return match ($path) {
                '/' => $this->home($page),
                '/san-pham' => $this->listing($page, $request),
                '/qua-bieu' => $this->page($page, $path, ['links' => $this->productLinks($this->products->search(['purpose' => 'qua_bieu', 'per_page' => ProductQuery::MAX_PER_PAGE])->getCollection())]),
                '/cach-pha-che' => $this->page($page, $path, ['paragraphs' => TeaKnowledge::query()->where('is_active', true)->orderBy('id')->get()->map(fn ($k) => $k->title.': '.$k->content)->all()]),
                default => $this->page($page, $path),
            };
        }
        foreach (config('seo.private') as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return $this->page(['title' => config('seo.site_name'), 'description' => ''], null, ['index' => false]);
            }
        }

        return $this->notFound();
    }

    /** @return array<string, mixed> */
    private function home(array $page): array
    {
        $name = config('seo.site_name');
        $links = Category::query()->where('is_active', true)->orderBy('sort_order')->get()
            ->map(fn (Category $c) => ['url' => self::siteUrl('san-pham').'?category='.$c->slug, 'text' => $c->name])->all();

        return $this->page($page, '/', [
            'links' => [...$links, ...$this->productLinks($this->products->base()->where('products.is_featured', true)->limit(12)->get())],
            'json_ld' => [
                ['@type' => 'WebSite', 'name' => $name, 'url' => self::siteUrl(), 'inLanguage' => 'vi'],
                [
                    '@type' => 'Store', 'name' => $name, 'url' => self::siteUrl(), 'telephone' => config('seo.phone'), 'image' => $this->shareImage(),
                    'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Tân Cương', 'addressRegion' => 'Thái Nguyên', 'addressCountry' => 'VN'],
                    'openingHours' => 'Mo-Su 07:30-21:00',
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function listing(array $page, Request $request): array
    {
        $slug = $request->query('category');
        $category = is_string($slug) ? Category::query()->where('is_active', true)->where('slug', $slug)->first() : null;
        $links = $this->productLinks($this->products->search(array_filter(['category' => $category?->slug, 'per_page' => ProductQuery::MAX_PER_PAGE]))->getCollection());
        // Kết quả tìm kiếm có vô số địa chỉ nên không đưa vào chỉ mục; bộ lọc khác quy về trang danh sách gốc.
        $extra = ['links' => $links, 'index' => ! $request->filled('q')];
        if (! $category) {
            return $this->page($page, '/san-pham', $extra);
        }
        $url = self::siteUrl('san-pham').'?category='.$category->slug;

        return $this->page([
            'title' => $category->name, 'description' => $this->shorten($category->description ?: "{$category->name} Tân Cương, Thái Nguyên. ".$page['description']),
        ], $url, $extra + ['json_ld' => [$this->breadcrumb([['Trang chủ', self::siteUrl()], ['Sản phẩm', self::siteUrl('san-pham')], [$category->name, $url]])]]);
    }

    /** @return array<string, mixed> */
    private function product(Product $p): array
    {
        $url = self::siteUrl('san-pham/'.$p->slug);
        $variants = $p->activeVariants;
        $images = $p->images->map(fn ($i) => $i->url())->values()->all();
        $price = number_format((int) $variants->min('price'), 0, ',', '.').' đ';
        $description = $p->short_description ?: $p->description ?: "{$p->name}, chè {$p->origin}.";

        return $this->page([
            'title' => $p->name, 'description' => $this->shorten(rtrim($description, '. ').". Giá từ {$price}, giao toàn quốc."),
        ], $url, [
            'type' => 'product',
            'image' => $images[0] ?? $this->shareImage(),
            'paragraphs' => array_values(array_filter([
                $p->description, $p->origin ? 'Xuất xứ: '.$p->origin : null,
                ...$variants->map(fn (ProductVariant $v) => $v->label().': '.number_format($v->price, 0, ',', '.').' đ')->all(),
                $p->brewing_guide ? 'Cách pha: '.$p->brewing_guide : null, $p->storage_guide ? 'Bảo quản: '.$p->storage_guide : null,
                ...array_map(fn ($title, $lines) => $title.'. '.implode('. ', $lines), array_keys($trace = Traceability::text($p->traceability)), $trace),
            ])),
            'links' => [['url' => self::siteUrl('san-pham').'?category='.$p->category->slug, 'text' => $p->category->name]],
            'json_ld' => [
                [
                    '@type' => 'Product', 'name' => $p->name, 'description' => $p->description ?: $description, 'image' => $images ?: [$this->shareImage()], 'url' => $url,
                    'category' => $p->category->name, 'brand' => ['@type' => 'Brand', 'name' => config('seo.site_name')],
                    'offers' => $variants->map(fn (ProductVariant $v) => [
                        '@type' => 'Offer', 'name' => $v->label(), 'sku' => $v->sku, 'url' => $url, 'price' => $v->price, 'priceCurrency' => 'VND',
                        'itemCondition' => 'https://schema.org/NewCondition',
                        'availability' => 'https://schema.org/'.($v->available() > 0 ? 'InStock' : 'OutOfStock'),
                    ])->values()->all(),
                ],
                $this->breadcrumb([['Trang chủ', self::siteUrl()], [$p->category->name, self::siteUrl('san-pham').'?category='.$p->category->slug], [$p->name, $url]]),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function notFound(): array
    {
        return $this->page(['title' => 'Không tìm thấy trang', 'description' => ''], null, ['status' => 404, 'index' => false]);
    }

    /** @return array<string, mixed> */
    private function page(array $page, ?string $path, array $extra = []): array
    {
        $title = $page['title'];
        $site = config('seo.site_name');

        return $extra + [
            'status' => 200,
            'title' => str_contains($title, 'Chè Việt') ? $title : "{$title} | {$site}",
            'heading' => $page['heading'] ?? $title,
            'description' => $page['description'],
            'canonical' => $path === null ? null : (str_starts_with($path, 'http') ? $path : self::siteUrl($path)),
            'index' => true,
            'type' => 'website',
            'image' => $this->shareImage(),
            'json_ld' => [],
            'paragraphs' => [],
            'links' => [],
        ];
    }

    private function shareImage(): string
    {
        return StaticImage::url(config('seo.share_image'));
    }

    private function shorten(string $text): string
    {
        return Str::limit(Str::squish($text), 157, '…', preserveWords: true);
    }

    /** @return list<array{url: string, text: string}> */
    private function productLinks(Collection $products): array
    {
        return $products->map(fn (Product $p) => ['url' => self::siteUrl('san-pham/'.$p->slug), 'text' => $p->name])->values()->all();
    }

    /** @param list<array{0: string, 1: string}> $items */
    private function breadcrumb(array $items): array
    {
        return ['@type' => 'BreadcrumbList', 'itemListElement' => array_map(
            fn (array $i, int $n) => ['@type' => 'ListItem', 'position' => $n + 1, 'name' => $i[0], 'item' => $i[1]], $items, array_keys($items),
        )];
    }
}
