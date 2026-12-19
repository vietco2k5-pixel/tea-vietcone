# Tiến độ triển khai

Cập nhật: cuối đợt 3 (trợ lý AI, kiến thức pha chè, cá nhân hóa, thống kê, Viettel Post). Kế hoạch các đợt nằm ở `docs/superpowers/plans/`.

## Kết quả kiểm thử đợt 3

| Bộ kiểm thử | Lệnh | Kết quả |
|---|---|---|
| PHPUnit | `php artisan test` | 324 test đạt |
| Vitest (component và store Vue) | `npx vitest run` | 33 test đạt |
| Kiểm tra kiểu TypeScript | `npm run typecheck` | không lỗi |
| Playwright e2e (máy tính và điện thoại) | `npx playwright test` | 19 test đạt, 3 bỏ qua có chủ đích (đặt hàng đầy đủ và lịch sử hội thoại chỉ chạy trên máy tính) |
| pytest (công cụ chuyển Excel) | `python3 -m pytest -q tools` | 5 test đạt |
| Định dạng mã PHP | `vendor/bin/pint --test` | đạt |

Playwright đợt 3 chạy trên máy phát triển với SQLite (MySQL cục bộ không chạy lúc đó), trợ lý ở chế độ theo luật.

## Đánh giá trợ lý AI (đợt 3)

Lệnh `php artisan advisor:evaluate --mode=rules`, chạy ngày 19/12/2026 trên SQLite với dữ liệu mẫu (CatalogSeeder, ShippingSeeder, TeaKnowledgeSeeder; chưa có đơn hàng mẫu), không có khóa OrcaRouter:

- Đạt 40/40 tình huống của `database/data/ai_tests.json`.
- Độ trễ xử lý trung vị 2 ms, lớn nhất 18 ms. Đây là thời gian chạy bộ luật trên máy phát triển, chưa phải số đo trên Vercel/TiDB.
- Trùng SKU với danh sách mong đợi: AI01–AI30 khớp hoàn toàn ở 18/26 ca có sản phẩm. Các ca lệch vì thứ tự xếp hạng khác (bộ luật ưu tiên điểm phù hợp rồi giá), không phải vì gợi ý sai điều kiện.
- Chế độ `auto` (có OrcaRouter) chưa chạy; sẽ đo khi có khóa trên môi trường thật.

## Kết quả kiểm thử đợt 2

| Bộ kiểm thử | Lệnh | Kết quả |
|---|---|---|
| PHPUnit | `php artisan test` | 220 test đạt |
| Vitest (component và store Vue) | `npx vitest run` | 26 test đạt |
| Kiểm tra kiểu TypeScript | `npm run typecheck` | không lỗi |
| Playwright e2e (máy tính và điện thoại) | `npx playwright test` | 14 test đạt, 2 bỏ qua có chủ đích (luồng quản trị và đặt hàng đầy đủ chỉ chạy trên máy tính) |
| pytest (công cụ chuyển Excel) | `python3 -m pytest -q tools` | 5 test đạt |
| Định dạng mã PHP | `vendor/bin/pint --test` | đạt |

E2E đặt hàng cần thêm `E2E_CUSTOMER_EMAIL/PASSWORD` (seed qua `SEED_E2E_CUSTOMER_*`) và `VIETQR_*`; CI đặt sẵn giá trị kiểm thử.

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
| FR-15 | Quản lý khách hàng (khóa, mở, thu hồi phiên) | Xong | `CustomerAdminTest` |
| FR-17 | Trang tổng quan quản trị: doanh thu 30 ngày, biểu đồ 14 ngày, đơn theo trạng thái, bán chạy, việc cần xử lý | Xong | `DashboardTest`, `RevenueBars.spec.ts` |
| FR-06 | Đặt hàng, tính phí vận chuyển và miễn phí theo cấu hình | Xong | `PlaceOrderTest`, `ShippingTest`, `CartTest`, `cart.spec.ts`, e2e `checkout` |
| FR-08 | Xác minh kết quả thanh toán, chống ghi nhận trùng, chuyển chờ đối soát | Xong (MoMo sandbox, VietQR, COD) | `PaymentCoreTest`, `MomoTest`, `VietQrTest` |
| FR-09 | Khách theo dõi trạng thái đơn, thanh toán, đối soát, giao lại, hoàn hàng | Xong | `PlaceOrderTest`, `OrderTimeline.spec.ts`, e2e `checkout` |
| FR-10 | Khách gửi yêu cầu hủy trước khi đơn được xác nhận | Xong | `CancellationTest` |
| FR-16 | Admin xử lý yêu cầu hủy; không xác nhận đơn khi còn yêu cầu hủy | Xong | `CancellationTest`, `AdminOrderFlowTest` |
| FR-18 | Admin đối soát VietQR (xác nhận chuyển khoản trước hạn hoặc qua hồ sơ đối soát) | Xong | `ConfirmTransferTest`, `ReconciliationTest`, e2e `checkout` |
| FR-21 | Phiếu bán hàng PDF chỉ khi đơn hoàn thành và đã thanh toán | Xong | `InvoicePdfTest`, e2e `checkout` |
| FR-23 | Đổi phương thức thanh toán, không gia hạn hạn thanh toán | Xong | `ChangeMethodTest` |
| FR-25 | Cấu hình khu vực giao hàng, phí, COD, ngưỡng miễn phí | Xong | `ShippingTest` |
| FR-26 | Tự kiểm tra đơn trực tuyến hết hạn: hủy hoặc chuyển chờ đối soát | Xong (kiểm tra khi xem đơn và endpoint cron có token) | `ExpiryTest` |
| FR-29 | Lưu và hiển thị lịch sử xử lý đơn, thanh toán, hủy, hoàn tiền, giao thất bại | Xong | `AdminOrderFlowTest`, `RefundTest`, `OrderTimeline.spec.ts` |
| FR-33 | Xử lý đối soát | Xong | `ReconciliationTest` |
| FR-34 | Giao thất bại, giao lại, nhận hàng hoàn, cập nhật tồn kho; trả hàng trong 3 ngày | Xong | `AdminOrderFlowTest`, `ReturnRequestTest` |
| FR-11 | Trợ lý AI chọn chè: hiểu nhu cầu tiếng Việt (gõ hoặc nói), gợi ý tối đa 3 sản phẩm còn hàng trong ngân sách, OrcaRouter có dự phòng theo luật, chặn câu hỏi riêng tư/chữa bệnh/đổi giá | Xong | `RuleExtractorTest`, `ProductMatcherTest`, `SafetyGuardTest`, `LlmLayerTest`, `AdvisorApiTest`, `EvaluatorTest`, `advisor.spec.ts`, `VoiceButton.spec.ts`, e2e `advisor` |
| FR-12 | Tư vấn cách pha, bảo quản từ kho kiến thức do quản trị viên quản lý; trang Cách pha chè | Xong | `TeaKnowledgeTest`, `AdvisorApiTest::test_brewing_question_answers_from_knowledge_and_is_saved`, e2e `advisor` |
| FR-32 | Lưu, xem lại, tiếp tục, xóa hội thoại của khách đăng nhập; thẻ sản phẩm cũ hiện giá và tồn hiện tại | Xong | `AdvisorApiTest`, e2e `advisor` |
| FR-17 (thống kê) | Thống kê theo khoảng ngày (doanh thu, danh mục, phương thức, tỷ lệ hủy, trợ lý AI), xuất CSV; quản trị xem hội thoại AI | Xong | `ReportTest`, `AdvisorAdminTest` |
| Cá nhân hóa | Sắp xếp "Phù hợp với bạn" và điểm cộng gợi ý theo lịch sử xem, mua 90 ngày | Xong | `PersonalizationTest` |
| Vận chuyển | Bàn giao tạo vận đơn Viettel Post (Dev/Test), webhook trạng thái, mô phỏng khi chưa có tài khoản, hành trình trên trang đơn | Xong (chưa thử với tài khoản Dev/Test thật; bảng mã trạng thái cần đối chiếu tài liệu chính thức) | `ShipmentTest` |

## Ngoài danh sách FR

- Trang liên hệ có form gửi tin nhắn (`POST /api/v1/contact`, giới hạn 5 lần mỗi 10 phút) và trang quản trị tin nhắn: `ContactMessageTest`, `DashboardTest`.
- Nhật ký thao tác quản trị (`GET /api/v1/admin/audit-logs`): `CustomerAdminTest::test_admin_reads_audit_log_filtered_by_action`.
- Email thông báo đặt hàng và đổi trạng thái (gửi sau khi giao dịch CSDL hoàn tất, lỗi email không làm hỏng đơn): `OrderMailTest`.
- Dữ liệu mẫu 100 đơn đủ 11 trạng thái, tạo qua đúng các dịch vụ nghiệp vụ (ngày đặt 12–26/11/2026 theo dữ liệu gốc): `OrderSeederTest`.
- Trang tư vấn toàn màn hình và trang cách pha chè vẫn là trang giữ chỗ, hoàn thiện ở đợt 3.
