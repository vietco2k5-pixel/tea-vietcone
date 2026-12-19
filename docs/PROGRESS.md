# Tiến độ triển khai

Cập nhật: 20/12/2026, cuối đợt 1 (nền tảng). Kế hoạch các đợt nằm ở `docs/superpowers/plans/`.

## Kết quả kiểm thử đợt 1

| Bộ kiểm thử | Lệnh | Kết quả |
|---|---|---|
| PHPUnit (SQLite và MySQL 8.4 trong CI) | `php artisan test` | 102 test đạt |
| Vitest (component Vue) | `npx vitest run` | 17 test đạt |
| Kiểm tra kiểu TypeScript | `npm run typecheck` | không lỗi |
| Playwright e2e (máy tính và điện thoại) | `npx playwright test` | 13 test đạt, 1 bỏ qua có chủ đích (luồng quản trị trên điện thoại) |
| pytest (công cụ chuyển Excel) | `python3 -m pytest -q tools` | 5 test đạt |
| Định dạng mã PHP | `vendor/bin/pint --test` | đạt |

E2E chạy trên dữ liệu đã seed. Trong CI, job `php-mysql` chạy `migrate:fresh --seed` rồi Playwright; job `docker` build `Dockerfile.vercel` và kiểm tra `/api/v1/health` cùng trang SPA.

## Yêu cầu chức năng

Mã FR theo tài liệu cập nhật yêu cầu v2.0. Các mã FR-02 đến FR-05, FR-13 và FR-17 không có mô tả trong bản v2.0; nghĩa ghi dưới đây là cách dự án dùng chúng trong kế hoạch.

| Mã | Nội dung | Trạng thái | Kiểm thử |
|---|---|---|---|
| FR-01 | Đăng ký, đăng nhập, đăng xuất, hồ sơ, sổ địa chỉ, đổi và đặt lại mật khẩu | Xong | `tests/Feature/Auth/*`, `tests/Feature/Account/*`, e2e `fr01` |
| FR-30 | Xác minh email (liên kết ký, hết hạn, chống sửa id) | Xong | `EmailVerificationTest` |
| FR-31 | Gửi lại email xác minh (giới hạn tần suất) | Xong | `EmailVerificationTest` |
| FR-02 | Tìm kiếm sản phẩm, có dấu và không dấu | Xong | `PublicCatalogTest`, e2e `fr02` |
| FR-03 | Lọc theo danh mục, loại, giá, khối lượng, bao bì, còn hàng; sắp xếp | Xong | `PublicCatalogTest`, `ProductFilters.spec.ts`, e2e `fr03` |
| FR-04 | Chi tiết sản phẩm, đổi biến thể thì giá và tồn đổi theo | Xong | `PublicCatalogTest`, `VariantPicker.spec.ts`, e2e `fr04` |
| FR-13 | Quản trị danh mục, sản phẩm, biến thể, ảnh | Xong | `AdminCatalogTest`, e2e `admin-catalog` |
| FR-14 | Tồn thực tế, tồn đang giữ, tồn khả dụng, lịch sử nhập, xuất, điều chỉnh | Xong | `InventoryServiceTest`, `AdminInventoryTest` |
| FR-15 | Quản lý khách hàng (khóa, mở, thu hồi phiên) | Phần khách hàng xong; xử lý đơn ở đợt 2 | `CustomerAdminTest` |
| FR-17 | Trang tổng quan quản trị | Số liệu catalog, kho, khách xong; đơn và doanh thu ở đợt 2 | `DashboardTest` |
| FR-06, 08, 09, 10, 16, 18, 21, 23, 25, 26, 29, 33, 34 | Đặt hàng, thanh toán, đối soát, hủy, giao lại, hoàn hàng, PDF, cấu hình vận chuyển | Đợt 2 (24–30/12) | |
| FR-11, 12, 32 | Trợ lý AI chọn chè, tư vấn cách pha, lịch sử hội thoại | Đợt 3 (31/12–06/01). Đợt 1 đã có khung chat nổi trên mọi trang | `ChatLauncher.spec.ts` |

## Ngoài danh sách FR

- Trang liên hệ có form gửi tin nhắn (`POST /api/v1/contact`, giới hạn 5 lần mỗi 10 phút) và trang quản trị tin nhắn: `ContactMessageTest`, `DashboardTest`.
- Nhật ký thao tác quản trị (`GET /api/v1/admin/audit-logs`): `CustomerAdminTest::test_admin_reads_audit_log_filtered_by_action`.
- Giỏ hàng, đơn hàng của tôi, trang tư vấn toàn màn hình và trang cách pha chè đang là trang giữ chỗ, hoàn thiện ở đợt 2 và 3.
