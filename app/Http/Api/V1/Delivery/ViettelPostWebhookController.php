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
        $token = (string) $request->input('TOKEN', '');
        if ($secret === '' || ! hash_equals($secret, $token)) {
            return response()->json(['message' => 'Sai mã xác thực.'], 403);
        }

        $data = (array) $request->input('DATA', []);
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
