<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\VerifyEmailVi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-01, FR-30; UC-01 */
#[Group('FR-01')]
class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Nguyễn Văn An',
            'email' => 'an@example.test',
            'phone' => '0912345678',
            'password' => 'matkhau123',
            'password_confirmation' => 'matkhau123',
        ], $overrides);
    }

    public function test_register_creates_unverified_customer_sends_verification_and_does_not_log_in(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.role', 'customer')
            ->assertJsonPath('data.email_verified', false)
            ->assertJsonPath('data.email', 'an@example.test');

        $user = User::where('email', 'an@example.test')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmailVi::class);
        // Không tự đăng nhập: khách kích hoạt qua email rồi đăng nhập.
        $this->assertGuest('web');
    }

    public function test_register_still_succeeds_when_mail_server_fails(): void
    {
        // Máy chủ SMTP từ chối đăng nhập (sai mật khẩu ứng dụng Gmail) không được làm hỏng việc đăng ký.
        config(['mail.default' => 'failing']);
        config(['mail.mailers.failing' => ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 1]]);

        $this->postJson('/api/v1/auth/register', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.email_verified', false);

        $this->assertDatabaseHas('users', ['email' => 'an@example.test']);
    }

    public function test_register_rejects_duplicate_email_case_insensitive(): void
    {
        User::factory()->create(['email' => 'a@x.test']);

        $this->postJson('/api/v1/auth/register', $this->payload(['email' => 'A@X.test']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_register_requires_password_min_8_with_letter_and_number(): void
    {
        $this->postJson('/api/v1/auth/register', $this->payload(['password' => '12345678', 'password_confirmation' => '12345678']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_register_stores_email_lowercase(): void
    {
        Notification::fake();
        $this->postJson('/api/v1/auth/register', $this->payload(['email' => 'Binh@Example.TEST']))->assertCreated();
        $this->assertDatabaseHas('users', ['email' => 'binh@example.test']);
    }
}
