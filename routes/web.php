<?php

use App\Http\Api\V1\Delivery\ViettelPostWebhookController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\MomoController;
use Illuminate\Support\Facades\Route;

// MoMo: IPN server–server (ngoài CSRF) và trang quay về sau khi khách thanh toán.
Route::post('payments/momo/ipn', [MomoController::class, 'ipn'])->middleware('throttle:120,1,momo-ipn');
Route::post('webhooks/viettelpost', ViettelPostWebhookController::class)->middleware('throttle:240,1,vtp-webhook');
Route::match(['get', 'post'], 'cron/payments/expire', [CronController::class, 'expirePayments'])->middleware('throttle:30,1,cron');
Route::get('payments/momo/return', [MomoController::class, 'return'])->middleware('throttle:60,1,momo-return');

/*
| SPA Vue: mọi đường dẫn không thuộc API, tài nguyên tĩnh hay webhook đều trả
| về cùng một trang để Vue Router xử lý (kể cả khi người dùng F5 ở trang sâu).
*/
Route::get('/{any?}', fn () => view('app'))
    ->where('any', '^(?!api/|build/|images/|storage/|cron/|payments/|webhooks/|sanctum/|up$).*$')
    ->name('spa');
