<?php

use App\Domain\Cart\CleanAbandonedCarts;
use App\Domain\Payment\ExpireOverduePayments;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('shop:expire-payments', function (ExpireOverduePayments $expire) {
    $r = $expire->run();
    $this->info("Đã hủy {$r['cancelled']}, chờ đối soát {$r['verification']}, ghi nhận đã trả {$r['paid']}.");
})->purpose('Xử lý đơn thanh toán trực tuyến quá hạn (BPM-21)');

Artisan::command('shop:clean-carts', function (CleanAbandonedCarts $carts) {
    $r = $carts->run();
    $this->info("Đã nhắc {$r['reminded']} khách, xóa {$r['removed']} món khỏi giỏ.");
})->purpose('Nhắc và dọn giỏ hàng bỏ quên');
