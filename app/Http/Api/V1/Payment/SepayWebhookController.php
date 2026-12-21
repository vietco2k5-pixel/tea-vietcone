<?php

namespace App\Http\Api\V1\Payment;

use App\Domain\Payment\Gateways\SepayGateway;
use App\Domain\Payment\Sepay\SepayTransactionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Webhook SePay (server–server): SePay gọi khi tài khoản nhận tiền có biến động (tiền vào, và tiền ra nếu bật).
 * Xác thực bằng API Key ("Authorization: Apikey <SEPAY_API_KEY>") hoặc HMAC-SHA256 (SEPAY_WEBHOOK_SECRET).
 * Nhận thân JSON hoặc form. SePay coi là thành công khi nhận HTTP 200 với {"success": true}; mọi phản hồi khác
 * bị gửi lại, nên giao dịch không liên quan đơn hàng vẫn trả 200, còn lỗi máy chủ trả 500 để SePay gửi lại.
 */
class SepayWebhookController
{
    public function __invoke(Request $request, SepayGateway $sepay, SepayTransactionHandler $handler): JsonResponse
    {
        if (! $sepay->verify($request)) {
            Log::warning('SePay webhook: xác thực thất bại (kiểm tra SEPAY_API_KEY / SEPAY_WEBHOOK_SECRET và kiểu xác thực của webhook)', [
                'ip' => $request->ip(), 'auth' => $request->hasHeader('Authorization') ? 'Authorization' : ($request->hasHeader('X-SePay-Signature') ? 'HMAC' : 'none'),
            ]);

            return response()->json(['success' => false, 'message' => 'Sai API Key hoặc chữ ký.'], 401);
        }

        $body = $request->isJson() ? $request->json()->all() : $request->all();
        foreach (['id', 'transferType', 'transferAmount', 'referenceCode', 'code', 'content', 'description'] as $f) {
            if (isset($body[$f]) && ! is_scalar($body[$f])) {
                return response()->json(['success' => false, 'message' => "Trường {$f} không hợp lệ."], 422);
            }
        }
        if (! isset($body['id']) || ! is_numeric($body['transferAmount'] ?? null)) {
            return response()->json(['success' => false, 'message' => 'Thiếu id hoặc transferAmount.'], 422);
        }

        $tx = SepayTransactionHandler::fromWebhook($body);
        if (! in_array($tx['type'], ['in', 'out'], true) || $tx['amount'] <= 0) {
            return $this->ok();
        }
        try {
            $handler->handle($tx, 'webhook', $body);
        } catch (Throwable) {
            return response()->json(['success' => false, 'message' => 'Lỗi xử lý, vui lòng gửi lại.'], 500);
        }

        return $this->ok();
    }

    private function ok(): JsonResponse
    {
        return response()->json(['success' => true]);
    }
}
