# Kiểm tra bảo mật theo OWASP

Lệnh: `php artisan test --group=security` (PHPUnit, SQLite trong bộ nhớ). Chạy ngày 20/12/2026 lúc 07:16 (giờ Việt Nam), commit trên nhánh `dot-4-kiem-thu`. Kết quả: 9/9 test đạt, 47 phép kiểm.

| Hạng mục OWASP Top 10 | Cách kiểm | Test | Kết quả |
| --- | --- | --- | --- |
| A03 Injection (SQLi) | Gửi `' OR 1=1--`, `UNION SELECT`, `; DROP TABLE` vào ô tìm kiếm và các tham số lọc, sắp xếp, phân trang; kiểm tra không trả thêm dữ liệu và bảng `users` còn nguyên | `SqlInjectionTest::test_search_and_filters_treat_input_as_text` | Đạt |
| A03 Injection (XSS) | Lưu `<script>` và `<img onerror>` vào địa chỉ giao hàng, API trả lại đúng chuỗi dạng chữ; quét toàn bộ mã giao diện không có `v-html` hay gán `innerHTML` | `XssTest::test_user_text_is_stored_and_returned_as_text`, `XssTest::test_frontend_never_renders_raw_html` | Đạt |
| A01 Broken Access Control (CSRF) | Yêu cầu có phiên từ SPA nhưng thiếu `X-XSRF-TOKEN` bị từ chối 419, không ghi dữ liệu | `CsrfTest::test_stateful_post_without_token_is_419` | Đạt |
| A01 Broken Access Control (IDOR) | Khách B gọi đơn, phiếu PDF, địa chỉ, yêu cầu hủy, yêu cầu trả, hội thoại AI của khách A; khách thường gọi API quản trị | `IdorTest::test_other_customers_resources_are_404` | Đạt (403/404, dữ liệu không đổi) |
| A04/A07 Giới hạn tần suất | Dùng hết 60 lượt xem trước giỏ hàng (429) rồi đăng ký vẫn được: bộ đếm tách theo từng route | `RateLimitTest::test_guest_limits_are_per_route` | Đạt |
| A08 Toàn vẹn dữ liệu (webhook, IPN) | Webhook Viettel Post sai bí mật bị 403; trường dạng mảng bị 403/422; IPN MoMo có trường dạng mảng bị 400, không lỗi 500 | `ShipmentTest::test_webhook_bad_secret_403`, `ShipmentTest::test_webhook_rejects_non_scalar_fields`, `MomoTest::test_momo_ipn_rejects_non_scalar_fields` | Đạt |

Lỗi tìm thấy và đã sửa trong đợt 4:
- IPN MoMo có trường dạng mảng gây lỗi 500 (`MomoGateway::verifyIpn`). Nay bị từ chối 400.
- Webhook Viettel Post có `TOKEN` hoặc trường dữ liệu dạng mảng gây lỗi 500. Nay trả 403/422.
- Các route có giới hạn tần suất dùng chung một bộ đếm theo IP cho khách vãng lai. Nay mỗi route có bộ đếm riêng.

Ngoài các test trên, các kiểm tra sau đã có từ đợt 1–3: mật khẩu băm bằng bcrypt; liên kết xác minh email có chữ ký và hết hạn; chữ ký HMAC-SHA256 của IPN MoMo (`MomoTest::test_ipn_with_bad_signature_is_rejected`); không gửi thông tin cá nhân lên LLM (`LlmLayerTest::test_pii_is_scrubbed_before_llm`).
