# Chương 2. Khảo sát và phân tích hệ thống

Chương này khảo sát hiện trạng kinh doanh chè Tân Cương qua kênh trực tuyến, mô hình hóa các quy trình nghiệp vụ bằng BPMN 2.0, xác định yêu cầu chức năng, phi chức năng, quy tắc nghiệp vụ, sau đó xây dựng sơ đồ và đặc tả Use Case. Các nội dung tương ứng với chỉ số PI 1.1, 1.2 và 1.3 của đề cương.

## Khảo sát hiện trạng

### Phương pháp khảo sát

Do đồ án không có cơ sở kinh doanh đối tác, việc khảo sát được thực hiện **qua nguồn công khai**: truy cập website bán chè Tân Cương của các cơ sở sản xuất, ghi nhận mô hình kinh doanh và các tính năng của website (danh mục, cách hiển thị giá, giỏ hàng, phương thức thanh toán, kênh đặt hàng, nội dung hướng dẫn). Báo cáo chỉ tổng hợp tính năng, không sao chép nội dung, hình ảnh của các website. Để tránh nhầm lẫn với thương hiệu của sản phẩm trong hệ thống, các cơ sở được ký hiệu A, B, C, D. Thời điểm khảo sát là ngày 18/12/2026; trong năm địa chỉ được chọn, một địa chỉ không truy cập được nên còn bốn cơ sở được đưa vào tổng hợp.

### Kết quả khảo sát

Kết quả khảo sát được tổng hợp trong [@bang:khao-sat].

Bảng: Kết quả khảo sát website bán chè Tân Cương {#bang:khao-sat widths=3.6,3.1,3.1,3.1,3.1}

| Tiêu chí | Cơ sở A | Cơ sở B | Cơ sở C | Cơ sở D |
|---|---|---|---|---|
| Nền tảng website | WordPress + WooCommerce | Hệ quản trị nội dung riêng | WordPress + WooCommerce | WordPress + WooCommerce |
| Phân loại theo loại chè (nõn tôm, móc câu, đinh…) | Có | Có | Có | Có |
| Công khai giá bán | Có, theo gói | Có, đơn vị chưa thống nhất | Có, theo gói | Có, theo gói và theo kg |
| Chọn khối lượng, quy cách trên cùng trang | Chưa thấy | Không, mỗi cỡ là một sản phẩm | Không | Có (100 g / 200 g) |
| Giỏ hàng, đặt hàng trực tuyến | Có | Một phần | Có | Có |
| Phương thức thanh toán nêu rõ | Không nêu cụ thể | Không nêu | Không nêu | COD, chuyển khoản |
| Ví điện tử, mã QR thanh toán | Không | Không | Không | Không |
| Kênh tư vấn | Điện thoại, Zalo, Messenger | Điện thoại, Zalo, Messenger, Viber | Hotline | Điện thoại, Zalo |
| Chatbot tư vấn tự động | Không | Không | Không | Không |
| Hướng dẫn pha, bảo quản | Có | Chưa thấy | Chưa thấy | Có, chi tiết |
| Tìm kiếm, lọc sản phẩm | Tìm kiếm, sắp xếp | Tìm kiếm | Tìm kiếm, sắp xếp | Tìm kiếm, lọc theo giá, vị, khối lượng |

### Đánh giá và hệ quả thiết kế

Từ kết quả khảo sát, có thể rút ra một số nhận xét:

1. Các cơ sở đều đã có website và phân loại sản phẩm theo loại chè, phần lớn có giỏ hàng. Tuy nhiên **việc tư vấn vẫn hoàn toàn thủ công** qua điện thoại, Zalo, Messenger; không cơ sở nào có chatbot tư vấn tự động.
2. **Biến thể sản phẩm** (khối lượng, quy cách) thường được tách thành các sản phẩm riêng hoặc chỉ ghi trong mô tả, khiến khách khó so sánh và quản lý tồn kho thiếu chính xác.
3. **Thanh toán trực tuyến** còn hạn chế: chưa thấy cơ sở nào tích hợp ví điện tử hay mã QR, phương thức thanh toán thường không được nêu rõ.
4. Nội dung **hướng dẫn pha và bảo quản** có ở một số website nhưng nằm rải rác trong trang sản phẩm, không tra cứu được theo câu hỏi.

Các nhận xét trên dẫn tới những quyết định thiết kế cho hệ thống: quản lý sản phẩm theo biến thể (SKU) với giá và tồn kho riêng; tích hợp chatbot tư vấn chỉ gợi ý sản phẩm thật còn hàng; hỗ trợ COD, MoMo và chuyển khoản qua mã VietQR với quy trình đối soát rõ ràng; xây dựng kho kiến thức pha chè có cấu trúc để chatbot trả lời.

## Mô hình hóa quy trình nghiệp vụ

### Các tác nhân của hệ thống

Các tác nhân tham gia vào hệ thống được mô tả trong [@bang:tac-nhan].

Bảng: Các tác nhân của hệ thống {#bang:tac-nhan widths=4,12}

| Tác nhân | Mô tả |
|---|---|
| Khách vãng lai | Người truy cập chưa đăng nhập; được xem, tìm kiếm sản phẩm, hỏi trợ lý tư vấn (gõ hoặc nói), đọc hướng dẫn pha chè, đăng ký và đăng nhập |
| Khách hàng | Người đã đăng ký và xác minh email; được quản lý giỏ hàng, đặt hàng, thanh toán, đổi phương thức thanh toán, theo dõi, hủy và trả đơn, tải phiếu bán hàng, xem lịch sử tư vấn |
| Quản trị viên | Nhân viên cửa hàng; quản lý danh mục, sản phẩm, tồn kho, khu vực giao hàng, khách hàng, xử lý đơn và vận chuyển, đối soát và hoàn tiền, quản lý kiến thức pha chè, xem thống kê và nhật ký thao tác |
| MoMo Sandbox | Hệ thống thanh toán bên ngoài; xử lý giao dịch ví và gửi thông báo kết quả (IPN) |
| OrcaRouter | Dịch vụ mô hình ngôn ngữ lớn; trích xuất tiêu chí từ câu hỏi và viết lời tư vấn |
| Viettel Post | Đơn vị vận chuyển (môi trường Dev/Test); tạo vận đơn và gửi trạng thái giao hàng qua webhook |
| Hệ thống hẹn giờ (cron) | Tác nhân hệ thống định kỳ xử lý các đơn quá hạn thanh toán |

### Quy trình đặt hàng và thanh toán

Quy trình đặt hàng và thanh toán ([@hinh:bpmn-dat-hang]) gồm ba nhánh theo phương thức khách chọn. Đơn COD chuyển thẳng sang chờ quản trị viên xác nhận. Đơn MoMo chỉ được coi là đã thanh toán khi hệ thống nhận IPN có chữ ký hợp lệ hoặc truy vấn MoMo thấy giao dịch thành công. Đơn VietQR được xác nhận khi quản trị viên đối chiếu sao kê theo mã đơn ghi trong nội dung chuyển khoản. Các bước chính được mô tả trong [@bang:qt-dat-hang].

![Quy trình đặt hàng và thanh toán](../hinh/so-do/bpmn_dat_hang.png){#hinh:bpmn-dat-hang width=15.5}

Bảng: Mô tả các bước quy trình đặt hàng và thanh toán {#bang:qt-dat-hang widths=1,3.5,11.5}

| Bước | Thực hiện | Mô tả |
|---|---|---|
| 1 | Khách hàng | Chọn biến thể (khối lượng, quy cách), số lượng (tối đa 99 mỗi dòng và không vượt tồn khả dụng) và thêm vào giỏ hàng |
| 2 | Khách hàng | Ở trang đặt hàng, chọn các mục muốn mua, địa chỉ nhận hàng và phương thức thanh toán; hệ thống hiển thị tạm tính, phí giao theo khu vực của tỉnh/thành (miễn phí nếu bật ngưỡng và đạt ngưỡng), tổng tiền |
| 3 | Hệ thống | Trong một giao dịch CSDL: đọc lại giá hiện tại, tính lại phí; nếu tổng tiền khác số khách đã xem thì từ chối và báo khách xem lại. Khóa dòng tồn kho, kiểm tra tồn khả dụng, tăng tồn đang giữ, tạo đơn và chi tiết đơn (lưu ảnh chụp tên, giá, địa chỉ), xóa các mục khỏi giỏ |
| 4 | Hệ thống | Đơn COD: trạng thái "chờ xác nhận". Đơn MoMo/VietQR: trạng thái "chờ thanh toán" với hạn thanh toán mặc định 30 phút |
| 5 | Khách hàng, MoMo | MoMo: khách được chuyển sang trang MoMo; MoMo gửi IPN về hệ thống. VietQR: hệ thống hiển thị mã QR có sẵn số tiền và nội dung là mã đơn |
| 6 | Hệ thống, Quản trị viên | IPN hợp lệ hoặc quản trị viên xác nhận chuyển khoản (mã giao dịch ngân hàng không được dùng trùng): thanh toán "đã thanh toán", đơn sang "chờ xác nhận" |
| 7 | Hệ thống hẹn giờ | Quá hạn: hỏi lại MoMo trước; chắc chắn chưa thanh toán thì tự hủy đơn và nhả tồn đang giữ; chưa xác định được (MoMo đang xử lý hoặc đơn đã phát mã VietQR) thì chuyển "chờ xác minh thanh toán" và tạo hồ sơ đối soát, vẫn giữ hàng |
| 8 | Quản trị viên | Xác nhận đơn (bị chặn nếu đơn còn yêu cầu hủy đang chờ), chuẩn bị hàng và bàn giao vận chuyển |

Khi đơn còn ở "chờ thanh toán" hoặc "chờ xác nhận", khách có thể đổi phương thức thanh toán; việc đổi không gia hạn thời hạn thanh toán ban đầu để tránh giữ hàng quá lâu. Khách chỉ gửi được yêu cầu hủy khi đơn chưa được xác nhận; trong lúc yêu cầu chờ xử lý, thao tác xác nhận đơn bị chặn. Nếu đơn đã thanh toán trực tuyến, việc duyệt hủy sinh một yêu cầu hoàn tiền cho quản trị viên xử lý.

### Quy trình tư vấn sản phẩm bằng AI

Quy trình tư vấn ([@hinh:bpmn-tu-van]) thể hiện mô hình lai giữa quy tắc và LLM đã trình bày ở Chương 1. Các bước được mô tả trong [@bang:qt-tu-van].

![Quy trình tư vấn sản phẩm bằng AI](../hinh/so-do/bpmn_tu_van.png){#hinh:bpmn-tu-van width=15.5}

Bảng: Mô tả các bước quy trình tư vấn sản phẩm {#bang:qt-tu-van widths=1,3.5,11.5}

| Bước | Thực hiện | Mô tả |
|---|---|---|
| 1 | Khách | Nhập câu hỏi tự nhiên (tối đa 500 ký tự) trên trang tư vấn hoặc khung chat nổi, hoặc bấm micro để nói |
| 2 | Trợ lý tư vấn | Chặn câu hỏi ngoài phạm vi (thông tin cá nhân, công dụng chữa bệnh, đổi giá) bằng lời từ chối lịch sự; che số điện thoại, email trước khi gửi ra ngoài |
| 3 | OrcaRouter | Trả về ý định (mua, pha chè, bảo quản, so sánh, khác) và tiêu chí dạng JSON: ngân sách, loại chè, hương vị, độ chát, mục đích, khối lượng, quy cách |
| 4 | Trợ lý tư vấn | Nếu OrcaRouter lỗi, quá thời gian hoặc JSON không hợp lệ: trích tiêu chí bằng luật. Gộp với tiêu chí đã nói ở các lượt trước trong cùng hội thoại |
| 5 | Trợ lý tư vấn | Ý định mua: lọc biến thể đang bán, còn hàng, trong ngân sách; chấm điểm theo mức phù hợp và hồ sơ khẩu vị; lấy tối đa 3 sản phẩm khác nhau. Thiếu thông tin quan trọng thì hỏi lại. Ý định pha/bảo quản: tìm bài trong kho kiến thức |
| 6 | OrcaRouter | Viết lại lời tư vấn chỉ dựa trên danh sách sản phẩm hoặc bài kiến thức được cung cấp |
| 7 | Trợ lý tư vấn | Kiểm tra đầu ra: mã SKU, số tiền phải nằm trong danh sách; vi phạm thì dùng lời dựng sẵn. Lưu lượt hỏi (khách đăng nhập), trả lời kèm thẻ sản phẩm có giá, tồn kho hiện tại và nút thêm vào giỏ |

### Quy trình giao hàng, giao thất bại và hoàn hàng

Quy trình [@hinh:bpmn-giao-hang] bắt đầu khi quản trị viên bàn giao đơn đã xác nhận cho đơn vị vận chuyển. Hệ thống tạo vận đơn trên Viettel Post (môi trường Dev/Test, hoặc bộ mô phỏng khi chưa cấu hình tài khoản) và nhận mã vận đơn. Mỗi thay đổi trạng thái được Viettel Post gửi về qua webhook và hiển thị thành hành trình trên trang đơn của khách. Có hai nhánh ngoại lệ:

- **Giao thất bại**: quản trị viên ghi lý do, chọn giao lại hoặc nhận hàng hoàn. Khi hàng hoàn về, hệ thống nhập lại kho theo số lượng thực tế từng dòng; nếu đơn đã thanh toán, hệ thống tạo yêu cầu hoàn tiền.
- **Trả hàng**: trong 3 ngày kể từ khi nhận, khách gửi yêu cầu trả hàng kèm lý do; quản trị viên duyệt hoặc từ chối, khi nhận được hàng trả thì nhập lại kho và hoàn tiền.

![Quy trình giao hàng, giao thất bại và hoàn hàng](../hinh/so-do/bpmn_giao_hang.png){#hinh:bpmn-giao-hang width=15.5}

## Xác định yêu cầu hệ thống

### Yêu cầu chức năng

Danh sách yêu cầu chức năng được xây dựng từ tài liệu đặc tả và tài liệu cập nhật nghiệp vụ v2.0, giữ nguyên mã FR của tài liệu v2.0 để truy vết. Một số mã (FR-02 đến FR-05, FR-13, FR-17) không có mô tả trong bản v2.0; nghĩa ghi trong [@bang:fr] là cách đồ án dùng các mã này. Các chức năng mà bản đặc tả cũ tách thành mã riêng được gộp vào mã gần nhất: giỏ hàng thuộc FR-06; các phương thức thanh toán thuộc FR-08; nhập câu hỏi bằng giọng nói thuộc FR-11; quản lý kiến thức pha chè thuộc FR-12; thống kê thuộc FR-17; hoàn tiền thuộc FR-29; kết nối Viettel Post thuộc FR-34. Cột "Số ca kiểm thử" lấy từ bảng test case sinh tự động (Chương 4).

Bảng: Danh mục yêu cầu chức năng {#bang:fr widths=1.6,9.6,2.4,2.4}

| Mã | Yêu cầu | Tác nhân | Số ca kiểm thử |
|---|---|---|---|
| FR-01 | Đăng ký, đăng nhập, đăng xuất, hồ sơ, sổ địa chỉ, đổi và đặt lại mật khẩu | Khách | 26 |
| FR-02 | Tìm kiếm sản phẩm theo tên, có dấu và không dấu | Khách | 13 |
| FR-03 | Lọc theo danh mục, loại chè, giá, khối lượng, bao bì, còn hàng; sắp xếp, kể cả "Phù hợp với bạn" | Khách | 11 |
| FR-04 | Xem chi tiết sản phẩm; đổi biến thể thì giá và tồn đổi theo | Khách | 11 |
| FR-06 | Giỏ hàng; đặt hàng, tính phí vận chuyển theo khu vực và miễn phí theo ngưỡng | Khách hàng | 29 |
| FR-08 | Thanh toán COD, MoMo (sandbox), VietQR; xác minh kết quả thanh toán, chống ghi nhận trùng, chuyển chờ đối soát khi chưa rõ | Khách hàng, hệ thống | 22 |
| FR-09 | Theo dõi trạng thái đơn, thanh toán, đối soát, giao hàng, hoàn hàng | Khách hàng | 33 |
| FR-10 | Gửi yêu cầu hủy trước khi đơn được xác nhận | Khách hàng | 9 |
| FR-11 | Trợ lý AI chọn chè: hiểu nhu cầu tiếng Việt (gõ hoặc nói), gợi ý tối đa 3 sản phẩm còn hàng trong ngân sách, có dự phòng theo luật, chặn câu hỏi ngoài phạm vi | Khách | 44 |
| FR-12 | Tư vấn cách pha, bảo quản từ kho kiến thức do quản trị viên quản lý; trang Cách pha chè | Khách, quản trị viên | 4 |
| FR-13 | Quản lý danh mục, sản phẩm, biến thể, ảnh sản phẩm | Quản trị viên | 11 |
| FR-14 | Quản lý tồn thực tế, tồn đang giữ, tồn khả dụng; lịch sử nhập, xuất, điều chỉnh | Quản trị viên | 17 |
| FR-15 | Quản lý khách hàng (khóa, mở, thu hồi phiên); xử lý đơn hàng | Quản trị viên | 29 |
| FR-16 | Xử lý yêu cầu hủy; không xác nhận đơn khi còn yêu cầu hủy chờ | Quản trị viên | 19 |
| FR-17 | Trang tổng quan và thống kê theo khoảng ngày (doanh thu, danh mục, phương thức, tỷ lệ hủy, trợ lý AI), xuất CSV; xem hội thoại AI | Quản trị viên | 8 |
| FR-18 | Đối soát VietQR: xác nhận chuyển khoản trước hạn hoặc qua hồ sơ đối soát | Quản trị viên | 18 |
| FR-21 | Phiếu bán hàng PDF, chỉ khi đơn hoàn thành và đã thanh toán | Khách hàng | 6 |
| FR-23 | Đổi phương thức thanh toán, không gia hạn hạn thanh toán | Khách hàng | 5 |
| FR-25 | Cấu hình khu vực giao hàng, phí, cho phép COD, ngưỡng miễn phí | Quản trị viên | 9 |
| FR-26 | Tự kiểm tra đơn trực tuyến hết hạn: hủy hoặc chuyển chờ đối soát | Hệ thống | 12 |
| FR-29 | Lưu, hiển thị lịch sử xử lý đơn, thanh toán, hủy, hoàn tiền, giao thất bại; nhật ký thao tác quản trị | Hệ thống, quản trị viên | 12 |
| FR-30 | Xác minh email bằng liên kết có chữ ký, có hạn | Hệ thống | 7 |
| FR-31 | Gửi lại email xác minh, có giới hạn tần suất | Khách hàng | 7 |
| FR-32 | Lưu, xem lại, tiếp tục, xóa hội thoại tư vấn của chính mình | Khách hàng | 10 |
| FR-33 | Xử lý các đơn có kết quả thanh toán chưa xác định | Quản trị viên | 8 |
| FR-34 | Bàn giao vận chuyển (Viettel Post), giao thất bại, giao lại, nhận hàng hoàn, trả hàng trong 3 ngày, nhập lại kho | Quản trị viên | 19 |

Tổng hợp: 26/26 yêu cầu đã triển khai và đều có ca kiểm thử tự động. Ngoài danh sách FR, hệ thống có thêm form liên hệ và trang quản lý tin nhắn liên hệ, email thông báo đặt hàng và đổi trạng thái đơn.

### Yêu cầu phi chức năng

Các yêu cầu phi chức năng được xác định kèm tiêu chí đo để có thể kiểm chứng ở Chương 4 ([@bang:nfr]).

Bảng: Yêu cầu phi chức năng và tiêu chí đo {#bang:nfr widths=1.8,2.6,7,4.6}

| Mã | Nhóm | Yêu cầu | Tiêu chí đo |
|---|---|---|---|
| NFR-01 | Hiệu năng | Trang danh sách, chi tiết sản phẩm phản hồi nhanh | Thời gian phản hồi API dưới 2 giây ở phân vị cao với 10 người dùng đồng thời, không có lỗi |
| NFR-02 | Hiệu năng | Trợ lý tư vấn trả lời trong thời gian chấp nhận được | Tổng thời gian chờ LLM tối đa 8 giây (cấu hình được); quá hạn chuyển sang luật |
| NFR-03 | Bảo mật | Mật khẩu được băm, không lưu dạng rõ | Dùng bcrypt; kiểm tra trong CSDL |
| NFR-04 | Bảo mật | Chống CSRF, XSS, SQL Injection | Yêu cầu thiếu mã CSRF bị từ chối (419); dữ liệu hiển thị được mã hóa; truy vấn tham số hóa |
| NFR-05 | Bảo mật | Phân quyền theo vai trò và chủ sở hữu bản ghi | Khách không đọc được đơn, phiếu, địa chỉ, hội thoại của người khác (403/404), không gọi được API quản trị (403) |
| NFR-06 | Bảo mật | Xác thực thông báo từ bên ngoài | IPN sai chữ ký, webhook sai mã bí mật hoặc có trường không hợp lệ bị từ chối bằng mã 4xx, không đổi trạng thái đơn |
| NFR-07 | Quyền riêng tư | Không gửi dữ liệu cá nhân cho dịch vụ AI | Nội dung gửi OrcaRouter không chứa email, họ tên, địa chỉ, số điện thoại |
| NFR-08 | Tính đúng đắn | Không bán vượt tồn kho khi nhiều khách đặt cùng lúc; không tạo trùng đơn | Giao dịch có khóa bản ghi; khóa bất biến khi đặt hàng |
| NFR-09 | Độ tin cậy | Trợ lý luôn trả lời kể cả khi dịch vụ AI lỗi | Có chế độ theo luật; mỗi câu trả lời ghi chế độ (llm hoặc rules) |
| NFR-10 | Khả năng sử dụng | Giao diện tiếng Việt, hiển thị tốt trên máy tính và điện thoại | Thông báo lỗi tiếng Việt; kiểm thử đầu–cuối trên cả hai kích thước màn hình |
| NFR-11 | Bảo trì | Mã nguồn có kiểm thử tự động | Kiểm thử máy chủ, giao diện, đầu–cuối chạy tự động trên CI với SQLite và MySQL |
| NFR-12 | Triển khai | Chạy được trên cloud ngoài môi trường phát triển | Ảnh container chạy trên Vercel, truy cập qua HTTPS |

### Quy tắc nghiệp vụ

Các quy tắc nghiệp vụ chính được nhóm theo lĩnh vực và đối chiếu với vị trí xử lý trong mã nguồn ([@bang:quy-tac]).

Bảng: Quy tắc nghiệp vụ chính {#bang:quy-tac widths=1.8,9.7,4.5}

| Mã | Quy tắc | Vị trí xử lý |
|---|---|---|
| ACC-01 | Tài khoản chưa xác minh email không được dùng giỏ hàng, đặt hàng | `EnsureEmailVerifiedJson` |
| ACC-02 | Tài khoản bị khóa bị thu hồi mọi phiên đăng nhập và không gọi được API | `CustomerAdminService`, `EnsureActiveAccount` |
| INV-01 | Tồn khả dụng = tồn thực tế − tồn đang giữ; không cho đặt vượt tồn khả dụng | `InventoryService`, `CartService` |
| INV-02 | Đặt hàng tăng tồn đang giữ; xác nhận đơn trừ đồng thời tồn thực tế và tồn đang giữ; hủy đơn nhả tồn đang giữ | `InventoryService` (reserve, commit, release) |
| INV-03 | Mỗi chứng từ chỉ sinh một biến động tồn cho mỗi biến thể, gọi lại không ghi trùng | Ràng buộc duy nhất trên `stock_movements` |
| SHP-01 | Phí giao theo khu vực chứa tỉnh/thành của địa chỉ; miễn phí khi bật ngưỡng và tạm tính đạt ngưỡng | `ShippingCalculator` |
| SHP-02 | Địa chỉ thuộc tỉnh chưa thuộc khu vực nào thì không đặt được hàng; khu vực tắt COD thì không chọn được COD | `ShippingCalculator`, `PlaceOrder` |
| ORD-01 | Tổng tiền khi tạo đơn phải bằng tổng khách đã xem; khác thì từ chối để khách xem lại | `PlaceOrder` |
| ORD-02 | Chuyển trạng thái đơn chỉ theo các cạnh cho phép của mô hình trạng thái; mọi lần chuyển ghi lịch sử | `OrderStatus`, `OrderWorkflow` |
| PAY-01 | Thanh toán trực tuyến có hạn (mặc định 30 phút); quá hạn chắc chắn chưa trả thì hủy, chưa xác định thì chờ đối soát | `ExpireOverduePayments` |
| PAY-02 | Đơn trực tuyến chỉ được xác nhận khi thanh toán ở trạng thái "đã thanh toán" | `OrderFulfillment` |
| PAY-03 | Tiền MoMo chỉ được ghi nhận qua IPN có chữ ký hoặc truy vấn MoMo | `MomoGateway`, `PaymentService` |
| PAY-04 | Mã giao dịch, mã tham chiếu chuyển khoản không được dùng cho hai giao dịch | Ràng buộc duy nhất, `PaymentService` |
| PAY-05 | Đổi phương thức thanh toán không gia hạn thời hạn thanh toán | `PaymentService::changeMethod` |
| CAN-01 | Chỉ đơn chưa xác nhận mới được yêu cầu hủy; từ chối hủy phải có lý do; đơn đã trả tiền khi hủy sinh yêu cầu hoàn tiền | `CancellationService`, `RefundService` |
| RET-01 | Chỉ đơn hoàn thành, trong 3 ngày kể từ khi nhận, mới được yêu cầu trả hàng | `ReturnService` |
| DLV-01 | Mỗi sự kiện vận chuyển chỉ ghi một lần; sự kiện đến muộn không làm lùi trạng thái | `ShipmentService` |
| AI-01 | Chỉ gợi ý sản phẩm đang bán, còn hàng, trong ngân sách; giá lấy từ CSDL tại thời điểm hỏi | `ProductMatcher` |
| AI-02 | Lời của LLM chứa SKU hoặc giá không có trong danh sách bị loại, thay bằng lời dựng sẵn | `OutputGuard` |
| AI-03 | Không trả lời câu hỏi chữa bệnh, thông tin cá nhân, yêu cầu đổi giá; che dữ liệu cá nhân trước khi gọi LLM | `SafetyGuard`, `PiiScrubber` |
| AI-04 | Trợ lý chỉ đọc dữ liệu, không gọi nghiệp vụ đơn hàng, thanh toán hay tồn kho | `AdvisorService` |

## Phân tích Use Case

### Sơ đồ Use Case tổng quát

Sơ đồ Use Case tổng quát ([@hinh:uc-tong-quat]) thể hiện các nhóm chức năng chính theo yêu cầu PI 1.3: xem và tìm sản phẩm, tài khoản, tư vấn AI, giỏ hàng và đặt hàng, thanh toán đa phương thức, theo dõi đơn, quản lý sản phẩm và tồn kho, xử lý đơn và giao hàng, đối soát và thống kê. Khách hàng kế thừa toàn bộ chức năng của khách vãng lai. Các tác nhân bên ngoài là OrcaRouter, MoMo và Viettel Post.

![Sơ đồ Use Case tổng quát](../hinh/so-do/uc_tong_quat.png){#hinh:uc-tong-quat width=15.5}

### Sơ đồ Use Case theo phân hệ

Các Use Case được phân rã theo năm phân hệ: khách hàng ([@hinh:uc-khach-hang]), đặt hàng và thanh toán ([@hinh:uc-dat-hang]), tư vấn AI ([@hinh:uc-tu-van]), quản trị cửa hàng ([@hinh:uc-qt-cua-hang]) và quản trị đơn hàng ([@hinh:uc-qt-don-hang]).

![Sơ đồ Use Case phân hệ khách hàng](../hinh/so-do/uc_khach_hang.png){#hinh:uc-khach-hang width=11}

![Sơ đồ Use Case phân hệ đặt hàng và thanh toán](../hinh/so-do/uc_dat_hang.png){#hinh:uc-dat-hang width=12}

![Sơ đồ Use Case phân hệ tư vấn AI](../hinh/so-do/uc_tu_van.png){#hinh:uc-tu-van width=12}

![Sơ đồ Use Case phân hệ quản trị cửa hàng](../hinh/so-do/uc_quan_tri_cua_hang.png){#hinh:uc-qt-cua-hang width=10}

![Sơ đồ Use Case phân hệ quản trị đơn hàng](../hinh/so-do/uc_quan_tri_don_hang.png){#hinh:uc-qt-don-hang width=13}

### Danh mục Use Case

Danh mục 37 Use Case, yêu cầu chức năng tương ứng và trạng thái triển khai được trình bày trong [@bang:ds-uc]. Bảng được dựng từ tệp `bao-cao/so-lieu/uc.csv`, cũng là nguồn của bảng truy vết ở Chương 3.

Bảng: Danh mục Use Case và trạng thái triển khai {#bang:ds-uc widths=1.7,6.3,3.4,2,2.6}

| Mã | Tên Use Case | Tác nhân chính | FR | Trạng thái |
|---|---|---|---|---|
| UC-01 | Đăng ký tài khoản | Khách vãng lai | FR-01 | Đã triển khai |
| UC-02 | Đăng nhập | Khách vãng lai | FR-01 | Đã triển khai |
| UC-03 | Quản lý thông tin cá nhân | Khách hàng | FR-01 | Đã triển khai |
| UC-04 | Xem, tìm kiếm và lọc sản phẩm | Khách vãng lai | FR-02, FR-03 | Đã triển khai |
| UC-05 | Xem chi tiết và chọn biến thể | Khách vãng lai | FR-04 | Đã triển khai |
| UC-06 | Quản lý giỏ hàng | Khách hàng | FR-06 | Đã triển khai |
| UC-07 | Đặt hàng | Khách hàng | FR-06 | Đã triển khai |
| UC-08 | Thanh toán COD | Khách hàng | FR-08 | Đã triển khai |
| UC-09 | Thanh toán MoMo | Khách hàng, MoMo | FR-08 | Đã triển khai (sandbox) |
| UC-10 | Thanh toán VietQR | Khách hàng | FR-08, FR-18 | Đã triển khai |
| UC-11 | Xem lịch sử và theo dõi đơn hàng | Khách hàng | FR-09, FR-29 | Đã triển khai |
| UC-12 | Gửi yêu cầu hủy đơn | Khách hàng | FR-10 | Đã triển khai |
| UC-13 | AI tư vấn và gợi ý sản phẩm | Khách vãng lai, OrcaRouter | FR-11 | Đã triển khai |
| UC-14 | AI tư vấn cách pha và bảo quản | Khách vãng lai, OrcaRouter | FR-12 | Đã triển khai |
| UC-15 | Quản lý danh mục, sản phẩm và biến thể | Quản trị viên | FR-13 | Đã triển khai |
| UC-16 | Quản lý giá bán và tồn kho | Quản trị viên | FR-14 | Đã triển khai |
| UC-17 | Quản lý khách hàng | Quản trị viên | FR-15 | Đã triển khai |
| UC-18 | Xác nhận và xử lý đơn hàng | Quản trị viên | FR-15, FR-34 | Đã triển khai |
| UC-19 | Xử lý yêu cầu hủy đơn | Quản trị viên | FR-16 | Đã triển khai |
| UC-20 | Kiểm tra và xác nhận thanh toán | Quản trị viên | FR-18 | Đã triển khai |
| UC-21 | Quản lý dữ liệu kiến thức AI | Quản trị viên | FR-12 | Đã triển khai |
| UC-22 | Thống kê bán hàng | Quản trị viên | FR-17 | Đã triển khai |
| UC-23 | Nhập yêu cầu bằng giọng nói | Khách vãng lai | FR-11 | Đã triển khai |
| UC-24 | Xuất phiếu bán hàng PDF | Khách hàng | FR-21 | Đã triển khai |
| UC-25 | Quản lý vận chuyển Viettel Post | Quản trị viên, Viettel Post | FR-34 | Đã triển khai (Dev/Test hoặc mô phỏng) |
| UC-26 | Thay đổi phương thức thanh toán | Khách hàng | FR-23 | Đã triển khai |
| UC-27 | Xử lý hoàn tiền | Quản trị viên | FR-29 | Đã triển khai |
| UC-28 | Đăng xuất | Khách hàng | FR-01 | Đã triển khai |
| UC-29 | Quên và đặt lại mật khẩu | Khách vãng lai | FR-01 | Đã triển khai |
| UC-30 | Quản lý địa chỉ nhận hàng | Khách hàng | FR-01 | Đã triển khai |
| UC-31 | Quản lý chính sách vận chuyển | Quản trị viên | FR-25 | Đã triển khai |
| UC-32 | Xử lý đơn hết hạn thanh toán | Hệ thống, Quản trị viên | FR-26 | Đã triển khai |
| UC-33 | Xử lý giao hàng thất bại và hoàn hàng | Quản trị viên | FR-34 | Đã triển khai |
| UC-34 | Xác minh địa chỉ email | Khách hàng | FR-30 | Đã triển khai |
| UC-35 | Gửi lại email xác minh | Khách hàng | FR-31 | Đã triển khai |
| UC-36 | Xem và quản lý lịch sử hội thoại AI | Khách hàng | FR-32 | Đã triển khai |
| UC-37 | Xử lý đơn hàng chờ đối soát thanh toán | Quản trị viên | FR-33 | Đã triển khai |

### Đặc tả các Use Case trọng tâm

Phần này đặc tả chi tiết 10 Use Case trọng tâm. Luồng sự kiện được viết theo hành vi thực tế của mã nguồn và được kiểm chứng bằng các ca kiểm thử ghi ở cột FR tương ứng.

Bảng: Đặc tả UC-01 và UC-34 – Đăng ký và xác minh email {#bang:uc01 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách vãng lai |
| Mục đích | Tạo tài khoản khách hàng và xác minh quyền sở hữu email |
| Tiền điều kiện | Chưa đăng nhập |
| Luồng chính | 1. Khách mở trang Đăng ký, nhập họ tên, email, số điện thoại, mật khẩu và xác nhận mật khẩu.<br>2. Hệ thống kiểm tra dữ liệu: email đúng định dạng và chưa tồn tại (không phân biệt hoa thường), số điện thoại Việt Nam hợp lệ, mật khẩu tối thiểu 8 ký tự có cả chữ và số, khớp xác nhận.<br>3. Hệ thống tạo tài khoản vai trò khách hàng, băm mật khẩu, đăng nhập và gửi email chứa liên kết xác minh có chữ ký, có hạn.<br>4. Khách bấm liên kết; hệ thống kiểm tra chữ ký và mã người dùng, đánh dấu email đã xác minh. |
| Luồng thay thế | 2a. Dữ liệu không hợp lệ: hiển thị lỗi tiếng Việt tại từng trường.<br>4a. Chưa nhận email: khách bấm "Gửi lại email xác minh" (UC-35), có giới hạn tần suất. |
| Ngoại lệ | Liên kết hết hạn, sai chữ ký hoặc bị sửa mã người dùng: từ chối và đề nghị gửi lại. Gửi đăng ký quá nhiều lần: trả 429. |
| Hậu điều kiện | Tài khoản được kích hoạt quyền dùng giỏ hàng và đặt hàng. |

Bảng: Đặc tả UC-07 – Đặt hàng {#bang:uc07 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách hàng |
| Mục đích | Tạo đơn hàng từ các mục đã chọn trong giỏ |
| Tiền điều kiện | Đã đăng nhập, email đã xác minh, tài khoản hoạt động, giỏ có ít nhất một mục, có ít nhất một địa chỉ |
| Luồng chính | 1. Khách chọn các mục trong giỏ, bấm "Đặt hàng".<br>2. SPA gọi `/api/v1/checkout/preview`; hệ thống trả tạm tính, phí giao theo khu vực, tổng tiền và các phương thức thanh toán dùng được.<br>3. Khách chọn địa chỉ, phương thức, ghi chú và xác nhận.<br>4. SPA gửi `POST /api/v1/orders` kèm tổng tiền đã xem và khóa `Idempotency-Key`.<br>5. Hệ thống tính lại trong giao dịch có khóa tồn kho, tạo đơn, giữ tồn, xóa mục khỏi giỏ.<br>6. Đơn COD: chuyển tới chi tiết đơn. Đơn MoMo/VietQR: chuyển tới trang thanh toán. |
| Luồng thay thế | 5a. Giá hoặc phí đã đổi (tổng khác số đã xem): từ chối, SPA hiển thị tổng mới để khách xác nhận lại.<br>5b. Tỉnh/thành chưa thuộc khu vực giao hàng hoặc khu vực tắt COD: yêu cầu chọn địa chỉ hoặc phương thức khác. |
| Ngoại lệ | Không đủ tồn khả dụng: trả 422, giỏ giữ nguyên. Bấm đặt hai lần hoặc mạng gửi lại: cùng khóa bất biến trả về đơn đã tạo, không tạo đơn thứ hai. |
| Hậu điều kiện | Đơn được tạo, tồn đang giữ tăng tương ứng, có dòng "đặt hàng" trong lịch sử đơn, email xác nhận được gửi. |

Bảng: Đặc tả UC-09 – Thanh toán MoMo {#bang:uc09 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách hàng, MoMo Sandbox |
| Mục đích | Thanh toán đơn hàng bằng ví MoMo |
| Tiền điều kiện | Đơn MoMo ở "chờ thanh toán", chưa hết hạn; cửa hàng đã cấu hình khóa MoMo (thiếu khóa thì MoMo bị ẩn) |
| Luồng chính | 1. Khách bấm "Thanh toán bằng MoMo" tại trang thanh toán.<br>2. Hệ thống gửi yêu cầu tạo giao dịch có chữ ký HMAC-SHA256 tới MoMo, nhận `payUrl` và chuyển khách tới đó.<br>3. Khách xác nhận thanh toán trên MoMo.<br>4. MoMo gửi IPN; hệ thống kiểm tra mã đối tác và chữ ký, tìm giao dịch, kiểm tra số tiền, ghi "đã thanh toán", chuyển đơn sang "chờ xác nhận" và trả 204.<br>5. Khách được chuyển về trang đơn; trạng thái hiển thị đọc từ CSDL, không từ tham số trên địa chỉ. |
| Luồng thay thế | 4a. Kết quả thất bại hoặc khách hủy: ghi giao dịch thất bại, khách có thể thử lại hoặc đổi phương thức trước hạn.<br>4b. Quá hạn chưa có kết quả: hệ thống truy vấn MoMo; vẫn chưa rõ thì chuyển "chờ xác minh thanh toán" (UC-37). |
| Ngoại lệ | IPN sai chữ ký hoặc có trường không phải giá trị đơn: trả 4xx, không đổi trạng thái. IPN gửi lặp: không ghi nhận lần hai. |
| Hậu điều kiện | Thanh toán "đã thanh toán", đơn sẵn sàng cho quản trị viên xác nhận. |

Bảng: Đặc tả UC-10 và UC-20 – Thanh toán VietQR và xác nhận chuyển khoản {#bang:uc10 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách hàng, quản trị viên |
| Mục đích | Khách chuyển khoản đúng số tiền và nội dung; cửa hàng xác nhận tiền đến |
| Tiền điều kiện | Đơn VietQR ở "chờ thanh toán"; cửa hàng đã cấu hình tài khoản nhận (thiếu cấu hình thì VietQR bị ẩn) |
| Luồng chính | 1. Trang thanh toán hiển thị mã QR (tải từ VietQR với mã ngân hàng, số tài khoản, số tiền, nội dung là mã đơn), thông tin tài khoản dạng chữ và đồng hồ đếm ngược tới hạn thanh toán.<br>2. Khách quét mã bằng ứng dụng ngân hàng và chuyển tiền.<br>3. Quản trị viên tra sao kê theo mã đơn, mở đơn, chọn "Xác nhận chuyển khoản", nhập số tiền, mã giao dịch ngân hàng và ghi chú.<br>4. Hệ thống ghi "đã thanh toán", chuyển đơn sang "chờ xác nhận". |
| Luồng thay thế | 3a. Hết hạn trước khi quản trị viên xác nhận: đơn chuyển "chờ xác minh thanh toán", xử lý theo UC-37. |
| Ngoại lệ | Mã giao dịch ngân hàng đã dùng cho giao dịch khác: trả 422 "Mã tham chiếu đã được dùng cho giao dịch khác". |
| Hậu điều kiện | Thanh toán có mã tham chiếu duy nhất, người xác nhận và thời điểm được ghi lại. |

Bảng: Đặc tả UC-12 và UC-19 – Hủy đơn {#bang:uc12 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách hàng, quản trị viên |
| Mục đích | Cho khách yêu cầu hủy đơn chưa xác nhận và cửa hàng xử lý yêu cầu |
| Tiền điều kiện | Đơn thuộc khách hàng, chưa được xác nhận, chưa có yêu cầu hủy đang chờ |
| Luồng chính | 1. Khách bấm "Yêu cầu hủy đơn", nhập lý do.<br>2. Hệ thống ghi yêu cầu; thao tác xác nhận đơn bị chặn trong lúc chờ.<br>3. Quản trị viên mở "Yêu cầu hủy đơn", chọn "Đồng ý".<br>4. Hệ thống chuyển đơn "đã hủy", nhả tồn đang giữ, ghi lịch sử, gửi email cho khách. |
| Luồng thay thế | 3a. Quản trị viên từ chối, bắt buộc nhập lý do; đơn tiếp tục xử lý.<br>4a. Đơn đã thanh toán trực tuyến: hệ thống tạo yêu cầu hoàn tiền; quản trị viên ghi kết quả hoàn tại trang "Hoàn tiền". |
| Ngoại lệ | Đơn đã được xác nhận hoặc đã có yêu cầu đang chờ: từ chối yêu cầu mới. Đơn tự hủy do hết hạn thanh toán: yêu cầu đang chờ được đóng tự động. |
| Hậu điều kiện | Đơn "đã hủy" và tồn được nhả, hoặc đơn tiếp tục xử lý kèm lý do từ chối. |

Bảng: Đặc tả UC-13 và UC-23 – AI tư vấn và gợi ý sản phẩm {#bang:uc13 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách vãng lai, khách hàng, OrcaRouter |
| Mục đích | Gợi ý sản phẩm phù hợp nhu cầu, ngân sách, khẩu vị, khối lượng, bao bì |
| Tiền điều kiện | Có ít nhất một sản phẩm đang bán |
| Luồng chính | 1. Khách mở trang Tư vấn hoặc khung chat nổi, gõ câu hỏi hoặc bấm micro để nói (UC-23).<br>2. Hệ thống kiểm tra an toàn, che dữ liệu cá nhân, gửi câu hỏi tới OrcaRouter để trích tiêu chí JSON; gộp với tiêu chí các lượt trước.<br>3. Bộ chọn lọc biến thể đang bán, còn hàng, trong ngân sách; chấm điểm theo mức phù hợp và hồ sơ khẩu vị; chọn tối đa 3 sản phẩm khác nhau.<br>4. OrcaRouter viết lại lời tư vấn từ danh sách; bộ kiểm tra đầu ra dò mã SKU và số tiền.<br>5. Hệ thống trả lời kèm thẻ sản phẩm (ảnh, giá, tồn hiện tại, nút thêm vào giỏ); lưu hội thoại nếu khách đã đăng nhập. |
| Luồng thay thế | 3a. Câu hỏi thiếu thông tin quan trọng: trợ lý hỏi lại về ngân sách hoặc khẩu vị.<br>3b. Không có sản phẩm phù hợp: nói rõ và gợi ý nới tiêu chí, không bịa sản phẩm. |
| Ngoại lệ | Câu hỏi về chữa bệnh, thông tin cá nhân, đổi giá: từ chối lịch sự. Lời LLM chứa SKU hoặc giá ngoài danh sách: dùng lời dựng sẵn. OrcaRouter lỗi hoặc quá thời gian (tổng 8 giây): trích tiêu chí bằng luật, trả lời ở chế độ theo luật. |
| Hậu điều kiện | Khách nhận gợi ý dựa trên dữ liệu thật; tin nhắn được lưu kèm chế độ trả lời và danh sách sản phẩm. |

Bảng: Đặc tả UC-14 – AI hướng dẫn pha và bảo quản chè {#bang:uc14 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách vãng lai, khách hàng, OrcaRouter |
| Mục đích | Trả lời câu hỏi cách pha, bảo quản dựa trên kho kiến thức của cửa hàng |
| Tiền điều kiện | Kho kiến thức có bài đang hiển thị |
| Luồng chính | 1. Khách hỏi, ví dụ "Cách pha chè nõn tôm".<br>2. Hệ thống xác định ý định "pha chè" và loại chè (qua OrcaRouter hoặc luật).<br>3. Hệ thống tìm các bài phù hợp trong kho kiến thức, ưu tiên đúng loại chè và đúng chủ đề.<br>4. Trợ lý trả lời từ nội dung các bài, kèm tên bài nguồn. |
| Luồng thay thế | 3a. Không có bài phù hợp: báo chưa có hướng dẫn cho câu hỏi này và gợi ý xem trang Cách pha chè. |
| Ngoại lệ | OrcaRouter lỗi: trả nội dung bài phù hợp nhất ở chế độ theo luật. |
| Hậu điều kiện | Câu trả lời được lưu vào lịch sử nếu khách đã đăng nhập. |

Bảng: Đặc tả UC-16 – Quản lý giá bán và tồn kho {#bang:uc16 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Quản trị viên |
| Mục đích | Cập nhật giá bán biến thể, nhập kho, xuất kho, điều chỉnh tồn và xem lịch sử |
| Tiền điều kiện | Đăng nhập với vai trò quản trị viên |
| Luồng chính | 1. Quản trị viên mở trang Tồn kho, tìm biến thể (có lọc sắp hết hàng).<br>2. Hệ thống hiển thị tồn thực tế, tồn đang giữ, tồn khả dụng.<br>3. Quản trị viên chọn "Nhập", "Xuất" (bắt buộc ghi chú) hoặc "Điều chỉnh" (nhập số tồn thực tế mới và lý do).<br>4. Hệ thống khóa dòng tồn, cập nhật số liệu và ghi một dòng lịch sử biến động. |
| Luồng thay thế | 3a. Sửa giá bán tại trang sửa sản phẩm; đơn đã đặt giữ nguyên giá vì đơn giá đã lưu trong chi tiết đơn. |
| Ngoại lệ | Xuất vượt tồn khả dụng: báo số còn khả dụng. Điều chỉnh khi tồn đã bị người khác thay đổi kể từ lúc mở trang: từ chối, yêu cầu tải lại. |
| Hậu điều kiện | Tồn kho và lịch sử biến động được cập nhật, có nhật ký thao tác quản trị. |

Bảng: Đặc tả UC-18 và UC-25 – Xử lý đơn hàng và bàn giao vận chuyển {#bang:uc18 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Quản trị viên, Viettel Post |
| Mục đích | Đưa đơn qua các trạng thái chờ xác nhận, đã xác nhận, đang chuẩn bị, đang giao, hoàn thành |
| Tiền điều kiện | Đơn ở "chờ xác nhận" |
| Luồng chính | 1. Quản trị viên lọc đơn theo trạng thái, mở chi tiết đơn.<br>2. Bấm "Xác nhận"; hệ thống kiểm tra không còn yêu cầu hủy đang chờ và đơn trực tuyến đã thanh toán, rồi trừ tồn thực tế và tồn đang giữ.<br>3. Bấm "Chuẩn bị hàng", sau đó "Bàn giao vận chuyển"; hệ thống tạo vận đơn Viettel Post (Dev/Test hoặc mô phỏng), lưu mã vận đơn, đơn sang "đang giao".<br>4. Viettel Post gửi trạng thái qua webhook; hệ thống ghi hành trình. Khi giao thành công (theo webhook hoặc quản trị viên bấm "Đã giao"), đơn sang "hoàn thành"; đơn COD được ghi đã thanh toán. |
| Luồng thay thế | 3a. Chế độ mô phỏng: quản trị viên chọn trạng thái giả lập để kiểm thử hành trình.<br>4a. Giao thất bại: xử lý theo UC-33. |
| Ngoại lệ | Thao tác không hợp lệ với trạng thái hiện tại: trả 409 kèm thông báo. Bấm bàn giao hai lần cùng lúc: lần sau bị từ chối vì đang xử lý, không tạo hai vận đơn. Lỗi từ Viettel Post: đơn giữ nguyên trạng thái, hiển thị lỗi. |
| Hậu điều kiện | Trạng thái đơn và lịch sử được ghi lại; khách thấy được hành trình trên trang đơn. |

Bảng: Đặc tả UC-37 – Xử lý đơn hàng chờ đối soát thanh toán {#bang:uc37 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Quản trị viên |
| Mục đích | Kết luận các giao dịch trực tuyến chưa xác định được kết quả |
| Tiền điều kiện | Có hồ sơ đối soát mở (đơn quá hạn thanh toán chưa xác định được kết quả) |
| Luồng chính | 1. Quản trị viên mở trang "Đối soát thanh toán".<br>2. Với VietQR: tra sao kê theo mã đơn. Với MoMo: xem kết quả truy vấn MoMo.<br>3. Có tiền đúng số: chọn kết quả "đã thanh toán", nhập số tiền, mã tham chiếu và ghi chú; đơn chuyển "chờ xác nhận".<br>4. Không có tiền: chọn "chưa thanh toán"; đơn chuyển "đã hủy", nhả tồn đang giữ. |
| Luồng thay thế | 4a. Tiền đến sau khi đơn đã hủy: chọn kết quả "hoàn tiền"; hệ thống ghi nhận khoản thu và tạo yêu cầu hoàn tiền. |
| Ngoại lệ | Mã tham chiếu đã dùng: trả 422. Hồ sơ đã được người khác kết luận: từ chối. |
| Hậu điều kiện | Mỗi hồ sơ có kết luận, người xử lý và thời điểm; phản ánh trong lịch sử đơn và thống kê. |

## Kết luận chương

Chương 2 đã khảo sát bốn website bán chè Tân Cương và rút ra các hạn chế: tư vấn thủ công, biến thể sản phẩm chưa được quản lý tốt, thanh toán trực tuyến hạn chế. Trên cơ sở đó, chương đã mô hình hóa 3 quy trình nghiệp vụ chính bằng BPMN, xác định 26 yêu cầu chức năng (đều đã triển khai và có ca kiểm thử), 12 yêu cầu phi chức năng có tiêu chí đo, 22 quy tắc nghiệp vụ, xây dựng sơ đồ Use Case tổng quát, 5 sơ đồ theo phân hệ, danh mục 37 Use Case và đặc tả chi tiết 10 nhóm Use Case trọng tâm. Đây là đầu vào cho thiết kế hệ thống ở Chương 3.
