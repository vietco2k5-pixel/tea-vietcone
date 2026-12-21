<?php

namespace App\Http\Api\V1\Auth;

use App\Http\Middleware\EnsureActiveAccount;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginController
{
    public const MAX_ATTEMPTS = 5;

    public function __invoke(Request $request): JsonResponse|UserResource
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        $email = mb_strtolower(trim($data['email']));
        $key = 'login:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return response()->json([
                'message' => trans('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
                'code' => 'too_many_attempts',
            ], 429);
        }

        $user = User::where('email', $email)->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        if ($user->isLocked()) {
            return response()->json(EnsureActiveAccount::lockedBody(), 403);
        }

        // Tài khoản đăng ký bằng mật khẩu phải bấm liên kết kích hoạt trong email trước khi đăng nhập.
        if (! $user->hasVerifiedEmail()) {
            RateLimiter::clear($key);

            return response()->json([
                'message' => 'Tài khoản chưa được kích hoạt. Vui lòng mở email và bấm liên kết kích hoạt trước khi đăng nhập.',
                'code' => 'email_not_verified',
            ], 403);
        }

        RateLimiter::clear($key);
        Auth::guard('web')->login($user, (bool) ($data['remember'] ?? false));
        $request->session()->regenerate();

        return new UserResource($user);
    }
}
