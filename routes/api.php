<?php

use App\Http\Api\V1\Account\AddressController;
use App\Http\Api\V1\Account\ProfileController;
use App\Http\Api\V1\Admin\AdvisorAdminController;
use App\Http\Api\V1\Admin\AiAdminController;
use App\Http\Api\V1\Admin\AuditLogController;
use App\Http\Api\V1\Admin\CancellationAdminController;
use App\Http\Api\V1\Admin\CategoryAdminController;
use App\Http\Api\V1\Admin\ContactMessageAdminController;
use App\Http\Api\V1\Admin\CustomerAdminController;
use App\Http\Api\V1\Admin\DashboardController;
use App\Http\Api\V1\Admin\InventoryAdminController;
use App\Http\Api\V1\Admin\OrderAdminController;
use App\Http\Api\V1\Admin\ProductAdminController;
use App\Http\Api\V1\Admin\ProductImageAdminController;
use App\Http\Api\V1\Admin\ReconciliationAdminController;
use App\Http\Api\V1\Admin\RefundAdminController;
use App\Http\Api\V1\Admin\ReportController;
use App\Http\Api\V1\Admin\ReturnAdminController;
use App\Http\Api\V1\Admin\SepayAdminController;
use App\Http\Api\V1\Admin\ShippingAdminController;
use App\Http\Api\V1\Admin\TeaKnowledgeAdminController;
use App\Http\Api\V1\Admin\VariantAdminController;
use App\Http\Api\V1\Advisor\AdvisorActionController;
use App\Http\Api\V1\Advisor\AdvisorController;
use App\Http\Api\V1\Auth\EmailVerificationController;
use App\Http\Api\V1\Auth\LoginController;
use App\Http\Api\V1\Auth\PasswordResetController;
use App\Http\Api\V1\Auth\RegisterController;
use App\Http\Api\V1\Auth\SessionController;
use App\Http\Api\V1\Cart\CartController;
use App\Http\Api\V1\Catalog\CategoryController;
use App\Http\Api\V1\Catalog\ProductController;
use App\Http\Api\V1\Checkout\CheckoutController;
use App\Http\Api\V1\Common\ProvinceController;
use App\Http\Api\V1\Contact\ContactController;
use App\Http\Api\V1\Order\CancellationController;
use App\Http\Api\V1\Order\OrderController;
use App\Http\Api\V1\Order\ReturnRequestController;
use App\Http\Api\V1\Payment\PaymentController;
use App\Http\Api\V1\Shipping\ShippingQuoteController;
use App\Http\Api\V1\TeaGuide\TeaGuideController;
use Illuminate\Support\Facades\Route;

Route::get('health', fn () => response()->json([
    'status' => 'ok',
    'time' => now()->toIso8601String(),
]))->name('health');

// Xác thực (FR-01, FR-30, FR-31)
Route::prefix('auth')->group(function () {
    Route::post('register', RegisterController::class)->middleware('throttle:10,1,register');
    Route::post('login', LoginController::class)->middleware('throttle:20,1,login');
    Route::post('password/forgot', [PasswordResetController::class, 'forgot'])->middleware('throttle:5,1,forgot');
    Route::post('password/reset', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1,reset');
    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->whereNumber('id')->name('verification.verify');
    Route::post('email/resend-guest', [EmailVerificationController::class, 'resendGuest'])->middleware('throttle:6,1,verify-guest');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::get('me', [SessionController::class, 'me']);
        Route::post('logout', [SessionController::class, 'logout']);
        Route::post('email/resend', [EmailVerificationController::class, 'resend']);
    });
});

Route::get('provinces', ProvinceController::class);
Route::get('shipping/quote', ShippingQuoteController::class);
Route::post('contact', ContactController::class)->middleware('throttle:5,10,contact');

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

// Giỏ hàng (FR-05)
Route::post('cart/preview', [CartController::class, 'preview'])->middleware('throttle:60,1,cart-preview');
Route::middleware(['auth:sanctum', 'active'])->prefix('cart')->group(function () {
    Route::get('/', [CartController::class, 'show']);
    Route::put('items/{variant}', [CartController::class, 'update'])->whereNumber('variant');
    Route::delete('items/{variant}', [CartController::class, 'destroy'])->whereNumber('variant');
    Route::post('merge', [CartController::class, 'merge']);
});

// Đặt hàng và đơn của khách (FR-06, FR-08)
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('checkout/preview', [CheckoutController::class, 'preview']);
    Route::get('orders', [OrderController::class, 'index']);
    Route::get('orders/{code}', [OrderController::class, 'show']);
    Route::get('orders/{code}/invoice.pdf', [OrderController::class, 'invoice'])->middleware('throttle:20,1,invoice');
    Route::post('orders', [OrderController::class, 'store'])->middleware(['verified.json', 'throttle:20,1,orders']);
    Route::post('orders/{code}/payments', [PaymentController::class, 'start'])->middleware('throttle:20,1,payments');
    Route::post('orders/{code}/payments/check', [PaymentController::class, 'check'])->middleware('throttle:20,1,pay-check');
    Route::get('cancel-options', [CancellationController::class, 'options']);
    Route::post('orders/{code}/cancel-request', [CancellationController::class, 'store'])->middleware('throttle:10,1,cancel');
    Route::post('orders/{code}/return-request', [ReturnRequestController::class, 'store'])->middleware('throttle:10,1,return');
    Route::post('orders/{code}/payment-method', [PaymentController::class, 'changeMethod'])->middleware('throttle:20,1,pay-method');
});

// Catalog công khai (FR-02, FR-03, FR-04)
Route::get('categories', [CategoryController::class, 'index']);
Route::get('tea-guide', TeaGuideController::class);
Route::post('advisor/messages', [AdvisorController::class, 'message'])->middleware('throttle:20,1,advisor');
Route::middleware(['auth:sanctum', 'active'])->prefix('advisor/sessions')->group(function () {
    Route::get('/', [AdvisorController::class, 'index']);
    Route::get('{id}', [AdvisorController::class, 'show'])->whereNumber('id');
    Route::delete('{id}', [AdvisorController::class, 'destroy'])->whereNumber('id');
});
// Đề xuất của trợ lý AI: khách xác nhận hoặc bỏ (cổng ghi 1)
Route::middleware(['auth:sanctum', 'active'])->prefix('advisor/actions')->group(function () {
    Route::get('{id}', [AdvisorActionController::class, 'show'])->whereNumber('id');
    Route::post('{id}/confirm', [AdvisorActionController::class, 'confirm'])->whereNumber('id')->middleware('throttle:20,1,ai-confirm');
    Route::post('{id}/dismiss', [AdvisorActionController::class, 'dismiss'])->whereNumber('id');
});
Route::get('products', [ProductController::class, 'index']);
Route::get('products/{slug}', [ProductController::class, 'show']);
Route::get('products/{slug}/related', [ProductController::class, 'related']);

// Quản trị (FR-13, FR-14, FR-15)
Route::middleware(['auth:sanctum', 'active', 'admin'])->prefix('admin')->group(function () {
    Route::get('dashboard', DashboardController::class);
    Route::get('audit-logs', AuditLogController::class);

    // Khách hàng (FR-15)
    Route::get('customers', [CustomerAdminController::class, 'index']);
    Route::post('customers/{user}/lock', [CustomerAdminController::class, 'lock']);
    Route::post('customers/{user}/unlock', [CustomerAdminController::class, 'unlock']);

    // Đơn hàng (FR-16, UC-22..UC-24)
    Route::get('orders', [OrderAdminController::class, 'index']);
    Route::get('orders/{code}', [OrderAdminController::class, 'show']);
    Route::post('orders/{code}/confirm', [OrderAdminController::class, 'confirm']);
    Route::post('orders/{code}/confirm-transfer', [OrderAdminController::class, 'confirmTransfer']);
    Route::post('orders/{code}/process', [OrderAdminController::class, 'process']);
    Route::post('orders/{code}/ship', [OrderAdminController::class, 'ship']);
    Route::post('orders/{code}/shipment/simulate', [OrderAdminController::class, 'simulateShipment']);
    Route::get('reports', [ReportController::class, 'show']);
    Route::get('reports/export.csv', [ReportController::class, 'export']);
    Route::get('advisor/sessions', [AdvisorAdminController::class, 'index']);
    Route::get('advisor/sessions/{id}', [AdvisorAdminController::class, 'show'])->whereNumber('id');
    // Trung tâm AI: hàng đợi duyệt (cổng ghi 2), kho tri thức, nhật ký công cụ
    Route::get('ai/overview', [AiAdminController::class, 'overview']);
    Route::get('ai/actions', [AiAdminController::class, 'actions']);
    Route::post('ai/actions/{action}/approve', [AiAdminController::class, 'approve']);
    Route::post('ai/actions/{action}/reject', [AiAdminController::class, 'reject']);
    Route::post('ai/kb/sync', [AiAdminController::class, 'syncKb'])->middleware('throttle:6,1,ai-kb-sync');
    Route::get('ai/tool-logs', [AiAdminController::class, 'toolLogs']);
    Route::post('orders/{code}/deliver', [OrderAdminController::class, 'deliver']);
    Route::post('orders/{code}/delivery-failed', [OrderAdminController::class, 'deliveryFailed']);
    Route::post('orders/{code}/redeliver', [OrderAdminController::class, 'redeliver']);
    Route::post('orders/{code}/return-to-stock', [OrderAdminController::class, 'returnToStock']);
    Route::post('orders/{code}/receive-return', [OrderAdminController::class, 'receiveReturn']);

    // Yêu cầu hủy (UC-23) và hoàn tiền
    Route::get('cancellation-requests', [CancellationAdminController::class, 'index']);
    Route::post('cancellation-requests/{cancellationRequest}/approve', [CancellationAdminController::class, 'approve']);
    Route::post('cancellation-requests/{cancellationRequest}/reject', [CancellationAdminController::class, 'reject']);
    Route::get('returns', [ReturnAdminController::class, 'index']);
    Route::post('returns/{returnRequest}/approve', [ReturnAdminController::class, 'approve']);
    Route::post('returns/{returnRequest}/reject', [ReturnAdminController::class, 'reject']);
    Route::post('returns/{returnRequest}/receive', [ReturnAdminController::class, 'receive']);
    Route::get('refunds', [RefundAdminController::class, 'index']);
    Route::post('refunds/{refund}/complete', [RefundAdminController::class, 'complete']);
    Route::post('refunds/{refund}/fail', [RefundAdminController::class, 'fail']);

    // Đối soát thanh toán (UC-37)
    Route::get('reconciliations', [ReconciliationAdminController::class, 'index']);
    Route::get('sepay', [SepayAdminController::class, 'index']);
    Route::post('sepay/sync', [SepayAdminController::class, 'sync'])->middleware('throttle:10,1,sepay-sync');
    Route::post('reconciliations/{reconciliation}/resolve', [ReconciliationAdminController::class, 'resolve']);

    // Vận chuyển (FR-25)
    Route::get('shipping-zones', [ShippingAdminController::class, 'index']);
    Route::post('shipping-zones', [ShippingAdminController::class, 'store']);
    Route::patch('shipping-zones/{zone}', [ShippingAdminController::class, 'update']);
    Route::delete('shipping-zones/{zone}', [ShippingAdminController::class, 'destroy']);
    Route::get('shipping-settings', [ShippingAdminController::class, 'settings']);
    Route::put('shipping-settings', [ShippingAdminController::class, 'updateSettings']);
    Route::get('carrier', [ShippingAdminController::class, 'carrier']);
    Route::post('carrier/check', [ShippingAdminController::class, 'checkCarrier'])->middleware('throttle:10,1');

    Route::get('contact-messages', [ContactMessageAdminController::class, 'index']);
    Route::post('contact-messages/{message}/handled', [ContactMessageAdminController::class, 'handled']);

    // Kiến thức chè (AI-09)
    Route::get('tea-knowledge', [TeaKnowledgeAdminController::class, 'index']);
    Route::post('tea-knowledge', [TeaKnowledgeAdminController::class, 'store']);
    Route::patch('tea-knowledge/{teaKnowledge}', [TeaKnowledgeAdminController::class, 'update']);
    Route::delete('tea-knowledge/{teaKnowledge}', [TeaKnowledgeAdminController::class, 'destroy']);

    Route::get('categories', [CategoryAdminController::class, 'index']);
    Route::post('categories', [CategoryAdminController::class, 'store']);
    Route::patch('categories/{category}', [CategoryAdminController::class, 'update']);
    Route::delete('categories/{category}', [CategoryAdminController::class, 'destroy']);

    Route::get('products', [ProductAdminController::class, 'index']);
    Route::post('products', [ProductAdminController::class, 'store']);
    Route::post('products/remove', [ProductAdminController::class, 'remove']);
    Route::get('product-image-library', [ProductImageAdminController::class, 'library']);
    Route::post('product-image-library', [ProductImageAdminController::class, 'upload']);
    Route::delete('product-image-library/{media}', [ProductImageAdminController::class, 'destroyMedia'])->whereNumber('media');
    Route::get('products/{product}', [ProductAdminController::class, 'show']);
    Route::patch('products/{product}', [ProductAdminController::class, 'update']);
    Route::post('products/{product}/variants', [VariantAdminController::class, 'store']);
    Route::patch('variants/{variant}', [VariantAdminController::class, 'update']);
    Route::post('products/{product}/images', [ProductImageAdminController::class, 'store']);
    Route::post('images/{image}/primary', [ProductImageAdminController::class, 'primary']);
    Route::delete('images/{image}', [ProductImageAdminController::class, 'destroy']);

    Route::get('inventory', [InventoryAdminController::class, 'index']);
    Route::post('inventory/{variant}/receive', [InventoryAdminController::class, 'receive']);
    Route::post('inventory/{variant}/issue', [InventoryAdminController::class, 'issue']);
    Route::post('inventory/{variant}/adjust', [InventoryAdminController::class, 'adjust']);
    Route::get('inventory/{variant}/movements', [InventoryAdminController::class, 'movements']);
});
