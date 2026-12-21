<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\VerifyEmailVi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** FR-30, FR-31; UC-34, UC-35 */
#[Group('FR-30')]
#[Group('FR-31')]
class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function link(User $user, ?string $email = null, int $minutes = 60): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutes), [
            'id' => $user->id,
            'hash' => sha1($email ?? $user->email),
        ]);
    }

    public function test_verify_link_marks_email_verified(): void
    {
        $user = User::factory()->unverified()->create();

        $this->get($this->link($user))->assertRedirectContains('/xac-minh-email?trang-thai=thanh-cong');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_verify_link_works_without_login_and_stays_on_link_host(): void
    {
        // APP_URL có thể trỏ sang tên miền bị Vercel Deployment Protection chặn; trang kết quả phải ở cùng host với liên kết.
        config(['app.url' => 'https://ten-mien-khac.example']);
        $user = User::factory()->unverified()->create();

        $res = $this->get($this->link($user));

        $res->assertRedirect('/xac-minh-email?trang-thai=thanh-cong');
        $this->assertStringNotContainsString('ten-mien-khac', $res->headers->get('Location'));
        $this->assertGuest('web');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_verify_link_for_other_user_is_rejected(): void
    {
        $a = User::factory()->unverified()->create();
        $b = User::factory()->unverified()->create();

        // Ký hợp lệ cho id của B nhưng hash là email của A.
        $this->get($this->link($b, $a->email))->assertRedirectContains('trang-thai=that-bai');
        $this->assertNull($b->fresh()->email_verified_at);
        $this->assertNull($a->fresh()->email_verified_at);
    }

    public function test_tampered_signature_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $url = str_replace('/verify/'.$user->id.'/', '/verify/'.$other->id.'/', $this->link($user));

        $this->get($url)->assertRedirectContains('trang-thai=that-bai');
        $this->assertNull($other->fresh()->email_verified_at);
    }

    public function test_expired_verify_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $url = $this->link($user);

        $this->travel(61)->minutes();
        $this->get($url)->assertRedirectContains('trang-thai=het-han');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_resend_is_throttled_to_once_per_minute(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->postJson('/api/v1/auth/email/resend')->assertStatus(202);
        $this->actingAs($user)->postJson('/api/v1/auth/email/resend')->assertStatus(429);
        Notification::assertSentToTimes($user, VerifyEmailVi::class, 1);
    }

    public function test_resend_is_limited_to_6_per_hour(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        for ($i = 0; $i < 6; $i++) {
            $this->actingAs($user)->postJson('/api/v1/auth/email/resend')->assertStatus(202);
            $this->travel(61)->seconds();
        }
        $this->actingAs($user)->postJson('/api/v1/auth/email/resend')->assertStatus(429);
    }

    public function test_unverified_user_gets_email_unverified_on_verified_routes(): void
    {
        Route::middleware(['api', 'auth:sanctum', 'active', 'verified.json'])
            ->get('/api/v1/_test/verified', fn () => ['ok' => true]);

        $user = User::factory()->unverified()->create();
        $this->actingAs($user)->getJson('/api/v1/_test/verified')
            ->assertForbidden()
            ->assertJsonPath('code', 'email_unverified');

        $this->actingAs(User::factory()->create())->getJson('/api/v1/_test/verified')->assertOk();
    }
}
