<?php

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
