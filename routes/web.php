<?php

use Illuminate\Support\Facades\Route;

/*
| SPA Vue: mọi đường dẫn không thuộc API, tài nguyên tĩnh hay webhook đều trả
| về cùng một trang để Vue Router xử lý (kể cả khi người dùng F5 ở trang sâu).
*/
Route::get('/{any?}', fn () => view('app'))
    ->where('any', '^(?!api/|build/|images/|storage/|cron/|payments/|sanctum/|up$).*$')
    ->name('spa');
