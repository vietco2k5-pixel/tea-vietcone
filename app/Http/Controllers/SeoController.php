<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Category;
use App\Domain\Catalog\Product;
use App\Support\Seo\PageSeo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    /** Trang HTML của SPA, kèm thẻ SEO theo địa chỉ. */
    public function page(Request $request, PageSeo $seo): Response
    {
        $page = $seo->forRequest($request);

        return response()->view('app', ['seo' => $page], $page['status']);
    }

    public function sitemap(): Response
    {
        $urls = array_map(fn (string $path) => ['loc' => PageSeo::siteUrl($path)], array_keys(config('seo.pages')));
        foreach (Category::query()->where('is_active', true)->whereHas('products', fn ($p) => $p->visible())->orderBy('sort_order')->get() as $c) {
            $urls[] = ['loc' => PageSeo::siteUrl('san-pham').'?category='.$c->slug];
        }
        foreach (Product::query()->visible()->with('primaryImage')->orderBy('id')->get() as $p) {
            $urls[] = ['loc' => PageSeo::siteUrl('san-pham/'.$p->slug), 'lastmod' => $p->updated_at?->toAtomString(), 'image' => $p->primaryImage?->url()];
        }

        // Dòng khai báo XML đặt ở đây, không ở Blade: máy chủ bật short_open_tag sẽ hiểu nhầm "<?xml" là mã PHP.
        return response('<?xml version="1.0" encoding="UTF-8"?>'."\n".view('sitemap', ['urls' => $urls])->render())
            ->header('Content-Type', 'application/xml; charset=utf-8')->header('Cache-Control', 'public, max-age=3600');
    }

    public function robots(): Response
    {
        // Không chặn /api: Google cần gọi API để dựng trang. Trang riêng tư đã có thẻ noindex.
        return response("User-agent: *\nDisallow:\n\nSitemap: ".PageSeo::siteUrl('sitemap.xml')."\n")->header('Content-Type', 'text/plain; charset=utf-8');
    }
}
