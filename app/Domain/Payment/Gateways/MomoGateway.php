<?php

namespace App\Domain\Payment\Gateways;

use App\Domain\Payment\Payment;
use App\Domain\Payment\PaymentNotAllowed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Cổng MoMo (API v2, captureWallet). Mọi phản hồi đều xác minh chữ ký HMAC-SHA256. */
class MomoGateway
{
    public function configured(): bool
    {
        return ! empty(config('momo.partner_code')) && ! empty(config('momo.access_key')) && ! empty(config('momo.secret_key'));
    }

    /** Tạo yêu cầu thanh toán, trả về payUrl để chuyển khách sang MoMo. */
    public function create(Payment $p): string
    {
        $c = config('momo');
        $body = [
            'partnerCode' => $c['partner_code'],
            'requestId' => $p->request_id,
            'orderId' => $p->request_id,
            'amount' => $p->expected_amount,
            'orderInfo' => 'Thanh toan don hang '.$p->order->order_code,
            'redirectUrl' => $this->url('/payments/momo/return'),
            'ipnUrl' => $this->url('/payments/momo/ipn'),
            'requestType' => $c['request_type'],
            'extraData' => '',
            'lang' => 'vi',
        ];
        $body['signature'] = $this->sign([
            'accessKey' => $c['access_key'], 'amount' => $body['amount'], 'extraData' => $body['extraData'], 'ipnUrl' => $body['ipnUrl'],
            'orderId' => $body['orderId'], 'orderInfo' => $body['orderInfo'], 'partnerCode' => $body['partnerCode'],
            'redirectUrl' => $body['redirectUrl'], 'requestId' => $body['requestId'], 'requestType' => $body['requestType'],
        ]);

        try {
            $res = Http::timeout($c['timeout'])->acceptJson()->post($c['endpoint'].'/v2/gateway/api/create', $body)->json();
        } catch (Throwable $e) {
            Log::warning('MoMo create lỗi kết nối', ['request_id' => $p->request_id, 'error' => $e->getMessage()]);
            $res = null;
        }
        if (! is_array($res) || (int) ($res['resultCode'] ?? -1) !== 0 || empty($res['payUrl'])) {
            Log::warning('MoMo create bị từ chối', ['request_id' => $p->request_id, 'resultCode' => $res['resultCode'] ?? null]);
            throw new PaymentNotAllowed('Không kết nối được MoMo lúc này. Vui lòng thử lại sau ít phút hoặc chọn phương thức khác.', 'momo_unavailable');
        }

        return (string) $res['payUrl'];
    }

    /** @param array<string,mixed> $body */
    public function verifyIpn(array $body): bool
    {
        $fields = ['amount', 'extraData', 'message', 'orderId', 'orderInfo', 'orderType', 'partnerCode', 'payType', 'requestId', 'responseTime', 'resultCode', 'transId'];
        if (! isset($body['signature']) || ! is_string($body['signature'])) {
            return false;
        }
        $data = ['accessKey' => config('momo.access_key')];
        foreach ($fields as $f) {
            if (isset($body[$f]) && ! is_scalar($body[$f])) {
                return false;
            }
            $data[$f] = $body[$f] ?? '';
        }

        return ($body['partnerCode'] ?? null) === config('momo.partner_code') && hash_equals($this->sign($data), $body['signature']);
    }

    /** Truy vấn trạng thái phía server. Lỗi mạng hoặc phản hồi không hợp lệ → unknown, không bao giờ failed. */
    public function query(Payment $p): MomoResult
    {
        $c = config('momo');
        $body = ['partnerCode' => $c['partner_code'], 'requestId' => $p->request_id, 'orderId' => $p->request_id, 'lang' => 'vi'];
        $body['signature'] = $this->sign(['accessKey' => $c['access_key'], 'orderId' => $p->request_id, 'partnerCode' => $c['partner_code'], 'requestId' => $p->request_id]);

        try {
            $res = Http::timeout($c['timeout'])->acceptJson()->post($c['endpoint'].'/v2/gateway/api/query', $body)->json();
        } catch (ConnectionException|Throwable $e) {
            Log::warning('MoMo query lỗi kết nối', ['request_id' => $p->request_id, 'error' => $e->getMessage()]);

            return new MomoResult('unknown', null, null, -1, []);
        }
        if (! is_array($res) || ! isset($res['resultCode'])) {
            return new MomoResult('unknown', null, null, -1, is_array($res) ? $res : []);
        }
        $code = (int) $res['resultCode'];

        return new MomoResult(MomoResult::stateFor($code), isset($res['amount']) ? (int) $res['amount'] : null,
            ! empty($res['transId']) ? (string) $res['transId'] : null, $code, $res);
    }

    /** @param array<string,mixed> $data Các trường đã theo thứ tự a–z như tài liệu MoMo. */
    private function sign(array $data): string
    {
        $pairs = [];
        foreach ($data as $k => $v) {
            $pairs[] = $k.'='.$v;
        }

        return hash_hmac('sha256', implode('&', $pairs), (string) config('momo.secret_key'));
    }

    private function url(string $path): string
    {
        return rtrim((string) config('app.url'), '/').$path;
    }
}
