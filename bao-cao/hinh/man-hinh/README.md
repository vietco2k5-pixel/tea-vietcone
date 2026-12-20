# Ảnh màn hình cho báo cáo

Sinh bằng `SCREENSHOTS=1 npx playwright test e2e/screenshots.spec.ts --workers=1` (Chromium; máy tính 1440×900, điện thoại Pixel 7), chụp ngày 20/12/2026 trên bản chạy cục bộ (FrankenPHP, SQLite đã seed dữ liệu mẫu). Trợ lý AI chạy ở chế độ theo luật vì bản cục bộ không đặt khóa OrcaRouter.

| Ảnh | Màn hình | FR / UC liên quan | Thiết bị |
| --- | --- | --- | --- |
| 01-trang-chu | Trang chủ | FR-02 | máy tính, điện thoại |
| 02-danh-sach-san-pham | Danh sách sản phẩm, lọc theo loại chè móc câu | FR-02, FR-03 | máy tính, điện thoại |
| 03-chi-tiet-san-pham | Chi tiết sản phẩm, chọn biến thể | FR-04 | máy tính, điện thoại |
| 04-gio-hang | Giỏ hàng | FR-06 | máy tính, điện thoại |
| 05-dat-hang | Đặt hàng: địa chỉ, phí vận chuyển, phương thức thanh toán | FR-06, FR-25 | máy tính, điện thoại |
| 06-thanh-toan-vietqr | Thanh toán VietQR có mã QR và đồng hồ đếm ngược | FR-08, FR-18 | máy tính |
| 07-don-cua-toi | Danh sách đơn của khách | FR-09 | máy tính, điện thoại |
| 07b-chi-tiet-don-khach | Chi tiết đơn của khách, lịch sử trạng thái | FR-09, FR-29 | máy tính, điện thoại |
| 08-dang-nhap | Đăng nhập | FR-01 | máy tính, điện thoại |
| 09-dang-ky | Đăng ký | FR-01, FR-30 | máy tính, điện thoại |
| 10-cach-pha-che | Cách pha chè (kho kiến thức) | FR-12 | máy tính, điện thoại |
| 11-tro-ly-tu-van | Trang tư vấn AI, lịch sử hội thoại, thẻ gợi ý | FR-11, FR-32 | máy tính, điện thoại |
| 12-khung-chat-noi | Nút chat nổi đang mở với gợi ý | FR-11 | máy tính, điện thoại |
| 20-quan-tri-tong-quan | Quản trị: tổng quan | FR-17 | máy tính |
| 21-quan-tri-san-pham | Quản trị: sản phẩm | FR-13 | máy tính |
| 22-quan-tri-ton-kho | Quản trị: tồn kho | FR-14 | máy tính |
| 23-quan-tri-don-hang | Quản trị: danh sách đơn | FR-15 | máy tính |
| 24-quan-tri-chi-tiet-don | Quản trị: chi tiết đơn và thao tác | FR-15, FR-16, FR-34 | máy tính |
| 25-quan-tri-doi-soat | Quản trị: đối soát thanh toán | FR-18, FR-33 | máy tính |
| 26-quan-tri-khach-hang | Quản trị: khách hàng | FR-15 | máy tính |
| 27-quan-tri-thong-ke | Quản trị: thống kê tháng 11/2026 | FR-17 | máy tính |
| 28-quan-tri-kien-thuc | Quản trị: kiến thức chè | FR-12 | máy tính |
| 29-quan-tri-hoi-thoai-ai | Quản trị: hội thoại AI | FR-17, FR-32 | máy tính |
| 30-quan-tri-van-chuyen | Quản trị: khu vực giao hàng, phí, COD | FR-25 | máy tính |
