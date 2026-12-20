::: ngat-phan arabic
:::

# MỞ ĐẦU {-}

## Lý do chọn đề tài

Chè là một trong những sản phẩm nông nghiệp tiêu biểu của tỉnh Thái Nguyên. Theo số liệu được Tạp chí Công Thương tổng hợp, toàn tỉnh có trên 22.000 ha chè với sản lượng chè búp tươi hơn 265.000 tấn mỗi năm, chiếm khoảng 18% diện tích và 24% sản lượng chè của cả nước [2]. Trong đó, vùng chè Tân Cương (thành phố Thái Nguyên) là vùng chè đặc sản lâu đời, sản phẩm chè mang tên "Tân Cương" đã được bảo hộ chỉ dẫn địa lý theo Luật Sở hữu trí tuệ [3], [4].

Song song với đó, thương mại điện tử tại Việt Nam tăng trưởng nhanh. Báo cáo Chỉ số Thương mại điện tử Việt Nam (EBI) 2025 của Hiệp hội Thương mại điện tử Việt Nam ước tính quy mô thương mại điện tử năm 2024 đạt khoảng 32 tỷ USD, tăng khoảng 27% so với năm trước [1]. Người mua ngày càng quen với việc tìm hiểu, so sánh và đặt mua sản phẩm qua mạng, kể cả với các mặt hàng đặc sản như chè.

Tuy vậy, khi khảo sát các kênh bán chè Tân Cương trực tuyến (trình bày ở Chương 2), có thể thấy dù nhiều cơ sở sản xuất đã có website với giỏ hàng, việc tư vấn vẫn diễn ra thủ công qua điện thoại, Zalo hay Messenger, các phương thức thanh toán trực tuyến như ví điện tử hay mã QR hầu như chưa được tích hợp. Khách hàng ít kinh nghiệm thường khó phân biệt các loại chè (nõn tôm, móc câu, trà đinh…), không biết chọn khối lượng, quy cách đóng gói nào phù hợp với ngân sách và mục đích (uống hằng ngày hay làm quà biếu), cũng như cách pha và bảo quản đúng. Việc tư vấn hiện chủ yếu do người bán trả lời thủ công, không có mặt 24/7 và khó nhất quán.

Sự phát triển của các mô hình ngôn ngữ lớn (LLM), nay có thể gọi qua các dịch vụ định tuyến tương thích chuẩn OpenAI như OrcaRouter [12], mở ra khả năng xây dựng trợ lý tư vấn hiểu câu hỏi tự nhiên của khách hàng. Tuy nhiên, nếu để LLM tự trả lời, mô hình có thể "bịa" ra sản phẩm, giá bán hoặc chính sách không có thật [14]. Vì vậy cần một cách tích hợp kết hợp khả năng hiểu ngôn ngữ của LLM với dữ liệu sản phẩm, giá và tồn kho thật trong cơ sở dữ liệu của cửa hàng.

Xuất phát từ thực tế trên, em lựa chọn đề tài **"Xây dựng website thương mại điện tử kinh doanh chè Tân Cương Thái Nguyên tích hợp AI Chatbot tư vấn và gợi ý sản phẩm"** làm đồ án tốt nghiệp.

## Mục tiêu của đề tài

### Mục tiêu tổng quát

Xây dựng website thương mại điện tử kinh doanh sản phẩm chè Tân Cương Thái Nguyên, tích hợp trí tuệ nhân tạo nhằm hỗ trợ khách hàng tìm kiếm, được tư vấn và lựa chọn sản phẩm phù hợp với nhu cầu, sở thích và ngân sách; đồng thời hỗ trợ mua sắm, thanh toán đa phương thức và quản lý đơn hàng trực tuyến.

### Mục tiêu cụ thể

Các mục tiêu cụ thể được xây dựng bám theo các chỉ số năng lực (PI) trong đề cương đồ án, trình bày trong [@bang:muc-tieu].

Bảng: Mục tiêu cụ thể và chỉ số PI tương ứng {#bang:muc-tieu widths=2,9,4}

| PI | Mục tiêu cụ thể | Vị trí trong báo cáo |
|---|---|---|
| 1.1 | Khảo sát quy trình kinh doanh chè; mô hình hóa quy trình tư vấn, đặt hàng, thanh toán, xử lý đơn bằng BPMN 2.0 | Chương 2, mục 2.1–2.2 |
| 1.2 | Xây dựng bảng yêu cầu chức năng và phi chức năng | Chương 2, mục 2.3 |
| 1.3 | Xây dựng sơ đồ Use Case tổng quát, theo phân hệ và đặc tả Use Case | Chương 2, mục 2.4 |
| 2.1 | Thiết kế các sơ đồ UML và mô hình cơ sở dữ liệu | Chương 3, mục 3.2–3.3 |
| 2.2 | Thiết kế kiến trúc gồm Web Client, Web API, CSDL, dịch vụ AI và thanh toán | Chương 3, mục 3.1 |
| 2.3 | Thiết kế mockup giao diện khách hàng và quản trị, gồm chatbot, đặt hàng, thanh toán, mã QR | Chương 3, mục 3.6 |
| 3.1–3.4 | Xây dựng CSDL MySQL, các thành phần theo kiến trúc, các chức năng chính và yêu cầu phi chức năng | Chương 4, mục 4.1–4.4 |
| 4.1 | Triển khai website lên môi trường cloud, cấu hình dịch vụ AI và thanh toán thử nghiệm | Chương 4, mục 4.2 |
| 4.2 | Tạo 30–50 sản phẩm, 50–100 khách hàng và đơn hàng, 30–50 tình huống AI, 20–30 giao dịch thanh toán | Chương 4, mục 4.3 |

## Đối tượng và phạm vi nghiên cứu

**Đối tượng nghiên cứu** gồm: quy trình kinh doanh, tư vấn và bán chè Tân Cương qua kênh trực tuyến; các công nghệ phát triển ứng dụng web theo kiến trúc REST API kết hợp ứng dụng trang đơn (Laravel, Vue 3, Tailwind CSS, MySQL/TiDB); mô hình ngôn ngữ lớn gọi qua OrcaRouter và cách kết hợp với dữ liệu nghiệp vụ; các phương thức thanh toán COD, ví MoMo (môi trường thử nghiệm) và chuyển khoản qua mã VietQR; kết nối đơn vị vận chuyển Viettel Post ở môi trường thử nghiệm.

**Phạm vi nghiên cứu**:

- Hệ thống phục vụ hai nhóm người dùng: khách hàng mua lẻ và quản trị viên cửa hàng.
- Dữ liệu sản phẩm, khách hàng, đơn hàng là dữ liệu mô phỏng có cấu trúc giống thực tế, mang thương hiệu giả định "Chè Việt Tân Cương"; ảnh sản phẩm là ảnh minh họa.
- Thanh toán MoMo dùng môi trường Sandbox; VietQR dùng dịch vụ tạo ảnh mã QR theo thông tin tài khoản nhận, không kết nối ngân hàng để tự động đối soát.
- Chatbot tư vấn bằng tiếng Việt, gợi ý trong danh mục sản phẩm của cửa hàng và hướng dẫn pha, bảo quản chè; không đưa ra lời khuyên y tế.
- Kết nối Viettel Post chỉ dùng môi trường Dev/Test của đơn vị vận chuyển; khi chưa có tài khoản thử nghiệm, hệ thống chạy chế độ mô phỏng. Phí giao hàng khách trả vẫn theo khu vực do quản trị viên cấu hình.
- Nhập câu hỏi bằng giọng nói dùng khả năng nhận dạng tiếng nói sẵn có của trình duyệt (Web Speech API), chỉ hoạt động trên trình duyệt hỗ trợ.

## Phương pháp nghiên cứu và công cụ

Đồ án sử dụng các phương pháp sau:

- **Khảo sát qua nguồn công khai**: tìm hiểu website, sàn TMĐT của các cơ sở kinh doanh chè Tân Cương; tổng hợp tài liệu về thị trường TMĐT và ngành chè Thái Nguyên.
- **Phân tích và thiết kế hướng đối tượng**: mô hình hóa nghiệp vụ bằng BPMN 2.0 [5], phân tích và thiết kế bằng UML [6].
- **Phát triển lặp theo đợt, kiểm thử tự động**: mỗi chức năng được viết kèm kiểm thử tự động (PHPUnit cho máy chủ, Vitest cho giao diện, Playwright cho luồng đầu–cuối); toàn bộ kiểm thử chạy lại trên hệ thống tích hợp liên tục (GitHub Actions) sau mỗi thay đổi.
- **Thực nghiệm và đánh giá**: chạy bộ 40 tình huống tư vấn ở chế độ theo luật và chế độ có mô hình ngôn ngữ; chạy kịch bản 24 giao dịch thanh toán thử nghiệm; kiểm thử bảo mật theo OWASP và đo tải nhẹ.

Các công cụ và công nghệ chính được liệt kê trong [@bang:cong-cu].

Bảng: Công cụ và công nghệ sử dụng {#bang:cong-cu widths=4,4,8}

| Nhóm | Công cụ / phiên bản | Mục đích |
|---|---|---|
| Máy chủ | PHP 8.4, Laravel 13, Laravel Sanctum | REST API `/api/v1`, xác thực phiên cho ứng dụng trang đơn |
| Giao diện | Vue 3, TypeScript, Pinia, Vue Router, Tailwind CSS 4, Vite | Ứng dụng trang đơn cho khách hàng và quản trị viên |
| Cơ sở dữ liệu | TiDB Cloud (triển khai), MySQL 8.4 (CI), SQLite (máy phát triển) | Lưu trữ dữ liệu nghiệp vụ |
| Trí tuệ nhân tạo | OrcaRouter (API tương thích OpenAI, mô hình `orcarouter/free`) | Trích tiêu chí từ câu hỏi, viết lời tư vấn |
| Thanh toán | MoMo Sandbox, VietQR | Thanh toán ví điện tử, mã QR chuyển khoản |
| Vận chuyển | Viettel Post (môi trường Dev/Test) | Tạo vận đơn, nhận trạng thái giao hàng |
| Triển khai | Vercel Container Runtime, FrankenPHP, Docker, GitHub | Chạy ứng dụng trên cloud từ kho mã nguồn |
| Kiểm thử | PHPUnit, Vitest, Playwright, autocannon, Laravel Pint | Kiểm thử tự động, đầu–cuối, đo tải, chuẩn hóa mã |
| Mô hình hóa | Mermaid, Python (matplotlib) | Vẽ sơ đồ UML, BPMN, ERD (ERD sinh từ cấu trúc CSDL thật) |
| Soạn thảo | Visual Studio Code, Microsoft Word | Viết mã và trình bày báo cáo |

## Kế hoạch thực hiện

Đồ án được thực hiện trong 10 tuần, từ ngày 12/11/2026 đến ngày 21/01/2027, theo kế hoạch trong đề cương ([@bang:ke-hoach], [@hinh:gantt]).

Bảng: Kế hoạch thực hiện đồ án theo tuần {#bang:ke-hoach widths=1.5,3,6,7}

| Tuần | Thời gian | Công việc | Kết quả |
|---|---|---|---|
| 1 | 12/11 – 18/11/2026 | Khảo sát và phân tích yêu cầu | Thu thập dữ liệu mẫu, sơ đồ BPMN quy trình |
| 2 | 19/11 – 25/11/2026 | Phân tích và đặc tả yêu cầu | Bảng FR, NFR; sơ đồ và đặc tả Use Case |
| 3 | 26/11 – 02/12/2026 | Thiết kế hệ thống | Sơ đồ lớp, tuần tự, hoạt động; kiến trúc |
| 4 | 03/12 – 09/12/2026 | Thiết kế CSDL và giao diện | Mô hình CSDL; mockup giao diện chính |
| 5 | 10/12 – 16/12/2026 | Xây dựng CSDL và cấu trúc hệ thống | CSDL MySQL; khung ứng dụng, đăng nhập, phân quyền |
| 6 | 17/12 – 23/12/2026 | Quản lý sản phẩm và mua hàng | Danh mục, sản phẩm, tồn kho, tìm kiếm, giỏ hàng, đặt hàng |
| 7 | 24/12 – 30/12/2026 | Quản lý đơn hàng và thanh toán | Theo dõi đơn; COD, MoMo thử nghiệm, VietQR |
| 8 | 31/12/2026 – 06/01/2027 | Tích hợp AI Chatbot | Tư vấn theo nhu cầu, ngân sách, khẩu vị, bao bì; hướng dẫn pha chè |
| 9 | 07/01 – 13/01/2027 | Kiểm thử và hoàn thiện | Kiểm thử bán hàng, thanh toán, AI; sửa lỗi |
| 10 | 14/01 – 21/01/2027 | Triển khai và hoàn thiện đồ án | Website trên cloud; báo cáo, hướng dẫn sử dụng, demo |

![Biểu đồ Gantt kế hoạch thực hiện đồ án](../hinh/so-do/gantt.png){#hinh:gantt width=15}

## Bố cục báo cáo

Ngoài phần Mở đầu, Kết luận, Tài liệu tham khảo và Phụ lục, báo cáo gồm bốn chương:

- **Chương 1. Cơ sở lý thuyết**: trình bày đặc thù kinh doanh chè trên môi trường TMĐT và các công nghệ chính được sử dụng: BPMN, UML, kiến trúc REST và ứng dụng trang đơn, Laravel và Vue 3, MySQL/TiDB, mô hình ngôn ngữ lớn và mô hình tư vấn lai, thanh toán MoMo và VietQR, bảo mật web và nền tảng triển khai Vercel.
- **Chương 2. Khảo sát và phân tích hệ thống**: khảo sát hiện trạng, mô hình hóa quy trình nghiệp vụ bằng BPMN, xác định yêu cầu chức năng, phi chức năng, quy tắc nghiệp vụ, xây dựng sơ đồ và đặc tả Use Case.
- **Chương 3. Thiết kế hệ thống**: thiết kế kiến trúc, các sơ đồ UML, cơ sở dữ liệu, giao diện lập trình, bảo mật, module AI và mockup giao diện.
- **Chương 4. Triển khai**: môi trường cài đặt, triển khai lên cloud, dữ liệu thử nghiệm, kết quả giao diện, kiểm thử, đánh giá kết quả theo chỉ số PI, hạn chế và hướng phát triển.
