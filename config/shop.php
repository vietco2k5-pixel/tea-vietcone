<?php

return [
    // Hạn thanh toán trực tuyến (phút), đặt một lần khi bắt đầu thanh toán trực tuyến (PAY-03).
    // Đơn trả trước (QR) đã nhận đủ tiền thì tự chuyển sang "Đã xác nhận", admin không phải bấm duyệt (người dùng yêu cầu 21/12).
    'auto_confirm_paid' => filter_var(env('AUTO_CONFIRM_PAID', true), FILTER_VALIDATE_BOOL),

    'payment_ttl_minutes' => (int) env('PAYMENT_TTL_MINUTES', 30),
    // Số đơn chờ thanh toán + chờ xác nhận tối đa của một khách (mỗi đơn đều giữ hàng trong kho).
    'max_open_orders' => (int) env('MAX_OPEN_ORDERS', 5),
    // Giỏ bỏ quên: nhắc qua email sau N ngày không đụng tới, tự xóa sau M ngày kể từ lúc nhắc (người dùng yêu cầu 26/12).
    'cart' => [
        'remind_after_days' => (int) env('CART_REMIND_AFTER_DAYS', 7),
        'remove_after_days' => (int) env('CART_REMOVE_AFTER_DAYS', 3),
    ],
    // Mã bí mật cho tác vụ định kỳ /cron/* (cron-job.org gọi mỗi 5 phút). Để trống = tắt.
    'cron_token' => env('CRON_TOKEN', ''),
    // Thông tin cửa hàng in trên phiếu bán hàng và email.
    'store' => [
        'name' => env('STORE_NAME', 'Chè Việt Tân Cương'),
        'address' => env('STORE_ADDRESS', 'Xã Tân Cương, Thái Nguyên'),
        'phone' => env('STORE_PHONE', '0379 386 955'),
    ],
];
