<?php

use App\Http\Api\V1\Delivery\ViettelPostWebhookController;
use App\Http\Api\V1\Payment\SepayWebhookController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\SeoController;
use Illuminate\Support\Facades\Route;

// Webhook server–server (ngoài CSRF): SePay báo tiền về (xác thực API Key), Viettel Post báo trạng thái vận đơn.
Route::post('webhooks/sepay', SepayWebhookController::class)->middleware('throttle:240,1,sepay-webhook');
Route::post('webhooks/viettelpost', ViettelPostWebhookController::class)->middleware('throttle:240,1,vtp-webhook');
Route::match(['get', 'post'], 'cron/payments/expire', [CronController::class, 'expirePayments'])->middleware('throttle:30,1,cron');

// Đăng nhập nhanh bằng Google (cần phiên web nên đặt ở đây, không ở /api).
Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->middleware('throttle:20,1,google')->name('google.redirect');
Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:20,1,google')->name('google.callback');

// Ảnh tải lên lưu trong CSDL: không cần phiên, để trình duyệt và CDN lưu đệm được.
Route::get('kho-anh/{path}', MediaController::class)->where('path', 'products/[a-f0-9]{64}\.[a-z]+')->withoutMiddleware('web')->name('media');

/*
| SPA Vue: mọi đường dẫn không thuộc API, tài nguyên tĩnh hay webhook đều trả
| về cùng một trang để Vue Router xử lý (kể cả khi người dùng F5 ở trang sâu),
| kèm thẻ SEO riêng theo địa chỉ.
*/
Route::get('sitemap.xml', [SeoController::class, 'sitemap']);
Route::get('robots.txt', [SeoController::class, 'robots']);
Route::get('/{any?}', [SeoController::class, 'page'])
    ->where('any', '^(?!api/|build/|images/|storage/|cron/|payments/|webhooks/|sanctum/|up$).*$')
    ->name('spa');
