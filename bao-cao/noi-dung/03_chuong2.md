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
| Khách vãng lai | Người truy cập chưa đăng nhập; được xem, tìm kiếm sản phẩm, hỏi chatbot tư vấn, đăng ký và đăng nhập |
| Khách hàng | Người đã đăng ký và xác minh email; được quản lý giỏ hàng, đặt hàng, thanh toán, theo dõi và hủy đơn, xem lịch sử tư vấn |
| Quản trị viên | Nhân viên cửa hàng; quản lý danh mục, sản phẩm, tồn kho, phí giao hàng, khách hàng, xử lý đơn hàng, đối soát thanh toán, quản lý kiến thức pha chè, xem thống kê |
| MoMo Sandbox | Hệ thống thanh toán bên ngoài; xử lý giao dịch ví và gửi thông báo kết quả (IPN) |
| Google Gemini | Dịch vụ mô hình ngôn ngữ lớn; trích xuất tiêu chí từ câu hỏi và viết lời tư vấn |
| Dịch vụ thời gian (cron) | Tác nhân hệ thống định kỳ kích hoạt việc đánh dấu các giao dịch quá hạn cần đối soát |

### Quy trình kinh doanh tổng thể

Quy trình tổng thể ([@hinh:bpmn-tong-the]) mô tả vòng đời một lần mua hàng: khách tìm hiểu sản phẩm (có thể nhờ chatbot tư vấn), đặt hàng và thanh toán; hệ thống tạo đơn và giữ tồn kho; quản trị viên xác nhận, xuất kho và giao hàng; cuối cùng hệ thống ghi nhận doanh thu hoặc chuyển sang xử lý giao thất bại.

![Quy trình kinh doanh tổng thể](../so_do/png/bpmn_tong_the.png){#hinh:bpmn-tong-the width=15.5}

### Quy trình tư vấn sản phẩm bằng AI

Quy trình tư vấn ([@hinh:bpmn-tu-van]) thể hiện mô hình lai giữa quy tắc và LLM đã trình bày ở Chương 1. Các bước được mô tả trong [@bang:qt-tu-van].

![Quy trình tư vấn sản phẩm bằng AI](../so_do/png/bpmn_tu_van.png){#hinh:bpmn-tu-van width=15.5}

Bảng: Mô tả các bước quy trình tư vấn sản phẩm {#bang:qt-tu-van widths=1,3.5,11.5}

| Bước | Thực hiện | Mô tả |
|---|---|---|
| 1 | Khách hàng | Nhập câu hỏi tự nhiên (tối đa 500 ký tự), có thể điền thêm bộ lọc: giá tối đa, khối lượng, hương vị, quy cách |
| 2 | Hệ thống | Kiểm tra dữ liệu; chỉ gửi nội dung câu hỏi tới Gemini, không gửi tên, email, địa chỉ của khách |
| 3 | Gemini | Trả về tiêu chí dạng JSON: ý định (gợi ý / pha chè / bảo quản / khác), ngân sách, loại chè, khối lượng, hương vị, quy cách, mục đích |
| 4 | Module tư vấn | Với ý định gợi ý: lọc sản phẩm đang bán, còn hàng, thỏa ngân sách và loại chè, chấm điểm theo mức độ phù hợp, lấy tối đa 4 sản phẩm. Với ý định pha / bảo quản: tìm bài hướng dẫn phù hợp trong kho kiến thức |
| 5 | Gemini | Viết lời tư vấn chỉ dựa trên danh sách sản phẩm hoặc bài hướng dẫn được cung cấp |
| 6 | Module tư vấn | Kiểm tra đầu ra: mọi mã SKU và mức giá được nhắc phải nằm trong danh sách; nếu vi phạm, thay bằng lời giới thiệu dựng sẵn từ danh sách. Nếu Gemini lỗi, quá thời gian hoặc trả JSON sai, chuyển sang tư vấn theo quy tắc |
| 7 | Hệ thống | Lưu lượt hỏi vào lịch sử (khách đã đăng nhập), hiển thị câu trả lời kèm thẻ sản phẩm có giá, tồn kho và liên kết mua |

### Quy trình đặt hàng

Quy trình đặt hàng ([@hinh:bpmn-dat-hang], [@bang:qt-dat-hang]) có hai lần kiểm tra: khi khách xem lại đơn và ngay trước khi tạo đơn trong giao dịch có khóa bản ghi, để phát hiện thay đổi giá, phí giao hoặc tồn kho xảy ra giữa hai lần.

![Quy trình đặt hàng](../so_do/png/bpmn_dat_hang.png){#hinh:bpmn-dat-hang width=15.5}

Bảng: Mô tả các bước quy trình đặt hàng {#bang:qt-dat-hang widths=1,3.5,11.5}

| Bước | Thực hiện | Mô tả |
|---|---|---|
| 1 | Khách hàng | Chọn biến thể (khối lượng, quy cách), số lượng và thêm vào giỏ hàng (tối đa 100 dòng, mỗi dòng tối đa 9.999) |
| 2 | Khách hàng | Chọn các mục muốn mua, địa chỉ nhận hàng trong sổ địa chỉ và phương thức thanh toán |
| 3 | Hệ thống | Hiển thị trang xem lại: tạm tính, phí giao theo tỉnh/thành (miễn phí nếu đạt ngưỡng), tổng tiền |
| 4 | Khách hàng | Xác nhận đặt hàng |
| 5 | Hệ thống | Trong một giao dịch CSDL: khóa các dòng giỏ hàng, địa chỉ, biến thể, tồn kho; kiểm tra lại tồn khả dụng, giá, phí giao; với MoMo kiểm tra tổng tiền trong khoảng 1.000 – 10.000.000 đồng |
| 6 | Hệ thống | Nếu có thay đổi: hủy giao dịch, báo khách xem lại. Nếu hợp lệ: tạo đơn trạng thái "chờ xác nhận", lưu ảnh chụp thông tin sản phẩm và địa chỉ, tăng tồn đang giữ, xóa các mục khỏi giỏ, ghi sự kiện "đặt hàng" |
| 7 | Hệ thống | Với thanh toán trực tuyến: tạo bản ghi thanh toán "chờ thanh toán" với mã nội dung chuyển khoản riêng, hạn 30 phút |

### Quy trình thanh toán COD

Với đơn COD ([@hinh:bpmn-cod]), tiền chỉ được thu khi giao hàng thành công. Quản trị viên ghi phiếu thu COD với số tiền thực nhận phải bằng tổng đơn và một mã đối soát không trùng lặp; trường hợp chênh lệch phải đối soát trước khi ghi nhận.

![Quy trình thanh toán COD](../so_do/png/bpmn_cod.png){#hinh:bpmn-cod width=15.5}

### Quy trình thanh toán MoMo

Quy trình thanh toán MoMo ([@hinh:bpmn-momo]) dựa trên IPN có chữ ký. Hệ thống chỉ ghi nhận "đã thanh toán" khi IPN hợp lệ (chữ ký đúng, mã đơn và số tiền khớp, mã kết quả thành công). Nếu sau 30 phút chưa xác định được kết quả, lịch định kỳ đánh dấu giao dịch "cần đối soát" để quản trị viên truy vấn trạng thái trên MoMo và quyết định.

![Quy trình thanh toán MoMo](../so_do/png/bpmn_momo.png){#hinh:bpmn-momo width=15.5}

### Quy trình chuyển khoản VietQR và đối soát

Với chuyển khoản ([@hinh:bpmn-vietqr], [@bang:qt-vietqr]), hệ thống không kết nối trực tiếp với ngân hàng nên việc xác nhận tiền đến do quản trị viên thực hiện dựa trên sao kê, theo mã nội dung chuyển khoản của từng đơn.

![Quy trình chuyển khoản VietQR và đối soát](../so_do/png/bpmn_vietqr.png){#hinh:bpmn-vietqr width=15.5}

Bảng: Mô tả các bước quy trình chuyển khoản và đối soát {#bang:qt-vietqr widths=1,3.5,11.5}

| Bước | Thực hiện | Mô tả |
|---|---|---|
| 1 | Hệ thống | Hiển thị ngân hàng, số tài khoản, chủ tài khoản, số tiền, mã nội dung chuyển khoản dạng `TEA…` và nút mở mã VietQR |
| 2 | Khách hàng | Quét mã bằng ứng dụng ngân hàng hoặc nhập tay, chuyển đúng số tiền và nội dung |
| 3 | Hệ thống | Hết hạn 30 phút: lệnh định kỳ đánh dấu thanh toán "cần đối soát", không tự hủy đơn |
| 4 | Quản trị viên | Tra sao kê theo mã nội dung; nếu có giao dịch đúng số tiền thì ghi "đã thanh toán" kèm mã giao dịch ngân hàng (không được dùng trùng) |
| 5 | Quản trị viên | Nếu không có giao dịch sau hạn: đóng thanh toán "chưa thanh toán", hủy đơn và nhả tồn đang giữ |
| 6 | Quản trị viên | Nếu tiền đến sau khi đơn đã đóng: ghi nhận "thanh toán muộn", sau đó hoàn tiền cho khách và ghi mã giao dịch hoàn |

### Quy trình xử lý giao hàng thất bại và hoàn hàng

Quy trình [@hinh:bpmn-giao-that-bai] gồm hai nhánh. Nhánh thứ nhất xảy ra khi giao không thành công: quản trị viên ghi lý do, có thể giao lại hoặc nhận hàng hoàn và nhập lại kho theo số lượng thực tế từng dòng. Nhánh thứ hai là khách gửi yêu cầu trả hàng sau khi đã nhận; quản trị viên duyệt hoặc từ chối, khi nhận được hàng trả thì nhập lại kho.

![Quy trình xử lý giao hàng thất bại và hoàn hàng](../so_do/png/bpmn_giao_that_bai.png){#hinh:bpmn-giao-that-bai width=15.5}

### Quy trình hủy đơn

Khách chỉ được gửi yêu cầu hủy khi đơn đang chờ xác nhận ([@hinh:bpmn-huy-don]). Trong thời gian yêu cầu chờ xử lý, hệ thống chặn thao tác xác nhận đơn để tránh xuất kho một đơn mà khách muốn hủy. Nếu đơn đã thanh toán trực tuyến, việc hủy đi kèm ghi nhận hoàn tiền.

![Quy trình hủy đơn](../so_do/png/bpmn_huy_don.png){#hinh:bpmn-huy-don width=15.5}

## Xác định yêu cầu hệ thống

### Yêu cầu chức năng

Danh sách 34 yêu cầu chức năng được xây dựng từ tài liệu đặc tả và cập nhật nghiệp vụ v2.0, đối chiếu với mã nguồn để ghi trạng thái thực tế ([@bang:fr]). Mức ưu tiên gồm: **B** – bắt buộc, **N** – nên có, **M** – mở rộng.

Bảng: Danh mục yêu cầu chức năng {#bang:fr widths=1.6,8.4,2.6,1,2.4}

| Mã | Yêu cầu | Tác nhân | Ưu tiên | Trạng thái |
|---|---|---|---|---|
| FR-01 | Đăng ký, đăng nhập, đăng xuất; tài khoản phải xác minh email trước khi mua hàng | Khách | B | Đã triển khai |
| FR-02 | Quản lý thông tin cá nhân, đổi mật khẩu, bật/tắt cá nhân hóa | Khách hàng | B | Đã triển khai |
| FR-03 | Xem, tìm kiếm theo tên, lọc theo danh mục, sắp xếp sản phẩm | Khách | B | Đã triển khai |
| FR-04 | Xem chi tiết sản phẩm, chọn biến thể theo khối lượng, quy cách; hiển thị giá và tình trạng còn hàng | Khách | B | Đã triển khai |
| FR-05 | Quản lý giỏ hàng: thêm, sửa số lượng, xóa; kiểm tra tồn khả dụng | Khách hàng | B | Đã triển khai |
| FR-06 | Đặt hàng, tự động tính phí giao theo tỉnh/thành và miễn phí theo ngưỡng | Khách hàng | B | Đã triển khai |
| FR-07 | Thanh toán COD, MoMo (sandbox), chuyển khoản kèm mã VietQR | Khách hàng | B | Đã triển khai |
| FR-08 | Xác minh kết quả thanh toán, chống xử lý trùng, chuyển "cần đối soát" khi chưa rõ kết quả | Hệ thống | B | Đã triển khai |
| FR-09 | Theo dõi trạng thái đơn, thanh toán, giao hàng, hoàn hàng và lịch sử sự kiện | Khách hàng | B | Đã triển khai |
| FR-10 | Gửi yêu cầu hủy khi đơn chờ xác nhận; tạm chặn xác nhận đơn | Khách hàng | B | Đã triển khai |
| FR-11 | AI tư vấn, gợi ý sản phẩm theo nhu cầu, ngân sách, khẩu vị, khối lượng, bao bì | Khách | B | Đã triển khai |
| FR-12 | AI hướng dẫn cách pha và bảo quản chè dựa trên kho kiến thức | Khách | B | Đã triển khai |
| FR-13 | Quản lý danh mục, sản phẩm, biến thể, ảnh sản phẩm | Quản trị viên | B | Đã triển khai |
| FR-14 | Quản lý tồn thực tế, tồn đang giữ, tồn khả dụng; lịch sử nhập, xuất theo biến thể | Quản trị viên | B | Đã triển khai |
| FR-15 | Quản lý khách hàng: tra cứu, khóa, mở khóa tài khoản | Quản trị viên | B | Đã triển khai |
| FR-16 | Xử lý yêu cầu hủy; không xác nhận đơn khi còn yêu cầu hủy chờ | Quản trị viên | B | Đã triển khai |
| FR-17 | Xác nhận đơn, bắt đầu giao, ghi giao thành công, giao thất bại | Quản trị viên | B | Đã triển khai |
| FR-18 | Đối soát chuyển khoản theo sao kê; truy vấn giao dịch MoMo | Quản trị viên | B | Đã triển khai |
| FR-19 | Ghi phiếu thu COD khi đơn giao thành công | Quản trị viên | B | Đã triển khai |
| FR-20 | Quản lý kiến thức pha chè: thêm, sửa, ẩn/hiện bài hướng dẫn | Quản trị viên | B | Đã triển khai |
| FR-21 | Xuất phiếu bán hàng PDF khi đơn hoàn thành và đã thanh toán | Khách hàng | M | Chưa triển khai |
| FR-22 | Thống kê giá trị đơn đã giao, dòng tiền đã xác minh, việc cần xử lý | Quản trị viên | N | Đã triển khai |
| FR-23 | Đổi phương thức thanh toán khi đủ điều kiện | Khách hàng | B | Chưa triển khai |
| FR-24 | Nhập yêu cầu tư vấn bằng giọng nói | Khách | M | Chưa triển khai |
| FR-25 | Cấu hình phí giao hàng theo tỉnh/thành và ngưỡng miễn phí | Quản trị viên | B | Đã triển khai |
| FR-26 | Tự động phát hiện giao dịch trực tuyến hết hạn, chuyển "cần đối soát" | Hệ thống | B | Đã triển khai |
| FR-27 | Ghi nhận hoàn tiền đã thực hiện (MoMo, chuyển khoản) | Quản trị viên | B | Một phần (ghi nhận thủ công) |
| FR-28 | Kết nối đơn vị vận chuyển Viettel Post | Quản trị viên | M | Chưa triển khai |
| FR-29 | Lưu, hiển thị lịch sử xử lý đơn, thanh toán, hủy, hoàn tiền, giao thất bại | Hệ thống | B | Đã triển khai |
| FR-30 | Gửi liên kết xác minh email, kích hoạt quyền mua hàng sau khi xác minh | Hệ thống | B | Đã triển khai |
| FR-31 | Gửi lại email xác minh | Khách hàng | B | Đã triển khai |
| FR-32 | Xem và xóa lịch sử hội thoại tư vấn của chính mình | Khách hàng | B | Đã triển khai |
| FR-33 | Xử lý các đơn có kết quả thanh toán chưa xác định | Quản trị viên | B | Đã triển khai |
| FR-34 | Ghi nhận giao thất bại, giao lại, nhận hàng hoàn, yêu cầu trả hàng và nhập lại kho | Quản trị viên | B | Đã triển khai |

Tổng hợp: 29/34 yêu cầu đã triển khai, 1 yêu cầu triển khai một phần, 4 yêu cầu chưa triển khai (trong đó 3 yêu cầu thuộc nhóm mở rộng).

### Yêu cầu phi chức năng

Các yêu cầu phi chức năng được xác định kèm tiêu chí đo để có thể kiểm chứng ở Chương 4 ([@bang:nfr]).

Bảng: Yêu cầu phi chức năng và tiêu chí đo {#bang:nfr widths=1.8,2.6,7,4.6}

| Mã | Nhóm | Yêu cầu | Tiêu chí đo |
|---|---|---|---|
| NFR-01 | Hiệu năng | Trang danh sách, chi tiết sản phẩm phản hồi nhanh | Thời gian phản hồi p95 dưới 2 giây với 10 người dùng đồng thời |
| NFR-02 | Hiệu năng | Chatbot trả lời trong thời gian chấp nhận được | Độ trễ trung vị dưới 8 giây, p95 dưới 15 giây; quá 12 giây chuyển dự phòng |
| NFR-03 | Bảo mật | Mật khẩu được băm, không lưu dạng rõ | Dùng bcrypt; kiểm tra trong CSDL |
| NFR-04 | Bảo mật | Chống CSRF, XSS, SQL Injection | Yêu cầu thiếu mã CSRF bị từ chối (419); dữ liệu in ra được mã hóa |
| NFR-05 | Bảo mật | Phân quyền theo vai trò và chủ sở hữu bản ghi | Khách không xem được đơn của người khác (404), không vào trang quản trị (403) |
| NFR-06 | Bảo mật | Xác thực thông báo thanh toán | IPN sai chữ ký bị từ chối, không đổi trạng thái đơn |
| NFR-07 | Quyền riêng tư | Không gửi dữ liệu cá nhân cho dịch vụ AI | Nội dung gửi Gemini không chứa email, họ tên, địa chỉ |
| NFR-08 | Tính đúng đắn | Không bán vượt tồn kho khi nhiều khách đặt cùng lúc | Giao dịch có khóa bản ghi; tồn đang giữ không vượt tồn thực tế |
| NFR-09 | Độ tin cậy | Chatbot luôn trả lời kể cả khi dịch vụ AI lỗi | Có chế độ tư vấn theo quy tắc; câu trả lời ghi rõ chế độ |
| NFR-10 | Khả năng sử dụng | Giao diện tiếng Việt, hiển thị tốt trên máy tính và điện thoại | Thông báo lỗi tiếng Việt; bố cục co giãn theo màn hình |
| NFR-11 | Bảo trì | Mã nguồn có kiểm thử tự động | Trên 100 ca kiểm thử tự động, chạy thành công toàn bộ |
| NFR-12 | Triển khai | Chạy được trên cloud ngoài môi trường phát triển | Truy cập được qua HTTPS trên Internet |

### Quy tắc nghiệp vụ

Các quy tắc nghiệp vụ chính được nhóm theo lĩnh vực và đối chiếu với vị trí xử lý trong mã nguồn ([@bang:quy-tac]).

Bảng: Quy tắc nghiệp vụ chính {#bang:quy-tac widths=1.8,9.7,4.5}

| Mã | Quy tắc | Vị trí xử lý |
|---|---|---|
| ACC-01 | Tài khoản chưa xác minh email không được dùng giỏ hàng, đặt hàng | Middleware `verified` |
| ACC-02 | Tài khoản bị khóa bị thu hồi mọi phiên đăng nhập | `CustomerStatusService` |
| INV-01 | Tồn khả dụng = tồn thực tế − tồn đang giữ; không cho đặt vượt tồn khả dụng | `CartService`, `PlaceOrder` |
| INV-02 | Đặt hàng tăng tồn đang giữ; xác nhận đơn trừ đồng thời tồn thực tế và tồn đang giữ; hủy đơn nhả tồn đang giữ | `PlaceOrder`, `ProcessOrder` |
| INV-03 | Mọi thay đổi tồn kho có mã thao tác duy nhất, không ghi trùng | `RecordStockMovement` |
| SHP-01 | Phí giao theo tỉnh/thành của địa chỉ; miễn phí khi tạm tính đạt ngưỡng cấu hình | `ShippingRate` |
| SHP-02 | Địa chỉ thuộc tỉnh chưa cấu hình phí thì không đặt được hàng | `PlaceOrder` |
| PAY-01 | Thanh toán trực tuyến có hạn 30 phút; quá hạn chuyển "cần đối soát", không tự hủy | `payments:queue-reconciliation` |
| PAY-02 | Đơn trực tuyến chỉ được xác nhận khi thanh toán ở trạng thái "đã thanh toán" | `ProcessOrder` |
| PAY-03 | Tiền MoMo chỉ được ghi nhận qua IPN hoặc truy vấn MoMo, không ghi tay | `ReconcilePayment` |
| PAY-04 | Mã giao dịch ngân hàng, mã phiếu thu COD không được dùng hai lần | Ràng buộc duy nhất trong CSDL |
| PAY-05 | Tổng đơn MoMo nằm trong khoảng 1.000 – 10.000.000 đồng | `PlaceOrder` |
| CAN-01 | Chỉ đơn "chờ xác nhận" mới được yêu cầu hủy; từ chối hủy phải có lý do | `ProcessOrder` |
| RET-01 | Chỉ đơn đã giao mới được yêu cầu trả hàng; số lượng nhập lại không vượt số đã xuất | `ManageOrderReturns`, `ProcessDelivery` |
| AI-01 | Chỉ gợi ý sản phẩm đang bán, còn hàng; giá lấy từ CSDL tại thời điểm hỏi | `CatalogMatcher` |
| AI-02 | Câu trả lời chứa SKU hoặc giá không có trong danh sách bị loại, thay bằng lời giới thiệu dựng sẵn | `AiTeaAdvisor` |
| AI-03 | Không đưa ra khẳng định chữa bệnh; câu trả lời có ghi chú mang tính tham khảo | Lời nhắc hệ thống, giao diện |

## Phân tích Use Case

### Sơ đồ Use Case tổng quát

Sơ đồ Use Case tổng quát ([@hinh:uc-tong-quat]) thể hiện các nhóm chức năng chính theo yêu cầu PI 1.3: quản lý sản phẩm và danh mục, quản lý khách hàng, giỏ hàng và đặt hàng, quản lý đơn hàng, thanh toán đa phương thức, tư vấn và gợi ý sản phẩm bằng AI. Khách hàng kế thừa toàn bộ chức năng của khách vãng lai.

![Sơ đồ Use Case tổng quát](../so_do/png/uc_tong_quat.png){#hinh:uc-tong-quat width=15.5}

### Sơ đồ Use Case theo phân hệ

Các Use Case được phân rã theo bốn phân hệ: khách hàng ([@hinh:uc-khach-hang]), đặt hàng và thanh toán ([@hinh:uc-thanh-toan]), tư vấn AI ([@hinh:uc-tu-van-ai]) và quản trị ([@hinh:uc-quan-tri]).

![Sơ đồ Use Case phân hệ khách hàng](../so_do/png/uc_khach_hang.png){#hinh:uc-khach-hang width=14}

![Sơ đồ Use Case phân hệ đặt hàng và thanh toán](../so_do/png/uc_thanh_toan.png){#hinh:uc-thanh-toan width=15}

![Sơ đồ Use Case phân hệ tư vấn AI](../so_do/png/uc_tu_van_ai.png){#hinh:uc-tu-van-ai width=15}

![Sơ đồ Use Case phân hệ quản trị](../so_do/png/uc_quan_tri.png){#hinh:uc-quan-tri width=14}

### Danh mục Use Case

Danh mục 37 Use Case và trạng thái triển khai được trình bày trong [@bang:ds-uc].

Bảng: Danh mục Use Case và trạng thái triển khai {#bang:ds-uc widths=1.8,7.2,3.4,3.6}

| Mã | Tên Use Case | Tác nhân chính | Trạng thái |
|---|---|---|---|
| UC-01 | Đăng ký tài khoản | Khách vãng lai | Đã triển khai |
| UC-02 | Đăng nhập | Khách vãng lai | Đã triển khai |
| UC-03 | Quản lý thông tin cá nhân | Khách hàng | Đã triển khai |
| UC-04 | Xem, tìm kiếm và lọc sản phẩm | Khách vãng lai | Đã triển khai |
| UC-05 | Xem chi tiết và chọn biến thể | Khách vãng lai | Đã triển khai |
| UC-06 | Quản lý giỏ hàng | Khách hàng | Đã triển khai |
| UC-07 | Đặt hàng | Khách hàng | Đã triển khai |
| UC-08 | Thanh toán COD | Khách hàng | Đã triển khai |
| UC-09 | Thanh toán MoMo | Khách hàng, MoMo | Đã triển khai (sandbox) |
| UC-10 | Thanh toán VietQR | Khách hàng | Đã triển khai |
| UC-11 | Xem lịch sử và theo dõi đơn hàng | Khách hàng | Đã triển khai |
| UC-12 | Gửi yêu cầu hủy đơn | Khách hàng | Đã triển khai |
| UC-13 | AI tư vấn và gợi ý sản phẩm | Khách vãng lai, Gemini | Đã triển khai |
| UC-14 | AI tư vấn cách pha và bảo quản | Khách vãng lai, Gemini | Đã triển khai |
| UC-15 | Quản lý danh mục, sản phẩm và biến thể | Quản trị viên | Đã triển khai |
| UC-16 | Quản lý giá bán và tồn kho | Quản trị viên | Đã triển khai |
| UC-17 | Quản lý khách hàng | Quản trị viên | Đã triển khai |
| UC-18 | Xác nhận và xử lý đơn hàng | Quản trị viên | Đã triển khai |
| UC-19 | Xử lý yêu cầu hủy đơn | Quản trị viên | Đã triển khai |
| UC-20 | Kiểm tra và xác nhận thanh toán | Quản trị viên | Đã triển khai |
| UC-21 | Quản lý dữ liệu kiến thức AI | Quản trị viên | Đã triển khai |
| UC-22 | Thống kê bán hàng | Quản trị viên | Đã triển khai |
| UC-23 | Nhập yêu cầu bằng giọng nói | Khách | Mở rộng, chưa triển khai |
| UC-24 | Xuất phiếu bán hàng PDF | Khách hàng | Mở rộng, chưa triển khai |
| UC-25 | Quản lý vận chuyển Viettel Post | Quản trị viên | Mở rộng, chưa triển khai |
| UC-26 | Thay đổi phương thức thanh toán | Khách hàng | Chưa triển khai |
| UC-27 | Xử lý hoàn tiền | Quản trị viên | Một phần (ghi nhận thủ công) |
| UC-28 | Đăng xuất | Khách hàng | Đã triển khai |
| UC-29 | Quên và đặt lại mật khẩu | Khách vãng lai | Đã triển khai |
| UC-30 | Quản lý địa chỉ nhận hàng | Khách hàng | Đã triển khai |
| UC-31 | Quản lý chính sách vận chuyển | Quản trị viên | Đã triển khai |
| UC-32 | Xử lý đơn hết hạn thanh toán | Hệ thống, Quản trị viên | Đã triển khai |
| UC-33 | Xử lý giao hàng thất bại và hoàn hàng | Quản trị viên | Đã triển khai |
| UC-34 | Xác minh địa chỉ email | Khách hàng | Đã triển khai |
| UC-35 | Gửi lại email xác minh | Khách hàng | Đã triển khai |
| UC-36 | Xem và quản lý lịch sử hội thoại AI | Khách hàng | Đã triển khai |
| UC-37 | Xử lý đơn hàng chờ đối soát thanh toán | Quản trị viên | Đã triển khai |

### Đặc tả các Use Case trọng tâm

Phần này đặc tả chi tiết 11 Use Case trọng tâm. Luồng sự kiện được viết theo hành vi thực tế của mã nguồn.

Bảng: Đặc tả UC-01 và UC-34 – Đăng ký và xác minh email {#bang:uc01 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách vãng lai |
| Mục đích | Tạo tài khoản khách hàng và xác minh quyền sở hữu email |
| Tiền điều kiện | Chưa đăng nhập |
| Luồng chính | 1. Khách mở trang Đăng ký, nhập họ tên, email, số điện thoại, mật khẩu và xác nhận mật khẩu.<br>2. Hệ thống kiểm tra dữ liệu (email đúng định dạng, chưa tồn tại; mật khẩu đủ độ dài và khớp xác nhận).<br>3. Hệ thống tạo tài khoản vai trò khách hàng, băm mật khẩu, đăng nhập và gửi email chứa liên kết xác minh có chữ ký.<br>4. Khách bấm liên kết trong email; hệ thống kiểm tra chữ ký, đánh dấu email đã xác minh. |
| Luồng thay thế | 2a. Dữ liệu không hợp lệ: hiển thị lỗi tiếng Việt tại từng trường, giữ lại dữ liệu đã nhập.<br>4a. Chưa nhận email: khách bấm "Gửi lại email xác minh" (UC-35), có giới hạn tần suất. |
| Ngoại lệ | Liên kết hết hạn hoặc sai chữ ký: từ chối và đề nghị gửi lại. |
| Hậu điều kiện | Tài khoản được kích hoạt quyền dùng giỏ hàng và đặt hàng. |

Bảng: Đặc tả UC-07 – Đặt hàng {#bang:uc07 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách hàng |
| Mục đích | Tạo đơn hàng từ các mục trong giỏ |
| Tiền điều kiện | Đã đăng nhập, email đã xác minh, tài khoản hoạt động, giỏ hàng có ít nhất một mục, sổ địa chỉ có ít nhất một địa chỉ |
| Luồng chính | 1. Khách chọn các mục trong giỏ, bấm "Xem lại đơn".<br>2. Hệ thống hiển thị danh sách sản phẩm, địa chỉ, phương thức thanh toán đang bật, tạm tính, phí giao, tổng tiền.<br>3. Khách chọn địa chỉ, phương thức thanh toán và xác nhận.<br>4. Hệ thống khóa bản ghi, kiểm tra lại tồn, giá, phí giao; tạo đơn "chờ xác nhận", giữ tồn, xóa mục khỏi giỏ.<br>5. Với COD: hiển thị chi tiết đơn. Với MoMo hoặc chuyển khoản: chuyển tới bước thanh toán. |
| Luồng thay thế | 4a. Giá, phí giao hoặc tồn đã thay đổi: báo "Giá hoặc phí giao hàng đã thay đổi. Vui lòng xem lại trước khi đặt đơn".<br>4b. Tỉnh/thành chưa có phí giao: yêu cầu chọn địa chỉ khác. |
| Ngoại lệ | Gửi trùng (bấm hai lần): mã phiên đặt hàng duy nhất ngăn tạo hai đơn. Lỗi xung đột giao dịch: tự thử lại tối đa 3 lần. |
| Hậu điều kiện | Đơn được tạo, tồn đang giữ tăng tương ứng, có sự kiện "đặt hàng" trong lịch sử đơn. |

Bảng: Đặc tả UC-09 – Thanh toán MoMo {#bang:uc09 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách hàng, MoMo Sandbox |
| Mục đích | Thanh toán đơn hàng bằng ví MoMo |
| Tiền điều kiện | Đơn MoMo ở trạng thái chờ xác nhận, thanh toán "chờ thanh toán", chưa hết hạn; MoMo Sandbox được bật |
| Luồng chính | 1. Khách bấm "Thanh toán MoMo" tại trang đơn.<br>2. Hệ thống gửi yêu cầu tạo giao dịch có chữ ký HMAC-SHA256 tới MoMo, nhận `payUrl` và chuyển khách tới đó.<br>3. Khách xác nhận thanh toán trên MoMo.<br>4. MoMo gửi IPN; hệ thống kiểm tra chữ ký, mã đối tác, mã đơn, số tiền, mã kết quả; ghi "đã thanh toán", ghi sự kiện và trả mã 204.<br>5. Khách được chuyển về trang đơn, thấy trạng thái thanh toán. |
| Luồng thay thế | 4a. Kết quả thất bại hoặc bị hủy: giữ "chờ thanh toán" đến hạn.<br>4b. Quá hạn chưa có kết quả: lịch định kỳ chuyển "cần đối soát" (UC-37), quản trị viên dùng chức năng truy vấn MoMo. |
| Ngoại lệ | IPN sai chữ ký (403) hoặc sai số tiền, mã đơn (422): bị từ chối, không thay đổi trạng thái. IPN gửi lặp: không gây tác dụng phụ lần hai. Tổng đơn ngoài khoảng 1.000 – 10.000.000 đồng: không cho chọn MoMo từ lúc đặt hàng. |
| Hậu điều kiện | Thanh toán "đã thanh toán", đơn sẵn sàng cho quản trị viên xác nhận. |

Bảng: Đặc tả UC-10 – Thanh toán chuyển khoản VietQR {#bang:uc10 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách hàng |
| Mục đích | Chuyển khoản đúng số tiền và nội dung bằng cách quét mã QR |
| Tiền điều kiện | Đơn chuyển khoản vừa tạo; cửa hàng đã cấu hình tài khoản nhận và bật VietQR |
| Luồng chính | 1. Hệ thống hiển thị ngân hàng, số tài khoản, tên chủ tài khoản, số tiền, mã nội dung chuyển khoản, hạn thanh toán.<br>2. Khách bấm "Mở mã VietQR"; trình duyệt tải ảnh QR từ VietQR.io với mã BIN, số tài khoản, số tiền, nội dung.<br>3. Khách quét mã bằng ứng dụng ngân hàng và chuyển tiền.<br>4. Quản trị viên đối soát và xác nhận (UC-20). |
| Luồng thay thế | 2a. Đơn cũ chưa lưu mã BIN hoặc VietQR tắt: chỉ hiển thị thông tin chuyển khoản dạng văn bản. |
| Ngoại lệ | Khách chuyển sai số tiền: quản trị viên không ghi nhận, tiếp tục giữ đơn để đối soát chênh lệch. |
| Hậu điều kiện | Sau đối soát: thanh toán "đã thanh toán" hoặc "đóng chưa thanh toán". |

Bảng: Đặc tả UC-12 và UC-19 – Hủy đơn {#bang:uc12 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách hàng, Quản trị viên |
| Mục đích | Cho khách yêu cầu hủy đơn chưa xác nhận và cửa hàng xử lý yêu cầu |
| Tiền điều kiện | Đơn thuộc khách hàng và đang "chờ xác nhận", chưa có yêu cầu hủy đang chờ |
| Luồng chính | 1. Khách bấm "Yêu cầu hủy đơn", nhập lý do.<br>2. Hệ thống ghi yêu cầu, sự kiện "yêu cầu hủy"; chặn thao tác xác nhận đơn.<br>3. Quản trị viên mở đơn, chọn "Đồng ý hủy".<br>4. Hệ thống chuyển đơn "đã hủy", nhả tồn đang giữ, ghi sự kiện. |
| Luồng thay thế | 3a. Quản trị viên từ chối, bắt buộc nhập lý do; đơn tiếp tục ở "chờ xác nhận".<br>4a. Đơn đã thanh toán trực tuyến: quản trị viên ghi nhận hoàn tiền với mã giao dịch hoàn khác mã nhận tiền. |
| Ngoại lệ | Đơn đã được xác nhận hoặc đã có yêu cầu đang chờ: hệ thống từ chối yêu cầu mới. |
| Hậu điều kiện | Đơn "đã hủy" và tồn được nhả, hoặc đơn tiếp tục xử lý kèm lý do từ chối. |

Bảng: Đặc tả UC-13 – AI tư vấn và gợi ý sản phẩm {#bang:uc13 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách vãng lai, khách hàng, Google Gemini |
| Mục đích | Gợi ý sản phẩm phù hợp nhu cầu, ngân sách, khẩu vị, khối lượng, bao bì |
| Tiền điều kiện | Có ít nhất một sản phẩm đang bán |
| Luồng chính | 1. Khách mở trang "Tư vấn chọn trà", nhập câu hỏi và bộ lọc tùy chọn.<br>2. Hệ thống gửi câu hỏi tới Gemini để trích xuất tiêu chí JSON; giá trị bộ lọc khách nhập được ưu tiên hơn tiêu chí trích xuất.<br>3. Bộ so khớp lọc biến thể đang bán, còn hàng, trong ngân sách, đúng loại chè; chấm điểm và chọn tối đa 4 biến thể.<br>4. Gemini viết lời giới thiệu từ danh sách; hệ thống kiểm tra SKU và giá trong câu trả lời.<br>5. Hệ thống hiển thị câu trả lời, nhãn "Gemini", thẻ sản phẩm (ảnh, giá, tồn, liên kết) và lưu lịch sử nếu khách đã đăng nhập. |
| Luồng thay thế | 2a. Câu hỏi quá chung (ví dụ "Tôi mới uống chè"): trả lời bằng câu hỏi gợi mở về khẩu vị, ngân sách.<br>3a. Không có sản phẩm phù hợp: thông báo rõ, không bịa sản phẩm. |
| Ngoại lệ | 4a. Câu trả lời chứa SKU hoặc giá ngoài danh sách: thay bằng lời giới thiệu dựng sẵn từ dữ liệu.<br>Gemini lỗi, quá 12 giây hoặc JSON sai lược đồ: chuyển "Tư vấn theo quy tắc", hiển thị nhãn tương ứng. |
| Hậu điều kiện | Khách nhận được gợi ý dựa trên dữ liệu thật; lượt hỏi được lưu kèm chế độ, độ trễ, tiêu chí và danh sách biến thể. |

Bảng: Đặc tả UC-14 – AI hướng dẫn pha và bảo quản chè {#bang:uc14 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách vãng lai, khách hàng, Google Gemini |
| Mục đích | Trả lời câu hỏi cách pha, bảo quản, đặc điểm chè dựa trên kho kiến thức của cửa hàng |
| Tiền điều kiện | Kho kiến thức có bài hướng dẫn đang hiển thị |
| Luồng chính | 1. Khách hỏi, ví dụ "Cách pha chè nõn tôm".<br>2. Gemini xác định ý định "pha chè" và loại chè.<br>3. Hệ thống tìm các bài hướng dẫn phù hợp (ưu tiên đúng loại chè, đúng chủ đề).<br>4. Gemini tóm tắt câu trả lời chỉ từ các bài được cung cấp; giao diện hiển thị câu trả lời. |
| Luồng thay thế | 3a. Không có bài phù hợp: trả lời "Hiện chưa có hướng dẫn pha hoặc bảo quản đã xác minh cho câu hỏi này". |
| Ngoại lệ | Gemini lỗi: hệ thống trả nội dung bài hướng dẫn phù hợp nhất ở chế độ quy tắc. |
| Hậu điều kiện | Câu trả lời được lưu vào lịch sử nếu khách đã đăng nhập. |

Bảng: Đặc tả UC-16 – Quản lý giá bán và tồn kho {#bang:uc16 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Quản trị viên |
| Mục đích | Cập nhật giá bán biến thể, nhập kho, xuất điều chỉnh và xem lịch sử tồn |
| Tiền điều kiện | Đăng nhập với vai trò quản trị viên |
| Luồng chính | 1. Quản trị viên mở sản phẩm, chọn biến thể, bấm "Tồn kho".<br>2. Hệ thống hiển thị tồn thực tế, tồn đang giữ, tồn khả dụng và lịch sử biến động.<br>3. Quản trị viên chọn loại "Nhập" hoặc "Xuất", nhập số lượng, lý do.<br>4. Hệ thống ghi biến động có mã thao tác duy nhất và cập nhật tồn trong giao dịch. |
| Luồng thay thế | 3a. Sửa giá bán tại form biến thể; đơn đã đặt giữ nguyên giá cũ vì đã lưu đơn giá trong chi tiết đơn. |
| Ngoại lệ | Xuất vượt tồn khả dụng hoặc gửi trùng mã thao tác: bị từ chối. |
| Hậu điều kiện | Tồn kho và lịch sử biến động được cập nhật, có nhật ký quản trị. |

Bảng: Đặc tả UC-18 – Xác nhận và xử lý đơn hàng {#bang:uc18 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Quản trị viên |
| Mục đích | Đưa đơn qua các trạng thái chờ xác nhận → đã xác nhận → đang giao → đã giao |
| Tiền điều kiện | Đơn ở trạng thái "chờ xác nhận" |
| Luồng chính | 1. Quản trị viên lọc danh sách đơn theo trạng thái, mở chi tiết đơn.<br>2. Bấm "Xác nhận đơn"; hệ thống kiểm tra không có yêu cầu hủy đang chờ và thanh toán trực tuyến đã thành công, rồi xuất kho (trừ tồn thực tế và tồn đang giữ).<br>3. Bấm "Bắt đầu giao"; đơn chuyển "đang giao".<br>4. Bấm "Giao thành công"; đơn chuyển "đã giao". Với COD, ghi phiếu thu. |
| Luồng thay thế | 4a. Giao thất bại: xử lý theo UC-33. |
| Ngoại lệ | Thao tác không hợp lệ với trạng thái hiện tại (ví dụ đơn đã bị người khác xử lý): bị từ chối kèm thông báo. Với thao tác giao hàng, nếu đơn đã thay đổi kể từ lúc mở trang: báo "Đơn hàng đã thay đổi". |
| Hậu điều kiện | Trạng thái đơn và sự kiện được ghi lại, khách thấy được trong lịch sử đơn. |

Bảng: Đặc tả UC-33 – Xử lý giao hàng thất bại và hoàn hàng {#bang:uc33 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Quản trị viên, khách hàng |
| Mục đích | Ghi nhận giao không thành công, giao lại, nhận hàng hoàn và yêu cầu trả hàng |
| Tiền điều kiện | Đơn "đang giao" (giao thất bại) hoặc "đã giao" (yêu cầu trả hàng) |
| Luồng chính | 1. Quản trị viên chọn "Giao thất bại", nhập lý do; đơn chuyển "giao thất bại".<br>2. Quản trị viên chọn "Giao lại" (đơn về "đang giao") hoặc "Nhận hàng hoàn".<br>3. Khi nhận hàng hoàn: nhập số lượng nhập lại từng dòng (0 đến số đã xuất); hệ thống cộng tồn và chuyển đơn "đã hoàn". |
| Luồng thay thế | 1a. Khách gửi yêu cầu trả hàng cho đơn đã giao; quản trị viên duyệt hoặc từ chối; khi nhận hàng trả thì nhập lại kho. |
| Ngoại lệ | Giao thất bại không có lý do, số lượng nhập lại không hợp lệ: bị từ chối. |
| Hậu điều kiện | Tồn kho phản ánh đúng hàng thực nhận lại; lịch sử đơn có đầy đủ sự kiện. |

Bảng: Đặc tả UC-37 – Xử lý đơn hàng chờ đối soát thanh toán {#bang:uc37 widths=3.5,12.5}

| Mục | Nội dung |
|---|---|
| Tác nhân | Quản trị viên |
| Mục đích | Kết luận các giao dịch trực tuyến chưa xác định được kết quả |
| Tiền điều kiện | Thanh toán ở trạng thái "cần đối soát" (quá hạn 30 phút) |
| Luồng chính | 1. Quản trị viên lọc đơn "Cần đối soát" trên danh sách đơn.<br>2. Với chuyển khoản: tra sao kê theo mã nội dung. Với MoMo: bấm "Truy vấn MoMo".<br>3. Nếu có tiền đúng số tiền: chọn "Đã nhận tiền", nhập mã giao dịch; thanh toán chuyển "đã thanh toán".<br>4. Nếu không có tiền: chọn "Không nhận được tiền"; đơn chuyển "đã hủy", nhả tồn. |
| Luồng thay thế | 4a. Tiền đến sau khi đơn đã đóng: ghi "thanh toán muộn", sau đó ghi nhận hoàn tiền. |
| Ngoại lệ | Số tiền sao kê khác tổng đơn, mã giao dịch đã dùng, ghi tay tiền MoMo: bị từ chối. |
| Hậu điều kiện | Mỗi giao dịch có kết luận rõ ràng, được ghi vào lịch sử đơn và phản ánh trong thống kê dòng tiền. |

## Kết luận chương

Chương 2 đã khảo sát bốn website bán chè Tân Cương và rút ra các hạn chế: tư vấn thủ công, biến thể sản phẩm chưa được quản lý tốt, thanh toán trực tuyến hạn chế. Trên cơ sở đó, chương đã mô hình hóa 8 quy trình nghiệp vụ bằng BPMN, xác định 34 yêu cầu chức năng (29 đã triển khai), 12 yêu cầu phi chức năng có tiêu chí đo, 17 quy tắc nghiệp vụ, xây dựng sơ đồ Use Case tổng quát, 4 sơ đồ theo phân hệ, danh mục 37 Use Case và đặc tả chi tiết 11 Use Case trọng tâm. Đây là đầu vào cho thiết kế hệ thống ở Chương 3.
