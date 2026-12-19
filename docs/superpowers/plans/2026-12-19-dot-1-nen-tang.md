# Đợt 1: Nền tảng, tài khoản, catalog, tồn kho, giao diện khung — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Dựng repo `tea-vietcone` từ đầu đến mức khách xem được trang chủ landing page, tìm và lọc sản phẩm, đăng ký có xác minh email, quản lý hồ sơ và địa chỉ; quản trị viên quản lý danh mục, sản phẩm, biến thể và tồn kho; chạy được bằng Docker trên máy và sẵn sàng deploy Vercel.

**Architecture:** Laravel 13 chỉ phục vụ REST API `/api/v1` (Sanctum, cookie phiên cùng tên miền) và trả `index.html` của SPA cho mọi đường dẫn khác. SPA Vue 3 + Vue Router + Pinia + Tailwind 4 build bằng Vite vào `public/build`. Nghiệp vụ nằm trong `app/Domain/<Module>` (Service/Action, Model, Policy); HTTP nằm trong `app/Http/Api/V1/<Module>` (Controller, Request, Resource).

**Tech Stack:** PHP 8.4 (máy dev chấp nhận 8.3), Laravel 13, Sanctum, PHPUnit, MySQL 8.4 / TiDB, Vue 3.5, Vue Router 4, Pinia, Tailwind CSS 4, Vite, Vitest, Playwright, Docker (FrankenPHP), Python 3 + Pillow (tạo ảnh minh họa).

**Spec:** `docs/superpowers/specs/2026-12-19-xay-dung-lai-website-design.md`. Kế hoạch này là đợt 1 trong 5 đợt (mục 12 của spec). Đợt 2–5 có kế hoạch riêng, viết khi đợt trước xong.

## Global Constraints

- Giao diện, thông báo lỗi, email bằng tiếng Việt (`APP_LOCALE=vi`, có `lang/vi`).
- Tiền: VND kiểu số nguyên (`unsignedInteger`/`unsignedBigInteger`), không số thực. Khối lượng: gram, số nguyên. Múi giờ `Asia/Ho_Chi_Minh`.
- Thương hiệu duy nhất: "Chè Việt Tân Cương". Không xuất hiện tên Hảo Đạt, Tiến Yên, Trà Đại Gia, Hải Trà, "Chè Tân Cương Thái Nguyên" (với nghĩa thương hiệu) trong dữ liệu, mô tả, ảnh.
- Mã truy vết FR/UC/BPM của tài liệu v2.0 ghi trong tên/docblock test (ví dụ `/** @covers FR-01 */` hoặc tên test chứa `fr01`).
- Không commit `.env`, khóa, mật khẩu. `.env.example` chỉ có giá trị giả.
- Mọi thay đổi tồn kho chạy trong transaction với `lockForUpdate` và ghi một dòng `stock_movements`.
- API trả JSON; lỗi validate 422 theo định dạng mặc định Laravel với thông điệp tiếng Việt; chưa đăng nhập 401; không đủ quyền 403; chưa xác minh email 403 với `code: "email_unverified"`; tài khoản bị khóa 403 với `code: "account_locked"`.
- Không chép code từ `D:\Projects\DA_TEA_viet`.

## Review Focus

1. Hai quản trị viên cùng điều chỉnh tồn của một biến thể đồng thời: `on_hand` cuối cùng phải bằng tổng các thay đổi, không bao giờ âm, `reserved` không vượt `on_hand`. Test: Task 6 `test_concurrent_like_sequential_adjustments_never_go_negative`.
2. Tìm kiếm tiếng Việt có dấu / không dấu ("moc cau" tìm ra "Móc câu"): Test Task 5 `test_search_matches_without_diacritics`.
3. Liên kết xác minh email bị sửa `id` sang tài khoản khác hoặc hết hạn: phải từ chối. Test Task 3 `test_verify_link_for_other_user_is_rejected`, `test_expired_verify_link_is_rejected`.
4. Khách truy cập trực tiếp một đường dẫn SPA sâu (F5 tại `/san-pham/moc-cau-dac-biet`): server phải trả `index.html`, không 404; còn `/api/v1/khong-ton-tai` phải trả 404 JSON. Test Task 2 `test_deep_spa_path_returns_index_html`, `test_unknown_api_path_returns_json_404`.
5. Sản phẩm ẩn/ngừng bán hoặc danh mục tắt không lộ ra API công khai (kể cả truy cập thẳng bằng slug). Test Task 5 `test_inactive_product_is_hidden_from_public_detail`.

---

## Cấu trúc thư mục chốt

```
app/Domain/{Account,Catalog,Inventory,Audit}/...   # Model, Service, Policy, Enum
app/Http/Api/V1/{Auth,Account,Catalog,Inventory,Admin}/...  # Controller, Request, Resource
app/Support/VietnameseText.php                     # bỏ dấu, tạo slug
routes/api.php  (prefix api/v1, cấu hình trong bootstrap/app.php)
routes/web.php  (fallback trả SPA)
database/data/catalog.json, customers.json, ai_tests.json, orders.json  # xuất từ Excel
database/seeders/{CatalogSeeder,CustomerSeeder,AdminSeeder,DatabaseSeeder}.php
public/images/products/TCxxx-01.jpg, TCxxx-02.jpg   # ảnh minh họa
resources/js/{main.ts,App.vue,router/,stores/,api/,layouts/,components/,pages/}
tools/excel_to_json.py, tools/make_product_images.py
docker/Caddyfile, Dockerfile.vercel, docker-compose.yml, vercel.json
tests/Feature/<Module>/..., tests/Unit/..., resources/js/**/*.spec.ts, e2e/*.spec.ts
```

---

### Task 1: Khung Laravel + Vue + công cụ kiểm thử + CI

**Files:**
- Create: toàn bộ skeleton Laravel 13 (`composer create-project laravel/laravel` vào thư mục tạm rồi chép vào repo, giữ `docs/`), `package.json`, `vite.config.ts`, `tsconfig.json`, `resources/js/main.ts`, `resources/js/App.vue`, `resources/views/app.blade.php`, `lang/vi/*.php`, `.github/workflows/ci.yml`, `README.md`
- Test: `tests/Feature/HealthTest.php`, `resources/js/App.spec.ts`

**Interfaces:**
- Produces: `GET /api/v1/health` → `200 {"status":"ok","time":"<ISO8601 +07:00>"}`; view `app` (thẻ `<div id="app">` + `@vite('resources/js/main.ts')`); script npm `build`, `dev`, `test` (vitest run), `e2e` (playwright test); composer script `test` (`php artisan test`).

- [ ] **Step 1:** Tạo skeleton, cài `laravel/sanctum` (`php artisan install:api`), `vue`, `vue-router`, `pinia`, `@vitejs/plugin-vue`, `tailwindcss`, `@tailwindcss/vite`, `typescript`, `vitest`, `@vue/test-utils`, `jsdom`, `@playwright/test`. Đặt `APP_LOCALE=vi`, `APP_TIMEZONE=Asia/Ho_Chi_Minh` trong `.env.example` và `config/app.php`. Trong `bootstrap/app.php` đặt `apiPrefix: 'api/v1'`.
- [ ] **Step 2: Viết test lỗi**

```php
public function test_health_endpoint_returns_ok_json(): void
{
    $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('status', 'ok')
        ->assertJsonStructure(['status', 'time']);
}
```
```ts
it('mounts App with router-view', () => { /* mount App với router giả, expect(wrapper.find('#app-root').exists()).toBe(true) */ })
```
- [ ] **Step 3:** Chạy `php artisan test --filter=HealthTest` và `npx vitest run` — FAIL.
- [ ] **Step 4:** Thêm route health; `App.vue` có `<div id="app-root"><RouterView/></div>`.
- [ ] **Step 5:** Chạy lại hai lệnh — PASS. Chạy `npm run build` — thành công.
- [ ] **Step 6:** CI GitHub Actions: job PHP 8.4 (`composer install`, `php artisan test`, `vendor/bin/pint --test`) và job Node 22 (`npm ci`, `npx vitest run`, `npm run build`).
- [ ] **Step 7:** Commit `chore: khung Laravel 13 + Vue 3 + CI`.

### Task 2: Phục vụ SPA, Docker, cấu hình Vercel

**Files:**
- Create: `routes/web.php` (fallback), `Dockerfile.vercel`, `docker/Caddyfile`, `docker-compose.yml`, `.dockerignore`, `vercel.json`, `config/database.php` (tùy chọn SSL), `docs/DEPLOYMENT.md`
- Test: `tests/Feature/SpaFallbackTest.php`

**Interfaces:**
- Consumes: view `app` (Task 1).
- Produces: mọi `GET` không bắt đầu bằng `api/`, `build/`, `images/`, `storage/`, `cron/`, `payments/`, `sanctum/` trả view `app`. Biến môi trường `DB_SSL_CA` (đường dẫn CA, rỗng = không SSL) đưa vào `PDO::MYSQL_ATTR_SSL_CA`.

- [ ] **Step 1: Viết test lỗi**

```php
public function test_deep_spa_path_returns_index_html(): void
{ $this->get('/san-pham/moc-cau-dac-biet')->assertOk()->assertSee('id="app"', false); }

public function test_unknown_api_path_returns_json_404(): void
{ $this->getJson('/api/v1/khong-ton-tai')->assertNotFound()->assertHeader('content-type', 'application/json'); }
```
- [ ] **Step 2:** Chạy — FAIL.
- [ ] **Step 3:** `Route::fallback` trả `view('app')` với điều kiện loại trừ ở trên; trong `bootstrap/app.php` ép mọi request `api/*` render lỗi dạng JSON.
- [ ] **Step 4:** Chạy — PASS.
- [ ] **Step 5:** `Dockerfile.vercel`: stage Node 22 build asset → stage `dunglas/frankenphp:1-php8.4-bookworm`, `install-php-extensions pdo_mysql intl zip gd bcmath opcache`, `composer install --no-dev --optimize-autoloader`, chép `public/build`; Caddyfile nghe `:{$PORT:80}`, root `public`, `php_server`. Lệnh khởi động chạy `php artisan config:cache && php artisan route:cache && php artisan view:cache` rồi `frankenphp run`. Biến môi trường production: `LOG_CHANNEL=stderr`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, `SESSION_SECURE_COOKIE=true`. `vercel.json` khai báo framework Container, rewrite `/(.*)` vào container.
- [ ] **Step 6:** `docker-compose.yml`: dịch vụ `app` (build `Dockerfile.vercel`, cổng 8080:80) và `mysql` (`mysql:8.4`, schema `tea_vietcone`). Kiểm tra: `docker compose up -d --build && docker compose exec app php artisan migrate --force && curl -s localhost:8080/api/v1/health` trả `"status":"ok"`, `curl -s localhost:8080/san-pham` chứa `id="app"`.
- [ ] **Step 7:** `docs/DEPLOYMENT.md`: hướng dẫn từng bước cho người dùng (nối Vercel với repo, đặt framework Container, danh sách biến môi trường, TiDB: lấy host/port 4000/user/mật khẩu, `DB_SSL_CA=/etc/ssl/certs/ca-certificates.crt`, chạy migration từ máy bằng `.env` trỏ TiDB, cron-job.org cho các endpoint `/cron/*` sẽ có ở đợt 2).
- [ ] **Step 8:** Commit `feat: phục vụ SPA, Docker FrankenPHP, cấu hình Vercel`.

### Task 3: Xác thực (FR-01, FR-30, FR-31; UC-01, UC-02, UC-34, UC-35)

**Files:**
- Create: migration sửa `users` (`phone` varchar(15) null, `role` enum `customer|admin` mặc định `customer`, `status` enum `active|locked` mặc định `active`, `locked_at`, `locked_reason`), `app/Domain/Account/Enums/{UserRole,UserStatus}.php`, `app/Http/Api/V1/Auth/{RegisterController,LoginController,LogoutController,MeController,EmailVerificationController,PasswordResetController}.php`, Requests tương ứng, `app/Http/Middleware/{EnsureEmailVerifiedJson,EnsureActiveAccount,EnsureAdmin}.php`, `app/Notifications/{VerifyEmailVi,ResetPasswordVi}.php`, `app/Http/Api/V1/Auth/UserResource.php`
- Test: `tests/Feature/Auth/{RegisterTest,LoginTest,EmailVerificationTest,PasswordResetTest}.php`

**Interfaces:**
- Produces endpoint (tất cả dưới `/api/v1`):
  - `POST auth/register` {name, email, phone, password, password_confirmation} → 201 `{data: User}`, đăng nhập luôn, gửi email xác minh.
  - `POST auth/login` {email, password, remember?} → 200 `{data: User}`; sai → 422 `errors.email`; bị khóa → 403 `code: account_locked`. Throttle 5 lần/phút theo email+IP.
  - `POST auth/logout` → 204. `GET auth/me` → 200 `{data: User}` hoặc 401.
  - `GET auth/email/verify/{id}/{hash}` (signed, hết hạn 60 phút) → redirect `302 /xac-minh-email?trang-thai=thanh-cong|that-bai|het-han`.
  - `POST auth/email/resend` (đã đăng nhập) → 202; throttle 1 lần/60 giây và 6 lần/giờ mỗi tài khoản → 429.
  - `POST auth/password/forgot` {email} → 202 luôn (không lộ email có tồn tại); `POST auth/password/reset` {token, email, password, password_confirmation} → 204; link trong email trỏ `APP_URL/dat-lai-mat-khau?token=..&email=..`.
  - `User` resource: `{id, name, email, phone, role, email_verified: bool, created_at}`.
  - Middleware alias: `verified.json`, `active`, `admin`. Nhóm route khách hàng mua sắm dùng `auth:sanctum, active, verified.json`; nhóm quản trị dùng `auth:sanctum, active, admin`.

- [ ] **Step 1: Viết test lỗi** (mỗi test một hành vi):
  - `test_register_creates_unverified_customer_and_sends_verification` — 201, `role=customer`, `email_verified=false`, `Notification::assertSentTo(VerifyEmailVi)`.
  - `test_register_rejects_duplicate_email_case_insensitive` — đã có `a@x.test`, đăng ký `A@X.test` → 422 `errors.email`.
  - `test_register_requires_password_min_8_with_letter_and_number` — `password=12345678` → 422.
  - `test_login_with_wrong_password_returns_422`, `test_locked_account_cannot_login` (403 `account_locked`), `test_login_is_throttled_after_5_attempts` (lần 6 → 429).
  - `test_verify_link_marks_email_verified` → redirect chứa `trang-thai=thanh-cong`, `email_verified_at` không null.
  - `test_verify_link_for_other_user_is_rejected` — link ký cho user A nhưng hash của email B → `that-bai`, B vẫn chưa xác minh.
  - `test_expired_verify_link_is_rejected` — `travel(61)->minutes()` → `het-han`.
  - `test_resend_is_throttled_to_once_per_minute` — lần 2 trong 60 giây → 429.
  - `test_unverified_user_gets_email_unverified_on_verified_routes` — gọi một route thử nghiệm trong nhóm `verified.json` → 403 `code=email_unverified`.
  - `test_forgot_password_returns_202_for_unknown_email`, `test_reset_password_changes_password_and_revokes_other_sessions`.
- [ ] **Step 2:** Chạy `php artisan test tests/Feature/Auth` — FAIL.
- [ ] **Step 3:** Cài đặt. Email (Notification) viết tiếng Việt, ký tên "Chè Việt Tân Cương". So sánh email bằng chữ thường (lưu chữ thường).
- [ ] **Step 4:** Chạy — PASS. Commit `feat(auth): đăng ký, xác minh email, đăng nhập, quên mật khẩu`.

### Task 4: Hồ sơ, đổi mật khẩu, sổ địa chỉ (FR-01; UC-03)

**Files:**
- Create: migration `addresses` (`user_id`, `recipient_name`, `phone`, `province_code` char(2), `province_name`, `district`, `ward`, `street`, `is_default` bool), `database/data/provinces.json` (34 tỉnh/thành sau sáp nhập 2025: mã + tên), `app/Domain/Account/{Address.php,AddressService.php,AddressPolicy.php}`, `app/Http/Api/V1/Account/{ProfileController,PasswordController,AddressController}.php`, Requests, `AddressResource`, `app/Http/Api/V1/Common/ProvinceController.php`
- Test: `tests/Feature/Account/{ProfileTest,AddressTest}.php`

**Interfaces:**
- Produces: `GET provinces` (công khai) → `[{code,name}]`; `PATCH account/profile` {name, phone}; `PUT account/password` {current_password, password, password_confirmation} → 204; `GET|POST account/addresses`, `PATCH|DELETE account/addresses/{id}`, `POST account/addresses/{id}/default`. Tối đa 10 địa chỉ mỗi khách.
- `AddressService::create(User $u, array $data): Address`, `setDefault(Address $a): void`, `delete(Address $a): void` — tất cả trong transaction khóa dòng `users` của khách.

- [ ] **Step 1: Viết test lỗi:**
  - `test_first_address_becomes_default`
  - `test_setting_default_unsets_previous_default` — đúng một địa chỉ `is_default=true`.
  - `test_deleting_default_promotes_most_recent_remaining` (quyết định: tự chọn địa chỉ cập nhật gần nhất làm mặc định).
  - `test_customer_cannot_touch_another_customers_address` → 403 (IDOR).
  - `test_phone_must_be_vietnamese_mobile` — chấp nhận `0912345678`, `+84912345678`; từ chối `12345` → 422.
  - `test_eleventh_address_is_rejected` → 422.
  - `test_change_password_requires_current_password` → 422 khi sai.
- [ ] **Step 2:** Chạy — FAIL. **Step 3:** Cài đặt. **Step 4:** Chạy — PASS.
- [ ] **Step 5:** Commit `feat(account): hồ sơ, đổi mật khẩu, sổ địa chỉ`.

### Task 5: Catalog — dữ liệu, API công khai và API quản trị (FR-02, FR-03, FR-04, FR-13; UC-04, UC-05, UC-15, UC-16)

**Files:**
- Create: migrations `categories` (`name`, `slug` unique, `description`, `image_path`, `is_active`, `sort_order`), `products` (`category_id`, `name`, `slug` unique, `name_search` (không dấu, chữ thường, index), `tea_type` enum `moc_cau|non_tom|dinh|dac_san|tuyen_chon`, `origin`, `short_description`, `description`, `taste` enum `diu|diu_nhe|dam_vua|dam|chua_xac_dinh`, `astringency` tinyint null (1–5), `purposes` json (mảng trong `uong_hang_ngay|qua_bieu`), `brewing_guide` text, `storage_guide` text, `status` enum `draft|active|inactive`, `is_featured`, `sold_count` unsigned int mặc định 0), `product_variants` (`product_id`, `sku` unique, `weight_g`, `packaging` enum `goi|hop|tui_loc|hu`, `price`, `compare_at_price` null, `status` enum `active|inactive`, `sort_order`), `product_images` (`product_id`, `path`, `alt`, `is_primary`, `sort_order`); `app/Support/VietnameseText.php` (`ascii(string): string`, `slug(string): string`); `app/Domain/Catalog/{Category,Product,ProductVariant,ProductImage}.php`, `ProductQuery.php`, `ProductAdminService.php`; `app/Http/Api/V1/Catalog/{CategoryController,ProductController}.php`; `app/Http/Api/V1/Admin/{CategoryAdminController,ProductAdminController,VariantAdminController,ProductImageAdminController}.php`; Resources; `app/Domain/Audit/{AuditLog.php,Audit.php}` + migration `audit_logs` (`actor_id`, `action`, `subject_type`, `subject_id`, `changes` json, `ip`, `created_at`).
- Test: `tests/Unit/VietnameseTextTest.php`, `tests/Feature/Catalog/{PublicCatalogTest,AdminCatalogTest}.php`

**Interfaces:**
- Produces công khai: `GET categories` → danh mục đang bật có ít nhất 1 sản phẩm hiển thị, kèm `product_count`. `GET products?q=&category=<slug>&tea_type=&min_price=&max_price=&weight=<g,g>&packaging=<goi,hop>&purpose=qua_bieu&in_stock=1&sort=price_asc|price_desc|newest|popular|relevance&page=&per_page=(≤48, mặc định 12)` → phân trang `{data:[ProductCard], meta, links}`. `ProductCard = {id, slug, name, category:{slug,name}, image, min_price, max_price, packagings[], weights[], taste, astringency, purposes[], in_stock}`. `GET products/{slug}` → `ProductDetail = ProductCard + {description, origin, brewing_guide, storage_guide, images[], variants:[{id, sku, weight_g, packaging, price, compare_at_price, available, in_stock}]}`. `GET products/{slug}/related` → tối đa 4 cùng danh mục.
- Lọc giá theo giá biến thể (sản phẩm khớp nếu có ít nhất một biến thể đang bán trong khoảng). `in_stock` lấy từ tồn khả dụng (Task 6 cung cấp `stock_levels`; trong Task 5 dùng `available = 0` khi chưa có dòng tồn). `sort=relevance` hiện bằng `popular` khi chưa đăng nhập; đợt 3 thêm cá nhân hóa.
- Hiển thị công khai khi: `products.status=active`, danh mục `is_active`, có ít nhất một biến thể `active`.
- Quản trị (`admin`): CRUD danh mục (không xóa cứng khi còn sản phẩm → 422, chỉ tắt), CRUD sản phẩm (slug tự sinh từ tên nếu trống, giữ nguyên khi sửa), CRUD biến thể (SKU duy nhất, giá > 0, đổi giá không ảnh hưởng đơn cũ), ảnh: `POST admin/products/{id}/images` (multipart, jpg/png/webp ≤ 2MB, lưu qua `Storage::disk(config('filesystems.product_images'))`), đặt ảnh chính, xóa. Mọi thao tác ghi `Audit::record(string $action, Model $subject, array $changes = [])`.

- [ ] **Step 1: Viết test lỗi:**
  - Unit: `VietnameseText::ascii('Móc câu Đặc biệt')` === `'moc cau dac biet'`; `slug('Chè Việt – Móc câu 200g')` === `'che-viet-moc-cau-200g'`.
  - `test_search_matches_without_diacritics` — `?q=moc cau` trả sản phẩm "Móc câu đặc biệt".
  - `test_price_filter_uses_variant_prices` — sản phẩm có biến thể 60.000 và 250.000; `max_price=100000` → có; `min_price=300000` → không.
  - `test_filter_by_packaging_and_purpose` — `packaging=hop&purpose=qua_bieu` chỉ trả sản phẩm có biến thể hộp và mục đích quà biếu.
  - `test_sort_price_asc_orders_by_min_price`.
  - `test_inactive_product_is_hidden_from_public_detail` — sản phẩm `inactive` hoặc thuộc danh mục tắt → 404 ở `products/{slug}` và không có trong danh sách.
  - `test_customer_cannot_access_admin_catalog` → 403; `test_admin_creates_product_with_generated_slug_and_audit_log`.
  - `test_duplicate_sku_is_rejected` → 422; `test_category_with_products_cannot_be_deleted` → 422.
- [ ] **Step 2:** Chạy — FAIL. **Step 3:** Cài đặt. **Step 4:** Chạy — PASS.
- [ ] **Step 5:** Commit `feat(catalog): danh mục, sản phẩm, biến thể, tìm kiếm và lọc`.

### Task 6: Tồn kho (FR-14; UC-19; BPM-03; quy tắc INV)

**Files:**
- Create: migrations `stock_levels` (`variant_id` unique, `on_hand` unsigned int, `reserved` unsigned int, `low_stock_threshold` mặc định 10, `updated_at`), `stock_movements` (`variant_id`, `type` enum `receive|issue|adjust|reserve|release|commit|return`, `quantity` int có dấu, `on_hand_after`, `reserved_after`, `reference_type` null, `reference_id` null, `note`, `actor_id` null, `created_at`; unique (`type`,`reference_type`,`reference_id`,`variant_id`) khi `reference_id` không null — chống ghi trùng); `app/Domain/Inventory/{StockLevel,StockMovement,InventoryService,InsufficientStock}.php`; `app/Http/Api/V1/Admin/InventoryAdminController.php`
- Test: `tests/Feature/Inventory/{InventoryServiceTest,AdminInventoryTest}.php`

**Interfaces:**
- Produces (đợt 2 dùng để giữ hàng cho đơn):
  - `InventoryService::receive(ProductVariant $v, int $qty, ?string $note, ?User $actor): StockMovement`
  - `issue(ProductVariant $v, int $qty, string $note, ?User $actor): StockMovement` — xuất hủy/hư hỏng.
  - `adjust(ProductVariant $v, int $newOnHand, string $reason, User $actor): StockMovement` — từ chối nếu `newOnHand < reserved`.
  - `reserve(array $lines /* [variant_id => qty] */, Model $reference): void` — khóa theo thứ tự `variant_id` tăng dần để tránh deadlock; thiếu hàng ném `InsufficientStock` (chứa `variant_id`, `available`) và không thay đổi gì.
  - `release(Model $reference): void`, `commit(Model $reference): void` (trừ `on_hand` và `reserved` khi xuất kho giao hàng), `restock(Model $reference, array $lines): void` (hàng hoàn). Cả bốn idempotent theo `reference` (gọi lần hai không đổi số).
  - `available(ProductVariant $v): int` = `on_hand - reserved`.
  - API quản trị: `GET admin/inventory?q=&low_stock=1` (danh sách biến thể với `on_hand`, `reserved`, `available`), `POST admin/inventory/{variant}/receive|issue|adjust`, `GET admin/inventory/{variant}/movements`.
- [ ] **Step 1: Viết test lỗi:**
  - `test_reserve_fails_atomically_when_any_line_is_short` — hai dòng, dòng 2 thiếu → ném `InsufficientStock`, dòng 1 không bị giữ.
  - `test_release_twice_is_idempotent`, `test_commit_twice_is_idempotent`, `test_restock_twice_adds_only_once`.
  - `test_adjust_below_reserved_is_rejected`.
  - `test_concurrent_like_sequential_adjustments_never_go_negative` — 50 lần `issue`/`reserve` xen kẽ ngẫu nhiên (seed cố định) trên tồn 20: không lần nào `on_hand < 0` hay `reserved > on_hand`; tổng `quantity` của movements = `on_hand` cuối. Thêm một lượt chạy trên MySQL khi `DB_CONNECTION=mysql` trong CI (job phụ dùng service mysql:8.4).
  - `test_every_change_writes_movement_with_after_values`.
  - `test_public_detail_shows_available_per_variant` — sau `reserve` 3 trên tồn 5, `products/{slug}` trả `available=2`.
- [ ] **Step 2:** Chạy — FAIL. **Step 3:** Cài đặt. **Step 4:** Chạy — PASS.
- [ ] **Step 5:** Commit `feat(inventory): tồn kho theo biến thể, sổ biến động, giữ/giải phóng hàng`.

### Task 7: Nhập dữ liệu từ Excel, đổi thương hiệu, ảnh minh họa, tài khoản mẫu (PI 4.2 — phần catalog và khách hàng)

**Files:**
- Create: `tools/excel_to_json.py`, `tools/make_product_images.py`, `database/data/{catalog.json,customers.json,ai_tests.json,orders.json}`, `public/images/products/*.jpg`, `database/seeders/{CatalogSeeder,CustomerSeeder,AdminSeeder,DatabaseSeeder}.php`, `app/Console/Commands/GrantAdmin.php`
- Test: `tests/Feature/Seed/CatalogSeederTest.php`, `tools/test_excel_to_json.py`

**Interfaces:**
- `excel_to_json.py <xlsx> <out_dir>`: đọc sheet `categories`, `products`, `customers`, `orders`, `order_items`, `payments`, `ai_tests`. Quy tắc gộp: hai dòng cùng (thương hiệu gốc, tên gốc sau khi bỏ phần "– <quy cách> – <thương hiệu>") là một sản phẩm; mỗi dòng là một biến thể giữ nguyên `sku` (TC001…TC040), `weight_g`, `packaging`, `price_vnd`, `stock`. Đổi thương hiệu: tên sản phẩm mới = tên gốc đã bỏ tên thương hiệu, thêm tiền tố danh mục khi tên trùng giữa các thương hiệu cũ (ví dụ "Móc câu đặc biệt", "Móc câu đặc biệt tuyển chọn"); mô tả viết lại theo mẫu không chứa tên thương hiệu cũ. `taste` "cần xác minh" → `chua_xac_dinh`. Không xuất `source_url` ra JSON công khai (giữ trong `catalog.json` ở khóa `_reference_source` để báo cáo trích nguồn giá tham khảo). Trong `ai_tests.json`, thay tên thương hiệu cũ trong `prompt` bằng "Chè Việt".
- Test Python: không chuỗi nào trong file JSON đầu ra chứa các tên thương hiệu cũ (trừ khóa `_reference_source`); đủ 40 SKU; số sản phẩm sau gộp nằm trong 25–40.
- `make_product_images.py`: tạo 2 ảnh 1200×1200 mỗi SKU (`TCxxx-01.jpg` bao bì mặt trước, `TCxxx-02.jpg` lá chè/chén trà), cùng phong cách (nền kem, màu bao bì theo loại chè, chữ "Chè Việt Tân Cương", tên loại, khối lượng), JPEG chất lượng 82, < 200KB.
- `CatalogSeeder`: idempotent theo `slug` và `sku`; tồn ban đầu đi qua `InventoryService::receive(..., note: 'Tồn đầu kỳ (dữ liệu thử nghiệm)')` chỉ khi biến thể chưa có `stock_levels`. `CustomerSeeder`: 80 khách `customerNNN@example.invalid`, mật khẩu ngẫu nhiên `Hash::make(Str::random(32))`, đã xác minh, mỗi khách một địa chỉ mặc định (tỉnh phân bổ đều, ưu tiên Thái Nguyên, Hà Nội). `AdminSeeder` chỉ chạy khi có `SEED_ADMIN_EMAIL` và `SEED_ADMIN_PASSWORD` trong môi trường. Lệnh `shop:grant-admin {email}` cấp quyền admin, ghi audit.
- [ ] **Step 1:** Viết test Python lỗi → chạy `python3 -m pytest tools` — FAIL → viết script → PASS. Sinh JSON và ảnh, kiểm tra thủ công 3 ảnh ngẫu nhiên.
- [ ] **Step 2: Viết test PHP lỗi:** `test_seeder_creates_40_variants_with_stock_and_no_old_brands`, `test_seeder_is_idempotent` (chạy 2 lần: số sản phẩm, biến thể, movements không đổi), `test_customer_seeder_creates_80_verified_customers`.
- [ ] **Step 3:** Chạy — FAIL. **Step 4:** Cài đặt. **Step 5:** Chạy — PASS. `docker compose exec app php artisan db:seed --force` trên MySQL thành công.
- [ ] **Step 6:** Commit `feat(seed): nhập catalog và khách hàng từ Excel, ảnh minh họa`.

(`orders.json` được tạo ở bước này nhưng chỉ dùng ở đợt 2 khi có service đặt hàng.)

### Task 8: Giao diện khung — layout, header, footer, nút chatbot nổi, hệ thống thiết kế

**Files:**
- Create: `resources/css/app.css` (Tailwind 4 `@theme`: màu `tea-900 #1F3D2B`, `tea-700 #2E5A3E`, `tea-500 #4F7F52`, `cream-50 #FAF7F0`, `cream-100 #F2EDE1`, `bronze-500 #B08D57`, `ink-900 #1C1C1A`; font `--font-display: "Lora"`, `--font-sans: "Be Vietnam Pro"`, tải từ Google Fonts có subset vietnamese), `resources/js/api/client.ts`, `resources/js/stores/{auth.ts,ui.ts}`, `resources/js/router/index.ts`, `resources/js/layouts/{ShopLayout.vue,AdminLayout.vue}`, `resources/js/components/layout/{TopBar.vue,MainHeader.vue,MainNav.vue,MobileMenu.vue,SiteFooter.vue}`, `resources/js/components/chat/{ChatLauncher.vue,ChatPanel.vue}`, `resources/js/components/ui/{BaseButton.vue,BaseInput.vue,BaseSelect.vue,PriceTag.vue,Toast.vue,EmptyState.vue,Pagination.vue}`
- Test: `resources/js/components/layout/MainHeader.spec.ts`, `resources/js/components/chat/ChatLauncher.spec.ts`, `resources/js/api/client.spec.ts`

**Interfaces:**
- `api/client.ts`: `api.get<T>(url, params?)`, `post`, `patch`, `put`, `delete`; gọi `GET /sanctum/csrf-cookie` một lần trước request ghi đầu tiên; 401 → `auth.user = null`; 419 → lấy lại CSRF và thử lại một lần; 403 `email_unverified` → chuyển `/xac-minh-email`; 422 → ném `ValidationError { errors: Record<string,string[]> }`.
- `stores/auth.ts`: `user`, `isAdmin`, `isVerified`, `fetchMe()`, `login()`, `register()`, `logout()`.
- `stores/ui.ts`: `chatOpen`, `openChat(prefill?: string)`, `closeChat()`, `cartCount` (đợt 2 nối dữ liệu).
- Router: các route của khách dùng `ShopLayout`, `/quan-tri/*` dùng `AdminLayout` với guard `isAdmin`; `/tai-khoan/*` guard đăng nhập. Tiêu đề trang đặt qua `meta.title`.
- Header 3 tầng (theo mục 9 spec): TopBar (hotline, "Miễn phí giao hàng từ …" lấy từ cấu hình ở đợt 2, "Tra cứu đơn", Đăng nhập/Đăng ký hoặc tên khách + menu), MainHeader (logo, ô tìm kiếm có gợi ý từ khóa nhanh, biểu tượng tài khoản, giỏ hàng có số lượng), MainNav (Trang chủ, Sản phẩm ▾ (danh mục), Quà biếu, Tư vấn AI, Cách pha chè, Về chúng tôi, Liên hệ; "Quản trị" khi là admin). Header dính khi cuộn; trên < 1024px gộp MainNav vào MobileMenu, ô tìm kiếm và giỏ luôn hiện.
- `ChatLauncher`: nút tròn cố định góc phải dưới, có trên mọi trang của `ShopLayout` (không hiện ở `AdminLayout`), `aria-label="Mở tư vấn chè"`; mở `ChatPanel` (ngăn 400×600 trên desktop, toàn màn hình trên điện thoại). Đợt 1, ChatPanel hiện lời chào và 4 câu hỏi gợi ý; gửi tin nhắn hiển thị "Tính năng đang được hoàn thiện" — đợt 3 thay bằng API thật.
- [ ] **Step 1: Viết test lỗi:**
  - `MainHeader` hiển thị đủ 7 mục nav theo đúng thứ tự; khi `auth.isAdmin` có thêm "Quản trị"; ô tìm kiếm submit `/san-pham?q=...`.
  - `ChatLauncher` click → `ui.chatOpen === true`, ChatPanel hiển thị; Escape đóng.
  - `client` gặp 419 thì gọi lại csrf-cookie và thử lại đúng một lần.
- [ ] **Step 2:** `npx vitest run` — FAIL. **Step 3:** Cài đặt. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(ui): layout, header 3 tầng, footer, nút chatbot nổi`.

### Task 9: Trang khách — trang chủ landing page, danh sách, chi tiết, xác thực, tài khoản

**Files:**
- Create: `resources/js/pages/{HomePage,ProductListPage,ProductDetailPage,LoginPage,RegisterPage,VerifyEmailPage,ForgotPasswordPage,ResetPasswordPage,AboutPage,ContactPage,PolicyPage,NotFoundPage}.vue`, `resources/js/pages/account/{AccountLayout,ProfilePage,PasswordPage,AddressesPage}.vue`, `resources/js/components/product/{ProductCard,ProductFilters,VariantPicker,ImageGallery,TasteMeter}.vue`, `resources/js/components/home/{HeroSection,CategoryTiles,FeaturedProducts,AiPromo,GiftByBudget,BrewingTeaser,Testimonials,Commitments}.vue`; `e2e/storefront.spec.ts`; `playwright.config.ts`
- Test: `resources/js/components/product/VariantPicker.spec.ts`, `ProductFilters.spec.ts`, `e2e/storefront.spec.ts`

**Interfaces:**
- Consumes: API Task 3–6, stores Task 8.
- Route SPA: `/`, `/san-pham`, `/san-pham/:slug`, `/qua-bieu` (= `/san-pham?purpose=qua_bieu` với tiêu đề và khối ngân sách riêng), `/dang-nhap`, `/dang-ky`, `/xac-minh-email`, `/quen-mat-khau`, `/dat-lai-mat-khau`, `/tai-khoan/ho-so`, `/tai-khoan/mat-khau`, `/tai-khoan/dia-chi`, `/ve-chung-toi`, `/lien-he`, `/chinh-sach/:slug` (`doi-tra`, `van-chuyen`, `thanh-toan`, `bao-mat`), `/:pathMatch(.*)*` → NotFound.
- Trang chủ theo thứ tự: Hero (ảnh đồi chè, tiêu đề serif, nút "Mua ngay" → `/san-pham`, "Hỏi trợ lý AI" → `ui.openChat()`), Danh mục, Sản phẩm nổi bật (`is_featured` hoặc bán chạy, 8 thẻ), khối "AI chọn chè giúp bạn" (3 câu mẫu, bấm là mở chat với câu đó), Quà biếu theo ngân sách (dưới 200k / 200–500k / trên 500k → `/qua-bieu?max_price=`), Hướng dẫn pha (teaser, đợt 3 nối dữ liệu), Đánh giá khách (nội dung mẫu, ghi chú "nội dung minh họa" trong mã), Cam kết, Footer.
- `ProductListPage`: bộ lọc đồng bộ với query string (F5 giữ nguyên bộ lọc), phân trang, trạng thái rỗng có nút "Hỏi trợ lý AI".
- `VariantPicker`: chọn khối lượng + bao bì; giá và "Còn N sản phẩm"/"Hết hàng" đổi theo biến thể; nút "Thêm vào giỏ" vô hiệu khi hết hàng (đợt 2 nối API giỏ).
- [ ] **Step 1: Viết test lỗi:**
  - `VariantPicker`: chọn biến thể 500g → hiển thị đúng giá của biến thể đó; biến thể `available=0` → nút bị vô hiệu và có chữ "Hết hàng".
  - `ProductFilters`: đổi bộ lọc → `router.replace` với query đúng; nạp trang với query → các ô lọc hiện đúng giá trị.
  - E2E (Playwright, chạy với `docker compose` đã seed): mở `/` thấy header 7 mục và nút chat; tìm "moc cau" ra kết quả; vào chi tiết, đổi biến thể thấy giá đổi; đăng ký tài khoản mới thấy trang "kiểm tra email"; F5 tại trang chi tiết vẫn hiển thị.
- [ ] **Step 2:** Chạy — FAIL. **Step 3:** Cài đặt (dùng skill `frontend-design:frontend-design` khi dựng giao diện). **Step 4:** PASS. Kiểm tra trên khung 375px và 1440px bằng Playwright screenshot.
- [ ] **Step 5:** Commit `feat(ui): trang chủ landing, danh sách và chi tiết sản phẩm, tài khoản`.

### Task 10: Trang quản trị — tổng quan khung, danh mục, sản phẩm, biến thể, ảnh, tồn kho, khách hàng

**Files:**
- Create: `resources/js/pages/admin/{DashboardPage,CategoriesPage,ProductsPage,ProductEditPage,InventoryPage,InventoryMovementsPage,CustomersPage,AuditLogPage}.vue`, `resources/js/components/admin/{DataTable,ConfirmDialog,StatCard}.vue`; backend `app/Http/Api/V1/Admin/{CustomerAdminController,AuditLogController,DashboardController}.php`
- Test: `tests/Feature/Admin/{CustomerAdminTest,DashboardTest}.php`, `e2e/admin-catalog.spec.ts`

**Interfaces:**
- `GET admin/customers?q=&status=` , `POST admin/customers/{id}/lock` {reason} (xóa toàn bộ session của khách, ghi audit), `POST admin/customers/{id}/unlock`; không cho khóa chính mình hoặc admin khác → 422.
- `GET admin/dashboard` đợt 1 trả `{products_active, variants_low_stock, customers_total, customers_new_7d}`; đợt 2 bổ sung số liệu đơn và doanh thu.
- `GET admin/audit-logs?action=&actor=`.
- [ ] **Step 1: Viết test lỗi:** `test_locking_customer_revokes_sessions_and_blocks_api` (sau khóa, request với phiên cũ → 403 `account_locked`), `test_admin_cannot_lock_admin`, `test_dashboard_counts_low_stock_variants`. E2E: admin tạo danh mục → tạo sản phẩm có 2 biến thể → nhập kho 10 → sản phẩm hiện ở `/san-pham`.
- [ ] **Step 2:** Chạy — FAIL. **Step 3:** Cài đặt. **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(admin): quản trị catalog, tồn kho, khách hàng, nhật ký`.

### Task 11: Kiểm tra cuối đợt, push và bàn giao deploy

- [ ] **Step 1:** Chạy toàn bộ: `php artisan test`, `vendor/bin/pint --test`, `npx vitest run`, `npm run build`, `npx playwright test` trên Docker — tất cả PASS; ghi số test vào `docs/PROGRESS.md` (tạo mới: bảng FR → trạng thái → test).
- [ ] **Step 2:** `git push origin main`; CI xanh.
- [ ] **Step 3:** Người dùng tự deploy lên Vercel sau khi code có trên GitHub (đã nói 19/12). Gửi người dùng đường dẫn `docs/DEPLOYMENT.md`, danh sách biến môi trường và lệnh migration + seed lên TiDB. Sau khi người dùng báo đã deploy, kiểm tra `https://<du-an>.vercel.app/api/v1/health` và trang chủ, sửa lỗi phát sinh. Không chặn đợt 2 khi chờ.
