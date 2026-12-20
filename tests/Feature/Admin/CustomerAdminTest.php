<?php

namespace Tests\Feature\Admin;

use App\Domain\Audit\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-15 (quản lý khách hàng: khóa/mở tài khoản), NFR truy vết. */
#[Group('FR-15')]
class CustomerAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lists_and_searches_customers(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['name' => 'Nguyễn Thị Lan', 'email' => 'lan@example.com']);
        User::factory()->create(['name' => 'Trần Văn Nam', 'email' => 'nam@example.com']);

        $res = $this->actingAs($admin)->getJson('/api/v1/admin/customers?q=lan')->assertOk();
        $this->assertSame(['lan@example.com'], collect($res->json('data'))->pluck('email')->all());
        $this->assertSame(2, $this->actingAs($admin)->getJson('/api/v1/admin/customers')->json('meta.total'));
    }

    public function test_locking_customer_revokes_sessions_and_blocks_api(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        DB::table('sessions')->insert([
            'id' => 'sess-of-customer', 'user_id' => $customer->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'test', 'payload' => '', 'last_activity' => time(),
        ]);

        $this->actingAs($admin)->postJson("/api/v1/admin/customers/{$customer->id}/lock", ['reason' => 'Đặt hàng ảo nhiều lần'])
            ->assertOk()->assertJsonPath('data.status', 'locked');

        $this->assertDatabaseMissing('sessions', ['id' => 'sess-of-customer']);
        $this->assertSame('Đặt hàng ảo nhiều lần', $customer->fresh()->locked_reason);
        $this->assertTrue(AuditLog::where('action', 'customer.lock')->where('subject_id', $customer->id)->exists());

        $this->actingAs($customer->fresh())->getJson('/api/v1/auth/me')
            ->assertForbidden()->assertJsonPath('code', 'account_locked');
    }

    public function test_lock_requires_reason(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson('/api/v1/admin/customers/'.User::factory()->create()->id.'/lock', [])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
    }

    public function test_admin_cannot_lock_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/customers/{$other->id}/lock", ['reason' => 'thử'])
            ->assertUnprocessable();
        $this->actingAs($admin)->postJson("/api/v1/admin/customers/{$admin->id}/lock", ['reason' => 'thử'])
            ->assertUnprocessable();
        $this->assertFalse($other->fresh()->isLocked());
    }

    public function test_unlock_restores_access(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->locked()->create();

        $this->actingAs($admin)->postJson("/api/v1/admin/customers/{$customer->id}/unlock")
            ->assertOk()->assertJsonPath('data.status', 'active');
        $this->actingAs($customer->fresh())->getJson('/api/v1/auth/me')->assertOk();
        $this->assertTrue(AuditLog::where('action', 'customer.unlock')->exists());
    }

    public function test_customer_cannot_use_admin_customer_api(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/v1/admin/customers')->assertForbidden();
    }

    public function test_admin_reads_audit_log_filtered_by_action(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $this->actingAs($admin)->postJson("/api/v1/admin/customers/{$customer->id}/lock", ['reason' => 'Spam']);
        $this->actingAs($admin)->postJson('/api/v1/admin/categories', ['name' => 'Chè thử']);

        $res = $this->actingAs($admin)->getJson('/api/v1/admin/audit-logs?action=customer.lock')->assertOk();
        $this->assertSame(['customer.lock'], collect($res->json('data'))->pluck('action')->unique()->values()->all());
        $this->assertSame($admin->name, $res->json('data.0.actor.name'));
    }
}
