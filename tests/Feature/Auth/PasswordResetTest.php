<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordVi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-01; UC-02 (quên mật khẩu) */
#[Group('FR-01')]
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_returns_202_for_unknown_email(): void
    {
        Notification::fake();
        $this->postJson('/api/v1/auth/password/forgot', ['email' => 'khongco@example.test'])->assertStatus(202);
        Notification::assertNothingSent();
    }

    public function test_forgot_password_sends_link_to_spa(): void
    {
        Notification::fake();
        config(['app.url' => 'https://cu.test', 'seo.site_url' => 'https://moi.test/']);
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/password/forgot', ['email' => $user->email])->assertStatus(202);

        Notification::assertSentTo($user, ResetPasswordVi::class, function (ResetPasswordVi $n) use ($user) {
            return str_starts_with($n->toMail($user)->actionUrl, 'https://moi.test/dat-lai-mat-khau?token=');
        });
    }

    public function test_reset_password_changes_password_and_revokes_other_sessions(): void
    {
        $user = User::factory()->create();
        DB::table('sessions')->insert([
            'id' => 'phien-cu', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time(),
        ]);
        $token = Password::broker()->createToken($user);

        $this->postJson('/api/v1/auth/password/reset', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'matkhaumoi9',
            'password_confirmation' => 'matkhaumoi9',
        ])->assertNoContent();

        $this->assertTrue(Hash::check('matkhaumoi9', $user->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'phien-cu']);
    }

    public function test_reset_with_bad_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/v1/auth/password/reset', [
            'token' => 'sai', 'email' => $user->email,
            'password' => 'matkhaumoi9', 'password_confirmation' => 'matkhaumoi9',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }
}
