<?php

namespace Tests\Feature\Seed;

use App\Models\User;
use Database\Seeders\E2eCustomerSeeder;
use Database\Seeders\ShippingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tài khoản khách đã xác minh cho e2e (e2e không đọc được email xác minh). */
class E2eCustomerSeederTest extends TestCase
{
    use RefreshDatabase;

    private function env(?string $email, ?string $password): void
    {
        foreach (['SEED_E2E_CUSTOMER_EMAIL' => $email, 'SEED_E2E_CUSTOMER_PASSWORD' => $password] as $k => $v) {
            $v === null ? putenv($k) : putenv("{$k}={$v}");
            if ($v === null) {
                unset($_ENV[$k], $_SERVER[$k]);
            } else {
                $_ENV[$k] = $_SERVER[$k] = $v;
            }
        }
    }

    protected function tearDown(): void
    {
        $this->env(null, null);
        parent::tearDown();
    }

    public function test_creates_verified_customer_with_default_address_that_can_log_in(): void
    {
        $this->seed(ShippingSeeder::class);
        $this->env('E2E.Khach@example.com', 'khachE2e12345');
        $this->seed(E2eCustomerSeeder::class);
        $this->seed(E2eCustomerSeeder::class);

        $u = User::query()->where('email', 'e2e.khach@example.com')->sole();
        $this->assertNotNull($u->email_verified_at);
        $this->assertFalse($u->isAdmin());
        $this->assertSame(1, $u->addresses()->count());
        $this->assertTrue((bool) $u->addresses()->first()->is_default);
        $this->postJson('/api/v1/auth/login', ['email' => 'e2e.khach@example.com', 'password' => 'khachE2e12345'])->assertOk();
    }

    public function test_skipped_without_env(): void
    {
        $this->env(null, null);
        $this->seed(E2eCustomerSeeder::class);
        $this->assertSame(0, User::query()->count());
    }
}
