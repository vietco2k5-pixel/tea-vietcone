<?php

namespace App\Domain\Payment\Gateways;

use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Order;
use App\Domain\Payment\Payment;
use App\Domain\Payment\PaymentNotAllowed;
use App\Domain\Payment\TransactionStatus;

/**
 * SePay: phát mã VietQR chuyển khoản với nội dung là mã đơn; SePay theo dõi tài khoản ngân hàng và gọi
 * webhook khi tiền về. Webhook chỉ được tin khi mang đúng API Key (header "Authorization: Apikey ...").
 * Trình duyệt khách không bao giờ xác nhận được thanh toán (PAY-09).
 */
class SepayGateway
{
    /** Mã đơn: CV + yymmdd + 4 ký tự (xem OrderCode). Ngân hàng có thể thêm chữ trước/sau nội dung. */
    private const ORDER_CODE = '/CV\d{6}[A-Z0-9]{4}/';

    /** Đủ thông tin tài khoản nhận tiền để phát mã QR. */
    public function configured(): bool
    {
        $c = config('services.sepay');

        return ! empty($c['bank']) && ! empty($c['account_no']) && ! empty($c['account_name']);
    }

    /** Có API Key thì đơn được tự xác nhận qua webhook; không có thì chỉ quản trị viên xác nhận thủ công. */
    public function webhookEnabled(): bool
    {
        return ! empty(config('services.sepay.api_key'));
    }

    public function issue(Order $o): Payment
    {
        if (! $this->configured()) {
            throw new PaymentNotAllowed('Cửa hàng chưa cấu hình tài khoản nhận chuyển khoản SePay.', 'sepay_not_configured');
        }
        $existing = Payment::query()->where('order_id', $o->id)->where('method', PaymentMethod::VietQr)->first();
        if ($existing) {
            return $existing;
        }

        return Payment::query()->create([
            'order_id' => $o->id,
            'method' => PaymentMethod::VietQr,
            'request_id' => $o->order_code,
            'expected_amount' => $o->total_amount,
            'status' => TransactionStatus::Pending,
            'qr_payload' => $this->imageUrl($o),
        ]);
    }

    public function imageUrl(Order $o): string
    {
        $c = config('services.sepay');
        $q = ['acc' => $c['account_no'], 'bank' => $c['bank'], 'amount' => $o->total_amount, 'des' => $o->order_code];
        if (! empty($c['qr_template'])) {
            $q['template'] = $c['qr_template'];
        }

        return rtrim((string) $c['qr_url'], '?').'?'.http_build_query($q, '', '&', PHP_QUERY_RFC3986);
    }

    /** So khớp header Authorization với API Key đã cấu hình, chống so sánh theo thời gian. */
    public function authorized(?string $header): bool
    {
        $key = (string) config('services.sepay.api_key');
        if ($key === '' || $header === null || ! preg_match('/^\s*Apikey\s+(\S+)\s*$/i', $header, $m)) {
            return false;
        }

        return hash_equals($key, $m[1]);
    }

    /** Tìm mã đơn trong trường code (nếu SePay đã tách theo tiền tố) hoặc trong nội dung chuyển khoản. */
    public function orderCodeFrom(array $body): ?string
    {
        foreach (['code', 'content', 'description'] as $f) {
            if (isset($body[$f]) && is_string($body[$f]) && preg_match(self::ORDER_CODE, strtoupper($body[$f]), $m)) {
                return $m[0];
            }
        }

        return null;
    }
}
