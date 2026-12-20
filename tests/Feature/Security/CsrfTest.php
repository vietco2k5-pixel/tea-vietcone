<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** OWASP A01 (CSRF): yêu cầu từ SPA (có phiên) mà không kèm X-XSRF-TOKEN bị từ chối 419. */
#[Group('security')]
class CsrfTest extends TestCase
{
    use RefreshDatabase;

    public function test_stateful_post_without_token_is_419(): void
    {
        // Laravel bỏ qua kiểm CSRF khi môi trường là "testing"; giả lập môi trường thật cho riêng test này.
        $this->app['env'] = 'local';
        $u = User::factory()->create();
        $this->actingAs($u)->withHeader('Referer', 'http://localhost')->withHeader('Origin', 'http://localhost')
            ->postJson('/api/v1/account/addresses', ['recipient_name' => 'A', 'phone' => '0912345678', 'province_code' => '19', 'ward' => 'P', 'street' => 'S'])
            ->assertStatus(419);
        $this->assertDatabaseCount('addresses', 0);
    }
}
