<?php

/*
| Cổng MoMo môi trường thử nghiệm (sandbox). Giá trị mặc định là bộ khóa thử nghiệm công khai
| trong tài liệu dành cho nhà phát triển của MoMo, không dùng được cho giao dịch thật.
*/
return [
    'endpoint' => env('MOMO_ENDPOINT', 'https://test-payment.momo.vn'),
    'partner_code' => env('MOMO_PARTNER_CODE', 'MOMO'),
    'access_key' => env('MOMO_ACCESS_KEY', 'F8BBA842ECF85'),
    'secret_key' => env('MOMO_SECRET_KEY', 'K951B6PE1waDMi640xX08PD3vg6EkVlz'),
    'request_type' => 'captureWallet',
    'timeout' => (int) env('MOMO_TIMEOUT', 15),
];
