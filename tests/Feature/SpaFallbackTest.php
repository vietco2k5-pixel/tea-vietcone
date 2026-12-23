<?php

namespace Tests\Feature;

use App\Domain\Catalog\ProductQuery;
use Tests\TestCase;

class SpaFallbackTest extends TestCase
{
    public function test_deep_spa_path_returns_index_html(): void
    {
        $this->get('/chinh-sach/doi-tra')->assertOk()->assertSee('id="app"', false);
    }

    /** Phần SEO đọc CSDL; CSDL lỗi thì trang vẫn phải mở được. */
    public function test_spa_page_still_opens_when_database_fails(): void
    {
        $this->mock(ProductQuery::class, fn ($m) => $m->shouldReceive('base')->andThrow(new \RuntimeException('mất kết nối')));
        $this->get('/san-pham/moc-cau-dac-biet')->assertOk()->assertSee('id="app"', false)->assertDontSee('noindex');
    }

    public function test_unknown_api_path_returns_json_404(): void
    {
        $this->getJson('/api/v1/khong-ton-tai')
            ->assertNotFound()
            ->assertHeader('content-type', 'application/json');
    }

    public function test_unknown_api_path_without_json_accept_still_returns_json(): void
    {
        $this->get('/api/v1/khong-ton-tai')->assertNotFound()->assertHeader('content-type', 'application/json');
    }
}
