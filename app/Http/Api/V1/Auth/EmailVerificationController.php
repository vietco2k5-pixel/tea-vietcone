<?php

namespace App\Http\Api\V1\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;

class EmailVerificationController
{
    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $status = $this->resolve($request, $id, $hash);

        // Chuyển về cùng tên miền với liên kết trong email (không dùng APP_URL): nếu APP_URL trỏ sang một bản deploy
        // đang bật Vercel Deployment Protection thì khách sẽ bị bắt đăng nhập Vercel.
        return redirect('/xac-minh-email?trang-thai='.$status);
    }

    private function resolve(Request $request, int $id, string $hash): string
    {
        if (! URL::hasCorrectSignature($request)) {
            return 'that-bai';
        }
        if (! URL::signatureHasNotExpired($request)) {
            return 'het-han';
        }

        $user = User::find($id);
        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return 'that-bai';
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));
        }

        return 'thanh-cong';
    }

    public function resend(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email của bạn đã được xác minh.'], 200);
        }

        $minuteKey = 'verify-resend-min:'.$user->id;
        $hourKey = 'verify-resend-hour:'.$user->id;
        if (RateLimiter::tooManyAttempts($minuteKey, 1) || RateLimiter::tooManyAttempts($hourKey, 6)) {
            $wait = max(RateLimiter::availableIn($minuteKey), RateLimiter::tooManyAttempts($hourKey, 6) ? RateLimiter::availableIn($hourKey) : 0);

            return response()->json([
                'message' => "Vui lòng chờ {$wait} giây trước khi gửi lại email xác minh.",
                'code' => 'too_many_attempts',
            ], 429);
        }

        RateLimiter::hit($minuteKey, 60);
        RateLimiter::hit($hourKey, 3600);
        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Đã gửi lại email xác minh.'], 202);
    }

    /**
     * Gửi lại email kích hoạt khi CHƯA đăng nhập (đăng nhập bị chặn vì chưa kích hoạt).
     * Luôn trả cùng một câu để không lộ email nào đã có tài khoản.
     */
    public function resendGuest(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email']]);
        $generic = response()->json(['message' => 'Nếu email này có tài khoản chưa kích hoạt, chúng tôi đã gửi lại liên kết kích hoạt. Vui lòng kiểm tra hộp thư (cả mục Spam).'], 202);

        $user = User::where('email', mb_strtolower(trim($data['email'])))->first();
        if (! $user || $user->hasVerifiedEmail()) {
            return $generic;
        }

        $minuteKey = 'verify-resend-min:'.$user->id;
        $hourKey = 'verify-resend-hour:'.$user->id;
        if (RateLimiter::tooManyAttempts($minuteKey, 1) || RateLimiter::tooManyAttempts($hourKey, 6)) {
            return $generic;
        }

        RateLimiter::hit($minuteKey, 60);
        RateLimiter::hit($hourKey, 3600);
        $user->sendEmailVerificationNotification();

        return $generic;
    }
}
