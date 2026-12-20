<?php

namespace App\Http\Api\V1\Payment;

use App\Domain\Order\Order;
use App\Domain\Payment\Gateways\SepayGateway;
use App\Domain\Payment\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Webhook SePay (server–server): SePay gọi khi tài khoản nhận tiền có biến động.
 * Xác thực bằng API Key ở header "Authorization: Apikey <SEPAY_API_KEY>". SePay coi là thành công khi nhận
 * HTTP 200 với thân {"success": true}; mọi phản hồi khác bị gửi lại, nên giao dịch không xử lý được vẫn trả 200.
 */
class SepayWebhookController
{
    public function __invoke(Request $request, SepayGateway $sepay, PaymentService $payments): JsonResponse
    {
        if (! $sepay->authorized($request->header('Authorization'))) {
            Log::warning('SePay webhook sai API Key', ['ip' => $request->ip()]);

            return response()->json(['success' => false, 'message' => 'Sai API Key.'], 401);
        }

        $body = $request->json()->all();
        foreach (['id', 'transferType', 'transferAmount', 'referenceCode', 'code', 'content', 'description'] as $f) {
            if (isset($body[$f]) && ! is_scalar($body[$f])) {
                return response()->json(['success' => false, 'message' => "Trường {$f} không hợp lệ."], 422);
            }
        }
        if (! isset($body['id']) || ! is_numeric($body['transferAmount'] ?? null)) {
            return response()->json(['success' => false, 'message' => 'Thiếu id hoặc transferAmount.'], 422);
        }

        $amount = (int) $body['transferAmount'];
        if (($body['transferType'] ?? '') !== 'in' || $amount <= 0) {
            return $this->ok(); // tiền ra hoặc biến động không phải nhận tiền: không liên quan đơn hàng
        }
        $code = $sepay->orderCodeFrom($body);
        $order = $code ? Order::query()->where('order_code', $code)->first() : null;
        if (! $order) {
            Log::info('SePay: tiền về không chứa mã đơn hợp lệ', ['id' => $body['id'], 'code' => $code]);

            return $this->ok();
        }

        $ref = trim((string) ($body['referenceCode'] ?? ''));
        $reference = mb_substr($ref !== '' ? $ref : 'SEPAY'.$body['id'], 0, 64);
        $payments->recordBankTransfer($order, $amount, $reference, ['source' => 'sepay_webhook'] + $body);

        return $this->ok();
    }

    private function ok(): JsonResponse
    {
        return response()->json(['success' => true]);
    }
}
