<?php

/*
| Cổng MoMo. MOMO_ENDPOINT=https://test-payment.momo.vn (sandbox) hoặc https://payment.momo.vn (production).
| Bộ khóa mặc định chỉ áp dụng cho sandbox (khóa thử nghiệm công khai trong tài liệu MoMo);
| production bắt buộc khóa thật cấp qua tài khoản MoMo Business, thiếu thì MoMo bị ẩn khỏi trang thanh toán.
*/
$endpoint = rtrim((string) env('MOMO_ENDPOINT', 'https://test-payment.momo.vn'), '/');
$sandbox = str_contains($endpoint, 'test-payment.momo.vn');

return [
    'endpoint' => $endpoint,
    'sandbox' => $sandbox,
    'partner_code' => env('MOMO_PARTNER_CODE') ?: ($sandbox ? 'MOMO' : null),
    'access_key' => env('MOMO_ACCESS_KEY') ?: ($sandbox ? 'F8BBA842ECF85' : null),
    'secret_key' => env('MOMO_SECRET_KEY') ?: ($sandbox ? 'K951B6PE1waDMi640xX08PD3vg6EkVlz' : null),
    'request_type' => 'captureWallet',
    'timeout' => (int) env('MOMO_TIMEOUT', 15),
];
