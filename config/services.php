<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    | SePay: khách quét mã VietQR chuyển khoản vào tài khoản đã liên kết SePay; SePay gọi webhook
    | POST /webhooks/sepay kèm header "Authorization: Apikey <SEPAY_API_KEY>" khi tiền về.
    | bank: short_name/BIN theo danh sách ngân hàng của SePay (vd. MBBank, Vietcombank, 970422).
    | Giữ đọc VIETQR_* để cấu hình cũ trên Vercel vẫn chạy.
    */
    'sepay' => [
        'api_key' => env('SEPAY_API_KEY'),
        // Webhook chọn xác thực HMAC-SHA256: dán Secret Key của webhook vào đây (header X-SePay-Signature).
        'webhook_secret' => env('SEPAY_WEBHOOK_SECRET'),
        // API Token (my.sepay.vn → Cấu hình công ty → API Access): web tự hỏi lịch sử giao dịch khi webhook không đến.
        'api_token' => env('SEPAY_API_TOKEN'),
        'api_url' => env('SEPAY_API_URL') ?: 'https://my.sepay.vn/userapi',
        'bank' => env('SEPAY_BANK') ?: env('VIETQR_BANK_ID'),
        'account_no' => env('SEPAY_ACCOUNT_NO') ?: env('VIETQR_ACCOUNT_NO'),
        'account_name' => env('SEPAY_ACCOUNT_NAME') ?: env('VIETQR_ACCOUNT_NAME'),
        'qr_url' => env('SEPAY_QR_URL') ?: 'https://qr.sepay.vn/img',
        'qr_template' => env('SEPAY_QR_TEMPLATE') ?: 'compact',
    ],

    /*
    | Đăng nhập nhanh bằng Google (OAuth). Tạo OAuth Client ID loại "Web application" trong Google Cloud Console,
    | Authorized redirect URI = https://<tên-miền-web>/auth/google/callback (khai báo mọi tên miền dùng). Để trống thì nút Google tự ẩn.
    */
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        // Để trống: dùng tên miền của request (https://<tên-miền>/auth/google/callback).
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

];
