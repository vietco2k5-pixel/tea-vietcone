<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\VerifyEmailVi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-01; UC-02 */
#[Group('FR-01')]
class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_correct_password_returns_user(): void
    {
        $user = User::factory()->create(['email' => 'an@example.test', 'password' => 'matkhau123']);

        $this->postJson('/api/v1/auth/login', ['email' => 'AN@example.test', 'password' => 'matkhau123'])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_with_wrong_password_returns_422(): void
    {
        User::factory()->create(['email' => 'an@example.test', 'password' => 'matkhau123']);

        $this->postJson('/api/v1/auth/login', ['email' => 'an@example.test', 'password' => 'sai12345'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
        $this->assertGuest();
    }

    public function test_locked_account_cannot_login(): void
    {
        User::factory()->locked()->create(['email' => 'an@example.test', 'password' => 'matkhau123']);

        $this->postJson('/api/v1/auth/login', ['email' => 'an@example.test', 'password' => 'matkhau123'])
            ->assertForbidden()
            ->assertJsonPath('code', 'account_locked');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_5_attempts(): void
    {
        User::factory()->create(['email' => 'an@example.test', 'password' => 'matkhau123']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'an@example.test', 'password' => 'sai12345'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'an@example.test', 'password' => 'matkhau123'])->assertStatus(429);
    }

    public function test_me_returns_401_for_guest_and_user_when_logged_in(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();

        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.id', $user->id);
    }

    public function test_logout_ends_session(): void
    {
        $user = User::factory()->create(['password' => 'matkhau123']);
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'matkhau123'])->assertOk();

        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->assertGuest('web');
    }

    public function test_unverified_account_cannot_login_until_activated(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'an@example.test', 'password' => 'matkhau123']);

        $this->postJson('/api/v1/auth/login', ['email' => 'an@example.test', 'password' => 'matkhau123'])
            ->assertForbidden()
            ->assertJsonPath('code', 'email_not_verified');
        $this->assertGuest();

        $user->markEmailAsVerified();
        $this->postJson('/api/v1/auth/login', ['email' => 'an@example.test', 'password' => 'matkhau123'])->assertOk();
    }

    public function test_unverified_check_does_not_reveal_account_with_wrong_password(): void
    {
        User::factory()->unverified()->create(['email' => 'an@example.test', 'password' => 'matkhau123']);

        $this->postJson('/api/v1/auth/login', ['email' => 'an@example.test', 'password' => 'sai12345'])
            ->assertUnprocessable();
    }

    public function test_guest_can_resend_activation_email_without_revealing_accounts(): void
    {
        Notification::fake();
        $unverified = User::factory()->unverified()->create(['email' => 'an@example.test']);
        $verified = User::factory()->create(['email' => 'binh@example.test']);

        $a = $this->postJson('/api/v1/auth/email/resend-guest', ['email' => 'AN@example.test'])->assertStatus(202)->json('message');
        $b = $this->postJson('/api/v1/auth/email/resend-guest', ['email' => 'binh@example.test'])->assertStatus(202)->json('message');
        $c = $this->postJson('/api/v1/auth/email/resend-guest', ['email' => 'khong-co@example.test'])->assertStatus(202)->json('message');
        $this->postJson('/api/v1/auth/email/resend-guest', ['email' => 'an@example.test'])->assertStatus(202);

        $this->assertSame($a, $b);
        $this->assertSame($a, $c);
        Notification::assertSentToTimes($unverified, VerifyEmailVi::class, 1);
        Notification::assertNotSentTo($verified, VerifyEmailVi::class);
    }
}
