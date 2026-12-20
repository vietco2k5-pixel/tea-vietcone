<?php

use App\Http\Api\V1\Delivery\ViettelPostWebhookController;
use App\Http\Api\V1\Payment\SepayWebhookController;
use App\Http\Controllers\CronController;
use Illuminate\Support\Facades\Route;

// Webhook server–server (ngoài CSRF): SePay báo tiền về (xác thực API Key), Viettel Post báo trạng thái vận đơn.
Route::post('webhooks/sepay', SepayWebhookController::class)->middleware('throttle:240,1,sepay-webhook');
Route::post('webhooks/viettelpost', ViettelPostWebhookController::class)->middleware('throttle:240,1,vtp-webhook');
Route::match(['get', 'post'], 'cron/payments/expire', [CronController::class, 'expirePayments'])->middleware('throttle:30,1,cron');

/*
| SPA Vue: mọi đường dẫn không thuộc API, tài nguyên tĩnh hay webhook đều trả
| về cùng một trang để Vue Router xử lý (kể cả khi người dùng F5 ở trang sâu).
*/
Route::get('/{any?}', fn () => view('app'))
    ->where('any', '^(?!api/|build/|images/|storage/|cron/|payments/|webhooks/|sanctum/|up$).*$')
    ->name('spa');
