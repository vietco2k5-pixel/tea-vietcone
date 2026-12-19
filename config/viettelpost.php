<?php

/*
 * Viettel Post — chỉ dùng môi trường Dev/Test của đối tác (người dùng chốt 19/12/2026).
 * Thiếu VTP_USERNAME hoặc VTP_PASSWORD thì hệ thống dùng vận chuyển mô phỏng.
 *
 * LƯU Ý: endpoint và bảng mã trạng thái dưới đây lấy từ tài liệu tích hợp công khai (bản chia sẻ trên Studocu),
 * chưa đối chiếu tài liệu chính thức. Khi có tài khoản Dev/Test phải kiểm tra lại với tài liệu đối tác.
 */
return [
    'base_url' => rtrim((string) env('VTP_BASE_URL', 'https://partnerdev.viettelpost.vn/v2'), '/'),
    'username' => env('VTP_USERNAME'),
    'password' => env('VTP_PASSWORD'),
    'webhook_secret' => env('VTP_WEBHOOK_SECRET'),
    'service' => env('VTP_SERVICE', 'VCN'),
    'timeout' => (int) env('VTP_TIMEOUT', 10),

    // Mã trạng thái → hành động trên đơn. Mã khác chỉ ghi vào hành trình.
    'status_map' => [
        '501' => 'deliver',
        '505' => 'delivery_failed',
        '506' => 'delivery_failed',
        '507' => 'delivery_failed',
    ],

    // Mã cho phép mô phỏng từ trang quản trị.
    'simulate_codes' => [
        '200' => 'Đã lấy hàng',
        '300' => 'Đang vận chuyển',
        '500' => 'Đang giao hàng',
        '501' => 'Giao thành công',
        '505' => 'Giao không thành công',
    ],
];
