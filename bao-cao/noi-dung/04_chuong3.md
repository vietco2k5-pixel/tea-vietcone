# Chương 3. Thiết kế hệ thống

Chương này trình bày thiết kế của hệ thống được xây dựng lại theo kiến trúc REST API kết hợp ứng dụng trang đơn: kiến trúc tổng thể và mô hình triển khai, thiết kế động bằng sơ đồ tuần tự và sơ đồ trạng thái, thiết kế cơ sở dữ liệu, thiết kế giao diện lập trình, module tư vấn AI, thiết kế bảo mật, thiết kế giao diện người dùng và bảng truy vết từ yêu cầu tới mã nguồn và kiểm thử. Mọi tên bảng, điểm cuối API và màn hình nhắc trong chương đều có trong mã nguồn; sơ đồ ERD và danh sách API được sinh tự động từ cấu trúc CSDL và bảng định tuyến thật.

## Thiết kế kiến trúc

### Kiến trúc tổng thể

Hệ thống gồm ứng dụng trang đơn chạy trên trình duyệt và một ứng dụng Laravel cung cấp REST API, cùng nằm trong một kho mã và được đóng gói thành một ảnh container ([@hinh:kien-truc]). Ứng dụng Laravel được chia thành các tầng theo [@bang:tang].

![Kiến trúc tổng thể của hệ thống](../hinh/so-do/kien-truc.png){#hinh:kien-truc width=15.5}

Bảng: Các tầng của hệ thống {#bang:tang widths=3,6,7}

| Tầng | Thành phần | Trách nhiệm |
|---|---|---|
| Trình bày | SPA Vue 3 (`resources/js`): trang, thành phần, kho Pinia, Vue Router | Hiển thị, điều hướng, giữ trạng thái giỏ hàng và hội thoại; gọi API qua một lớp `client.ts` tự gắn mã CSRF và chuyển lỗi `422` thành lỗi từng trường |
| Điều khiển HTTP | Route `/api/v1`, middleware, Controller, Form Request, API Resource (`app/Http/Api/V1`) | Xác thực phiên, kiểm tra quyền và tần suất, kiểm tra dữ liệu vào, gọi tầng nghiệp vụ, định dạng JSON trả về |
| Nghiệp vụ | Các miền trong `app/Domain`: Account, Catalog, Cart, Order, Payment, Inventory, Shipping, Delivery, Returns, Advisor, TeaGuide, Reports, Audit | Thực hiện quy tắc nghiệp vụ; tự mở giao dịch CSDL và khóa bản ghi khi cần; ghi lịch sử và nhật ký |
| Dữ liệu | Model Eloquent, migration, seeder | Ánh xạ bảng, quan hệ; tạo cấu trúc giống nhau trên SQLite, MySQL, TiDB |
| Tích hợp ngoài | `OrcaRouterClient`, `MomoGateway`, `VietQr`, `ViettelPostGateway`, `SimulatedCarrier` | Gọi dịch vụ bên ngoài qua giao diện riêng, có thể thay bằng bản giả lập khi kiểm thử |

Nguyên tắc thiết kế chính của tầng nghiệp vụ:

- **Một lớp một nghiệp vụ**: `PlaceOrder` chỉ tạo đơn; `OrderWorkflow` chỉ chuyển trạng thái đơn và ghi lịch sử; `OrderFulfillment` xử lý xác nhận, chuẩn bị, giao hàng; `PaymentService` xử lý thanh toán và đối soát; `InventoryService` là nơi duy nhất thay đổi tồn kho; `ShipmentService` xử lý vận đơn; `AdvisorService` điều phối trợ lý tư vấn.
- **Mô hình trạng thái tập trung**: các cạnh chuyển trạng thái đơn được khai báo một lần trong `OrderStatus::allowedNext()`; mọi nghiệp vụ chuyển trạng thái đều qua `OrderWorkflow`, nên không có đường tắt làm sai vòng đời đơn.
- **Ghi vết đầy đủ**: mỗi lần chuyển trạng thái đơn sinh một dòng `order_status_histories`; mỗi thay đổi tồn kho sinh một dòng `stock_movements`; thao tác quản trị quan trọng sinh một dòng `audit_logs`.
- **Thay thế được**: dịch vụ ngoài được tiêm qua hàm khởi tạo. Kiểm thử tự động dùng `Http::fake` hoặc bản giả lập, không gọi OrcaRouter, MoMo hay Viettel Post thật. Khi thiếu khóa cấu hình, chức năng tương ứng tự ẩn (MoMo, VietQR) hoặc chuyển sang chế độ dự phòng (trợ lý theo luật, vận chuyển mô phỏng).

### Mô hình triển khai

Ảnh container được dựng từ `Dockerfile.vercel` qua hai giai đoạn: giai đoạn đầu dùng Node.js biên dịch SPA bằng Vite; giai đoạn sau dùng ảnh FrankenPHP (PHP 8.4), cài các phần mở rộng `pdo_mysql`, `intl`, `gd`, `bcmath`, cài thư viện PHP và chép tài nguyên đã biên dịch. Cùng một ảnh chạy trên Vercel Container Runtime và trên máy cá nhân bằng Docker. Cấu hình triển khai được đặt hoàn toàn bằng biến môi trường ([@bang:bien-moi-truong]); không có khóa bí mật nào nằm trong mã nguồn.

Bảng: Nhóm biến môi trường của bản triển khai {#bang:bien-moi-truong widths=4.5,11.5}

| Nhóm | Vai trò |
|---|---|
| `APP_*`, `SESSION_*` | Khóa ứng dụng, địa chỉ website, tắt chế độ gỡ lỗi, phiên lưu trong CSDL |
| `DB_*` | Kết nối TiDB Cloud (giao thức MySQL, cổng 4000, bắt buộc TLS) |
| `ORCAROUTER_*`, `ADVISOR_LLM_TIMEOUT` | Khóa và mô hình OrcaRouter (mặc định `orcarouter/free`), thời gian chờ tối đa của trợ lý |
| `MOMO_*` | Mã đối tác, khóa ký và địa chỉ MoMo; mặc định môi trường sandbox |
| `VIETQR_*` | Ngân hàng, số tài khoản, tên chủ tài khoản nhận chuyển khoản |
| `VTP_*` | Tài khoản và mã bí mật webhook Viettel Post (Dev/Test); để trống thì dùng bộ mô phỏng |
| `MAIL_*` | Máy chủ SMTP gửi email xác minh, đặt lại mật khẩu, thông báo đơn |
| `PRODUCT_IMAGE_DISK`, `AWS_*` | Lưu ảnh sản phẩm tải lên trên dịch vụ tương thích S3 ở môi trường thật |
| `CRON_TOKEN`, `PAYMENT_TTL_MINUTES` | Mã bảo vệ điểm gọi định kỳ xử lý đơn quá hạn; hạn thanh toán (mặc định 30 phút) |

Tự động triển khai khi đẩy mã được tắt bằng `"git": {"deploymentEnabled": false}` trong `vercel.json`. Mỗi lần đẩy mã, hệ thống tích hợp liên tục (GitHub Actions) chạy kiểm thử trên SQLite, chạy lại trên MySQL 8.4 kèm kiểm thử đầu–cuối, và dựng thử ảnh container để kiểm tra trang chủ cùng điểm `/api/v1/health`.

## Thiết kế động

### Tuần tự đặt hàng

[@hinh:tt-dat-hang] mô tả trình tự tạo đơn. Hai điểm thiết kế quan trọng là khóa bất biến chống tạo trùng đơn và khóa dòng tồn kho trong giao dịch chống bán vượt tồn. Giá được đọc lại từ CSDL tại thời điểm tạo đơn và so với tổng tiền khách đã xem; nếu khác, đơn không được tạo.

![Sơ đồ tuần tự đặt hàng](../hinh/so-do/sequence-dat-hang.png){#hinh:tt-dat-hang width=15.5}

### Tuần tự tư vấn AI

[@hinh:tt-tu-van] mô tả trình tự tư vấn theo mô hình lai. OrcaRouter được gọi tối đa hai lần (trích tiêu chí và viết lời tư vấn) trong tổng thời gian chờ cấu hình được (mặc định 8 giây); lần gọi thứ hai chỉ thực hiện khi còn đủ thời gian. Việc chọn sản phẩm luôn do truy vấn CSDL đảm nhận.

![Sơ đồ tuần tự tư vấn AI](../hinh/so-do/sequence-tu-van.png){#hinh:tt-tu-van width=15.5}

### Tuần tự thanh toán MoMo

Trình tự thanh toán MoMo đã trình bày ở [@hinh:momo-ipn] (Chương 1). Khi nhận IPN, `MomoGateway::verifyIpn` kiểm tra các trường bắt buộc đều là giá trị đơn (chuỗi hoặc số), mã đối tác đúng và chữ ký HMAC-SHA256 khớp bằng phép so sánh thời gian hằng. Sau đó `PaymentService` khóa bản ghi đơn và thanh toán, bỏ qua nếu giao dịch đã được ghi nhận, kiểm tra số tiền rồi mới ghi "đã thanh toán". Khi đơn quá hạn, lệnh xử lý định kỳ hỏi lại MoMo trước khi quyết định hủy hay chuyển đối soát; lời gọi mạng được thực hiện ngoài giao dịch để không giữ khóa trong lúc chờ.

### Biểu đồ trạng thái đơn hàng

Đơn hàng có 11 trạng thái theo mô hình trạng thái của tài liệu v2.0 ([@hinh:trang-thai-don], [@bang:trang-thai-don]). Mọi lần chuyển đều khóa bản ghi đơn, kiểm tra cạnh chuyển có hợp lệ không, ghi thời điểm tương ứng và một dòng lịch sử.

![Biểu đồ trạng thái đơn hàng](../hinh/so-do/trang-thai-don.png){#hinh:trang-thai-don width=11}

Bảng: Trạng thái đơn hàng {#bang:trang-thai-don widths=4.5,4,7.5}

| Mã | Tên hiển thị | Ý nghĩa |
|---|---|---|
| `pending_payment` | Chờ thanh toán | Đơn MoMo/VietQR chưa có kết quả thanh toán, còn trong hạn |
| `pending_verification` | Chờ xác minh thanh toán | Quá hạn nhưng chưa xác định được kết quả; chờ quản trị viên đối soát, vẫn giữ hàng |
| `pending_confirmation` | Chờ xác nhận | Đơn COD mới, hoặc đơn trực tuyến đã thanh toán; chờ cửa hàng xác nhận |
| `confirmed` | Đã xác nhận | Đã trừ tồn thực tế |
| `processing` | Đang chuẩn bị hàng | Cửa hàng đang đóng gói |
| `shipping` | Đang giao | Đã bàn giao, có vận đơn |
| `completed` | Hoàn thành | Giao thành công |
| `cancelled` | Đã hủy | Khách hủy, cửa hàng hủy hoặc quá hạn chưa thanh toán |
| `delivery_failed` | Giao không thành công | Chờ quyết định giao lại hay nhận hoàn |
| `returning` | Đang hoàn hàng | Hàng đang trả về cửa hàng |
| `returned` | Đã hoàn hàng | Đã nhận lại hàng và nhập kho |

Song song với trạng thái đơn, trạng thái thanh toán tổng thể của đơn gồm: chưa thanh toán, đang chờ thanh toán, chờ xác minh, đã thanh toán, chờ hoàn tiền, đã hoàn một phần, đã hoàn tiền. Mỗi lần tạo giao dịch MoMo hoặc phát mã VietQR sinh một bản ghi trong bảng `payments`; đổi phương thức thanh toán đánh dấu bản ghi cũ là không còn hiệu lực và ghi một dòng `payment_method_histories`.

## Thiết kế cơ sở dữ liệu

### Nguyên tắc thiết kế

Cơ sở dữ liệu gồm 39 bảng: 32 bảng phục vụ nghiệp vụ (kể cả bảng phiên và mã đặt lại mật khẩu) và 7 bảng hạ tầng của Laravel (bộ nhớ đệm, khóa bộ nhớ đệm, hàng đợi, lô công việc, công việc lỗi, mã thông báo truy cập, lịch sử migration). Các sơ đồ ERD trong mục này được sinh tự động bằng `bao-cao/so-do/erd_tu_csdl.py` từ cấu trúc CSDL sau khi chạy toàn bộ migration, nên luôn khớp với mã nguồn. Các nguyên tắc chung:

1. **Tiền tệ** lưu bằng số nguyên không dấu theo đơn vị đồng (giá biến thể kiểu `INT UNSIGNED`, tổng tiền đơn kiểu `BIGINT UNSIGNED`), tránh sai số của kiểu số thực.
2. **Ảnh chụp dữ liệu tại thời điểm đặt**: chi tiết đơn lưu mã SKU, tên sản phẩm, nhãn biến thể, đơn giá; đơn lưu tên, số điện thoại, địa chỉ người nhận. Sửa sản phẩm hay địa chỉ về sau không làm thay đổi đơn cũ.
3. **Tồn kho hai đại lượng**: `on_hand` (tồn thực tế) và `reserved` (đang giữ) trong bảng `stock_levels`; tồn khả dụng là hiệu hai đại lượng.
4. **Ràng buộc duy nhất làm hàng rào cuối**: mã đơn, khóa bất biến của đơn, mã SKU, mã giao dịch thanh toán, biến động tồn theo chứng từ, mã băm sự kiện vận chuyển đều có chỉ mục duy nhất; dù mã nghiệp vụ có sai sót, CSDL vẫn không cho ghi trùng.
5. **Lịch sử chỉ thêm**: các bảng lịch sử (`order_status_histories`, `stock_movements`, `shipment_events`, `audit_logs`) chỉ thêm dòng, không sửa.

### Nhóm tài khoản

Nhóm tài khoản ([@hinh:erd-tai-khoan]) gồm `users` (vai trò khách hàng hoặc quản trị viên, trạng thái hoạt động hoặc bị khóa kèm lý do và thời điểm, thời điểm xác minh email), `addresses` (sổ địa chỉ, một địa chỉ mặc định), `sessions` (phiên đăng nhập lưu trong CSDL để thu hồi được khi khóa tài khoản), `password_reset_tokens` và `audit_logs` (người thực hiện, hành động, đối tượng, thay đổi, địa chỉ IP).

![ERD nhóm tài khoản](../hinh/so-do/erd_tai_khoan.png){#hinh:erd-tai-khoan width=12}

### Nhóm sản phẩm và tồn kho

Một sản phẩm thuộc một danh mục và có nhiều biến thể ([@hinh:erd-san-pham]). Thuộc tính dùng cho lọc và tư vấn đặt ở `products`: loại chè (`tea_type`), hương vị (`taste`), độ chát 1–5 (`astringency`), các mục đích phù hợp (`purposes`), tên không dấu để tìm kiếm (`name_search`), số lượng đã bán. Mỗi biến thể (`product_variants`) có mã SKU, khối lượng, quy cách đóng gói, giá bán, giá gốc và đúng một dòng `stock_levels`. Dữ liệu mẫu gồm 29 sản phẩm với 40 SKU (biến thể).

![ERD nhóm sản phẩm và tồn kho](../hinh/so-do/erd_san_pham.png){#hinh:erd-san-pham width=13}

Bảng: Các trường chính của bảng stock_movements {#bang:t-bien-dong widths=4,3.5,8.5}

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| `type` | VARCHAR | Loại biến động: nhập (`receive`), xuất (`issue`), điều chỉnh (`adjust`), giữ (`reserve`), nhả (`release`), xuất theo đơn (`commit`), nhập lại (`restock`) |
| `quantity` | INT | Số lượng thay đổi |
| `on_hand_after`, `reserved_after` | INT | Tồn thực tế, tồn đang giữ sau biến động, dùng để đối chiếu |
| `reference_type`, `reference_id` | VARCHAR, BIGINT | Chứng từ gây ra biến động (đơn hàng, yêu cầu trả, thao tác quản trị) |
| `actor_id` | BIGINT | Người thực hiện (rỗng nếu do hệ thống) |

### Nhóm giỏ hàng và đơn hàng

Nhóm đơn hàng ([@hinh:erd-don-hang]) gồm `cart_items` (giỏ hàng lưu ở máy chủ theo khách), `orders`, `order_items`, `order_status_histories`, `order_cancellation_requests`, `delivery_failures`, `return_requests` và cấu hình giao hàng `shipping_zones`, `shipping_zone_provinces` (một khu vực gồm nhiều tỉnh/thành, có phí và cờ cho phép COD). Ngưỡng miễn phí giao hàng lưu trong bảng `settings`.

![ERD nhóm giỏ hàng và đơn hàng](../hinh/so-do/erd_don_hang.png){#hinh:erd-don-hang width=15.5}

Bảng: Các trường chính của bảng orders {#bang:t-orders widths=4.5,3.5,8}

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| `order_code` | VARCHAR, duy nhất | Mã đơn dạng `CV` + ngày + hậu tố ngẫu nhiên; dùng làm nội dung chuyển khoản |
| `status`, `payment_status` | VARCHAR | Trạng thái đơn (11 giá trị) và trạng thái thanh toán tổng thể |
| `payment_method` | VARCHAR | `cod`, `momo` hoặc `vietqr` |
| `subtotal`, `shipping_fee`, `total_amount` | BIGINT UNSIGNED | Tạm tính, phí giao, tổng tiền (đồng) |
| `shipping_zone_id`, `province_code` | BIGINT, VARCHAR | Khu vực tính phí và tỉnh/thành nhận hàng |
| `recipient_name`, `recipient_phone`, `shipping_address` | VARCHAR | Ảnh chụp thông tin người nhận |
| `idempotency_key` | VARCHAR, duy nhất | Khóa bất biến chống tạo trùng đơn |
| `payment_expires_at` | DATETIME | Hạn thanh toán của đơn trực tuyến |
| `confirmed_at`, `completed_at`, `cancelled_at`, `cancel_reason` | DATETIME, VARCHAR | Mốc thời gian của vòng đời đơn |
| `tracking_code` | VARCHAR | Mã vận đơn |

### Nhóm thanh toán

Nhóm thanh toán ([@hinh:erd-thanh-toan]) gồm `payments` (mỗi lần tạo giao dịch MoMo hoặc phát mã VietQR; mã yêu cầu, mã giao dịch, số tiền mong đợi và thực nhận, trạng thái, hạn, người xác minh, dữ liệu thô từ cổng), `payment_method_histories`, `payment_reconciliations` (hồ sơ đối soát: lý do mở, kết quả, số tiền xác minh, mã tham chiếu, người xử lý) và `refunds` (yêu cầu hoàn tiền và kết quả).

![ERD nhóm thanh toán](../hinh/so-do/erd_thanh_toan.png){#hinh:erd-thanh-toan width=13}

### Nhóm vận chuyển

Nhóm vận chuyển ([@hinh:erd-van-chuyen]) gồm `shipments` (một vận đơn cho mỗi đơn: đơn vị vận chuyển, mã vận đơn, mã và tên trạng thái mới nhất, phí, dữ liệu thô) và `shipment_events` (hành trình; mỗi sự kiện có mã băm nội dung duy nhất để webhook gửi lặp không tạo dòng trùng).

![ERD nhóm vận chuyển](../hinh/so-do/erd_van_chuyen.png){#hinh:erd-van-chuyen width=8}

### Nhóm tư vấn AI

Nhóm tư vấn ([@hinh:erd-tu-van]) gồm `chat_sessions` (hội thoại của khách đăng nhập, kèm tiêu chí đã gộp qua các lượt), `chat_messages` (vai trò, nội dung, chế độ trả lời `llm` hoặc `rules`, ý định, tiêu chí, danh sách biến thể và bài kiến thức đã dùng, độ trễ, cờ cho biết lời LLM bị bộ kiểm tra loại), `tea_knowledge` (kho kiến thức pha và bảo quản do quản trị viên quản lý) và `product_views` (lượt xem dùng cho cá nhân hóa). Thẻ sản phẩm trong hội thoại cũ chỉ lưu mã biến thể; khi mở lại, giá và tồn được đọc lại từ CSDL.

![ERD nhóm tư vấn AI](../hinh/so-do/erd_tu_van.png){#hinh:erd-tu-van width=13}

## Thiết kế giao diện lập trình (API)

### Quy ước chung

API gồm 109 điểm cuối, sinh từ bảng định tuyến bằng `tools/api_table.py` (danh sách đầy đủ ở `bao-cao/so-lieu/api.md`). Theo quyền truy cập: 20 điểm công khai, 26 điểm cho khách đã đăng nhập và 63 điểm cho quản trị viên. Các quy ước:

- Dữ liệu vào và ra dạng JSON; danh sách có phân trang trả kèm `meta` (trang hiện tại, trang cuối, tổng số).
- Lỗi kiểm tra dữ liệu trả `422` với thông báo tiếng Việt theo từng trường; thao tác không hợp lệ với trạng thái hiện tại trả `409` kèm mã lỗi máy đọc được (ví dụ `handover_in_progress`); tài nguyên của người khác bị từ chối: đơn hàng, phiếu PDF, yêu cầu trả và hội thoại trả `404`, địa chỉ trả `403`, không lộ dữ liệu.
- Mọi yêu cầu thay đổi dữ liệu từ SPA phải kèm mã CSRF; mỗi nhóm route có bộ đếm tần suất riêng.
- Tài nguyên đơn hàng được định danh bằng mã đơn (`{code}`) thay vì khóa số tăng dần, giảm khả năng đoán mã.

### Nhóm điểm cuối

Bảng: Các nhóm điểm cuối API {#bang:api-nhom widths=5.5,1.6,3,5.9}

| Nhóm (tiền tố) | Số điểm | Quyền | Chức năng |
|---|---|---|---|
| `/api/v1/auth` | 8 | Công khai | Đăng ký, đăng nhập, đăng xuất, phiên hiện tại, quên và đặt lại mật khẩu, xác minh email |
| `/api/v1/account` | 7 | Khách | Hồ sơ, đổi mật khẩu, sổ địa chỉ |
| `/api/v1/products`, `/api/v1/categories`, `/api/v1/provinces`, `/api/v1/tea-guide` | 6 | Công khai | Danh mục, tìm kiếm, lọc, chi tiết sản phẩm, tỉnh/thành, bài hướng dẫn pha chè |
| `/api/v1/cart`, `/api/v1/checkout`, `/api/v1/shipping` | 7 | Khách | Giỏ hàng, gộp giỏ, xem trước đơn, báo giá phí giao |
| `/api/v1/orders` | 8 | Khách | Đặt hàng, danh sách và chi tiết đơn, thanh toán, đổi phương thức, yêu cầu hủy, yêu cầu trả, phiếu PDF |
| `/api/v1/advisor` | 4 | Công khai | Gửi tin nhắn tư vấn; danh sách, chi tiết, xóa hội thoại (khách đăng nhập) |
| `/api/v1/admin/...` | 63 | Quản trị viên | Danh mục, sản phẩm, biến thể, ảnh, tồn kho, khách hàng, đơn hàng, hủy, đối soát, hoàn tiền, trả hàng, vận chuyển, kiến thức, thống kê, hội thoại AI, tin nhắn liên hệ, nhật ký |
| `/payments/momo/ipn`, `/webhooks/viettelpost`, `/cron/payments/...` | 4 | Hệ thống ngoài | IPN MoMo, trang trở về từ MoMo, webhook Viettel Post, điểm gọi định kỳ có mã bảo vệ |

[@bang:api-chinh] liệt kê một số điểm cuối tiêu biểu của luồng mua hàng và tư vấn.

Bảng: Một số điểm cuối tiêu biểu {#bang:api-chinh widths=1.8,6.4,7.8}

| Phương thức | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/api/v1/products` | Danh sách sản phẩm; lọc theo từ khóa (có dấu, không dấu), danh mục, loại chè, giá, khối lượng, bao bì, còn hàng; sắp xếp |
| GET | `/api/v1/products/{slug}` | Chi tiết sản phẩm và các biến thể kèm giá, tồn khả dụng |
| PUT | `/api/v1/cart/items/{variant}` | Đặt số lượng của một biến thể trong giỏ (giới hạn theo tồn khả dụng, tối đa 99) |
| POST | `/api/v1/checkout/preview` | Tính tạm tính, phí giao theo khu vực, tổng tiền và các phương thức dùng được |
| POST | `/api/v1/orders` | Tạo đơn; cần tiêu đề `Idempotency-Key` và tổng tiền đã xem |
| POST | `/api/v1/orders/{code}/payments` | Bắt đầu thanh toán MoMo (trả `payUrl`) hoặc VietQR (trả thông tin mã QR) |
| POST | `/api/v1/orders/{code}/payment-method` | Đổi phương thức thanh toán |
| POST | `/api/v1/orders/{code}/cancel-request` | Gửi yêu cầu hủy |
| GET | `/api/v1/orders/{code}/invoice.pdf` | Tải phiếu bán hàng PDF (đơn hoàn thành và đã thanh toán) |
| POST | `/api/v1/advisor/messages` | Gửi câu hỏi tới trợ lý; trả lời, thẻ sản phẩm, chế độ trả lời |
| POST | `/api/v1/admin/orders/{code}/confirm` | Xác nhận đơn |
| POST | `/api/v1/admin/orders/{code}/ship` | Bàn giao vận chuyển, tạo vận đơn |
| POST | `/api/v1/admin/orders/{code}/confirm-transfer` | Xác nhận đã nhận chuyển khoản |
| GET | `/api/v1/admin/reports` | Thống kê theo khoảng ngày; có định dạng CSV |

## Thiết kế module tư vấn AI

### Các thành phần

Module tư vấn nằm trong miền `app/Domain/Advisor` và chỉ đọc dữ liệu, không gọi nghiệp vụ đơn hàng, thanh toán hay tồn kho ([@bang:ai-thanh-phan]).

Bảng: Các thành phần của module tư vấn {#bang:ai-thanh-phan widths=4,12}

| Thành phần | Trách nhiệm |
|---|---|
| `SafetyGuard` | Chặn câu hỏi về công dụng chữa bệnh, thông tin cá nhân, yêu cầu đổi giá hoặc cam kết ngoài chính sách; trả lời từ chối dựng sẵn |
| `PiiScrubber` | Che số điện thoại (kể cả dạng không có số 0 đầu), email trước khi gửi nội dung ra OrcaRouter |
| `RuleExtractor` | Trích ý định và tiêu chí bằng luật: từ khóa tiếng Việt có dấu và không dấu, số tiền ("500k", "nửa triệu"), khối lượng, quy cách |
| `LlmExtractor`, `OrcaRouterClient` | Gọi OrcaRouter với chỉ dẫn hệ thống liệt kê các giá trị hợp lệ; đọc và kiểm tra JSON trả về |
| `Criteria` | Tiêu chí tư vấn: ngân sách tối thiểu và tối đa, loại chè, hương vị, độ chát tối đa, mục đích, khối lượng, quy cách, các loại cần so sánh; gộp với tiêu chí các lượt trước |
| `ProductMatcher` | Lọc cứng và chấm điểm biến thể, chọn tối đa 3 sản phẩm khác nhau |
| `KnowledgeBase` | Tìm bài trong kho kiến thức theo chủ đề, loại chè và từ khóa |
| `ReplyWriter`, `OutputGuard` | Mời LLM viết lại lời tư vấn; kiểm tra mã SKU và số tiền trong lời viết |
| `ConversationStore` | Lưu hội thoại và tin nhắn của khách đăng nhập; đặt tiêu đề hội thoại từ câu hỏi đầu tiên |

### Thuật toán chọn và xếp hạng sản phẩm

`ProductMatcher` chỉ xét các biến thể đang bán, thuộc sản phẩm đang hiển thị, có tồn khả dụng lớn hơn 0. **Lọc cứng** theo loại chè, quy cách, khối lượng và ngân sách tối đa nếu khách có nêu. Các biến thể còn lại được **chấm điểm** theo [@bang:diem]; xếp theo điểm giảm dần, cùng điểm thì giá thấp hơn đứng trước; mỗi sản phẩm chỉ lấy một biến thể; lấy tối đa 3 kết quả. Mỗi tiêu chí khớp sinh một "lý do" ngắn (ví dụ "Trong ngân sách 500.000 ₫", "Hợp làm quà biếu") hiển thị trên thẻ sản phẩm và đưa vào lời tư vấn.

Bảng: Điểm cộng khi xếp hạng biến thể {#bang:diem widths=9,2.5,4.5}

| Điều kiện | Điểm | Ghi chú |
|---|---|---|
| Đúng hương vị khách muốn | +3 | |
| Đúng mục đích (uống hằng ngày, quà biếu) | +3 | |
| Độ chát không vượt mức khách chấp nhận | +2 | |
| Giá không thấp hơn ngân sách tối thiểu | +2 | |
| Được mua nhiều | 0 đến +2 | Tỷ lệ theo số đã bán so với sản phẩm bán chạy nhất trong tập |
| Sản phẩm nổi bật | +1 | |
| Hợp loại chè khách hay xem, mua (khách đăng nhập) | 0 đến +2 | Chỉ xếp hạng lại, không vượt qua lọc cứng |

### Kiểm tra đầu ra và cơ chế dự phòng

Sau khi LLM viết lời tư vấn, `OutputGuard` tìm mọi mã SKU và mọi số tiền trong lời viết; nếu có mã hoặc số tiền không thuộc danh sách đã chọn, lời viết bị loại và hệ thống dùng lời dựng sẵn, đồng thời đánh dấu tin nhắn (trường `guarded`) để thống kê và xem lại. Khi OrcaRouter không dùng được (chưa cấu hình khóa, lỗi kết nối, mã lỗi HTTP, quá thời gian, JSON sai), trợ lý chuyển sang chế độ theo luật ở bước bị lỗi. Mỗi câu trả lời ghi chế độ `llm` hoặc `rules`, cho phép thống kê tỷ lệ dùng LLM trong trang quản trị.

### Quyền riêng tư khi gọi AI

Nội dung gửi OrcaRouter chỉ gồm chỉ dẫn hệ thống, câu hỏi đã che dữ liệu cá nhân và danh sách sản phẩm công khai (tên, SKU, giá, thuộc tính). Họ tên, email, số điện thoại, địa chỉ, lịch sử đơn của khách không bao giờ được gửi. Hồ sơ khẩu vị dùng cho cá nhân hóa chỉ được tính và sử dụng trong CSDL của cửa hàng.

## Thiết kế bảo mật

Các biện pháp bảo mật được thiết kế theo OWASP Top 10 và kiểm chứng bằng nhóm kiểm thử bảo mật (Chương 4) ([@bang:bao-mat]).

Bảng: Thiết kế bảo mật {#bang:bao-mat widths=3.5,12.5}

| Khía cạnh | Thiết kế |
|---|---|
| Xác thực | Phiên cookie qua Laravel Sanctum, cờ `HttpOnly`, `SameSite`; mật khẩu băm bcrypt; xác minh email bằng liên kết có chữ ký; khóa tài khoản xóa mọi phiên và mã thông báo |
| Kiểm soát truy cập | Middleware `EnsureAdmin` cho toàn bộ `/api/v1/admin`; `EnsureActiveAccount` chặn tài khoản bị khóa; truy vấn đơn, phiếu PDF, yêu cầu trả, hội thoại luôn lọc theo chủ sở hữu; `AddressPolicy` cho sổ địa chỉ |
| CSRF | Sanctum kiểm tra mã CSRF trên mọi yêu cầu thay đổi dữ liệu từ SPA; IPN và webhook nằm ngoài, được bảo vệ bằng chữ ký hoặc mã bí mật |
| SQL Injection | Truy vấn tham số hóa qua Eloquent và Query Builder; từ khóa tìm kiếm được chuẩn hóa trước khi đưa vào truy vấn `LIKE` |
| XSS | Vue mã hóa ký tự khi hiển thị; không dùng `v-html` cho dữ liệu người dùng; lời tư vấn hiển thị dạng văn bản |
| Chèn công thức CSV | `CsvCell::safe()` thêm dấu nháy trước ô bắt đầu bằng `=`, `+`, `-`, `@` khi xuất thống kê |
| Giới hạn tần suất | Bộ đếm riêng cho đăng ký, đăng nhập, quên mật khẩu, liên hệ, giỏ hàng, đặt hàng, thanh toán, hủy, trả hàng, trợ lý, IPN, webhook, cron |
| Dữ liệu từ bên ngoài | IPN MoMo kiểm tra chữ ký HMAC và kiểu từng trường; webhook Viettel Post kiểm tra mã bí mật và kiểu từng trường; dữ liệu sai trả 4xx thay vì gây lỗi máy chủ |
| Bí mật | Khóa OrcaRouter, MoMo, Viettel Post, mật khẩu CSDL chỉ nằm trong biến môi trường; `APP_DEBUG=false` ở môi trường thật |

## Thiết kế giao diện

### Sơ đồ trang và nguyên tắc

Giao diện khách hàng theo kiểu trang giới thiệu (landing page) cho trang chủ, các trang còn lại dùng chung đầu trang đầy đủ chức năng (tìm kiếm, danh mục, giỏ hàng, tài khoản) và nút chat nổi ở mọi trang. Giao diện quản trị dùng bố cục thanh điều hướng bên trái với các mục: tổng quan, danh mục, sản phẩm, tồn kho, đơn hàng, yêu cầu hủy, đối soát, hoàn tiền, trả hàng, vận chuyển, thống kê, hội thoại AI, kiến thức chè, khách hàng, tin nhắn liên hệ, nhật ký. Các nguyên tắc:

1. **Dữ liệu thật trên mọi thẻ**: giá, tồn khả dụng, trạng thái lấy từ API tại thời điểm hiển thị; thẻ sản phẩm trong khung chat có nút thêm vào giỏ.
2. **Trạng thái rõ ràng**: đơn hàng hiển thị lịch sử trạng thái, hành trình vận chuyển, hạn thanh toán có đồng hồ đếm ngược.
3. **Co giãn theo màn hình**: kiểm thử đầu–cuối chạy trên cả cỡ máy tính và điện thoại; bảng quản trị cuộn ngang trên màn hình hẹp.
4. **Tư vấn minh bạch**: câu trả lời ghi rõ là gợi ý, các nhãn như độ chát được nêu là đánh giá tham khảo của cửa hàng.
5. **Thông báo lỗi chỉ dẫn**: lỗi hiển thị cạnh trường nhập bằng tiếng Việt, nói rõ cần sửa gì.

### Màn hình chính

Các màn hình dưới đây được chụp tự động bằng Playwright trên bản chạy cục bộ với dữ liệu mẫu (trợ lý ở chế độ theo luật). [@bang:man-hinh] đối chiếu màn hình với yêu cầu chức năng; bộ ảnh đầy đủ cho cả máy tính và điện thoại nằm trong thư mục `bao-cao/hinh/man-hinh`.

Bảng: Các màn hình chính và yêu cầu tương ứng {#bang:man-hinh widths=5,6,5}

| Màn hình | Nội dung chính | FR |
|---|---|---|
| Trang chủ | Giới thiệu vùng chè, sản phẩm nổi bật, lối vào tư vấn | FR-02 |
| Danh sách sản phẩm | Bộ lọc, sắp xếp, thẻ sản phẩm | FR-02, FR-03 |
| Chi tiết sản phẩm | Chọn biến thể, giá và tồn đổi theo | FR-04 |
| Giỏ hàng, đặt hàng | Chọn mục, địa chỉ, phương thức, phí giao | FR-06, FR-25 |
| Thanh toán VietQR | Mã QR, thông tin tài khoản, đồng hồ đếm ngược | FR-08, FR-18 |
| Chi tiết đơn của khách | Lịch sử trạng thái, thanh toán, hành trình | FR-09, FR-29 |
| Trợ lý tư vấn, khung chat nổi | Hội thoại, thẻ gợi ý, lịch sử | FR-11, FR-32 |
| Cách pha chè | Bài hướng dẫn từ kho kiến thức | FR-12 |
| Quản trị: tổng quan, thống kê | Doanh thu, đơn theo trạng thái, việc cần xử lý, thống kê theo khoảng ngày | FR-17 |
| Quản trị: chi tiết đơn | Thao tác theo trạng thái, vận chuyển | FR-15, FR-16, FR-34 |
| Quản trị: đối soát | Hồ sơ đối soát và kết luận | FR-18, FR-33 |

![Trang chủ](../hinh/man-hinh/cat/01-trang-chu-desktop.png){#hinh:mh-trang-chu width=15}

![Danh sách sản phẩm có bộ lọc](../hinh/man-hinh/cat/02-danh-sach-san-pham-desktop.png){#hinh:mh-danh-sach width=15}

![Chi tiết sản phẩm và chọn biến thể](../hinh/man-hinh/cat/03-chi-tiet-san-pham-desktop.png){#hinh:mh-chi-tiet width=15}

![Trang đặt hàng](../hinh/man-hinh/cat/05-dat-hang-desktop.png){#hinh:mh-dat-hang width=15}

![Thanh toán bằng mã VietQR](../hinh/man-hinh/cat/06-thanh-toan-vietqr-desktop.png){#hinh:mh-vietqr width=15}

![Chi tiết đơn của khách hàng](../hinh/man-hinh/cat/07b-chi-tiet-don-khach-desktop.png){#hinh:mh-don-khach width=15}

![Trang trợ lý tư vấn](../hinh/man-hinh/cat/11-tro-ly-tu-van-desktop.png){#hinh:mh-tro-ly width=15}

![Khung chat nổi trên điện thoại](../hinh/man-hinh/cat/12-khung-chat-noi-mobile.png){#hinh:mh-chat-mobile width=7}

![Quản trị: trang tổng quan](../hinh/man-hinh/cat/20-quan-tri-tong-quan-desktop.png){#hinh:mh-qt-tong-quan width=15}

![Quản trị: chi tiết đơn và thao tác](../hinh/man-hinh/cat/24-quan-tri-chi-tiet-don-desktop.png){#hinh:mh-qt-don width=15}

![Quản trị: đối soát thanh toán](../hinh/man-hinh/cat/25-quan-tri-doi-soat-desktop.png){#hinh:mh-qt-doi-soat width=15}

## Bảng truy vết yêu cầu

Bảng truy vết ([@bang:truy-vet]) nối mỗi yêu cầu chức năng với Use Case, số điểm cuối API, màn hình và số ca kiểm thử. Bảng được sinh bằng `tools/trace_table.py` từ bốn nguồn: danh mục Use Case, bảng API sinh từ định tuyến, danh sách ảnh màn hình và bảng test case sinh từ kết quả chạy PHPUnit; bản đầy đủ (liệt kê từng điểm cuối và mã ca kiểm thử) nằm ở `bao-cao/so-lieu/truy-vet.csv`. Lệnh `tools/trace_table.py --check` được chạy trên các chương để bảo đảm mọi điểm cuối API nhắc trong báo cáo đều có trong bảng định tuyến.

Bảng: Bảng truy vết yêu cầu chức năng {#bang:truy-vet widths=1.6,3.8,1.6,5.4,3.6}

| FR | Use Case | Số API | Màn hình | Ca kiểm thử |
|---|---|---|---|---|
| FR-01 | UC-01, UC-02, UC-03, UC-28, UC-29, UC-30 | 13 | 08-dang-nhap, 09-dang-ky | 26 |
| FR-02 | UC-04 | 3 | 01-trang-chu, 02-danh-sach-san-pham | 13 |
| FR-03 | UC-04 | 4 | 02-danh-sach-san-pham | 11 |
| FR-04 | UC-05 | 3 | 03-chi-tiet-san-pham | 11 |
| FR-06 | UC-06, UC-07 | 12 | 04-gio-hang, 05-dat-hang | 29 |
| FR-08 | UC-08, UC-09, UC-10 | 4 | 06-thanh-toan-vietqr | 22 |
| FR-09 | UC-11 | 4 | 07-don-cua-toi, 07b-chi-tiet-don-khach | 33 |
| FR-10 | UC-12 | 1 | — | 9 |
| FR-11 | UC-13, UC-23 | 4 | 11-tro-ly-tu-van, 12-khung-chat-noi | 44 |
| FR-12 | UC-14, UC-21 | 5 | 10-cach-pha-che, 28-quan-tri-kien-thuc | 4 |
| FR-13 | UC-15 | 13 | 21-quan-tri-san-pham | 11 |
| FR-14 | UC-16 | 5 | 22-quan-tri-ton-kho | 17 |
| FR-15 | UC-17, UC-18 | 16 | 23-quan-tri-don-hang, 24-quan-tri-chi-tiet-don, 26-quan-tri-khach-hang | 29 |
| FR-16 | UC-19 | 15 | 24-quan-tri-chi-tiet-don | 19 |
| FR-17 | UC-22 | 5 | 20-quan-tri-tong-quan, 27-quan-tri-thong-ke, 29-quan-tri-hoi-thoai-ai | 8 |
| FR-18 | UC-10, UC-20 | 2 | 06-thanh-toan-vietqr, 25-quan-tri-doi-soat | 18 |
| FR-21 | UC-24 | 4 | — | 6 |
| FR-23 | UC-26 | 2 | — | 5 |
| FR-25 | UC-31 | 6 | 05-dat-hang, 30-quan-tri-van-chuyen | 9 |
| FR-26 | UC-32 | 1 | — | 12 |
| FR-29 | UC-11, UC-27 | 4 | 07b-chi-tiet-don-khach | 12 |
| FR-30 | UC-34 | 2 | 09-dang-ky | 7 |
| FR-31 | UC-35 | 2 | — | 7 |
| FR-32 | UC-36 | 6 | 11-tro-ly-tu-van, 29-quan-tri-hoi-thoai-ai | 10 |
| FR-33 | UC-37 | 2 | 25-quan-tri-doi-soat | 8 |
| FR-34 | UC-18, UC-25, UC-33 | 17 | 24-quan-tri-chi-tiet-don | 19 |

## Kết luận chương

Chương 3 đã trình bày kiến trúc REST API kết hợp SPA Vue 3 với tầng nghiệp vụ chia theo miền, mô hình triển khai bằng một ảnh container FrankenPHP trên Vercel kết nối TiDB Cloud; thiết kế động cho đặt hàng, tư vấn AI, thanh toán MoMo và vòng đời 11 trạng thái của đơn hàng; cơ sở dữ liệu 39 bảng với sơ đồ ERD sinh từ cấu trúc thật; 109 điểm cuối API; module tư vấn lai với lọc cứng, chấm điểm, kiểm tra đầu ra và dự phòng theo luật; thiết kế bảo mật theo OWASP; giao diện khách hàng và quản trị; và bảng truy vết từ 26 yêu cầu chức năng tới API, màn hình và kiểm thử. Thiết kế này là cơ sở cho phần triển khai và đánh giá ở Chương 4.
