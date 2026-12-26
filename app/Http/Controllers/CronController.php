<?php

namespace App\Http\Controllers;

use App\Domain\Cart\CleanAbandonedCarts;
use App\Domain\Payment\ExpireOverduePayments;
use App\Domain\Payment\Sepay\SepaySync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Tác vụ định kỳ gọi từ dịch vụ cron bên ngoài; sai hoặc thiếu token trả 404 để không lộ đường dẫn. */
class CronController
{
    public function expirePayments(Request $request, ExpireOverduePayments $expire, SepaySync $sync, CleanAbandonedCarts $carts): JsonResponse
    {
        $token = (string) config('shop.cron_token');
        $given = (string) ($request->header('X-Cron-Token') ?? $request->query('token', ''));
        abort_if($token === '' || ! hash_equals($token, $given), 404);

        // Hỏi SePay trước: tiền đã về nhưng webhook lỡ thì đơn được ghi nhận đã trả thay vì bị coi là hết hạn.
        $synced = $sync->run(throttle: false);

        $result = $expire->run() + ['sepay_sync' => $synced];

        // Chạy sau cùng và nuốt lỗi: dọn giỏ hỏng không được làm hỏng việc xử lý thanh toán.
        return response()->json($result + ['carts' => rescue(fn () => $carts->run())]);
    }
}
