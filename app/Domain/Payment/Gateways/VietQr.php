<?php

namespace App\Domain\Payment\Gateways;

use App\Domain\Order\Enums\PaymentMethod;
use App\Domain\Order\Order;
use App\Domain\Payment\Payment;
use App\Domain\Payment\PaymentNotAllowed;
use App\Domain\Payment\TransactionStatus;

/**
 * VietQR: tạo ảnh QR chuyển khoản với nội dung là mã đơn. Không bao giờ tự xác nhận (PAY-09);
 * quản trị viên đối chiếu sao kê rồi xác nhận thủ công.
 */
class VietQr
{
    public function configured(): bool
    {
        $c = config('services.vietqr');

        return ! empty($c['bank_id']) && ! empty($c['account_no']) && ! empty($c['account_name']);
    }

    public function issue(Order $o): Payment
    {
        if (! $this->configured()) {
            throw new PaymentNotAllowed('Cửa hàng chưa cấu hình tài khoản nhận chuyển khoản VietQR.', 'vietqr_not_configured');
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
        $c = config('services.vietqr');

        return sprintf('https://img.vietqr.io/image/%s-%s-compact2.png?', rawurlencode((string) $c['bank_id']), rawurlencode((string) $c['account_no']))
            .http_build_query(['amount' => $o->total_amount, 'addInfo' => $o->order_code, 'accountName' => $c['account_name']], '', '&', PHP_QUERY_RFC3986);
    }
}
