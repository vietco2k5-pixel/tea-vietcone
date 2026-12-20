# KẾT LUẬN VÀ HƯỚNG PHÁT TRIỂN {-}

## Kết quả đạt được

Đồ án đã xây dựng thành công website thương mại điện tử "Chè Việt Tân Cương" kinh doanh chè Tân Cương Thái Nguyên, tích hợp trợ lý tư vấn và gợi ý sản phẩm bằng AI. Các kết quả chính gồm:

**Về phân tích và thiết kế:**

- Khảo sát bốn website bán chè Tân Cương, chỉ ra các hạn chế về tư vấn thủ công, quản lý biến thể và thanh toán trực tuyến.
- Mô hình hóa 8 quy trình nghiệp vụ bằng BPMN 2.0; xác định 34 yêu cầu chức năng, 12 yêu cầu phi chức năng có tiêu chí đo và 17 quy tắc nghiệp vụ.
- Xây dựng sơ đồ Use Case tổng quát, 4 sơ đồ phân hệ, danh mục 37 Use Case và 11 đặc tả chi tiết.
- Thiết kế kiến trúc phân tầng, cơ sở dữ liệu 29 bảng (21 bảng nghiệp vụ), sơ đồ lớp, sơ đồ tuần tự và biểu đồ trạng thái đơn hàng, thanh toán.

**Về cài đặt:**

- Website hoàn chỉnh trên Laravel 13, PHP 8.4, MySQL 8.4 với 81 route, gồm đầy đủ chức năng tài khoản, sản phẩm theo biến thể, giỏ hàng, đặt hàng, theo dõi và hủy đơn, trả hàng, quản trị sản phẩm, tồn kho, khách hàng, đơn hàng, phí giao hàng và thống kê. 29/34 yêu cầu chức năng đã được triển khai.
- Thanh toán đa phương thức: COD có phiếu thu, MoMo Sandbox có xác thực IPN bằng chữ ký HMAC-SHA256, chuyển khoản kèm mã VietQR; quy trình đối soát xử lý cả giao dịch quá hạn, tiền đến muộn và hoàn tiền.
- Module tư vấn AI theo mô hình lai: Gemini hiểu câu hỏi và viết lời tư vấn, còn việc chọn sản phẩm do truy vấn cơ sở dữ liệu đảm nhận, kèm kiểm tra đầu ra và chế độ dự phòng theo quy tắc. Kết quả 39/40 tình huống đúng ràng buộc, không bịa sản phẩm hay giá, độ trễ trung vị 3,9 giây.
- Tính đúng đắn dữ liệu được bảo đảm bằng giao dịch có khóa bản ghi, tồn kho hai đại lượng, ảnh chụp dữ liệu đơn hàng và khóa chống thao tác trùng.
- 117 ca kiểm thử tự động đều đạt; 10/10 kiểm tra bảo mật đạt; dữ liệu thử nghiệm đáp ứng yêu cầu của đề cương (32 sản phẩm, 80 khách hàng, 100 đơn hàng, 40 tình huống AI, 75 giao dịch thanh toán).
- Cấu hình triển khai lên Vercel với cơ sở dữ liệu TiDB Cloud.

**Về bản thân:** qua đồ án, em đã vận dụng được quy trình phát triển phần mềm từ khảo sát, phân tích, thiết kế đến cài đặt và kiểm thử; nắm vững framework Laravel, kỹ thuật xử lý đồng thời trong cơ sở dữ liệu, tích hợp cổng thanh toán và cách đưa mô hình ngôn ngữ lớn vào ứng dụng thực tế một cách an toàn.

## Hạn chế

- Bốn Use Case chưa được triển khai: nhập yêu cầu bằng giọng nói, xuất phiếu bán hàng PDF, kết nối Viettel Post và đổi phương thức thanh toán; hoàn tiền mới được ghi nhận thủ công, chưa gọi API hoàn tiền của MoMo.
- Chatbot chưa trả lời tốt câu hỏi so sánh giữa các sản phẩm; tiêu chí xếp hạng ưu tiên giá gần ngân sách, khác với đáp án mẫu ưu tiên giá thấp.
- Xác nhận chuyển khoản còn dựa vào quản trị viên đối chiếu sao kê, chưa kết nối API ngân hàng.
- Hiệu năng khi tải đồng thời chưa được đo; chưa gửi các header bảo mật như `X-Frame-Options`, `Strict-Transport-Security`.
- Môi trường demo trên Vercel không lưu được ảnh tải lên lâu dài (hệ thống tệp tạm thời) và dùng tài khoản quản trị của TiDB cho mục đích trình diễn.
- Dữ liệu sản phẩm, ảnh sản phẩm là dữ liệu minh họa, chưa phải dữ liệu của một cơ sở kinh doanh cụ thể.

## Hướng phát triển

1. Hoàn thiện các Use Case mở rộng: tìm kiếm bằng giọng nói, phiếu bán hàng PDF, tích hợp đơn vị vận chuyển, đổi phương thức thanh toán, hoàn tiền qua API MoMo.
2. Mở rộng chatbot: thêm ý định so sánh sản phẩm, hội thoại nhiều lượt có ngữ cảnh, kết hợp lịch sử mua hàng (khi khách đồng ý) để cá nhân hóa gợi ý.
3. Tự động đối soát chuyển khoản qua dịch vụ thông báo biến động số dư của ngân hàng hoặc cổng thanh toán.
4. Chuyển ảnh sản phẩm sang dịch vụ lưu trữ đối tượng, tạo người dùng CSDL riêng có quyền hạn tối thiểu, bổ sung header bảo mật, đo và tối ưu hiệu năng.
5. Làm việc với một hợp tác xã hoặc cơ sở sản xuất chè Tân Cương để đưa hệ thống vào sử dụng với dữ liệu thật.
