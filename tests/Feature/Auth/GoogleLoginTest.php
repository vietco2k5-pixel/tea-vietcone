<?php

namespace Tests\Feature\Auth;

use App\Domain\Account\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

/** Đăng nhập nhanh bằng Google. */
class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'id-thu', 'services.google.client_secret' => 'bi-mat-thu']);
    }

    private function fakeGoogle(string $id, string $email, string $name = 'Trần Thị Bình', bool $verified = true): void
    {
        $g = (new SocialiteUser)->setRaw(['email_verified' => $verified])->map(['id' => $id, 'email' => $email, 'name' => $name]);
        $provider = Mockery::mock(GoogleProvider::class);
        $provider->shouldReceive('redirectUrl')->andReturnSelf();
        $provider->shouldReceive('user')->andReturn($g);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_new_email_creates_verified_customer_and_logs_in(): void
    {
        $this->fakeGoogle('g-123', 'Binh@Gmail.com');

        $this->get('/auth/google/callback?code=abc')->assertRedirect('/');

        $user = User::where('email', 'binh@gmail.com')->firstOrFail();
        $this->assertSame('g-123', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertFalse($user->isAdmin());
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_linked_google_account_logs_in_again(): void
    {
        $user = User::factory()->create(['email' => 'binh@gmail.com']);
        $user->forceFill(['google_id' => 'g-123'])->save();
        $this->fakeGoogle('g-123', 'binh@gmail.com');

        $this->get('/auth/google/callback?code=abc')->assertRedirect('/');
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame(1, User::count());
    }

    public function test_existing_password_account_is_linked_and_logged_in(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'binh@gmail.com', 'password' => 'matkhau123']);
        $this->fakeGoogle('g-999', 'Binh@gmail.com');

        $this->get('/auth/google/callback?code=abc')->assertRedirect('/');
        $this->assertAuthenticatedAs($user, 'web');
        $user->refresh();
        $this->assertSame('g-999', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('matkhau123', $user->password));
    }

    public function test_account_linked_to_another_google_id_is_refused(): void
    {
        $user = User::factory()->create(['email' => 'binh@gmail.com']);
        $user->forceFill(['google_id' => 'g-cu'])->save();
        $this->fakeGoogle('g-moi', 'binh@gmail.com');

        $this->get('/auth/google/callback?code=abc')->assertRedirect('/dang-nhap?google=google-khac');
        $this->assertGuest('web');
        $this->assertSame('g-cu', $user->refresh()->google_id);
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        $this->fakeGoogle('g-1', 'x@gmail.com', 'X', false);

        $this->get('/auth/google/callback?code=abc')->assertRedirect('/dang-nhap?google=email-chua-xac-minh');
        $this->assertSame(0, User::count());
    }

    public function test_locked_account_cannot_log_in_with_google(): void
    {
        $user = User::factory()->create(['email' => 'binh@gmail.com']);
        $user->forceFill(['google_id' => 'g-123', 'status' => UserStatus::Locked])->save();
        $this->fakeGoogle('g-123', 'binh@gmail.com');

        $this->get('/auth/google/callback?code=abc')->assertRedirect('/dang-nhap?khoa=1');
        $this->assertGuest('web');
    }

    public function test_user_cancelling_on_google_returns_to_login(): void
    {
        $this->get('/auth/google/callback?error=access_denied')->assertRedirect('/dang-nhap?google=da-huy');
    }

    public function test_not_configured_hides_flow(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/auth/google/redirect')->assertRedirect('/dang-nhap?google=chua-cau-hinh');
        $this->withoutVite()->get('/')->assertSee('name="google-login" content="0"', false);
    }

    public function test_redirect_goes_to_google_when_configured(): void
    {
        $this->get('/auth/google/redirect')->assertRedirectContains('accounts.google.com');
    }

    public function test_redirect_uri_uses_the_host_the_customer_is_on(): void
    {
        config(['app.url' => 'https://ten-mien-cu.example', 'services.google.redirect' => null]);

        $location = $this->get('https://shop-moi.example/auth/google/redirect')->headers->get('Location');

        $this->assertStringContainsString('redirect_uri='.urlencode('https://shop-moi.example/auth/google/callback'), $location);
    }

    public function test_redirect_uri_env_overrides_host(): void
    {
        config(['services.google.redirect' => 'https://co-dinh.example/auth/google/callback']);

        $location = $this->get('https://shop-moi.example/auth/google/redirect')->headers->get('Location');

        $this->assertStringContainsString('redirect_uri='.urlencode('https://co-dinh.example/auth/google/callback'), $location);
    }
}
