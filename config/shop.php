<?php

return [
    // Hạn thanh toán trực tuyến (phút), đặt một lần khi bắt đầu thanh toán trực tuyến (PAY-03).
    'payment_ttl_minutes' => (int) env('PAYMENT_TTL_MINUTES', 30),
];
