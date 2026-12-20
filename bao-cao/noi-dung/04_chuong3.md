# Chương 3. Thiết kế hệ thống

Chương này trình bày thiết kế của website dựa trên các yêu cầu đã xác định ở Chương 2. Nội dung gồm kiến trúc và mô hình triển khai, thiết kế lớp, thiết kế cơ sở dữ liệu, thiết kế động (tuần tự, trạng thái), thiết kế module tư vấn AI, thiết kế bảo mật và thiết kế giao diện. Các nội dung tương ứng với chỉ số PI 2.1, 2.2 và 3.1. Mọi bảng, lớp và luồng xử lý được mô tả đúng theo mã nguồn và cơ sở dữ liệu đang chạy.

## Thiết kế kiến trúc

### Kiến trúc phân tầng

Hệ thống được xây dựng theo kiến trúc nguyên khối (monolith) phân tầng trên nền Laravel ([@hinh:kien-truc]). So với kiến trúc vi dịch vụ, cách này phù hợp quy mô một cửa hàng và một người phát triển: chỉ một mã nguồn, một cơ sở dữ liệu, giao dịch CSDL bao trọn các thao tác đặt hàng và tồn kho.

![Kiến trúc phân tầng của hệ thống](../so_do/png/c3_kien_truc.png){#hinh:kien-truc width=15}

Vai trò của từng tầng được mô tả trong [@bang:tang].

Bảng: Vai trò các tầng trong kiến trúc {#bang:tang widths=3.5,12.5}

| Tầng | Vai trò |
|---|---|
| Trình bày | Giao diện Blade dựng phía máy chủ, Tailwind CSS cho bố cục co giãn, một lượng nhỏ JavaScript (Vite) cho giỏ hàng và khung tư vấn |
| Điều khiển HTTP | Định tuyến; middleware xác thực, xác minh email, kiểm tra tài khoản hoạt động, vai trò, CSRF, giới hạn tần suất; Form Request kiểm tra dữ liệu; Controller điều phối; Policy kiểm tra quyền sở hữu bản ghi |
| Nghiệp vụ | Các lớp dịch vụ (Service), mỗi lớp đảm nhận một nghiệp vụ, tự mở giao dịch CSDL và khóa bản ghi khi cần. Controller không chứa logic nghiệp vụ |
| Dữ liệu | Eloquent Model ánh xạ bảng; trạng thái được khai báo bằng Enum PHP để chặn giá trị sai ngay trong mã |
| Bên ngoài | Gemini (tư vấn), MoMo Sandbox (thanh toán ví), VietQR.io (sinh ảnh QR), Gmail SMTP (email xác minh, đặt lại mật khẩu) |

### Mô hình triển khai

Hệ thống có hai môi trường. Môi trường phát triển chạy trên máy cá nhân với PHP 8.4, MySQL 8.4. Môi trường demo chạy trên Vercel với cơ sở dữ liệu TiDB Cloud tương thích MySQL ([@hinh:trien-khai]).

![Mô hình triển khai trên Vercel và TiDB Cloud](../so_do/png/c3_trien_khai.png){#hinh:trien-khai width=15.5}

Do Vercel chạy PHP dưới dạng hàm serverless không có tiến trình nền và hệ thống tệp chỉ ghi được trong `/tmp`, thiết kế có các điều chỉnh: phiên đăng nhập và bộ nhớ đệm lưu trong CSDL; lịch định kỳ của Laravel được thay bằng một dịch vụ cron bên ngoài gọi đường dẫn `/internal/cron/payments` kèm khóa bí mật (sai khóa trả 404); ảnh sản phẩm được phục vụ qua route của ứng dụng thay vì thư mục lưu trữ cục bộ.

## Thiết kế lớp

### Sơ đồ lớp miền nghiệp vụ

Sơ đồ lớp miền nghiệp vụ ([@hinh:lop]) gồm 18 lớp Model. Quan hệ hợp thành (hình thoi đặc) biểu diễn các đối tượng không tồn tại độc lập: biến thể thuộc sản phẩm, tồn kho thuộc biến thể, chi tiết đơn, thanh toán, sự kiện và phiếu thu thuộc đơn hàng.

![Sơ đồ lớp miền nghiệp vụ](../so_do/png/c3_lop.png){#hinh:lop width=15.5}

Các trạng thái được khai báo bằng Enum ([@bang:enum]), giúp mã nguồn và CSDL dùng chung một tập giá trị và hiển thị nhãn tiếng Việt thống nhất.

Bảng: Các Enum trạng thái chính {#bang:enum widths=3.6,12.4}

| Enum | Giá trị |
|---|---|
| OrderStatus | pending, confirmed, shipping, delivered, delivery_failed, returned, cancelled |
| PaymentStatus | awaiting, needs_review, paid, closed_unpaid, late_paid, refunded |
| OrderEventType | 18 loại sự kiện: placed, confirmed, shipping_started, delivery_succeeded, delivery_failed, return_received, payment_received, cod_receipt_confirmed, payment_closed, late_payment_received, payment_refunded, cancellation_requested/approved/rejected, customer_return_requested/approved/rejected/received |
| OrderReturnStatus | requested, approved, rejected, received |
| StockMovementType | inbound (nhập kho, nhập lại hàng hoàn), outbound (xuất kho khi xác nhận đơn, xuất điều chỉnh) |
| TeaGuideTopic | brewing, storage, characteristics, usage |
| UserRole, UserStatus | customer, admin; active, blocked |

### Sơ đồ lớp dịch vụ

Logic nghiệp vụ được đặt trong các lớp dịch vụ. [@hinh:lop-dich-vu] thể hiện hai cụm quan trọng nhất: cụm tư vấn AI và cụm đặt hàng, thanh toán.

![Sơ đồ lớp các dịch vụ tư vấn và đặt hàng](../so_do/png/c3_lop_dich_vu.png){#hinh:lop-dich-vu width=15.5}

Nguyên tắc thiết kế các lớp dịch vụ:

- **Một lớp một nghiệp vụ**: `PlaceOrder` chỉ tạo đơn, `ProcessOrder` xử lý xác nhận và hủy, `ProcessDelivery` xử lý giao hàng, `ReconcilePayment` xử lý đối soát.
- **Giao dịch tự quản**: mỗi phương thức công khai mở một giao dịch, khóa các bản ghi liên quan (`SELECT ... FOR UPDATE`), kiểm tra lại điều kiện trên dữ liệu đã khóa, và tự thử lại tối đa 3 lần khi xung đột.
- **Ghi vết**: mọi thay đổi trạng thái đơn đều sinh một `OrderEvent`; mọi thay đổi tồn kho sinh một `StockMovement`; thao tác quản trị quan trọng sinh một `AdminActivity`.
- **Thay thế được**: `GeminiClient` được tiêm qua hàm khởi tạo nên kiểm thử tự động dùng phản hồi giả lập, không gọi Gemini thật.

## Thiết kế cơ sở dữ liệu

### Mô hình thực thể liên kết tổng quát

Cơ sở dữ liệu `tancuong_tea_db` gồm 29 bảng, trong đó 21 bảng nghiệp vụ và 8 bảng hạ tầng của Laravel (phiên, bộ nhớ đệm, hàng đợi, lịch sử migration, mã đặt lại mật khẩu). Quan hệ giữa các bảng nghiệp vụ được thể hiện trong [@hinh:erd-tong-quan]; các sơ đồ chi tiết được sinh tự động từ CSDL đang chạy bằng công cụ của đồ án, bảo đảm khớp với cấu trúc thực tế.

![Mô hình thực thể liên kết tổng quát](../so_do/png/erd_tong_quan.png){#hinh:erd-tong-quan width=15.5}

Các quyết định thiết kế chính:

1. **Tiền tệ** lưu bằng số nguyên kiểu `BIGINT UNSIGNED` theo đơn vị đồng, hậu tố `_vnd`, tránh sai số của kiểu số thực.
2. **Sản phẩm – biến thể**: giá, khối lượng, quy cách, hương vị và mã SKU đặt ở biến thể; mỗi biến thể có đúng một bản ghi tồn kho.
3. **Tồn kho hai đại lượng**: `on_hand` (tồn thực tế) và `reserved` (đang giữ cho đơn chưa xác nhận); tồn khả dụng là hiệu hai đại lượng.
4. **Ảnh chụp dữ liệu (snapshot)**: chi tiết đơn lưu đơn giá và thông tin sản phẩm, đơn hàng lưu địa chỉ dưới dạng JSON, nên sửa sản phẩm hay sổ địa chỉ không làm thay đổi đơn cũ.
5. **Khóa chống trùng**: `orders(user_id, checkout_id)`, `stock_movements(product_variant_id, operation_id)`, `order_returns(order_id, request_key)` là khóa duy nhất, giúp thao tác gửi lặp không tạo bản ghi thứ hai. Mã giao dịch ngân hàng, mã hoàn tiền, mã phiếu thu COD cũng là khóa duy nhất.

### Nhóm tài khoản và người dùng

![Mô hình dữ liệu nhóm tài khoản](../so_do/png/erd_tai_khoan.png){#hinh:erd-tai-khoan width=13}

Bảng: Bảng users {#bang:t-users widths=4.2,3.6,1.6,6.6}

| Cột | Kiểu | Null | Ý nghĩa |
|---|---|---|---|
| id | BIGINT UNSIGNED | Không | Khóa chính |
| role_id | BIGINT UNSIGNED | Không | Khóa ngoại tới roles (khách hàng / quản trị viên) |
| name | VARCHAR(255) | Không | Họ tên |
| email | VARCHAR(255) | Không | Email đăng nhập, duy nhất |
| phone | VARCHAR(20) | Có | Số điện thoại |
| email_verified_at | TIMESTAMP | Có | Thời điểm xác minh email; rỗng là chưa xác minh |
| password | VARCHAR(255) | Không | Mật khẩu đã băm bcrypt |
| status | VARCHAR(20) | Không | active hoặc blocked |
| personalization_enabled | TINYINT(1) | Không | Cho phép cá nhân hóa danh mục theo lịch sử xem |

Bảng: Bảng user_addresses {#bang:t-dia-chi widths=4.2,3.6,1.6,6.6}

| Cột | Kiểu | Null | Ý nghĩa |
|---|---|---|---|
| id | BIGINT UNSIGNED | Không | Khóa chính |
| user_id | BIGINT UNSIGNED | Không | Khóa ngoại tới users |
| recipient_name | VARCHAR(150) | Không | Tên người nhận |
| phone | VARCHAR(20) | Không | Số điện thoại nhận hàng |
| province, ward | VARCHAR(100) | Không | Tỉnh/thành và phường/xã (theo đơn vị hành chính hai cấp) |
| address_line | VARCHAR(255) | Không | Số nhà, đường |
| is_default | TINYINT(1) | Không | Địa chỉ mặc định |

### Nhóm sản phẩm và tồn kho

![Mô hình dữ liệu nhóm sản phẩm và tồn kho](../so_do/png/erd_san_pham.png){#hinh:erd-san-pham width=15.5}

Bảng: Bảng products và categories {#bang:t-san-pham widths=4.2,3.6,1.6,6.6}

| Cột | Kiểu | Null | Ý nghĩa |
|---|---|---|---|
| categories.id | BIGINT UNSIGNED | Không | Khóa chính danh mục |
| categories.name, slug | VARCHAR | Không | Tên và đường dẫn thân thiện (duy nhất), ví dụ `non-tom` |
| categories.is_active | TINYINT(1) | Không | Danh mục đang hiển thị |
| products.id | BIGINT UNSIGNED | Không | Khóa chính sản phẩm |
| products.category_id | BIGINT UNSIGNED | Không | Khóa ngoại tới categories |
| products.name, slug | VARCHAR | Không | Tên và đường dẫn (duy nhất) |
| products.description | TEXT | Có | Mô tả |
| products.image_path | VARCHAR(255) | Có | Đường dẫn ảnh sản phẩm |
| products.is_active | TINYINT(1) | Không | Sản phẩm đang bán |

Bảng: Bảng product_variants, variant_inventories và stock_movements {#bang:t-bien-the widths=4.6,3.4,1.4,6.6}

| Cột | Kiểu | Null | Ý nghĩa |
|---|---|---|---|
| product_variants.sku | VARCHAR(64) | Không | Mã biến thể duy nhất, ví dụ TC022 |
| product_variants.weight_grams | INT UNSIGNED | Không | Khối lượng (gram) |
| product_variants.packaging | VARCHAR(100) | Không | Quy cách: gói, hộp, túi zip… |
| product_variants.flavor | VARCHAR(100) | Không | Mô tả hương vị |
| product_variants.price_vnd | BIGINT UNSIGNED | Không | Giá bán hiện hành |
| product_variants.is_active | TINYINT(1) | Không | Biến thể đang bán |
| variant_inventories.on_hand | INT UNSIGNED | Không | Tồn thực tế |
| variant_inventories.reserved | INT UNSIGNED | Không | Tồn đang giữ cho đơn chưa xác nhận |
| stock_movements.operation_id | CHAR(36) | Không | Mã thao tác (UUID) chống ghi trùng |
| stock_movements.type, quantity | VARCHAR, INT | Không | Loại biến động và số lượng |
| stock_movements.on_hand_after | INT UNSIGNED | Không | Tồn thực tế sau biến động, phục vụ đối chiếu |
| stock_movements.actor_id, note | BIGINT, VARCHAR | Có / Không | Người thực hiện và lý do |

Bảng `catalog_interactions` ghi các tương tác xem (view) và thêm vào giỏ (cart_add) theo danh mục và mức giá của khách đã bật cá nhân hóa, dùng để sắp xếp danh mục gợi ý; không lưu nội dung câu hỏi hay dữ liệu cá nhân khác.

### Nhóm giỏ hàng và đơn hàng

![Mô hình dữ liệu nhóm giỏ hàng và đơn hàng](../so_do/png/erd_don_hang.png){#hinh:erd-don-hang width=15.5}

Bảng: Bảng orders {#bang:t-orders widths=4.2,3.6,1.6,6.6}

| Cột | Kiểu | Null | Ý nghĩa |
|---|---|---|---|
| id | BIGINT UNSIGNED | Không | Khóa chính, cũng là mã đơn hiển thị |
| user_id | BIGINT UNSIGNED | Không | Khóa ngoại tới users |
| checkout_id | CHAR(36) | Không | Mã phiên đặt hàng; duy nhất theo khách, chống gửi trùng |
| status | VARCHAR(32) | Không | Trạng thái đơn (OrderStatus) |
| payment_method | VARCHAR(24) | Không | cod, momo hoặc bank_transfer |
| subtotal_vnd | BIGINT UNSIGNED | Không | Tạm tính |
| shipping_vnd | BIGINT UNSIGNED | Không | Phí giao hàng tại thời điểm đặt |
| total_vnd | BIGINT UNSIGNED | Không | Tổng thanh toán |
| shipping_address | JSON | Không | Ảnh chụp địa chỉ nhận hàng |

Bảng: Bảng order_items, order_events, cart_items và shipping_rates {#bang:t-chi-tiet widths=4.8,3.4,1.4,6.4}

| Cột | Kiểu | Null | Ý nghĩa |
|---|---|---|---|
| order_items.product_variant_id | BIGINT UNSIGNED | Không | Biến thể đã mua (duy nhất trong một đơn) |
| order_items.quantity | SMALLINT UNSIGNED | Không | Số lượng |
| order_items.unit_price_vnd | BIGINT UNSIGNED | Không | Đơn giá tại thời điểm đặt |
| order_items.product_snapshot | JSON | Không | Tên sản phẩm, SKU, khối lượng, quy cách lúc đặt |
| order_items.restocked_quantity | SMALLINT UNSIGNED | Có | Số lượng đã nhập lại kho khi hoàn hàng |
| order_events.type, note | VARCHAR | Không / Có | Loại sự kiện và ghi chú (lý do hủy, lý do giao thất bại…) |
| order_events.actor_id | BIGINT UNSIGNED | Có | Người thực hiện; rỗng khi do hệ thống |
| cart_items.user_id, product_variant_id | BIGINT UNSIGNED | Không | Cặp duy nhất: mỗi biến thể một dòng trong giỏ |
| cart_items.quantity | SMALLINT UNSIGNED | Không | Số lượng, tối đa 9.999 |
| shipping_rates.province_key | VARCHAR(160) | Không | Tên tỉnh/thành đã chuẩn hóa, duy nhất |
| shipping_rates.fee_vnd | BIGINT UNSIGNED | Không | Phí giao |
| shipping_rates.free_shipping_from_vnd | BIGINT UNSIGNED | Có | Ngưỡng miễn phí giao hàng |

### Nhóm thanh toán và trả hàng

![Mô hình dữ liệu nhóm thanh toán và trả hàng](../so_do/png/erd_thanh_toan.png){#hinh:erd-thanh-toan width=15.5}

Bảng: Bảng order_payments, cod_receipts, order_returns và order_return_items {#bang:t-thanh-toan widths=4.8,3.4,1.4,6.4}

| Cột | Kiểu | Null | Ý nghĩa |
|---|---|---|---|
| order_payments.order_id | BIGINT UNSIGNED | Không | Mỗi đơn trực tuyến có đúng một bản ghi thanh toán |
| order_payments.status | VARCHAR(24) | Không | Trạng thái thanh toán (PaymentStatus) |
| order_payments.transfer_code | VARCHAR(20) | Không | Mã nội dung chuyển khoản `TEA…`, duy nhất; cũng là mã đơn gửi MoMo |
| order_payments.destination | JSON | Không | Ảnh chụp thông tin nhận tiền (ngân hàng, số tài khoản, mã BIN) |
| order_payments.expires_at | TIMESTAMP | Không | Hạn thanh toán (30 phút sau khi đặt) |
| order_payments.bank_reference | VARCHAR(100) | Có | Mã giao dịch ngân hàng hoặc MoMo, duy nhất |
| order_payments.refund_reference | VARCHAR(100) | Có | Mã giao dịch hoàn tiền, duy nhất |
| cod_receipts.reference, amount_vnd | VARCHAR, BIGINT | Không | Mã phiếu thu (duy nhất) và số tiền thu khi giao |
| order_returns.status, reason | VARCHAR | Không | Trạng thái yêu cầu trả hàng và lý do |
| order_returns.decision_note, inspection_note | VARCHAR(255) | Có | Ghi chú duyệt và ghi chú kiểm hàng |
| order_return_items.requested, received, restocked | SMALLINT | Không / Có | Số lượng yêu cầu trả, đã nhận, đã nhập lại kho |

### Nhóm tư vấn AI và quản trị

![Mô hình dữ liệu nhóm tư vấn AI và quản trị](../so_do/png/erd_tu_van.png){#hinh:erd-tu-van width=13}

Bảng: Bảng advisor_turns, tea_guides và admin_activities {#bang:t-tu-van widths=4.6,3.4,1.4,6.6}

| Cột | Kiểu | Null | Ý nghĩa |
|---|---|---|---|
| advisor_turns.user_id | BIGINT UNSIGNED | Không | Chủ lượt hỏi; chỉ lưu khi khách đã đăng nhập |
| advisor_turns.question | VARCHAR(500) | Không | Câu hỏi |
| advisor_turns.answer | TEXT | Không | Câu trả lời đã hiển thị |
| advisor_turns.mode | VARCHAR(10) | Có | gemini hoặc rules |
| advisor_turns.latency_ms | INT UNSIGNED | Có | Độ trễ gọi Gemini |
| advisor_turns.criteria, variant_ids | JSON | Có | Tiêu chí trích xuất và các biến thể đã gợi ý |
| tea_guides.topic | VARCHAR(20) | Không | Chủ đề: pha, bảo quản, đặc điểm, cách dùng |
| tea_guides.category_id | BIGINT UNSIGNED | Có | Loại chè áp dụng; rỗng là áp dụng chung |
| tea_guides.title, content, source | VARCHAR, TEXT | Không / Có | Tiêu đề, nội dung, nguồn tham khảo |
| admin_activities.actor_id, action, target_id | BIGINT, VARCHAR | Có / Không | Ai làm gì trên đối tượng nào |

## Thiết kế động

### Tuần tự đặt hàng

[@hinh:tt-dat-hang] mô tả trình tự xử lý khi khách xác nhận đặt hàng. Điểm then chốt là toàn bộ việc kiểm tra và ghi dữ liệu diễn ra trong một giao dịch có khóa bản ghi, nên hai khách đặt cùng lúc biến thể cuối cùng sẽ được xử lý tuần tự và khách thứ hai nhận thông báo hết hàng thay vì tạo đơn vượt tồn.

![Sơ đồ tuần tự đặt hàng](../so_do/png/c3_tt_dat_hang.png){#hinh:tt-dat-hang width=15.5}

### Tuần tự tư vấn AI

[@hinh:tt-tu-van] mô tả trình tự tư vấn theo mô hình lai: Gemini được gọi tối đa hai lần (trích xuất tiêu chí và viết lời tư vấn), còn việc chọn sản phẩm hoàn toàn do truy vấn CSDL đảm nhận.

![Sơ đồ tuần tự tư vấn AI](../so_do/png/c3_tt_tu_van.png){#hinh:tt-tu-van width=15.5}

### Tuần tự thanh toán MoMo và đối soát

Luồng thanh toán MoMo đã được trình bày ở [@hinh:momo-ipn]. Phần xử lý các giao dịch chưa xác định kết quả, áp dụng cho cả MoMo và chuyển khoản, được mô tả trong [@hinh:tt-doi-soat].

![Sơ đồ tuần tự đối soát thanh toán](../so_do/png/c3_tt_doi_soat.png){#hinh:tt-doi-soat width=15.5}

Khi nhận IPN, `MoMoSandbox::acceptIpn` thực hiện lần lượt: kiểm tra định dạng JSON và đủ trường (sai trả 415 hoặc 400); tính lại chữ ký HMAC-SHA256 trên chuỗi tham số theo thứ tự quy định và so sánh bằng hàm `hash_equals` an toàn thời gian (sai trả 403); kiểm tra mã đối tác, loại thanh toán, mã đơn (`transfer_code`) và số tiền khớp tổng đơn (sai trả 422); khóa đơn và thanh toán; chỉ chuyển trạng thái khi thanh toán còn ở "chờ thanh toán" hoặc "cần đối soát" (đơn đã hủy thì ghi "thanh toán muộn"). IPN hợp lệ, kể cả gửi lặp, đều trả HTTP 204 mà không gây tác dụng phụ lần hai; mã giao dịch trùng với giao dịch khác trả 409.

### Biểu đồ trạng thái đơn hàng

Vòng đời đơn hàng ([@hinh:tt-don-hang]) có 7 trạng thái. Các điều kiện chuyển trạng thái được kiểm tra trong `ProcessOrder` và `ProcessDelivery` ([@bang:chuyen-trang-thai]).

![Biểu đồ trạng thái đơn hàng](../so_do/png/c3_tt_don_hang.png){#hinh:tt-don-hang width=9}

Bảng: Điều kiện chuyển trạng thái đơn hàng {#bang:chuyen-trang-thai widths=4.4,11.6}

| Chuyển trạng thái | Điều kiện và tác động |
|---|---|
| pending → confirmed | Không có yêu cầu hủy đang chờ; đơn trực tuyến phải có thanh toán "đã thanh toán". Trừ tồn thực tế và tồn đang giữ, ghi biến động xuất kho |
| pending → cancelled | Quản trị viên đồng ý yêu cầu hủy; hoặc đối soát kết luận không có tiền; hoặc ghi nhận hoàn tiền cho đơn đã trả. Nhả tồn đang giữ |
| confirmed → shipping | Quản trị viên bắt đầu giao |
| shipping → delivered | Giao thành công. Với COD, sau đó ghi phiếu thu đúng tổng đơn |
| shipping → delivery_failed | Bắt buộc nhập lý do |
| delivery_failed → shipping | Giao lại |
| delivery_failed → returned | Nhập số lượng nhập lại kho từng dòng (0 đến số đã xuất) |

Mọi thao tác chuyển trạng thái đều khóa bản ghi đơn và kiểm tra lại trạng thái hiện tại trước khi ghi. Riêng các thao tác giao hàng còn gửi kèm mã sự kiện cuối cùng mà quản trị viên nhìn thấy (`expected_event_id`); nếu trong lúc đó đơn đã bị người khác thay đổi, thao tác bị từ chối với thông báo "Đơn hàng đã thay đổi", tránh hai quản trị viên xử lý chồng nhau.

### Biểu đồ trạng thái thanh toán

Thanh toán trực tuyến có 6 trạng thái ([@hinh:tt-thanh-toan]). Thiết kế tách trạng thái thanh toán khỏi trạng thái đơn để phản ánh đúng thực tế: tiền có thể đến muộn sau khi đơn đã hủy, khi đó hệ thống ghi "thanh toán muộn" và yêu cầu ghi nhận hoàn tiền thay vì âm thầm bỏ qua.

![Biểu đồ trạng thái thanh toán trực tuyến](../so_do/png/c3_tt_thanh_toan.png){#hinh:tt-thanh-toan width=8.5}

## Thiết kế module tư vấn AI

### Lời nhắc và lược đồ đầu ra

Module tư vấn dùng ba lời nhắc hệ thống (system instruction) cố định, viết bằng tiếng Việt ([@bang:loi-nhac]).

Bảng: Các lời nhắc hệ thống của module tư vấn {#bang:loi-nhac widths=3.2,4.6,8.2}

| Lời nhắc | Cấu hình gọi | Nội dung chính |
|---|---|---|
| Trích xuất tiêu chí | Nhiệt độ 0,2; đầu ra JSON theo lược đồ | Chỉ trích xuất thông tin có trong câu hỏi, không suy đoán; quy đổi "500 nghìn", "1 triệu", "dưới 200k" thành số nguyên đồng; quy đổi kg sang gram; chỉ chọn loại chè trong 5 khóa danh mục |
| Viết lời tư vấn | Nhiệt độ 0,4; tối đa 600 token | Tối đa 120 từ; chỉ dùng sản phẩm, SKU, giá trong dữ liệu được cung cấp; không nói công dụng chữa bệnh; văn bản thuần, không markdown |
| Trả lời hướng dẫn | Như trên | Chỉ dựa trên các bài hướng dẫn được cung cấp; không thêm số liệu khác |

Lược đồ đầu ra (responseSchema) buộc Gemini trả về đối tượng JSON với các trường trong [@bang:luoc-do]. Nhờ lược đồ, phần trả về luôn phân tích được; trường hợp hiếm Gemini vẫn trả JSON sai thì hệ thống ném `GeminiUnavailable` và chuyển sang chế độ quy tắc.

Bảng: Lược đồ tiêu chí tư vấn {#bang:luoc-do widths=3.6,3,9.4}

| Trường | Kiểu | Ý nghĩa |
|---|---|---|
| intent | STRING (enum) | recommend, brewing, storage, other; bắt buộc |
| purpose | STRING, nullable | Mục đích: uống hằng ngày, quà biếu, tiếp khách… |
| budget_max_vnd | INTEGER, nullable | Ngân sách tối đa (đồng) |
| flavor | STRING, nullable | Khẩu vị: dịu, đậm, hậu ngọt… |
| weight_grams | INTEGER, nullable | Khối lượng mong muốn (gram) |
| packaging | STRING, nullable | gói hoặc hộp |
| category_key | STRING (enum), nullable | dac-san, moc-cau, non-tom, tra-dinh, tuyen-chon |
| missing | ARRAY of STRING | Thông tin còn thiếu: purpose, budget |

Giá trị khách nhập trên bộ lọc (giá tối đa, khối lượng, hương vị, quy cách) được ưu tiên hơn giá trị Gemini trích xuất (`AdviceCriteria::withFormFilters`).

### Thuật toán chọn và xếp hạng sản phẩm

`CatalogMatcher` chỉ xét các biến thể đang bán, thuộc sản phẩm và danh mục đang hiển thị, có tồn khả dụng lớn hơn 0; lọc cứng theo ngân sách (giá ≤ ngân sách) và loại chè. Mỗi biến thể còn lại được chấm điểm theo [@bang:cham-diem], tối đa 100 điểm; sắp xếp giảm dần theo điểm, cùng điểm thì giá thấp hơn đứng trước, lấy 4 biến thể đầu.

Bảng: Tiêu chí chấm điểm sản phẩm {#bang:cham-diem widths=3.4,3,9.6}

| Tiêu chí | Điểm tối đa | Cách tính |
|---|---|---|
| Ngân sách | 35 | 35 × giá / ngân sách (sản phẩm gần ngân sách hơn được ưu tiên); không có ngân sách thì cộng 20 |
| Hương vị | 25 | Mô tả hương vị chứa từ khóa khẩu vị khách nêu |
| Quy cách | 20 | Khớp quy cách khách nêu; nếu mục đích là quà biếu thì ưu tiên hộp |
| Khối lượng | 20 | Đúng khối lượng: 20; lệch không quá 100 g: 10 |

Mỗi tiêu chí khớp sinh một "lý do" (ví dụ "trong ngân sách 500.000 ₫", "đóng hộp hợp làm quà"), được đưa vào lời nhắc để Gemini giải thích và hiển thị cho khách.

### Kiểm tra đầu ra và cơ chế dự phòng

Sau khi Gemini viết lời tư vấn, hàm `grounded` dùng biểu thức chính quy tìm mọi mã SKU dạng `TC` + 3 chữ số và mọi số tiền dạng `450.000 ₫` trong câu trả lời. Nếu có SKU không thuộc danh sách gợi ý, hoặc số tiền không phải giá của biến thể nào trong danh sách (hay ngân sách khách nêu), câu trả lời bị thay bằng lời giới thiệu dựng sẵn từ dữ liệu. Cơ chế này ngăn hiện tượng mô hình "bịa" sản phẩm hoặc giá.

Khi Gemini không dùng được (chưa cấu hình khóa, lỗi kết nối, quá thời gian 12 giây, mã lỗi HTTP như 429 hay 503, JSON sai), `AiTeaAdvisor` chuyển sang `TeaAdvisor` – bộ tư vấn theo quy tắc: nhận diện ngân sách (kể cả "dưới hoặc bằng"), loại chè, khối lượng, hương vị bằng biểu thức chính quy và truy vấn CSDL tương ứng. Câu trả lời được gắn nhãn chế độ để khách và người đánh giá biết nguồn gốc.

### Quyền riêng tư dữ liệu khi gọi AI

Nội dung gửi Gemini chỉ gồm lời nhắc hệ thống, câu hỏi của khách và danh sách sản phẩm công khai. Họ tên, email, số điện thoại, địa chỉ, lịch sử đơn hàng không bao giờ được gửi. Khóa API đặt trong biến môi trường, gửi qua header `x-goog-api-key`, không ghi vào log. Lịch sử hỏi đáp chỉ lưu cho khách đã đăng nhập và khách có thể tự xóa (UC-36).

## Thiết kế bảo mật

Thiết kế bảo mật bám theo các rủi ro trong OWASP Top 10 đã trình bày ở Chương 1 ([@bang:bao-mat]).

Bảng: Biện pháp bảo mật theo rủi ro {#bang:bao-mat widths=4,12}

| Rủi ro | Biện pháp trong hệ thống |
|---|---|
| Kiểm soát truy cập | Middleware `role:admin` cho toàn bộ trang quản trị; Policy kiểm tra chủ sở hữu đơn hàng, địa chỉ; truy vấn đơn của khách luôn lọc theo `user_id`, đơn của người khác trả 404 để không lộ sự tồn tại |
| Xác thực | Mật khẩu tối thiểu 12 ký tự, băm bcrypt 12 vòng; tạo lại phiên sau đăng nhập; khóa tài khoản thì thu hồi mọi phiên; liên kết xác minh email và đặt lại mật khẩu có chữ ký, có hạn |
| Tấn công dò mật khẩu, lạm dụng | Giới hạn tần suất: đăng nhập 10 lần/phút, đăng ký 5, quên mật khẩu 5, gửi lại email xác minh 3, đổi mật khẩu 5, tư vấn AI 12, tạo thanh toán MoMo 5 lần/phút |
| Injection | Truy vấn qua Eloquent và tham số ràng buộc; Form Request giới hạn kiểu và độ dài mọi trường đầu vào |
| XSS | Blade mã hóa đầu ra mặc định bằng `{{ }}`; không dùng `{!! !!}` cho dữ liệu người dùng; câu trả lời AI hiển thị dạng văn bản thuần |
| CSRF | Mọi form POST/PATCH/DELETE có mã CSRF; riêng IPN của MoMo được miễn và thay bằng kiểm tra chữ ký HMAC |
| Toàn vẹn thanh toán | Chữ ký HMAC-SHA256, so khớp số tiền, mã đơn; không cho ghi tay tiền MoMo; mã giao dịch duy nhất |
| Lộ cấu hình, bí mật | Khóa API, mật khẩu CSDL, khóa MoMo, khóa cron đặt trong biến môi trường; `.env` không đưa vào Git; `APP_DEBUG=false` khi triển khai |
| Cookie phiên | HttpOnly, SameSite=Lax; trên Vercel bật Secure (chỉ gửi qua HTTPS) |
| Truy cập tệp | Ảnh sản phẩm phục vụ qua route, chỉ lấy tên tệp (`basename`) nên chuỗi `../` không truy cập được thư mục khác |

## Thiết kế giao diện

### Sơ đồ trang

Website gồm hai khu vực: cửa hàng cho khách và trang quản trị ([@hinh:so-do-trang]). Thanh điều hướng của cửa hàng có các mục Sản phẩm, Tư vấn chọn trà, Giỏ hàng, Tài khoản; trang quản trị có thanh điều hướng riêng tới từng chức năng.

![Sơ đồ trang của website](../so_do/png/c3_so_do_trang.png){#hinh:so-do-trang width=15.5}

### Nguyên tắc thiết kế giao diện

1. **Ngôn ngữ và định dạng Việt Nam**: toàn bộ nhãn, thông báo lỗi bằng tiếng Việt; tiền hiển thị dạng `450.000 ₫`; thời gian theo múi giờ Asia/Ho_Chi_Minh.
2. **Màu sắc nhận diện**: tông xanh lá chè làm màu chủ đạo, nền sáng, chữ đậm tương phản tốt; nhãn trạng thái đơn, thanh toán có màu riêng (chờ – vàng, thành công – xanh, lỗi – đỏ).
3. **Co giãn theo màn hình**: lưới sản phẩm 1 cột trên điện thoại, 2–4 cột trên máy tính; bảng quản trị cuộn ngang trên màn hình hẹp.
4. **Hiển thị trạng thái rõ ràng**: trang chi tiết đơn có dòng thời gian sự kiện, trạng thái thanh toán, hạn thanh toán; các nút thao tác chỉ hiện khi hợp lệ với trạng thái hiện tại.
5. **Tư vấn minh bạch**: khung tư vấn hiển thị nhãn chế độ (Gemini hoặc quy tắc), thẻ sản phẩm có giá và tồn thật, ghi chú thông tin mang tính tham khảo.

Danh sách các màn hình chính và ánh xạ tới Use Case được trình bày trong [@bang:man-hinh]; ảnh chụp giao diện thực tế được trình bày ở Chương 4.

Bảng: Danh sách màn hình chính {#bang:man-hinh widths=5,7,4}

| Màn hình | Thành phần chính | Use Case |
|---|---|---|
| Trang chủ | Giới thiệu, danh mục nổi bật, sản phẩm gợi ý | UC-04 |
| Danh sách sản phẩm | Ô tìm kiếm, lọc danh mục, sắp xếp, lưới thẻ sản phẩm | UC-04 |
| Chi tiết sản phẩm | Ảnh, mô tả, chọn biến thể, giá, tồn, thêm vào giỏ | UC-05, UC-06 |
| Tư vấn chọn trà | Ô câu hỏi, bộ lọc, câu trả lời, thẻ sản phẩm, lịch sử | UC-13, UC-14, UC-36 |
| Giỏ hàng, xem lại đơn | Danh sách mục, số lượng, chọn địa chỉ, PTTT, tổng tiền | UC-06, UC-07 |
| Chi tiết đơn, thanh toán | Dòng thời gian, nút MoMo, thông tin chuyển khoản, mã VietQR, yêu cầu hủy, trả hàng | UC-09 – UC-12 |
| Tài khoản | Hồ sơ, đổi mật khẩu, cá nhân hóa, sổ địa chỉ, đơn hàng của tôi | UC-03, UC-30, UC-11 |
| Quản trị – Tổng quan | Thẻ số liệu, việc cần xử lý, giá trị đơn đã giao, dòng tiền | UC-22 |
| Quản trị – Sản phẩm, tồn kho | Bảng sản phẩm, form biến thể, lịch sử biến động | UC-15, UC-16 |
| Quản trị – Đơn hàng | Bộ lọc trạng thái, chi tiết đơn, các nút xử lý, đối soát, phiếu thu COD | UC-18 – UC-20, UC-33, UC-37 |
| Quản trị – Khác | Khách hàng, phí giao hàng, kiến thức chè, nhật ký | UC-17, UC-31, UC-21 |

## Kết luận chương

Chương 3 đã trình bày thiết kế kiến trúc phân tầng trên Laravel và mô hình triển khai trên Vercel với TiDB Cloud; sơ đồ lớp miền và lớp dịch vụ; cơ sở dữ liệu 21 bảng nghiệp vụ với các quyết định về tiền tệ, biến thể, tồn kho hai đại lượng, ảnh chụp dữ liệu và khóa chống trùng; các sơ đồ tuần tự, biểu đồ trạng thái đơn hàng và thanh toán; thiết kế chi tiết module tư vấn AI theo mô hình lai với lược đồ đầu ra, thuật toán xếp hạng, kiểm tra đầu ra và cơ chế dự phòng; các biện pháp bảo mật và thiết kế giao diện. Chương 4 sẽ trình bày việc cài đặt, triển khai và kết quả kiểm thử hệ thống theo thiết kế này.
