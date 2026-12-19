<?php

return [
    // Hạn thanh toán trực tuyến (phút), đặt một lần khi bắt đầu thanh toán trực tuyến (PAY-03).
    'payment_ttl_minutes' => (int) env('PAYMENT_TTL_MINUTES', 30),
    // Mã bí mật cho tác vụ định kỳ /cron/* (cron-job.org gọi mỗi 5 phút). Để trống = tắt.
    'cron_token' => env('CRON_TOKEN', ''),
    // Thông tin cửa hàng in trên phiếu bán hàng và email.
    'store' => [
        'name' => env('STORE_NAME', 'Chè Việt Tân Cương'),
        'address' => env('STORE_ADDRESS', 'Xã Tân Cương, Thái Nguyên'),
        'phone' => env('STORE_PHONE', '0379 386 955'),
    ],
];
