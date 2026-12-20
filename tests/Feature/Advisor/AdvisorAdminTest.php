<?php

namespace Tests\Feature\Advisor;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('FR-17')]
class AdvisorAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_reads_sessions_customer_forbidden(): void
    {
        config(['advisor.api_key' => null]);
        $customer = User::factory()->create(['name' => 'Khách Thử']);
        $sid = $this->withHeader('Referer', 'http://localhost')->actingAs($customer)
            ->postJson('/api/v1/advisor/messages', ['message' => 'Chè chữa bệnh được không?'])->json('data.session_id');

        $this->getJson('/api/v1/admin/advisor/sessions')->assertForbidden();

        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->getJson('/api/v1/admin/advisor/sessions')->assertOk()
            ->assertJsonPath('data.0.id', $sid)
            ->assertJsonPath('data.0.customer', 'Khách Thử')
            ->assertJsonPath('data.0.messages_count', 2)
            ->assertJsonPath('data.0.last_mode', 'rules');
        $this->getJson('/api/v1/admin/advisor/sessions?mode=llm')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/admin/advisor/sessions/{$sid}")->assertOk()
            ->assertJsonPath('data.messages.1.role', 'assistant')
            ->assertJsonPath('data.messages.1.guarded', true)
            ->assertJsonPath('data.messages.1.mode', 'rules');
    }
}
