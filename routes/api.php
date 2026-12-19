<?php

use App\Http\Api\V1\Account\AddressController;
use App\Http\Api\V1\Account\ProfileController;
use App\Http\Api\V1\Auth\EmailVerificationController;
use App\Http\Api\V1\Auth\LoginController;
use App\Http\Api\V1\Auth\PasswordResetController;
use App\Http\Api\V1\Auth\RegisterController;
use App\Http\Api\V1\Auth\SessionController;
use App\Http\Api\V1\Common\ProvinceController;
use Illuminate\Support\Facades\Route;

Route::get('health', fn () => response()->json([
    'status' => 'ok',
    'time' => now()->toIso8601String(),
]))->name('health');

// Xác thực (FR-01, FR-30, FR-31)
Route::prefix('auth')->group(function () {
    Route::post('register', RegisterController::class)->middleware('throttle:10,1');
    Route::post('login', LoginController::class);
    Route::post('password/forgot', [PasswordResetController::class, 'forgot'])->middleware('throttle:5,1');
    Route::post('password/reset', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1');
    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->whereNumber('id')->name('verification.verify');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('me', [SessionController::class, 'me']);
        Route::post('logout', [SessionController::class, 'logout']);
        Route::post('email/resend', [EmailVerificationController::class, 'resend']);
    });
});

Route::get('provinces', ProvinceController::class);

// Tài khoản khách hàng (UC-03)
Route::middleware(['auth:sanctum', 'active'])->prefix('account')->group(function () {
    Route::patch('profile', [ProfileController::class, 'update']);
    Route::put('password', [ProfileController::class, 'changePassword']);
    Route::get('addresses', [AddressController::class, 'index']);
    Route::post('addresses', [AddressController::class, 'store']);
    Route::patch('addresses/{address}', [AddressController::class, 'update']);
    Route::delete('addresses/{address}', [AddressController::class, 'destroy']);
    Route::post('addresses/{address}/default', [AddressController::class, 'makeDefault']);
});
