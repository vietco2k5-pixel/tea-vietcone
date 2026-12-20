# Danh sách API

Sinh từ `php artisan route:list --json`. Tổng cộng 109 endpoint.

| Phương thức | Đường dẫn | Quyền | Xử lý | FR |
| --- | --- | --- | --- | --- |
| GET | `/api/v1/account/addresses` | Khách đã đăng nhập | `AddressController@index` | FR-01 |
| POST | `/api/v1/account/addresses` | Khách đã đăng nhập | `AddressController@store` | FR-01 |
| DELETE | `/api/v1/account/addresses/{address}` | Khách đã đăng nhập | `AddressController@destroy` | FR-01 |
| PATCH | `/api/v1/account/addresses/{address}` | Khách đã đăng nhập | `AddressController@update` | FR-01 |
| POST | `/api/v1/account/addresses/{address}/default` | Khách đã đăng nhập | `AddressController@makeDefault` | FR-01 |
| PUT | `/api/v1/account/password` | Khách đã đăng nhập | `ProfileController@changePassword` | FR-01 |
| PATCH | `/api/v1/account/profile` | Khách đã đăng nhập | `ProfileController@update` | FR-01 |
| GET | `/api/v1/admin/advisor/sessions` | Quản trị viên | `AdvisorAdminController@index` | FR-17, FR-32 |
| GET | `/api/v1/admin/advisor/sessions/{id}` | Quản trị viên | `AdvisorAdminController@show` | FR-17, FR-32 |
| GET | `/api/v1/admin/audit-logs` | Quản trị viên | `AuditLogController` | FR-29 |
| GET | `/api/v1/admin/cancellation-requests` | Quản trị viên | `CancellationAdminController@index` | FR-16 |
| POST | `/api/v1/admin/cancellation-requests/{cancellationRequest}/approve` | Quản trị viên | `CancellationAdminController@approve` | FR-16 |
| POST | `/api/v1/admin/cancellation-requests/{cancellationRequest}/reject` | Quản trị viên | `CancellationAdminController@reject` | FR-16 |
| GET | `/api/v1/admin/categories` | Quản trị viên | `CategoryAdminController@index` | FR-13 |
| POST | `/api/v1/admin/categories` | Quản trị viên | `CategoryAdminController@store` | FR-13 |
| DELETE | `/api/v1/admin/categories/{category}` | Quản trị viên | `CategoryAdminController@destroy` | FR-13 |
| PATCH | `/api/v1/admin/categories/{category}` | Quản trị viên | `CategoryAdminController@update` | FR-13 |
| GET | `/api/v1/admin/contact-messages` | Quản trị viên | `ContactMessageAdminController@index` | NFR |
| POST | `/api/v1/admin/contact-messages/{message}/handled` | Quản trị viên | `ContactMessageAdminController@handled` | NFR |
| GET | `/api/v1/admin/customers` | Quản trị viên | `CustomerAdminController@index` | FR-15 |
| POST | `/api/v1/admin/customers/{user}/lock` | Quản trị viên | `CustomerAdminController@lock` | FR-15 |
| POST | `/api/v1/admin/customers/{user}/unlock` | Quản trị viên | `CustomerAdminController@unlock` | FR-15 |
| GET | `/api/v1/admin/dashboard` | Quản trị viên | `DashboardController` | FR-17 |
| DELETE | `/api/v1/admin/images/{image}` | Quản trị viên | `ProductImageAdminController@destroy` | FR-13 |
| POST | `/api/v1/admin/images/{image}/primary` | Quản trị viên | `ProductImageAdminController@primary` | FR-13 |
| GET | `/api/v1/admin/inventory` | Quản trị viên | `InventoryAdminController@index` | FR-14 |
| POST | `/api/v1/admin/inventory/{variant}/adjust` | Quản trị viên | `InventoryAdminController@adjust` | FR-14 |
| POST | `/api/v1/admin/inventory/{variant}/issue` | Quản trị viên | `InventoryAdminController@issue` | FR-14 |
| GET | `/api/v1/admin/inventory/{variant}/movements` | Quản trị viên | `InventoryAdminController@movements` | FR-14 |
| POST | `/api/v1/admin/inventory/{variant}/receive` | Quản trị viên | `InventoryAdminController@receive` | FR-14 |
| GET | `/api/v1/admin/orders` | Quản trị viên | `OrderAdminController@index` | FR-15, FR-16, FR-34 |
| GET | `/api/v1/admin/orders/{code}` | Quản trị viên | `OrderAdminController@show` | FR-15, FR-16, FR-34 |
| POST | `/api/v1/admin/orders/{code}/confirm` | Quản trị viên | `OrderAdminController@confirm` | FR-15, FR-16, FR-34 |
| POST | `/api/v1/admin/orders/{code}/confirm-transfer` | Quản trị viên | `OrderAdminController@confirmTransfer` | FR-15, FR-16, FR-34 |
| POST | `/api/v1/admin/orders/{code}/deliver` | Quản trị viên | `OrderAdminController@deliver` | FR-15, FR-16, FR-34 |
| POST | `/api/v1/admin/orders/{code}/delivery-failed` | Quản trị viên | `OrderAdminController@deliveryFailed` | FR-15, FR-16, FR-34 |
| POST | `/api/v1/admin/orders/{code}/process` | Quản trị viên | `OrderAdminController@process` | FR-15, FR-16, FR-34 |
| POST | `/api/v1/admin/orders/{code}/receive-return` | Quản trị viên | `OrderAdminController@receiveReturn` | FR-15, FR-16, FR-34 |
| POST | `/api/v1/admin/orders/{code}/redeliver` | Quản trị viên | `OrderAdminController@redeliver` | FR-15, FR-16, FR-34 |
| POST | `/api/v1/admin/orders/{code}/return-to-stock` | Quản trị viên | `OrderAdminController@returnToStock` | FR-15, FR-16, FR-34 |
| POST | `/api/v1/admin/orders/{code}/ship` | Quản trị viên | `OrderAdminController@ship` | FR-15, FR-16, FR-34 |
| POST | `/api/v1/admin/orders/{code}/shipment/simulate` | Quản trị viên | `OrderAdminController@simulateShipment` | FR-15, FR-16, FR-34 |
| GET | `/api/v1/admin/products` | Quản trị viên | `ProductAdminController@index` | FR-13 |
| POST | `/api/v1/admin/products` | Quản trị viên | `ProductAdminController@store` | FR-13 |
| GET | `/api/v1/admin/products/{product}` | Quản trị viên | `ProductAdminController@show` | FR-13 |
| PATCH | `/api/v1/admin/products/{product}` | Quản trị viên | `ProductAdminController@update` | FR-13 |
| POST | `/api/v1/admin/products/{product}/images` | Quản trị viên | `ProductImageAdminController@store` | FR-13 |
| POST | `/api/v1/admin/products/{product}/variants` | Quản trị viên | `VariantAdminController@store` | FR-13 |
| GET | `/api/v1/admin/reconciliations` | Quản trị viên | `ReconciliationAdminController@index` | FR-18, FR-33 |
| POST | `/api/v1/admin/reconciliations/{reconciliation}/resolve` | Quản trị viên | `ReconciliationAdminController@resolve` | FR-18, FR-33 |
| GET | `/api/v1/admin/refunds` | Quản trị viên | `RefundAdminController@index` | FR-29 |
| POST | `/api/v1/admin/refunds/{refund}/complete` | Quản trị viên | `RefundAdminController@complete` | FR-29 |
| POST | `/api/v1/admin/refunds/{refund}/fail` | Quản trị viên | `RefundAdminController@fail` | FR-29 |
| GET | `/api/v1/admin/reports` | Quản trị viên | `ReportController@show` | FR-17 |
| GET | `/api/v1/admin/reports/export.csv` | Quản trị viên | `ReportController@export` | FR-17 |
| GET | `/api/v1/admin/returns` | Quản trị viên | `ReturnAdminController@index` | FR-34 |
| POST | `/api/v1/admin/returns/{returnRequest}/approve` | Quản trị viên | `ReturnAdminController@approve` | FR-34 |
| POST | `/api/v1/admin/returns/{returnRequest}/receive` | Quản trị viên | `ReturnAdminController@receive` | FR-34 |
| POST | `/api/v1/admin/returns/{returnRequest}/reject` | Quản trị viên | `ReturnAdminController@reject` | FR-34 |
| GET | `/api/v1/admin/shipping-settings` | Quản trị viên | `ShippingAdminController@settings` | FR-25 |
| PUT | `/api/v1/admin/shipping-settings` | Quản trị viên | `ShippingAdminController@updateSettings` | FR-25 |
| GET | `/api/v1/admin/shipping-zones` | Quản trị viên | `ShippingAdminController@index` | FR-25 |
| POST | `/api/v1/admin/shipping-zones` | Quản trị viên | `ShippingAdminController@store` | FR-25 |
| DELETE | `/api/v1/admin/shipping-zones/{zone}` | Quản trị viên | `ShippingAdminController@destroy` | FR-25 |
| PATCH | `/api/v1/admin/shipping-zones/{zone}` | Quản trị viên | `ShippingAdminController@update` | FR-25 |
| GET | `/api/v1/admin/tea-knowledge` | Quản trị viên | `TeaKnowledgeAdminController@index` | FR-12 |
| POST | `/api/v1/admin/tea-knowledge` | Quản trị viên | `TeaKnowledgeAdminController@store` | FR-12 |
| DELETE | `/api/v1/admin/tea-knowledge/{teaKnowledge}` | Quản trị viên | `TeaKnowledgeAdminController@destroy` | FR-12 |
| PATCH | `/api/v1/admin/tea-knowledge/{teaKnowledge}` | Quản trị viên | `TeaKnowledgeAdminController@update` | FR-12 |
| PATCH | `/api/v1/admin/variants/{variant}` | Quản trị viên | `VariantAdminController@update` | FR-13 |
| POST | `/api/v1/advisor/messages` | Công khai | `AdvisorController@message` | FR-11, FR-32 |
| GET | `/api/v1/advisor/sessions` | Khách đã đăng nhập | `AdvisorController@index` | FR-11, FR-32 |
| DELETE | `/api/v1/advisor/sessions/{id}` | Khách đã đăng nhập | `AdvisorController@destroy` | FR-11, FR-32 |
| GET | `/api/v1/advisor/sessions/{id}` | Khách đã đăng nhập | `AdvisorController@show` | FR-11, FR-32 |
| POST | `/api/v1/auth/email/resend` | Khách đã đăng nhập | `EmailVerificationController@resend` | FR-30, FR-31 |
| GET | `/api/v1/auth/email/verify/{id}/{hash}` | Công khai | `EmailVerificationController@verify` | FR-30, FR-31 |
| POST | `/api/v1/auth/login` | Công khai | `LoginController` | FR-01 |
| POST | `/api/v1/auth/logout` | Khách đã đăng nhập | `SessionController@logout` | FR-01 |
| GET | `/api/v1/auth/me` | Khách đã đăng nhập | `SessionController@me` | FR-01 |
| POST | `/api/v1/auth/password/forgot` | Công khai | `PasswordResetController@forgot` | FR-01 |
| POST | `/api/v1/auth/password/reset` | Công khai | `PasswordResetController@reset` | FR-01 |
| POST | `/api/v1/auth/register` | Công khai | `RegisterController` | FR-01 |
| GET | `/api/v1/cart` | Khách đã đăng nhập | `CartController@show` | FR-06 |
| DELETE | `/api/v1/cart/items/{variant}` | Khách đã đăng nhập | `CartController@destroy` | FR-06 |
| PUT | `/api/v1/cart/items/{variant}` | Khách đã đăng nhập | `CartController@update` | FR-06 |
| POST | `/api/v1/cart/merge` | Khách đã đăng nhập | `CartController@merge` | FR-06 |
| POST | `/api/v1/cart/preview` | Công khai | `CartController@preview` | FR-06 |
| GET | `/api/v1/categories` | Công khai | `CategoryController@index` | FR-03 |
| POST | `/api/v1/checkout/preview` | Khách đã đăng nhập | `CheckoutController@preview` | FR-06 |
| POST | `/api/v1/contact` | Công khai | `ContactController` | NFR |
| GET | `/api/v1/health` | Công khai | `Closure` | NFR |
| GET | `/api/v1/orders` | Khách đã đăng nhập | `OrderController@index` | FR-06, FR-09, FR-21 |
| POST | `/api/v1/orders` | Khách đã đăng nhập | `OrderController@store` | FR-06, FR-09, FR-21 |
| GET | `/api/v1/orders/{code}` | Khách đã đăng nhập | `OrderController@show` | FR-06, FR-09, FR-21 |
| POST | `/api/v1/orders/{code}/cancel-request` | Khách đã đăng nhập | `CancellationController@store` | FR-10 |
| GET | `/api/v1/orders/{code}/invoice.pdf` | Khách đã đăng nhập | `OrderController@invoice` | FR-06, FR-09, FR-21 |
| POST | `/api/v1/orders/{code}/payment-method` | Khách đã đăng nhập | `PaymentController@changeMethod` | FR-08, FR-23 |
| POST | `/api/v1/orders/{code}/payments` | Khách đã đăng nhập | `PaymentController@start` | FR-08, FR-23 |
| POST | `/api/v1/orders/{code}/return-request` | Khách đã đăng nhập | `ReturnRequestController@store` | FR-34 |
| GET | `/api/v1/products` | Công khai | `ProductController@index` | FR-02, FR-03, FR-04 |
| GET | `/api/v1/products/{slug}` | Công khai | `ProductController@show` | FR-02, FR-03, FR-04 |
| GET | `/api/v1/products/{slug}/related` | Công khai | `ProductController@related` | FR-02, FR-03, FR-04 |
| GET | `/api/v1/provinces` | Công khai | `ProvinceController` | FR-06 |
| GET | `/api/v1/shipping/quote` | Công khai | `ShippingQuoteController` | FR-06 |
| GET | `/api/v1/tea-guide` | Công khai | `TeaGuideController` | FR-12 |
| GET|POST | `/cron/payments/expire` | Công khai | `CronController@expirePayments` | FR-26 |
| POST | `/payments/momo/ipn` | Công khai | `MomoController@ipn` | FR-08 |
| GET | `/payments/momo/return` | Công khai | `MomoController@return` | FR-08 |
| POST | `/webhooks/viettelpost` | Công khai | `ViettelPostWebhookController` | FR-15 |
