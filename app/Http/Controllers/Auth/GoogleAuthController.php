<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * Đăng nhập nhanh bằng Google.
 * - Tài khoản đã liên kết Google (google_id) → đăng nhập.
 * - Email Google chưa có trong hệ thống → tạo tài khoản khách hàng mới (email coi như đã xác minh) rồi đăng nhập.
 * - Email đã có tài khoản đăng ký bằng mật khẩu → liên kết Google vào tài khoản đó rồi đăng nhập (vẫn dùng được mật khẩu).
 */
class GoogleAuthController
{
    public static function enabled(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(): SymfonyRedirect|RedirectResponse
    {
        if (! self::enabled()) {
            return $this->toLogin('chua-cau-hinh');
        }

        return $this->driver()->redirect();
    }

    /**
     * Google so khớp redirect_uri từng ký tự. Khi không đặt GOOGLE_REDIRECT_URI, dùng đúng tên miền khách đang mở
     * (không dùng APP_URL) để nút Google chạy trên mọi tên miền của project, miễn tên miền đó đã khai báo trong Google Cloud.
     */
    private function driver(): AbstractProvider
    {
        /** @var AbstractProvider $driver */
        $driver = Socialite::driver('google');
        $configured = config('services.google.redirect');

        return $driver->redirectUrl(filled($configured) ? $configured : url('/auth/google/callback'));
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! self::enabled()) {
            return $this->toLogin('chua-cau-hinh');
        }
        if ($request->filled('error')) {
            return $this->toLogin('da-huy');
        }

        try {
            $google = $this->driver()->user();
        } catch (Throwable $e) {
            report($e);

            return $this->toLogin('loi');
        }

        $email = mb_strtolower(trim((string) $google->getEmail()));
        if ($email === '' || ($google->user['email_verified'] ?? true) === false) {
            return $this->toLogin('email-chua-xac-minh');
        }

        $googleId = (string) $google->getId();
        $user = User::where('google_id', $googleId)->first();
        if (! $user && ($existing = User::where('email', $email)->first())) {
            // Email đã có tài khoản (đăng ký bằng mật khẩu): Google đã xác minh chủ email nên liên kết Google vào
            // tài khoản đó và đăng nhập luôn; coi như email đã kích hoạt. Tài khoản đã gắn Google khác thì từ chối.
            if (filled($existing->google_id)) {
                return $this->toLogin('google-khac');
            }
            $existing->forceFill([
                'google_id' => $googleId,
                'email_verified_at' => $existing->email_verified_at ?? now(),
            ])->save();
            $user = $existing;
        }
        if (! $user) {
            $user = new User([
                'name' => Str::limit(trim((string) ($google->getName() ?: Str::before($email, '@'))), 100, ''),
                'email' => $email,
                'password' => Str::random(40),
            ]);
            $user->forceFill(['google_id' => $googleId, 'email_verified_at' => now()])->save();
        }

        if ($user->isLocked()) {
            return redirect('/dang-nhap?khoa=1');
        }

        Auth::guard('web')->login($user, true);
        $request->session()->regenerate();

        return redirect($user->isAdmin() ? '/quan-tri' : '/');
    }

    private function toLogin(string $reason): RedirectResponse
    {
        return redirect('/dang-nhap?google='.$reason);
    }
}
