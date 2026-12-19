<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isLocked()) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
            }

            return response()->json(self::lockedBody(), 403);
        }

        return $next($request);
    }

    /** @return array{message: string, code: string} */
    public static function lockedBody(): array
    {
        return ['message' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ cửa hàng.', 'code' => 'account_locked'];
    }
}
