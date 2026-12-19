# Đợt 2: Giỏ hàng, đặt hàng, vận chuyển, thanh toán, hủy, giao thất bại, trả hàng, PDF — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Khách đăng nhập đã xác minh email đặt được đơn COD, MoMo (sandbox) hoặc VietQR; đơn đi hết vòng đời 11 trạng thái của tài liệu v2.0 (xác nhận, giao, giao thất bại, giao lại, hoàn hàng, hủy, hết hạn, đối soát, hoàn tiền, trả hàng 3 ngày); khách tải phiếu PDF; quản trị viên xử lý mọi bước trên trang quản trị; dữ liệu mẫu có 100 đơn đủ trạng thái.

**Architecture:** Thêm các module `app/Domain/{Shipping,Cart,Order,Payment,Returns,Invoice}` theo khuôn đợt 1 (Service/Action chứa nghiệp vụ, Controller mỏng trong `app/Http/Api/V1/<Module>`). Mọi chuyển trạng thái đơn đi qua một chỗ duy nhất `OrderWorkflow::transition()` (kiểm tra bảng chuyển hợp lệ, khóa đơn `lockForUpdate`, ghi `order_status_histories`). Tồn kho dùng lại `InventoryService` của đợt 1 với `Order` làm chứng từ (reserve/release/commit/restock đã chống trùng). Cổng thanh toán nằm sau interface để test bằng `Http::fake`.

**Tech Stack:** Laravel 13, PHP 8.4, Sanctum, MySQL/TiDB, `barryvdh/laravel-dompdf` (font DejaVu Sans có sẵn, hiển thị tiếng Việt), Vue 3 + Pinia + Tailwind 4, Vitest, Playwright.

**Spec:** `docs/superpowers/specs/2026-12-19-xay-dung-lai-website-design.md` (mục 5, 6, 7, 9, 10, 12, 13) và tài liệu v2.0 `TÀI LIỆU CẬP NHẬT YÊU CẦU VÀ QUY TRÌNH NGHIỆP VỤ.docx` (quy tắc INV, SHP, PAY, CAN, PDF, RET; BPM-07, 08, 09, 11, 16, 18, 20, 21, 22; mô hình trạng thái mục IX; bảng mục X). Mã quy tắc ghi trong tên test hoặc docblock.

## Global Constraints

- Mọi ràng buộc chung của đợt 1 vẫn áp dụng (tiếng Việt, VND số nguyên, gram, `Asia/Ho_Chi_Minh`, lỗi 401/403/422 thống nhất, không commit bí mật, không tên thương hiệu khác, không chép code cũ).
- Trạng thái đơn đúng 11 giá trị: `pending_payment, pending_verification, pending_confirmation, confirmed, processing, shipping, completed, cancelled, delivery_failed, returning, returned`. Không có trạng thái `cancel_requested` (yêu cầu hủy nằm ở bảng riêng).
- Thanh toán tổng thể của đơn: `unpaid, pending, pending_verification, paid, refund_pending, partially_refunded, refunded`. Từng giao dịch: `initiated, pending, succeeded, failed, expired, cancelled, unknown`. Hoàn tiền: `pending, processing, completed, failed`. Đối soát: `pending, processing, resolved`.
- Hạn thanh toán trực tuyến 30 phút (`config('shop.payment_ttl_minutes', 30)`), đặt **một lần** khi tạo đơn trực tuyến hoặc lần đầu chuyển sang trực tuyến; thử lại hay đổi phương thức không gia hạn (PAY-03..05).
- Không bao giờ coi là đã thanh toán dựa vào trình duyệt (PAY-09). VietQR không bao giờ tự xác nhận và không bao giờ tự `invalidated_at` vì hết giờ.
- Phí vận chuyển, ngưỡng miễn phí, COD theo khu vực đều là dữ liệu cấu hình, không viết cứng trong mã (SHP-04..06, 11). Ngưỡng miễn phí xét trên tiền hàng chưa gồm phí.
- Mọi đổi trạng thái đơn, thanh toán, tồn kho chạy trong transaction có `lockForUpdate`; email gửi sau commit và lỗi email không làm hỏng giao dịch.
- Phiếu PDF ghi rõ "Phiếu bán hàng – không phải hóa đơn giá trị gia tăng".
- Viettel Post mô phỏng thuộc đợt 3; đợt này "bàn giao vận chuyển" là thao tác của quản trị viên, có ô mã vận đơn tùy chọn.

## Review Focus

1. Khách bấm "Đặt hàng" hai lần (mạng chậm) hoặc hai tab cùng đặt: chỉ một đơn, tồn chỉ giữ một lần. Test Task 3 `test_same_idempotency_key_returns_same_order`, `test_two_orders_cannot_oversell_last_unit`.
2. IPN MoMo gửi lại nhiều lần, gửi sai chữ ký, hoặc số tiền lệch: ghi nhận thành công đúng một lần; sai chữ ký bị từ chối; lệch tiền chuyển đối soát. Test Task 5 `test_duplicate_ipn_is_recorded_once`, `test_ipn_with_bad_signature_is_rejected`, `test_ipn_amount_mismatch_goes_to_reconciliation`.
3. Tiền về sau khi đơn đã hủy (MoMo IPN muộn, VietQR chuyển muộn): ghi nhận, tạo đối soát, không khôi phục đơn (PAY-15). Test Task 5 `test_payment_after_cancel_is_recorded_not_restoring_order`.
4. Tác vụ hết hạn chạy chồng nhau hoặc chạy lại: đơn chỉ bị hủy/giải phóng một lần; VietQR đã phát mã thì sang `pending_verification`, không hủy. Test Task 6 `test_expiry_is_idempotent`, `test_expired_vietqr_goes_to_verification_and_keeps_stock`.
5. Khách đoán mã đơn của người khác (IDOR) để xem, hủy, đổi phương thức, tải PDF: 404. Test Task 3 `test_customer_cannot_see_other_customers_order`, Task 9 `test_pdf_of_other_customer_is_404`.

---

## Cấu trúc thư mục chốt

```
app/Domain/Shipping/{ShippingZone,ShippingZoneProvince,ShippingQuote,ShippingCalculator,UnsupportedShippingArea}.php
app/Domain/Settings/Setting.php                         # key/value: free_shipping_enabled, free_shipping_threshold
app/Domain/Cart/{CartItem,CartService}.php
app/Domain/Order/{Order,OrderItem,OrderStatusHistory,OrderWorkflow,PlaceOrder,OrderCode}.php
app/Domain/Order/Enums/{OrderStatus,PaymentStatus,PaymentMethod}.php
app/Domain/Payment/{Payment,PaymentService,PaymentMethodHistory,Reconciliation,Refund,ExpireOverduePayments}.php
app/Domain/Payment/Gateways/{MomoGateway,MomoResult,VietQr}.php
app/Domain/Order/{CancellationRequest,CancellationService}.php
app/Domain/Returns/{DeliveryFailure,ReturnRequest,ReturnService}.php
app/Domain/Invoice/InvoicePdf.php  + resources/views/pdf/invoice.blade.php
app/Http/Api/V1/{Cart,Checkout,Order,Payment,Admin}/...
routes/web.php: POST /payments/momo/ipn, GET /payments/momo/return, GET|POST /cron/payments/expire
resources/js/pages/{CartPage,CheckoutPage,PaymentPage,account/OrdersPage,account/OrderDetailPage}.vue
resources/js/pages/admin/{OrdersPage,OrderDetailPage,CancellationsPage,ReconciliationsPage,RefundsPage,ReturnsPage,ShippingPage}.vue
resources/js/stores/cart.ts
database/seeders/OrderSeeder.php
```

---

### Task 1: Vận chuyển — khu vực, tỉnh, phí, COD, ngưỡng miễn phí

**Files:** migration `shipping_zones` (name, shipping_fee unsignedInteger, cod_enabled bool, is_active bool), `shipping_zone_provinces` (shipping_zone_id, province_code **unique**), `settings` (key PK string, value text); models; `ShippingCalculator`; `Admin/ShippingAdminController`; `ShippingSeeder` (3 khu vực mẫu: "Thái Nguyên" [19] 15.000 đ, "Miền Bắc" [01,04,08,11,12,14,15,20,22,24,25,31,33,37] 30.000 đ, "Toàn quốc" [còn lại] 40.000 đ, cả ba có COD; ngưỡng miễn phí bật, 500.000 đ). Test: `tests/Feature/Shipping/ShippingTest.php`.

**Interfaces:**
- Produces: `ShippingCalculator::quote(string $provinceCode, int $subtotal): ShippingQuote` (readonly: `zoneId:int, zoneName:string, baseFee:int, fee:int, codEnabled:bool, freeShipping:bool, freeShippingRemaining:int|null`), ném `UnsupportedShippingArea` (→ 422 `code: "unsupported_area"`) khi tỉnh không thuộc khu vực đang bật (SHP-07).
- `GET /api/v1/shipping/quote?province_code=&subtotal=` (công khai). Admin: `GET|POST admin/shipping-zones`, `PATCH|DELETE admin/shipping-zones/{zone}` (body có `province_codes: string[]`), `GET|PUT admin/shipping-settings` `{free_shipping_enabled: bool, free_shipping_threshold: int}`. Mọi thay đổi ghi `Audit::record('shipping.*')`.

- [ ] **Step 1: Test lỗi:** `test_shp06_order_reaching_threshold_ships_free` (subtotal 500000 tỉnh 19 → fee 0, freeShipping true); `test_below_threshold_reports_remaining` (450000 → fee 15000, remaining 50000); `test_shp07_unsupported_province_rejected` (xóa tỉnh khỏi mọi khu vực → 422 unsupported_area); `test_shp03_province_cannot_belong_to_two_zones` (tạo khu vực mới chứa "19" → 422 `province_codes`); `test_shp04_fee_cannot_be_negative`; `test_disabled_free_shipping_always_charges`; `test_customer_cannot_manage_zones` (403).
- [ ] **Step 2:** Chạy → FAIL. **Step 3:** Cài đặt. Cập nhật khu vực thay toàn bộ danh sách tỉnh trong transaction. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(shipping): khu vực giao hàng, phí, COD và ngưỡng miễn phí`.

### Task 2: Giỏ hàng

**Files:** migration `cart_items` (user_id, variant_id, quantity, unique(user_id, variant_id)); `CartService`; `Cart/CartController`; `resources/js/stores/cart.ts`; `CartPage.vue`; sửa `SiteHeader` (số lượng giỏ), `ProductDetailPage` (nút thêm giỏ gọi store thay cho thông báo đợt 1). Test: `tests/Feature/Cart/CartTest.php`, `resources/js/stores/cart.spec.ts`.

**Interfaces:**
- Giỏ trên server cho người đã đăng nhập; khách vãng lai giữ giỏ trong `localStorage` (`cv_cart`: `{variantId, quantity}[]`) và gộp vào server ngay sau khi đăng nhập/đăng ký (`POST /cart/merge`, cộng dồn, cắt theo tồn khả dụng).
- API (auth + active): `GET /cart` → `{lines: CartLine[], subtotal:int, warnings: string[]}` với `CartLine = {variant_id, product: {slug,name,image}, label, price, quantity, available, max_quantity, purchasable: bool}`; `PUT /cart/items/{variant}` `{quantity}` (0 = xóa); `DELETE /cart/items/{variant}`; `POST /cart/merge` `{items}`.
- `CartService::removeVariants(User $u, array $variantIds): void` (Task 3 dùng).
- Store: `useCartStore()` với `lines, count, subtotal, load(), add(variantId, qty), setQuantity(), remove(), mergeGuest()`; `ui.cartCount` đọc từ `count`.

- [ ] **Step 1: Test lỗi:** `test_inv02_adding_to_cart_does_not_reserve_stock` (reserved vẫn 0); `test_inv04_quantity_above_available_is_rejected` (422 `quantity` "Chỉ còn N sản phẩm"); `test_hidden_or_inactive_variant_cannot_be_added` (404); `test_cart_reports_price_change_and_out_of_stock_lines` (giá đổi sau khi thêm → dòng có giá mới, `purchasable=false` khi hết hàng, có warning); `test_merge_adds_guest_items_capped_by_stock`. Vitest: `add() khi chưa đăng nhập lưu localStorage`, `mergeGuest() gọi /cart/merge rồi xóa localStorage`.
- [ ] **Step 2:** FAIL. **Step 3:** Cài đặt; `CartPage` có đổi số lượng, xóa, tóm tắt tiền hàng, nút "Tiến hành đặt hàng" (chưa đăng nhập → `/dang-nhap?redirect=/thanh-toan`). **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(cart): giỏ hàng server và giỏ khách vãng lai`.

### Task 3: Đơn hàng — mô hình, quy trình trạng thái, đặt hàng

**Files:** migrations `orders` (cột theo bảng mục X của v2.0: order_code unique, user_id, status, payment_method, payment_status, subtotal, shipping_fee, total_amount, shipping_zone_id, recipient_name, recipient_phone, shipping_address (chuỗi đầy đủ), province_code, note, idempotency_key, payment_started_at, payment_expires_at, confirmed_at, delivery_completed_at, completed_at, cancelled_at, cancel_reason, tracking_code; unique(user_id, idempotency_key)), `order_items` (variant_id, sku, product_name, variant_label, unit_price, quantity, line_total), `order_status_histories` (order_id, from_status, to_status, actor_id nullable, note, created_at); enums; `OrderWorkflow`; `PlaceOrder`; `OrderCode`; `Checkout/CheckoutController`; `Order/OrderController` (khách). Test: `tests/Feature/Order/PlaceOrderTest.php`, `tests/Unit/OrderWorkflowTest.php`.

**Interfaces:**
- `OrderWorkflow::transition(Order $o, OrderStatus $to, ?User $actor, ?string $note = null): Order` — chỉ cho phép các cặp sau, ngoài ra ném `InvalidOrderTransition` (→ 422 `code: "invalid_transition"`):
  `pending_payment → pending_confirmation | pending_verification | cancelled`; `pending_verification → pending_confirmation | cancelled`; `pending_confirmation → confirmed | cancelled | pending_payment` (đổi COD sang trực tuyến); `confirmed → processing | cancelled`; `processing → shipping`; `shipping → completed | delivery_failed`; `delivery_failed → shipping | returning`; `returning → returned`; `completed → returning` (trả hàng, Task 8).
- `OrderCode::generate(): string` dạng `CV` + `ymd` + 4 ký tự `[A-Z0-9]` không trùng.
- `POST /api/v1/checkout/preview` `{variant_ids?: int[], address_id?: int, province_code?: string}` → `{lines, subtotal, shipping: ShippingQuote, total, payment_methods: ('cod'|'momo'|'vietqr')[]}` (COD chỉ khi khu vực cho phép).
- `POST /api/v1/orders` (auth, active, verified.json; header `Idempotency-Key` bắt buộc) `{address_id, payment_method, variant_ids, note?, expected_total}` → 201 `OrderResource`. `PlaceOrder::handle(User, array $input, string $key): Order`: một transaction — đọc lại dòng giỏ, giá, `ShippingCalculator::quote`, so `expected_total` (lệch → 409 `code: "price_changed"` kèm số mới, không tạo đơn); `InventoryService::reserve(lines, $order)`; snapshot dòng và địa chỉ; COD → `pending_confirmation`/`unpaid`; trực tuyến → `pending_payment`/`unpaid`, `payment_started_at = now()`, `payment_expires_at = now()+30'`; `CartService::removeVariants`; history `null → status`. Cùng key trả lại đơn cũ (200).
- `GET /api/v1/orders` (phân trang, của chính khách), `GET /api/v1/orders/{code}` (khác chủ → 404) trả `OrderResource` gồm `items, history, payments, can: {cancel_request, change_method, pay, return_request, invoice}`.

- [ ] **Step 1: Test lỗi:** `test_inv03_placing_order_reserves_stock_and_clears_only_ordered_lines`; `test_shp09_order_keeps_fee_after_zone_fee_changes`; `test_pay03_online_order_gets_30_minute_deadline_cod_gets_none`; `test_unverified_email_cannot_order` (403 email_unverified); `test_price_change_since_preview_returns_409_without_order`; `test_cod_not_allowed_in_zone_without_cod` (422 `payment_method`); `test_same_idempotency_key_returns_same_order`; `test_two_orders_cannot_oversell_last_unit` (tồn 1, hai đơn liên tiếp → đơn hai 422 `quantity`, reserved = 1); `test_customer_cannot_see_other_customers_order` (404); Unit `test_invalid_transition_is_rejected` (`shipping → confirmed`), `test_transition_writes_history`.
- [ ] **Step 2:** FAIL. **Step 3:** Cài đặt. **Step 4:** PASS. **Step 5:** Commit `feat(order): đặt hàng giữ kho, chống đặt trùng, trạng thái đơn`.

### Task 4: Thanh toán — lõi, COD, VietQR, đổi phương thức

**Files:** migrations `payments` (order_id, method, request_id unique, transaction_code nullable, expected_amount, received_amount nullable, status, provider_expires_at, invalidated_at, paid_at, verified_at, verified_by, pay_url, qr_payload, raw jsonb/json; unique(method, transaction_code)), `payment_method_histories` (order_id, from_method, to_method, actor_id, created_at), `payment_reconciliations` (cột theo mục X), `refunds` (order_id, payment_id, amount, status, reason, processed_by, processed_at, note); `PaymentService`; `Gateways/VietQr`; `Payment/PaymentController`. Test: `tests/Feature/Payment/PaymentCoreTest.php`, `VietQrTest.php`, `ChangeMethodTest.php`.

**Interfaces:**
- `PaymentService::recordSuccess(Payment $p, int $amount, string $transactionCode, array $raw, ?User $verifiedBy = null): void` — khóa đơn + giao dịch; đã `succeeded` cùng mã → không làm gì (PAY-10); số tiền khác `expected_amount` → giao dịch `succeeded`, đơn `pending_verification` + `Reconciliation(reason: amount_mismatch)` (PAY-16); đơn đã `cancelled` → ghi giao dịch, tạo `Reconciliation(reason: paid_after_cancel)`, không đổi trạng thái đơn (PAY-15); bình thường → đơn `payment_status=paid`, `pending_payment|pending_verification → pending_confirmation`.
- `PaymentService::recordFailure(Payment $p, string $status /* failed|cancelled|expired */, array $raw): void` — đặt `invalidated_at`; đơn vẫn `pending_payment` nếu còn hạn.
- `PaymentService::startOnline(Order $o, PaymentMethod $m): Payment` — từ chối khi đơn hết hạn, `pending_verification`, có yêu cầu hủy chờ, hoặc còn giao dịch chưa vô hiệu (PAY-06); không đổi `payment_expires_at`.
- `PaymentService::changeMethod(Order $o, PaymentMethod $to, User $actor): Order` — áp bảng chuyển phương thức của v2.0: COD→MoMo/VietQR khi chưa xác nhận, chưa thanh toán (lần đầu đặt hạn 30'); MoMo→COD/VietQR khi giao dịch MoMo cũ đã vô hiệu; **VietQR→bất kỳ: luôn từ chối sau khi đã phát mã** (PAY-08); ghi `payment_method_histories`.
- `VietQr::issue(Order $o): Payment` — `request_id = order_code`, `qr_payload` = URL `https://img.vietqr.io/image/{VIETQR_BANK_ID}-{VIETQR_ACCOUNT_NO}-compact2.png?amount={total}&addInfo={order_code}&accountName={VIETQR_ACCOUNT_NAME}`; trạng thái `pending`; thiếu cấu hình ngân hàng → 422 `code: "vietqr_not_configured"`.
- API khách: `POST /orders/{code}/payments` `{method: momo|vietqr}` → `{payment, pay_url?, qr_url?, expires_at}`; `POST /orders/{code}/payment-method` `{method}`.

- [ ] **Step 1: Test lỗi:** `test_pay10_success_recorded_once`; `test_pay16_amount_mismatch_goes_to_reconciliation`; `test_pay15_payment_after_cancel_is_recorded_not_restoring_order`; `test_pay04_retry_does_not_extend_deadline`; `test_pay06_retry_refused_while_old_transaction_alive`; `test_pay08_vietqr_cannot_change_method_after_issued`; `test_cod_to_vietqr_sets_deadline_once`; `test_vietqr_is_never_auto_confirmed` (gọi lại `GET /orders/{code}` → vẫn `pending`); `test_vietqr_url_contains_order_code_and_total`.
- [ ] **Step 2:** FAIL. **Step 3:** Cài đặt; biến môi trường mới `VIETQR_BANK_ID`, `VIETQR_ACCOUNT_NO`, `VIETQR_ACCOUNT_NAME` (ghi vào `.env.example` giá trị trống và `docs/DEPLOYMENT.md`). **Step 4:** PASS. **Step 5:** Commit `feat(payment): lõi thanh toán, VietQR, đổi phương thức`.

### Task 5: MoMo sandbox

**Files:** `Gateways/MomoGateway.php`, `MomoResult.php`, `config/momo.php`; route `POST /payments/momo/ipn` (ngoài CSRF), `GET /payments/momo/return`. Test: `tests/Feature/Payment/MomoTest.php`.

**Interfaces:**
- `config/momo.php`: `endpoint` (mặc định `https://test-payment.momo.vn`), `partner_code`, `access_key`, `secret_key` (mặc định bộ khóa sandbox công khai của MoMo, đọc từ env `MOMO_*`), `request_type = captureWallet`.
- `MomoGateway::create(Payment $p): string /* payUrl */` — `POST /v2/gateway/api/create`; chữ ký HMAC-SHA256 trên chuỗi `accessKey=…&amount=…&extraData=…&ipnUrl=…&orderId=…&orderInfo=…&partnerCode=…&redirectUrl=…&requestId=…&requestType=…` (thứ tự a–z theo tài liệu MoMo); `orderId` = `payments.request_id` (`{order_code}-{n}`), `ipnUrl` = `APP_URL/payments/momo/ipn`, `redirectUrl` = `APP_URL/payments/momo/return`.
- `MomoGateway::verifyIpn(array $body): bool` — chuỗi ký `accessKey,amount,extraData,message,orderId,orderInfo,orderType,partnerCode,payType,requestId,responseTime,resultCode,transId`; so bằng `hash_equals`.
- `MomoGateway::query(Payment $p): MomoResult` — `POST /v2/gateway/api/query`, chuỗi ký `accessKey&orderId&partnerCode&requestId`; `MomoResult{state: succeeded|failed|pending|unknown, amount, transId, raw}`; lỗi mạng/timeout → `unknown` (không bao giờ `failed`).
- IPN: chữ ký sai → 400 và không đổi gì; `resultCode = 0` → `recordSuccess`; mã thất bại → `recordFailure`; luôn trả 204 khi chữ ký đúng. Return URL: không tin tham số trình duyệt, gọi `query()` phía server rồi chuyển hướng về `/tai-khoan/don-hang/{code}?thanh-toan=1`.

- [ ] **Step 1: Test lỗi (`Http::fake`):** `test_create_sends_correct_signature` (tự tính HMAC với khóa test, so trường `signature` gửi đi); `test_duplicate_ipn_is_recorded_once`; `test_ipn_with_bad_signature_is_rejected`; `test_ipn_amount_mismatch_goes_to_reconciliation`; `test_pay09_return_url_does_not_trust_browser_params` (return với `resultCode=0` nhưng query trả 1000 → đơn vẫn chưa thanh toán); `test_query_timeout_is_unknown_not_failed`.
- [ ] **Step 2:** FAIL. **Step 3:** Cài đặt. **Step 4:** PASS. **Step 5:** Commit `feat(payment): MoMo sandbox, IPN có chữ ký, truy vấn trạng thái`.

### Task 6: Hết hạn thanh toán và đối soát

**Files:** `ExpireOverduePayments.php`; command `shop:expire-payments`; route `/cron/payments/expire` (token `CRON_TOKEN` qua header `X-Cron-Token` hoặc `?token=`, sai → 404); gọi lười trong `GET /orders/{code}`; `Admin/ReconciliationAdminController`. Test: `tests/Feature/Payment/ExpiryTest.php`, `ReconciliationTest.php`.

**Interfaces:**
- `ExpireOverduePayments::run(?Order $only = null): array{cancelled:int, verification:int, paid:int}` — mỗi đơn `pending_payment` có `payment_expires_at <= now()`, khóa đơn rồi kiểm lại trạng thái: có giao dịch MoMo chưa kết thúc → `query()`; thành công → `recordSuccess`; mọi giao dịch đã xác định không trả (hoặc chưa phát giao dịch nào) → `cancelled`, `InventoryService::release`, đóng yêu cầu hủy đang chờ với lý do "Đơn tự hủy do hết hạn thanh toán" (CAN-10); có VietQR đã phát hoặc MoMo `unknown` → `pending_verification`, `payment_status = pending_verification`, tạo `Reconciliation(reason: expired_unverified)`, **không** giải phóng hàng (PAY-12).
- Admin: `GET admin/reconciliations?status=`, `POST admin/reconciliations/{id}/resolve` `{result: paid|unpaid|refund, verified_amount?, reference_code?, note}` — `paid` → `recordSuccess` (verified_by = admin); `unpaid` → hủy đơn, giải phóng hàng; `refund` (đơn đã hủy mà tiền về) → tạo `Refund(pending)`. `note` bắt buộc (PAY-14).

- [ ] **Step 1: Test lỗi (dùng `Carbon::setTestNow`):** `test_pay11_unpaid_momo_order_is_cancelled_and_released`; `test_expired_vietqr_goes_to_verification_and_keeps_stock`; `test_momo_unknown_goes_to_verification`; `test_expiry_is_idempotent` (chạy 2 lần → movements release đúng 1); `test_pay13_verification_order_cannot_retry_or_change_method`; `test_can10_pending_cancel_request_closed_on_expiry`; `test_cron_endpoint_requires_token`; `test_lazy_expiry_on_order_view`; `test_admin_resolves_verification_as_paid` ; `test_resolve_requires_note`.
- [ ] **Step 2:** FAIL. **Step 3:** Cài đặt; ghi `CRON_TOKEN` vào `.env.example` và DEPLOYMENT.md (cron-job.org mỗi 5 phút). **Step 4:** PASS. **Step 5:** Commit `feat(payment): hết hạn thanh toán, chờ đối soát, cron có token`.

### Task 7: Hủy đơn, xử lý đơn của quản trị viên, giao thất bại, hoàn tiền

**Files:** migrations `order_cancellation_requests` (order_id, user_id, reason, status pending|approved|rejected|closed, admin_note, processed_by, processed_at), `delivery_failures` (order_id, reason, decision redeliver|return nullable, actor_id, created_at); `CancellationService`; `Admin/OrderAdminController`, `Admin/CancellationAdminController`, `Admin/RefundAdminController`. Test: `tests/Feature/Order/CancellationTest.php`, `AdminOrderFlowTest.php`, `RefundTest.php`.

**Interfaces:**
- Khách: `POST /orders/{code}/cancel-request` `{reason}` — chỉ khi `pending_payment|pending_verification|pending_confirmation` (CAN-01), tối đa một yêu cầu `pending` (CAN-02).
- Admin: `GET admin/orders?status=&payment_status=&q=`, `GET admin/orders/{code}`; `POST admin/orders/{code}/confirm` (chỉ `pending_confirmation`; trực tuyến phải `paid`; có yêu cầu hủy chờ → 422 `code: "cancel_request_pending"` (CAN-03)); `/process`; `/ship` `{tracking_code?}` → `InventoryService::commit($order)` rồi `shipping`; `/deliver` → COD: tạo giao dịch COD `succeeded` (người giao thu tiền) rồi `completed`, đặt `delivery_completed_at`; `/delivery-failed` `{reason}` (RET-01, 02); `/redeliver` → `shipping`, không commit lần hai (INV-13, RET-04); `/return-to-stock` → `returning`; `/receive-return` `{lines: [{variant_id, sellable_qty, damaged_qty}], note}` → `returned`, `InventoryService::restock` chỉ phần `sellable_qty` (RET-05..08), đơn đã trả tiền → `Refund(pending, amount = total_amount)` (RET-09).
- `GET admin/cancellation-requests?status=`, `POST admin/cancellation-requests/{id}/approve` (thanh toán chưa rõ → 422 `code: "reconcile_first"` (CAN-09); hủy đơn, `release`, hủy giao dịch MoMo đang chờ; đã `paid` → `Refund(pending)` và `payment_status = refund_pending` (CAN-08)), `/reject` `{admin_note}` bắt buộc (CAN-06).
- `GET admin/refunds`, `POST admin/refunds/{id}/complete` `{reference_code, note}` | `/fail` `{note}` → `payment_status` `refunded` / `partially_refunded` theo tổng đã hoàn.
- Mọi thao tác ghi `order_status_histories` và `Audit::record('order.*')`.

- [ ] **Step 1: Test lỗi:** `test_can01_cannot_request_cancel_after_confirmed`; `test_can02_only_one_pending_request`; `test_can03_confirm_blocked_while_cancel_pending`; `test_can06_reject_requires_note`; `test_can07_approve_releases_stock`; `test_can08_approving_paid_order_creates_refund`; `test_can09_cannot_approve_while_payment_unverified`; `test_online_order_cannot_be_confirmed_unpaid`; `test_ship_commits_stock_once` (on_hand giảm, reserved giảm); `test_inv13_redeliver_does_not_commit_again`; `test_ret07_only_sellable_qty_restocked`; `test_return_received_twice_restocks_once`; `test_cod_delivery_marks_paid_and_completed`; `test_refund_completion_updates_payment_status`.
- [ ] **Step 2:** FAIL. **Step 3:** Cài đặt. **Step 4:** PASS. **Step 5:** Commit `feat(order): hủy đơn, xử lý đơn, giao thất bại, hoàn hàng, hoàn tiền`.

### Task 8: Trả hàng trong 3 ngày

**Files:** migration `return_requests` (order_id, user_id, reason enum `chua_su_dung|khong_con_nhu_cau|khong_dung_mo_ta|san_pham_loi`, items json `[{variant_id, quantity}]`, note, status `pending|approved|rejected|received|closed`, admin_note, processed_by, timestamps); `ReturnService`; `Order/ReturnRequestController`, `Admin/ReturnAdminController`. Test: `tests/Feature/Returns/ReturnRequestTest.php`.

**Interfaces:**
- Khách: `POST /orders/{code}/return-request` `{reason, items, note}` — chỉ đơn `completed`; trong 72 giờ từ `delivery_completed_at` với mọi lý do; quá 72 giờ chỉ nhận lý do lỗi của cửa hàng (`khong_dung_mo_ta`, `san_pham_loi`), lý do khác → 422 "Đã quá 3 ngày kể từ khi nhận hàng. Vui lòng liên hệ cửa hàng." (theo PHAN_TICH); số lượng không vượt số đã mua; một yêu cầu mở mỗi đơn.
- Admin: `GET admin/returns`, `/approve` → đơn `completed → returning`; `/reject` `{admin_note}`; `/receive` `{lines: [{variant_id, sellable_qty, damaged_qty}]}` → restock phần bán được, `Refund(pending, amount = Σ unit_price × quantity trả)`, đơn `returning → returned` khi trả toàn bộ, trả một phần thì giữ `completed` và `payment_status = refund_pending`.

- [ ] **Step 1: Test lỗi:** `test_return_within_3_days_any_reason`; `test_after_3_days_only_store_fault_reasons` ; `test_return_qty_cannot_exceed_purchased`; `test_partial_return_refunds_items_value`; `test_return_requires_completed_order`.
- [ ] **Step 2:** FAIL. **Step 3:** Cài đặt. **Step 4:** PASS. **Step 5:** Commit `feat(returns): trả hàng trong 3 ngày`.

### Task 9: Phiếu bán hàng PDF và email đơn hàng

**Files:** `composer require barryvdh/laravel-dompdf`; `Invoice/InvoicePdf.php`; `resources/views/pdf/invoice.blade.php`; `Notifications/{OrderPlacedVi,OrderStatusChangedVi}.php`. Test: `tests/Feature/Invoice/InvoicePdfTest.php`, `tests/Feature/Order/OrderMailTest.php`.

**Interfaces:**
- `GET /api/v1/orders/{code}/invoice.pdf` → `application/pdf`, tên file `phieu-ban-hang-{code}.pdf`; dữ liệu chỉ từ snapshot đơn và `order_items` (PDF-05); tiêu đề "PHIẾU BÁN HÀNG" và dòng "Không phải hóa đơn giá trị gia tăng" (PDF-07); font DejaVu Sans.
- Email: đặt đơn thành công, đơn được xác nhận, đang giao, giao thất bại, hoàn thành, hủy. Gửi bằng `afterCommit`; ngoại lệ SMTP được bắt và ghi log.

- [ ] **Step 1: Test lỗi:** `test_pdf03_pdf04_only_completed_and_paid` (completed + unpaid → 403 `code: "invoice_unavailable"`); `test_pdf_of_other_customer_is_404`; `test_pdf_contains_order_code_and_vat_disclaimer` (parse text bằng `smalot/pdfparser` dev hoặc kiểm tra HTML render trước khi chuyển PDF); `test_pdf_uses_snapshot_price_after_variant_price_change`; `test_mail_failure_does_not_break_order` (`Mail` ném lỗi → vẫn 201).
- [ ] **Step 2:** FAIL. **Step 3:** Cài đặt. **Step 4:** PASS. **Step 5:** Commit `feat(invoice): phiếu bán hàng PDF và email trạng thái đơn`.

### Task 10: Giao diện khách — thanh toán, đơn hàng của tôi

**Files:** `CheckoutPage.vue` (`/thanh-toan`), `PaymentPage.vue` (`/thanh-toan/{code}`), `account/OrdersPage.vue`, `account/OrderDetailPage.vue`, `components/order/{OrderTimeline,StatusBadge,PaymentCountdown,AddressPicker}.vue`; thay các trang giữ chỗ `/gio-hang`, `/tai-khoan/don-hang`. Test: `components/order/PaymentCountdown.spec.ts`, `OrderTimeline.spec.ts`.

**Interfaces:**
- Checkout: chọn địa chỉ từ sổ (hoặc thêm nhanh), gọi `checkout/preview` mỗi khi đổi địa chỉ (SHP-08), hiện phí, "Mua thêm X đ để được miễn phí giao hàng", phương thức khả dụng; nút "Đặt hàng" gửi `Idempotency-Key` sinh một lần cho mỗi lần mở trang; 409 `price_changed` → hiện giá mới và yêu cầu xác nhận lại.
- PaymentPage: MoMo → nút "Thanh toán bằng MoMo" mở `pay_url`; VietQR → ảnh QR, số tiền, nội dung chuyển khoản = mã đơn, nút sao chép, đếm ngược đến `payment_expires_at` (đếm ngược chỉ để hiển thị, không đổi trạng thái); nói rõ "Cửa hàng xác nhận sau khi kiểm tra giao dịch".
- OrderDetail: dòng thời gian từ `history`, nút theo `can.*` (hủy, đổi phương thức, thanh toán tiếp, trả hàng, tải PDF), nhãn tiếng Việt cho 11 trạng thái.
- PaymentCountdown: props `expiresAt: string`, hiển thị `mm:ss`, phát sự kiện `expired` một lần.

- [ ] **Step 1: Test lỗi (Vitest):** `PaymentCountdown hiển thị 29:59 rồi phát expired đúng một lần` (fake timers); `OrderTimeline hiển thị nhãn tiếng Việt theo thứ tự thời gian`.
- [ ] **Step 2:** FAIL. **Step 3:** Cài đặt (dùng skill `frontend-design:frontend-design`, giữ hệ màu và font đợt 1). **Step 4:** PASS; chụp 375px và 1440px các trang mới.
- [ ] **Step 5:** Commit `feat(ui): thanh toán, theo dõi đơn, hủy, đổi phương thức, trả hàng`.

### Task 11: Giao diện quản trị đơn và tổng quan

**Files:** `pages/admin/{OrdersPage,OrderDetailPage,CancellationsPage,ReconciliationsPage,RefundsPage,ReturnsPage,ShippingPage}.vue`; sửa `AdminLayout` (menu), `DashboardController` + `DashboardPage` (thêm `revenue_30d` = tổng `total_amount` đơn `completed` 30 ngày, `orders_by_status`, `top_products` 5 dòng theo số lượng đơn hoàn thành, `pending_actions` {confirm, cancel_requests, reconciliations, refunds, returns}, biểu đồ cột doanh thu 14 ngày bằng SVG tự vẽ theo skill `dataviz`). Test: `tests/Feature/Admin/DashboardTest.php` (bổ sung), e2e ở Task 12.

- [ ] **Step 1: Test lỗi:** `test_dashboard_revenue_counts_only_completed_orders`; `test_dashboard_pending_actions_counts`.
- [ ] **Step 2:** FAIL. **Step 3:** Cài đặt; nút thao tác trong chi tiết đơn chỉ hiện theo trạng thái nhưng backend vẫn là nơi kiểm tra. **Step 4:** PASS. **Step 5:** Commit `feat(admin): quản trị đơn, hủy, đối soát, hoàn tiền, trả hàng, vận chuyển`.

### Task 12: 100 đơn mẫu và kiểm thử đầu cuối

**Files:** `database/seeders/{ShippingSeeder,OrderSeeder}.php` (gọi từ `DatabaseSeeder`); `e2e/checkout.spec.ts`; `docs/PROGRESS.md`. Test: `tests/Feature/Seed/OrderSeederTest.php`.

**Interfaces:**
- `OrderSeeder` đọc `database/data/orders.json`, với mỗi đơn đặt `Carbon::setTestNow(date + giờ cố định theo chỉ số)` rồi đi qua `CartService`/`PlaceOrder`/`PaymentService`/`OrderWorkflow`/`CancellationService`, không chèn thẳng bảng. Ánh xạ: `completed` → đi hết tới `completed` (MoMo/VietQR qua `recordSuccess` hoặc đối soát); `cancelled` + `expired` → hết hạn; `cancelled` + `failed|cancelled` → giao dịch thất bại rồi yêu cầu hủy được duyệt; `pending` COD (76 đơn) chia theo chỉ số để có đủ `pending_confirmation, confirmed, processing, shipping, completed, delivery_failed, returning, returned`; `pending` MoMo/VietQR → một đơn còn hạn `pending_payment` (đặt theo giờ hiện tại) và một `pending_verification`. Khách hàng lấy theo `customer` KH001… của `customers.json`; địa chỉ mặc định của khách tạo nếu chưa có. Chạy lại không tạo trùng (khóa `idempotency_key = "seed-{code}"`). Giá tính lại theo biến thể (spec §13).
- E2E (desktop): dùng tài khoản khách đã xác minh do seeder tạo (`E2E_CUSTOMER_EMAIL/PASSWORD`, vì e2e không đọc được email xác minh) → thêm 2 sản phẩm vào giỏ → đặt COD → thấy đơn `Chờ xác nhận`; đặt VietQR → thấy mã QR; admin đối soát đơn VietQR là đã thanh toán → khách thấy `Chờ xác nhận`; admin xác nhận → xử lý → giao → hoàn thành → khách tải được PDF.

- [ ] **Step 1: Test lỗi:** `test_seeder_creates_100_orders_covering_all_11_statuses`; `test_seeder_is_rerunnable_without_duplicates`; `test_seeded_stock_ledger_balances` (với mọi biến thể: `on_hand` = Σ movements, `reserved` = Σ giữ chưa giải phóng); e2e `checkout.spec.ts`.
- [ ] **Step 2:** FAIL. **Step 3:** Cài đặt; CI thêm `E2E_CUSTOMER_*` (seed qua `SEED_E2E_CUSTOMER_*`). **Step 4:** PASS toàn bộ: `bash .superpowers/run-all-tests.sh`, `npm run build`, Playwright.
- [ ] **Step 5:** Commit `feat(seed): 100 đơn mẫu đủ trạng thái, e2e đặt hàng`; cập nhật `docs/PROGRESS.md` (FR-06, 08, 09, 10, 15, 16, 18, 21, 23, 25, 26, 29, 33, 34 và số test thật); push nhánh `dot-2-don-hang`, mở PR vào `main`, CI xanh.
