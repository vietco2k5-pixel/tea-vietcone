<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailVerifiedJson
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Vui lòng xác minh email trước khi sử dụng chức năng này.',
                'code' => 'email_unverified',
            ], 403);
        }

        return $next($request);
    }
}
