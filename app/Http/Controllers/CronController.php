<?php

namespace App\Http\Controllers;

use App\Domain\Payment\ExpireOverduePayments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Tác vụ định kỳ gọi từ dịch vụ cron bên ngoài; sai hoặc thiếu token trả 404 để không lộ đường dẫn. */
class CronController
{
    public function expirePayments(Request $request, ExpireOverduePayments $expire): JsonResponse
    {
        $token = (string) config('shop.cron_token');
        $given = (string) ($request->header('X-Cron-Token') ?? $request->query('token', ''));
        abort_if($token === '' || ! hash_equals($token, $given), 404);

        return response()->json($expire->run());
    }
}
