<?php

namespace App\Http\Api\V1\Admin;

use App\Domain\Audit\Audit;
use App\Domain\Payment\Gateways\SepayGateway;
use App\Domain\Payment\Sepay\SepaySync;
use App\Domain\Payment\Sepay\SepayTransaction;
use Illuminate\Http\JsonResponse;

/** Theo dõi SePay: webhook có đến không, và nút đồng bộ giao dịch thủ công khi webhook lỡ. */
class SepayAdminController
{
    public function index(SepayGateway $sepay, SepaySync $sync): JsonResponse
    {
        $rows = SepayTransaction::query()->latest('id')->limit(30)->get();

        return response()->json([
            'config' => ['qr' => $sepay->configured(), 'webhook' => $sepay->webhookEnabled(), 'api' => $sync->enabled(),
                'webhook_url' => url('/webhooks/sepay')],
            'last_webhook_at' => SepayTransaction::query()->where('source', 'webhook')->max('created_at'),
            'data' => $rows->map(fn (SepayTransaction $t) => [
                'id' => $t->id, 'source' => $t->source, 'transfer_type' => $t->transfer_type, 'amount' => $t->amount, 'order_code' => $t->order_code,
                'reference_code' => $t->reference_code, 'content' => $t->content, 'outcome' => $t->outcome, 'outcome_label' => $t->outcomeLabel(),
                'created_at' => $t->created_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    public function sync(SepaySync $sync): JsonResponse
    {
        abort_unless($sync->enabled(), 422, 'Chưa cấu hình SEPAY_API_TOKEN nên không hỏi được SePay.');
        $r = $sync->run(throttle: false);
        abort_if($r === null, 502, 'Không lấy được giao dịch từ SePay. Kiểm tra SEPAY_API_TOKEN và nhật ký máy chủ.');
        Audit::record('payment.sepay_sync', null, $r);

        return response()->json(['data' => $r]);
    }
}
