<?php

namespace Tests\Feature;

use Tests\TestCase;

class SpaFallbackTest extends TestCase
{
    public function test_deep_spa_path_returns_index_html(): void
    {
        $this->get('/san-pham/moc-cau-dac-biet')->assertOk()->assertSee('id="app"', false);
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
