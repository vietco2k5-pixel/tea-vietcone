# Nạp 48 sản phẩm và nút sửa: kế hoạch

> **For agentic workers:** REQUIRED SUB-SKILL: superpowers:executing-plans. Làm trong phiên này (native), như các đợt trước.

**Goal:** Cửa hàng có 48 sản phẩm đủ ảnh, đủ thông tin; quản trị viên thấy mã và nút Sửa ở từng dòng.

**Architecture:** `database/data/catalog.json` là nguồn duy nhất, mỗi sản phẩm một biến thể. `CatalogLoader` nạp dữ liệu, dùng chung cho `CatalogSeeder` và lệnh `shop:load-products`. Ảnh WebP nằm ở `public/images/products`.

**Tech Stack:** Laravel 13, Vue 3, Pillow (chỉ để nén ảnh một lần).

**Spec:** `docs/superpowers/specs/2027-01-01-nap-san-pham-va-sua-san-pham-design.md`

## Global Constraints

- Mã TC001–TC048, 104 ảnh, cạnh dài tối đa 1600 px, tên `TCxxx-NN.webp`.
- Giá và khối lượng TC041–TC048 đúng bảng trong spec; tồn ban đầu 50.
- Không ghi công dụng chữa bệnh. Không có tên hãng Hảo Đạt, Tiến Yên, Đại Gia, Hải Trà trong tên và mô tả.
- Không ghi đè sản phẩm đã có.

## Review Focus

- Chạy lệnh hai lần: không thêm gì (Task 2).
- Quản trị viên đã đổi tên, giá rồi chạy lại: giữ nguyên (Task 2).
- Sản phẩm mẫu cũ ngừng bán, hai mã chung một sản phẩm, có đơn cũ: tách thành hai, giữ `variant_id` và tồn kho (Task 2).
- Quản trị viên ngừng bán sản phẩm đã nạp rồi chạy lại: vẫn ngừng bán (Task 2).
- Sản phẩm chưa có mã nào: danh sách quản trị hiện "–", nút Sửa vẫn mở được (Task 3).

### Task 1: Ảnh và dữ liệu

**Files:** Create `public/images/products/*.webp`; Modify `database/data/catalog.json`, `tools/excel_to_json.py` (ghi chú đầu file); Test `tests/Feature/Seed/CatalogSeederTest.php`

- [ ] Test: 48 sản phẩm, 48 mã, 104 ảnh, `isMissing()` không có; mỗi sản phẩm đúng 1 biến thể và ít nhất 1 ảnh; tên ảnh bắt đầu bằng mã; mọi sản phẩm có mô tả, cách pha, bảo quản; không có "ung thư", "phóng xạ".
- [ ] Nén ảnh, sinh JSON. Mỗi sản phẩm có thêm khóa tùy chọn `origin`, `traceability`.
- [ ] Chạy test cùng Task 2, commit.

### Task 2: CatalogLoader và lệnh nạp

**Files:** Create `app/Domain/Catalog/CatalogLoader.php`, `app/Console/Commands/LoadProducts.php`, `tests/Feature/Catalog/LoadProductsTest.php`; Modify `database/seeders/CatalogSeeder.php`, `.github/workflows/db-setup.yml`

**Interfaces:** `CatalogLoader::load(): array{created: list<string>, restored: list<string>, skipped: list<string>}` (danh sách mã). Lệnh `shop:load-products`.

- [ ] Test năm trường hợp ở Review Focus (trừ dòng cuối), chạy thấy lỗi.
- [ ] Viết loader: mỗi mã một transaction; mã chưa có thì tạo; mã thuộc sản phẩm `inactive` không còn ảnh xem được thì chuyển sang sản phẩm mới, xóa sản phẩm cũ khi hết biến thể; còn lại bỏ qua. Mã khôi phục lấy giá trong JSON, giữ tồn kho.
- [ ] Quy trình "Khởi tạo CSDL" thêm ô `products` (mặc định tắt).
- [ ] Chạy test, commit.

### Task 3: Danh sách và trang sửa

**Files:** Modify `resources/js/pages/admin/ProductsPage.vue`, `ProductEditPage.vue`; Test `resources/js/pages/admin/ProductsPage.spec.ts`, `e2e/admin-catalog.spec.ts`

- [ ] Test: cột "Mã" hiện `TC001`, sản phẩm không có mã hiện "–"; `[data-test="product-edit"]` trỏ `/quan-tri/san-pham/<id>`.
- [ ] Thêm cột, nút; đổi tên mục "Biến thể" thành "Mã, khối lượng và giá".
- [ ] Xem trang khách và trang quản trị trên máy tính, điện thoại; kiểm tra ảnh ngang có bị cắt hộp không.
- [ ] Chạy toàn bộ test, pint, typecheck, build; mở PR.
