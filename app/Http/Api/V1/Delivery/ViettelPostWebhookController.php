<?php

namespace App\Http\Api\V1\Delivery;

use App\Domain\Delivery\ShipmentService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Nhận trạng thái vận đơn từ Viettel Post. TOKEN trong thân phải khớp VTP_WEBHOOK_SECRET. */
class ViettelPostWebhookController
{
    public function __invoke(Request $request, ShipmentService $shipments): JsonResponse
    {
        $secret = (string) config('viettelpost.webhook_secret');
        $token = $request->input('TOKEN', '');
        if ($secret === '' || ! is_string($token) || ! hash_equals($secret, $token)) {
            return response()->json(['message' => 'Sai mã xác thực.'], 403);
        }

        $data = $request->input('DATA', []);
        if (! is_array($data)) {
            return response()->json(['message' => 'DATA không hợp lệ.'], 422);
        }
        foreach (['ORDER_NUMBER', 'ORDER_STATUS', 'STATUS_NAME', 'NOTE', 'ORDER_STATUSDATE'] as $field) {
            if (isset($data[$field]) && ! is_scalar($data[$field])) {
                return response()->json(['message' => "Trường {$field} không hợp lệ."], 422);
            }
        }
        $tracking = trim((string) ($data['ORDER_NUMBER'] ?? ''));
        $status = trim((string) ($data['ORDER_STATUS'] ?? ''));
        if ($tracking === '' || $status === '') {
            return response()->json(['message' => 'Thiếu ORDER_NUMBER hoặc ORDER_STATUS.'], 422);
        }

        $shipments->applyEvent(
            $tracking,
            $status,
            isset($data['STATUS_NAME']) ? mb_substr((string) $data['STATUS_NAME'], 0, 150) : null,
            isset($data['NOTE']) ? (string) $data['NOTE'] : null,
            $this->parseDate((string) ($data['ORDER_STATUSDATE'] ?? '')),
            $data,
            (string) ($data['ORDER_STATUSDATE'] ?? ''),
        );

        return response()->json(['status' => 200, 'error' => false, 'message' => 'OK']);
    }

    private function parseDate(string $value): CarbonImmutable
    {
        foreach (['d/m/Y H:i:s', 'd/m/Y H:i', 'Y-m-d H:i:s'] as $format) {
            try {
                $d = CarbonImmutable::createFromFormat($format, $value, 'Asia/Ho_Chi_Minh');
                if ($d !== false) {
                    return $d;
                }
            } catch (\Throwable) {
            }
        }

        return CarbonImmutable::now();
    }
}
