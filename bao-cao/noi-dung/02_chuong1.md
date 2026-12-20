# Chương 1. Cơ sở lý thuyết

Chương này trình bày các kiến thức nền tảng được sử dụng trong đồ án. Trước hết là thương mại điện tử và đặc thù của sản phẩm chè Tân Cương, sau đó là các ngôn ngữ mô hình hóa BPMN và UML. Tiếp theo là các công nghệ dùng để xây dựng hệ thống: kiến trúc REST API và ứng dụng trang đơn, Laravel và Vue 3, MySQL/TiDB, mô hình ngôn ngữ lớn gọi qua OrcaRouter cùng mô hình tư vấn lai, thanh toán MoMo và VietQR, kết nối vận chuyển, các nguyên tắc bảo mật web và nền tảng triển khai Vercel. Với mỗi nội dung, báo cáo nêu rõ cách áp dụng vào đề tài.

## Thương mại điện tử và đặc thù kinh doanh chè Tân Cương

### Thương mại điện tử

Thương mại điện tử (TMĐT) là việc tiến hành một phần hoặc toàn bộ quy trình của hoạt động thương mại bằng phương tiện điện tử có kết nối với mạng Internet [28]. Theo đối tượng tham gia, TMĐT thường được chia thành các mô hình: doanh nghiệp với doanh nghiệp (B2B), doanh nghiệp với người tiêu dùng (B2C), người tiêu dùng với người tiêu dùng (C2C). Website trong đồ án thuộc mô hình **B2C**: một cửa hàng (cơ sở chè) bán trực tiếp cho người tiêu dùng cuối.

Một website TMĐT bán hàng B2C thường gồm các nhóm chức năng: giới thiệu và tìm kiếm sản phẩm; giỏ hàng và đặt hàng; thanh toán; theo dõi đơn hàng; quản trị sản phẩm, tồn kho, đơn hàng và khách hàng. Theo Nghị định 52/2013/NĐ-CP (sửa đổi bởi Nghị định 85/2021/NĐ-CP), website bán hàng phải công bố rõ thông tin về hàng hóa, giá, phương thức thanh toán, chính sách giao hàng và đổi trả, đồng thời có cơ chế cho khách hàng rà soát và xác nhận nội dung đơn hàng trước khi gửi [28]. Hệ thống trong đồ án đáp ứng yêu cầu này bằng bước xem lại đơn hàng (sản phẩm, phí giao, tổng tiền, phương thức thanh toán) trước khi khách xác nhận.

Việc thu thập và xử lý dữ liệu khách hàng (họ tên, số điện thoại, địa chỉ) phải tuân thủ Nghị định 13/2023/NĐ-CP về bảo vệ dữ liệu cá nhân [27]. Trong đồ án, nguyên tắc này được áp dụng bằng cách chỉ thu thập dữ liệu cần cho giao hàng và **không gửi dữ liệu cá nhân của khách hàng tới dịch vụ AI bên ngoài**.

### Sản phẩm chè Tân Cương và đặc thù kinh doanh

Thái Nguyên là vùng chè lớn của cả nước với khoảng 22.000–24.000 ha chè [2], [29]. Chè Tân Cương là chè xanh được chế biến từ búp chè trồng tại vùng Tân Cương, có ngoại hình xoăn, nước xanh vàng, vị chát dịu và hậu ngọt. Tên gọi "Tân Cương" là chỉ dẫn địa lý được bảo hộ, tức là dấu hiệu chỉ sản phẩm có nguồn gốc từ khu vực địa lý cụ thể với chất lượng đặc thù do điều kiện địa lý quyết định [3], [4].

Trên thị trường, chè Tân Cương được phân loại chủ yếu theo cách hái búp:

- **Chè nõn tôm**: chỉ hái phần tôm (búp non chưa xòe), cánh nhỏ, vị dịu, giá cao.
- **Chè móc câu**: hái một tôm hai lá, cánh chè cong như móc câu, là loại phổ biến nhất.
- **Trà đinh**: chỉ lấy phần đỉnh búp rất non, sản lượng ít, giá cao nhất, thường dùng làm quà biếu.
- Ngoài ra còn các dòng chè xanh thông thường, chè đặc sản và các dòng tuyển chọn của từng cơ sở.

Mỗi loại chè được bán theo nhiều khối lượng (100 g, 200 g, 500 g, 1 kg) và quy cách (túi, hộp, hộp quà). Đặc thù này dẫn tới ba hệ quả thiết kế quan trọng:

1. Một sản phẩm có nhiều **biến thể** (SKU) khác nhau về khối lượng, quy cách, giá và tồn kho; giỏ hàng, đơn hàng và tồn kho phải quản lý theo biến thể.
2. Khách hàng thường mua theo **mục đích** (uống hằng ngày, biếu tặng) và **ngân sách**, nên cần chức năng tư vấn gợi ý theo các tiêu chí đó.
3. Khách hàng cần kiến thức về **cách pha và bảo quản** để sử dụng đúng, nên cửa hàng cần một kho kiến thức pha chè có thể tra cứu.

## Mô hình hóa quy trình nghiệp vụ với BPMN 2.0

BPMN (Business Process Model and Notation) là chuẩn ký hiệu đồ họa để mô hình hóa quy trình nghiệp vụ do tổ chức OMG ban hành, phiên bản hiện hành là 2.0.2 [5]. Mục tiêu của BPMN là cung cấp một ký hiệu mà cả người làm nghiệp vụ lẫn người phát triển phần mềm đều đọc hiểu được. Các phần tử BPMN được sử dụng trong đồ án được tóm tắt trong [@bang:bpmn].

Bảng: Các phần tử BPMN 2.0 được sử dụng {#bang:bpmn widths=4,4,8}

| Phần tử | Ký hiệu | Ý nghĩa |
|---|---|---|
| Pool, Lane | Khung chữ nhật lớn chia làn | Pool là một bên tham gia (cửa hàng, MoMo); lane là vai trò bên trong (khách hàng, hệ thống, quản trị viên) |
| Sự kiện bắt đầu / kết thúc | Hình tròn nét mảnh / nét đậm | Điểm khởi đầu và kết thúc của quy trình |
| Sự kiện trung gian hẹn giờ | Hình tròn viền kép có đồng hồ | Chờ đến một thời điểm, ví dụ hết hạn thanh toán |
| Nhiệm vụ (Task) | Hình chữ nhật bo góc | Một công việc do người hoặc hệ thống thực hiện |
| Cổng loại trừ (XOR) | Hình thoi có dấu × | Chọn đúng một nhánh theo điều kiện |
| Cổng song song (AND) | Hình thoi có dấu + | Tách hoặc gộp các nhánh chạy song song |
| Luồng tuần tự | Mũi tên nét liền | Thứ tự thực hiện các phần tử trong cùng pool |
| Luồng thông điệp | Mũi tên nét đứt | Trao đổi thông tin giữa hai pool khác nhau |

Trong đồ án, BPMN được dùng ở Chương 2 để mô tả ba quy trình chính: đặt hàng và thanh toán (COD, MoMo, chuyển khoản VietQR và đối soát), tư vấn sản phẩm bằng AI, giao hàng qua Viettel Post cùng xử lý giao thất bại và hoàn hàng.

## Ngôn ngữ mô hình hóa thống nhất UML

UML (Unified Modeling Language) là ngôn ngữ mô hình hóa trực quan dùng để đặc tả, xây dựng và lập tài liệu cho hệ thống phần mềm, được OMG chuẩn hóa ở phiên bản 2.5.1 [6]. UML chia thành nhóm sơ đồ cấu trúc (mô tả các thành phần tĩnh) và nhóm sơ đồ hành vi (mô tả hoạt động theo thời gian). Các sơ đồ UML được dùng trong đồ án được trình bày trong [@bang:uml].

Bảng: Các sơ đồ UML được sử dụng trong đồ án {#bang:uml widths=4,3,9}

| Sơ đồ | Nhóm | Mục đích trong đồ án |
|---|---|---|
| Use Case | Hành vi | Mô tả chức năng hệ thống theo góc nhìn tác nhân (khách hàng, quản trị viên, MoMo, OrcaRouter, Viettel Post) |
| Thành phần (Component) | Cấu trúc | Mô tả ứng dụng trang đơn, tầng API, tầng nghiệp vụ và dịch vụ ngoài |
| Triển khai (Deployment) | Cấu trúc | Mô tả nút triển khai: trình duyệt, Vercel, TiDB Cloud, OrcaRouter, MoMo, Viettel Post |
| Tuần tự (Sequence) | Hành vi | Mô tả trao đổi thông điệp khi đặt hàng, thanh toán MoMo, tư vấn AI |
| Trạng thái (State Machine) | Hành vi | Mô tả vòng đời đơn hàng và giao dịch thanh toán |

Bên cạnh UML, mô hình dữ liệu được biểu diễn bằng sơ đồ thực thể – liên kết (ERD) theo ký hiệu "chân quạ" (crow's foot), thể hiện bảng, khóa chính, khóa ngoại và bản số của quan hệ.

## Kiến trúc REST API và ứng dụng trang đơn

### Kiến trúc REST

REST (Representational State Transfer) là phong cách kiến trúc cho hệ thống phân tán do R. Fielding đề xuất [32]. Trong REST, mỗi đối tượng nghiệp vụ là một **tài nguyên** có địa chỉ riêng (ví dụ `/api/v1/orders/{code}` là một đơn hàng). Máy khách thao tác lên tài nguyên bằng các phương thức HTTP có nghĩa thống nhất: `GET` để đọc, `POST` để tạo hoặc thực hiện một hành động, `PUT`/`PATCH` để cập nhật, `DELETE` để xóa. Mỗi yêu cầu mang đủ thông tin để máy chủ xử lý (không trạng thái), kết quả trả về dạng JSON kèm mã trạng thái HTTP: `200`/`201` khi thành công, `401` khi chưa đăng nhập, `403` khi không có quyền, `404` khi không tìm thấy, `409` khi xung đột trạng thái, `422` khi dữ liệu không hợp lệ, `429` khi gửi quá nhiều yêu cầu.

Đồ án gom toàn bộ giao diện lập trình dưới tiền tố `/api/v1`. Số phiên bản trong đường dẫn cho phép thay đổi API về sau mà không làm hỏng máy khách cũ. Hai loại điểm nhận không dành cho trình duyệt nằm ngoài tiền tố này: địa chỉ nhận thông báo thanh toán của MoMo và địa chỉ nhận trạng thái vận đơn của Viettel Post.

### Ứng dụng trang đơn với Vue 3

Ứng dụng trang đơn (Single Page Application, SPA) chỉ tải một trang HTML ban đầu; sau đó mọi thay đổi giao diện do JavaScript chạy trên trình duyệt thực hiện, dữ liệu lấy qua API. Khách chuyển giữa các trang mà không phải tải lại toàn bộ, giỏ hàng và khung chat được giữ nguyên khi di chuyển, nên trải nghiệm gần với ứng dụng di động.

**Vue 3** là framework JavaScript xây dựng giao diện theo **thành phần** (component): mỗi phần giao diện (thẻ sản phẩm, bộ lọc, khung chat) là một tệp `.vue` gồm mẫu HTML, mã xử lý và kiểu trình bày [33]. Vue theo dõi dữ liệu phản ứng (reactive): khi dữ liệu thay đổi, phần giao diện phụ thuộc được vẽ lại tự động. Đồ án viết các thành phần bằng TypeScript để kiểm tra kiểu dữ liệu khi biên dịch. Đi kèm Vue là:

- **Vue Router**: ánh xạ đường dẫn trên trình duyệt (ví dụ `/san-pham/che-moc-cau`) tới thành phần trang; chặn trang cần đăng nhập hoặc quyền quản trị trước khi hiển thị.
- **Pinia**: kho trạng thái dùng chung giữa các thành phần [35]. Đồ án dùng các kho cho phiên đăng nhập, giỏ hàng và hội thoại tư vấn, để nút giỏ hàng trên đầu trang và trang giỏ hàng luôn hiển thị cùng một số liệu.
- **Tailwind CSS 4**: framework CSS theo hướng lớp tiện ích; giao diện được dựng bằng cách ghép các lớp nhỏ như `flex`, `p-4`, `text-sm`, giúp giao diện nhất quán và co giãn theo màn hình [10].
- **Vite**: công cụ đóng gói tài nguyên, biên dịch TypeScript, Vue và Tailwind thành tệp tĩnh có mã băm trong tên để trình duyệt lưu đệm hiệu quả [11].

So với giao diện kết xuất hoàn toàn ở máy chủ, SPA tách rõ phần giao diện và phần nghiệp vụ: cùng một API phục vụ cả trang khách hàng lẫn trang quản trị, và mọi quy tắc nghiệp vụ được kiểm tra ở máy chủ chứ không phụ thuộc vào giao diện.

### Xác thực phiên cho SPA bằng Laravel Sanctum

Có hai cách phổ biến để SPA chứng minh danh tính với API: gửi mã thông báo (token) trong tiêu đề, hoặc dùng cookie phiên như website truyền thống. Laravel Sanctum hỗ trợ cả hai; với SPA chạy cùng tên miền với API, Sanctum khuyến nghị dùng cookie phiên [34]. Luồng xác thực gồm:

1. SPA gọi `/sanctum/csrf-cookie` để nhận cookie `XSRF-TOKEN`.
2. SPA gửi email và mật khẩu tới API đăng nhập, kèm mã CSRF đọc từ cookie trong tiêu đề `X-XSRF-TOKEN`.
3. Máy chủ kiểm tra, tạo phiên và trả cookie phiên có cờ `HttpOnly` (JavaScript không đọc được) và `SameSite`.
4. Các yêu cầu sau tự mang cookie phiên; mọi yêu cầu thay đổi dữ liệu phải kèm mã CSRF hợp lệ.

Cách này tránh phải lưu token trong bộ nhớ trình duyệt, nơi mã độc chèn vào trang (XSS) có thể đọc được, đồng thời vẫn chống được giả mạo yêu cầu liên trang (CSRF).

## Framework Laravel và tầng nghiệp vụ

### Tầng dịch vụ theo miền nghiệp vụ

Khi nghiệp vụ phức tạp (đặt hàng, giữ tồn kho, xử lý thanh toán), nếu đặt toàn bộ logic trong Controller thì Controller sẽ phình to và khó tái sử dụng. Mẫu **tầng dịch vụ** (Service Layer) [26] giải quyết vấn đề này: mỗi nghiệp vụ được đóng gói trong một lớp có giao diện rõ ràng, Controller chỉ nhận yêu cầu, gọi lớp nghiệp vụ và định dạng kết quả. Đồ án tổ chức mã theo kiểu "khối thống nhất chia module" (modular monolith): toàn bộ hệ thống là một ứng dụng duy nhất, nhưng mã nghiệp vụ được chia theo miền (tài khoản, danh mục, giỏ hàng, đơn hàng, thanh toán, tồn kho, vận chuyển, tư vấn) trong thư mục `app/Domain`.

### Framework Laravel

Laravel là framework PHP mã nguồn mở cung cấp sẵn định tuyến, xác thực, ORM, gửi mail, lập lịch và kiểm thử [7]. Đồ án dùng Laravel 13 trên PHP 8.4. Các thành phần được dùng và vai trò của chúng:

- **Route và Middleware**: route ánh xạ URL tới Controller; middleware là lớp lọc chạy trước Controller, dùng để kiểm tra đăng nhập, xác minh email, tài khoản còn hoạt động, quyền quản trị, CSRF và giới hạn tần suất (`throttle`). Mỗi nhóm route có bộ đếm tần suất riêng, nên một khách dùng hết lượt ở chức năng này không bị khóa ở chức năng khác.
- **Form Request và API Resource**: Form Request kiểm tra dữ liệu gửi lên trước khi tới nghiệp vụ, trả lỗi `422` kèm thông báo tiếng Việt; API Resource quy định chính xác các trường được trả về, tránh lộ dữ liệu nội bộ.
- **Policy**: định nghĩa quyền trên từng bản ghi, ví dụ khách hàng chỉ đọc và sửa được địa chỉ của chính mình.
- **Eloquent ORM và Migration**: mỗi bảng tương ứng một lớp Model, quan hệ khai báo bằng phương thức (`hasMany`, `belongsTo`); truy vấn được tham số hóa nên tránh được chèn SQL. Migration mô tả cấu trúc bảng bằng mã PHP có phiên bản, giúp tạo lại CSDL giống nhau trên SQLite, MySQL và TiDB.
- **Kiểm thử**: Laravel tích hợp PHPUnit [31], cho phép giả lập yêu cầu HTTP tới API, giả lập dịch vụ ngoài (`Http::fake`) và kiểm tra kết quả trong CSDL.

### Giao dịch và khóa bản ghi chống bán vượt tồn

Một cửa hàng trực tuyến có thể nhận nhiều yêu cầu đặt cùng một biến thể tại cùng thời điểm. Nếu hai yêu cầu cùng đọc "còn 1 hộp" rồi cùng trừ, tồn kho sẽ âm và cửa hàng bán thứ không có. Đồ án dùng hai cơ chế của CSDL quan hệ:

- **Giao dịch** (`DB::transaction()`): nhóm các thao tác tạo đơn, tạo chi tiết đơn, giữ tồn và ghi lịch sử thành một khối; hoặc tất cả được ghi, hoặc không thao tác nào được ghi.
- **Khóa mức dòng** (`SELECT ... FOR UPDATE`, trong Laravel là `lockForUpdate()`): dòng tồn kho của các biến thể trong đơn bị khóa tới khi giao dịch kết thúc; yêu cầu thứ hai phải chờ và đọc được số đã cập nhật. Các dòng được khóa theo thứ tự mã biến thể tăng dần để hai đơn chứa cùng các biến thể không khóa chéo nhau.

Tồn kho được quản lý bằng hai đại lượng: **tồn thực tế** (hàng có trong kho) và **tồn đang giữ** (đã đặt nhưng chưa xuất). Tồn khả dụng bằng hiệu hai đại lượng. Đặt hàng làm tăng tồn đang giữ; xác nhận đơn trừ đồng thời hai đại lượng; hủy đơn nhả tồn đang giữ. Mọi thay đổi đều ghi một dòng lịch sử biến động. Cách tách này cho phép khách hủy đơn hoặc thanh toán quá hạn mà không làm sai số tồn thực tế.

Một nguy cơ khác là khách bấm "Đặt hàng" hai lần hoặc mạng gửi lại yêu cầu. API đặt hàng nhận **khóa bất biến** (`Idempotency-Key`) do SPA sinh cho mỗi lần đặt; yêu cầu lặp lại với cùng khóa trả về đơn đã tạo thay vì tạo đơn thứ hai.

## Hệ quản trị cơ sở dữ liệu MySQL và TiDB

MySQL là hệ quản trị CSDL quan hệ mã nguồn mở phổ biến. Phiên bản 8.4 (bản hỗ trợ dài hạn) dùng bộ máy lưu trữ InnoDB hỗ trợ giao dịch ACID, khóa mức dòng, khóa ngoại và bộ mã `utf8mb4` để lưu tiếng Việt đầy đủ [8].

TiDB là hệ CSDL phân tán tương thích giao thức và cú pháp MySQL, được cung cấp dưới dạng dịch vụ đám mây TiDB Cloud (gói Serverless có hạn mức miễn phí) [9]. Đồ án dùng TiDB Cloud cho bản triển khai trên Internet, MySQL 8.4 trong hệ thống tích hợp liên tục và SQLite trên máy phát triển. Do tương thích MySQL, Laravel kết nối TiDB bằng driver `mysql` mà không phải sửa truy vấn; điểm khác chính là TiDB Cloud bắt buộc kết nối mã hóa TLS và cổng mặc định là 4000. Toàn bộ kiểm thử tự động được chạy trên cả SQLite và MySQL để phát hiện khác biệt giữa các hệ quản trị.

## Mô hình ngôn ngữ lớn và tư vấn sản phẩm

### Mô hình ngôn ngữ lớn

Mô hình ngôn ngữ lớn (LLM) là mạng nơ-ron học sâu dựa trên kiến trúc Transformer, được huấn luyện trên lượng văn bản rất lớn để dự đoán từ tiếp theo. Nhờ đó, LLM có khả năng hiểu câu hỏi tự nhiên, trích xuất thông tin và sinh văn bản trôi chảy. Tuy nhiên, LLM có hiện tượng **"ảo giác"** (hallucination): sinh ra nội dung nghe hợp lý nhưng sai hoặc không có trong dữ liệu nguồn [14]. Với một cửa hàng, ảo giác là rủi ro nghiêm trọng: chatbot có thể giới thiệu sản phẩm không tồn tại, báo sai giá hoặc hứa hẹn chính sách (miễn phí giao hàng, công dụng chữa bệnh) mà cửa hàng không có.

Một hướng giảm ảo giác phổ biến là **sinh có truy xuất** (Retrieval-Augmented Generation): trước khi sinh câu trả lời, hệ thống truy xuất dữ liệu liên quan từ nguồn tin cậy và yêu cầu mô hình chỉ trả lời dựa trên dữ liệu đó [15].

### OrcaRouter và giao diện tương thích OpenAI

OrcaRouter là dịch vụ định tuyến tới nhiều mô hình ngôn ngữ qua một giao diện lập trình duy nhất, tương thích với giao diện Chat Completions của OpenAI [12], [13]. Ứng dụng gửi yêu cầu `POST` tới `https://api.orcarouter.ai/v1/chat/completions` với khóa API trong tiêu đề `Authorization: Bearer`, nội dung gồm tên mô hình (dạng `nhà-cung-cấp/mô-hình`) và danh sách tin nhắn có vai trò `system` (chỉ dẫn của hệ thống) và `user` (câu hỏi). Đồ án dùng mô hình mặc định `orcarouter/free`; tên mô hình và khóa API là biến môi trường nên có thể đổi mô hình mà không sửa mã.

Nhờ giao diện tương thích, ứng dụng có thể yêu cầu mô hình trả về **JSON** theo một lược đồ được mô tả trong chỉ dẫn hệ thống. Tính năng này cho phép dùng LLM như một bộ **trích xuất tiêu chí**: từ câu "Mua chè làm quà biếu bố, khoảng 500 nghìn, thích vị dịu", mô hình trả về ý định "mua", ngân sách tối đa 500.000 đồng, mục đích "biếu tặng" và hương vị "dịu". Sau đó mã của ứng dụng xử lý tiếp các tiêu chí một cách xác định. Kết quả JSON vẫn được kiểm tra lại: giá trị sai kiểu hoặc ngoài phạm vi bị bỏ qua; nếu không đọc được JSON hoặc ý định không hợp lệ thì coi như mô hình không trả lời.

### Hệ gợi ý và mô hình lai giữa quy tắc và LLM

Hệ gợi ý (recommender system) là hệ thống đề xuất các mục phù hợp với người dùng [17]. Hai hướng cơ bản là **lọc dựa trên nội dung** (so khớp thuộc tính sản phẩm với nhu cầu) và **lọc cộng tác** (dựa trên hành vi của nhiều người dùng). **Hệ gợi ý lai** kết hợp nhiều kỹ thuật để bù trừ nhược điểm của nhau [16]. Với cửa hàng mới có ít dữ liệu hành vi, lọc dựa trên nội dung là phù hợp vì chỉ cần thuộc tính sản phẩm: loại chè, giá, khối lượng, quy cách, hương vị, mục đích.

Đồ án xây dựng mô hình **lai giữa quy tắc và LLM**:

1. Trước khi gọi mô hình, bộ lọc an toàn chặn các câu hỏi nằm ngoài phạm vi (hỏi thông tin cá nhân của người khác, hỏi công dụng chữa bệnh, yêu cầu đổi giá) và che các dữ liệu cá nhân như số điện thoại, email trong câu hỏi.
2. LLM chỉ làm nhiệm vụ hiểu ngôn ngữ: trích xuất ý định và tiêu chí. Khi LLM lỗi, quá thời gian hoặc trả JSON không hợp lệ, bộ **trích xuất theo luật** (từ khóa tiếng Việt có dấu và không dấu, nhận dạng số tiền như "500k", "nửa triệu") thay thế.
3. Việc lọc và chấm điểm sản phẩm do mã của ứng dụng thực hiện trên dữ liệu thật (giá, tồn kho tại thời điểm hỏi), chọn tối đa 3 sản phẩm đang bán, còn hàng, trong ngân sách. Vì vậy hệ thống không thể gợi ý sản phẩm không có hoặc hết hàng.
4. Ứng dụng dựng sẵn một lời tư vấn từ danh sách đã chọn; LLM được mời viết lại cho tự nhiên hơn. Bộ **kiểm tra đầu ra** dò mọi mã SKU và số tiền trong lời của LLM; nếu có mã hoặc giá ngoài danh sách thì bỏ lời đó, dùng lời dựng sẵn.

Với câu hỏi về cách pha và bảo quản, hệ thống áp dụng tinh thần sinh có truy xuất: tìm các bài trong **kho kiến thức pha chè** do quản trị viên quản lý, trả lời dựa trên các bài đó và hiển thị nguồn bài. Mô hình lai bảo đảm website luôn trả lời được, kể cả khi dịch vụ LLM không hoạt động, và mọi thông tin về sản phẩm, giá, tồn kho đều đến từ CSDL.

### Cá nhân hóa dựa trên hành vi

Với khách đã đăng nhập, hệ thống ghi nhận lượt xem sản phẩm và lịch sử mua trong 90 ngày để xây dựng hồ sơ khẩu vị (loại chè, hương vị, mức giá thường chọn). Hồ sơ này được dùng để sắp xếp danh sách sản phẩm theo tiêu chí "Phù hợp với bạn" và cộng điểm khi trợ lý chọn sản phẩm. Đây là dạng cá nhân hóa đơn giản, minh bạch, không gửi dữ liệu hành vi ra dịch vụ bên ngoài, phù hợp tinh thần của Nghị định 13/2023/NĐ-CP [27].

### Nhận dạng giọng nói trên trình duyệt

Web Speech API là giao diện của trình duyệt cho phép chuyển tiếng nói thành văn bản [37]. Khung tư vấn dùng giao diện này với ngôn ngữ `vi-VN`: khách bấm nút micro, nói câu hỏi, văn bản nhận được gửi tới trợ lý như một câu hỏi gõ phím và hiện trong khung hội thoại. Trình duyệt không hỗ trợ thì nút micro được ẩn, khách vẫn gõ phím bình thường.

## Thanh toán điện tử

### Thanh toán khi nhận hàng (COD)

COD (Cash on Delivery) là hình thức khách trả tiền mặt cho người giao hàng khi nhận hàng. Đây vẫn là phương thức phổ biến với khách hàng mua lần đầu. COD không có giao dịch trực tuyến; đơn COD chuyển thẳng sang chờ quản trị viên xác nhận, khoản tiền được ghi nhận khi đơn giao thành công. Quản trị viên có thể tắt COD theo từng khu vực giao hàng.

### Ví điện tử MoMo và cơ chế IPN

MoMo cung cấp cổng thanh toán cho phép website chuyển khách sang ứng dụng hoặc trang thanh toán của MoMo [18]. Luồng thanh toán một lần ([@hinh:momo-ipn]) gồm các bước chính:

1. Website gửi yêu cầu tạo giao dịch tới MoMo, gồm mã đơn, số tiền, địa chỉ chuyển hướng (`redirectUrl`) và địa chỉ nhận thông báo (`ipnUrl`).
2. MoMo trả về `payUrl`; website chuyển khách tới địa chỉ này để xác nhận thanh toán.
3. Sau khi xử lý, MoMo gọi tới `ipnUrl` của website (IPN – thông báo kết quả thanh toán tức thời), gửi kết quả giao dịch [19]. Website cập nhật trạng thái thanh toán theo IPN, không tin vào tham số trên trình duyệt khi khách quay về.
4. Nếu chưa nhận được IPN, website chủ động gọi API truy vấn trạng thái giao dịch [30].

Mọi yêu cầu và thông báo đều được ký bằng **HMAC-SHA256** [25]: hai bên ghép các trường dữ liệu theo thứ tự quy định thành chuỗi, rồi tính mã HMAC bằng khóa bí mật (`secretKey`) chỉ hai bên biết. Bên nhận tính lại chữ ký và so sánh bằng phép so sánh thời gian hằng; nếu dữ liệu bị sửa trên đường truyền hoặc có bên thứ ba giả mạo IPN, chữ ký sẽ không khớp và thông báo bị từ chối. Một IPN có thể được gửi lại nhiều lần, nên việc ghi nhận phải **bất biến**: giao dịch đã ghi nhận thì lần sau bỏ qua. Đồ án dùng môi trường MoMo Sandbox nên không phát sinh giao dịch tiền thật.

![Trình tự thanh toán MoMo và thông báo IPN](../hinh/so-do/sequence-momo.png){#hinh:momo-ipn width=15}

### Chuyển khoản qua mã VietQR

VietQR là chuẩn mã QR thanh toán liên ngân hàng tại Việt Nam do NAPAS triển khai, xây dựng trên đặc tả mã QR thanh toán của EMVCo [21]. Một mã VietQR chứa mã ngân hàng nhận (BIN gồm 6 chữ số), số tài khoản, số tiền và nội dung chuyển khoản; khách chỉ cần quét bằng ứng dụng ngân hàng để chuyển đúng số tiền và nội dung. Dịch vụ VietQR.io cung cấp "Quick Link" tạo ảnh mã QR từ các tham số trên URL mà không cần đăng ký [20].

Trong đồ án, mỗi đơn chuyển khoản có một **mã nội dung chuyển khoản** riêng và một hạn thanh toán (mặc định 30 phút). Quản trị viên đối chiếu sao kê ngân hàng theo mã nội dung rồi xác nhận đã nhận tiền. Đơn quá hạn chưa xác nhận được đưa vào danh sách "cần đối soát" thay vì tự động hủy, vì khách có thể đã chuyển tiền nhưng ngân hàng ghi nhận chậm.

## Kết nối đơn vị vận chuyển

Đơn vị vận chuyển như Viettel Post cung cấp API cho đối tác để tạo vận đơn và nhận trạng thái giao hàng [36]. Khi cửa hàng bàn giao đơn, hệ thống gửi thông tin người nhận, địa chỉ, khối lượng và số tiền thu hộ (với đơn COD), nhận lại mã vận đơn. Trong quá trình giao, đơn vị vận chuyển gọi **webhook** (địa chỉ nhận thông báo) của cửa hàng mỗi khi trạng thái thay đổi; webhook được bảo vệ bằng mã bí mật thỏa thuận trước, và mỗi sự kiện được nhận diện bằng mã băm nội dung để không ghi trùng khi bị gửi lại. Đồ án chỉ dùng môi trường Dev/Test của Viettel Post; khi chưa cấu hình tài khoản, một bộ **mô phỏng** có cùng giao diện thay thế, cho phép quản trị viên giả lập các trạng thái giao hàng để kiểm thử toàn bộ quy trình.

## Bảo mật ứng dụng web

OWASP Top 10 là danh sách mười nhóm rủi ro an ninh phổ biến nhất của ứng dụng web do tổ chức OWASP công bố, phiên bản 2021 [22]. Các rủi ro liên quan trực tiếp tới hệ thống bán hàng và biện pháp áp dụng trong đồ án được tóm tắt trong [@bang:owasp].

Bảng: Rủi ro bảo mật theo OWASP Top 10 và biện pháp áp dụng {#bang:owasp widths=5,5,7}

| Rủi ro (OWASP 2021) | Ví dụ trong hệ thống | Biện pháp |
|---|---|---|
| A01 – Kiểm soát truy cập hỏng | Khách đổi mã đơn trên URL để xem đơn, phiếu bán hàng, địa chỉ của người khác; khách gọi API quản trị | Truy vấn luôn lọc theo chủ sở hữu, Policy cho địa chỉ, trả 404 với tài nguyên của người khác; middleware quyền quản trị |
| A02 – Lỗi mã hóa | Lộ mật khẩu, khóa API | Băm mật khẩu bằng bcrypt; HTTPS; khóa bí mật chỉ nằm trong biến môi trường |
| A03 – Chèn mã (SQLi, XSS) | Chèn SQL qua ô tìm kiếm; chèn `<script>` vào tên địa chỉ; chèn công thức vào tệp CSV xuất ra | Truy vấn tham số hóa; Vue tự mã hóa ký tự khi hiển thị; thêm dấu nháy trước ô CSV bắt đầu bằng `=`, `+`, `-`, `@` |
| A04 – Thiết kế không an toàn | Tin tham số trên trình duyệt để xác nhận thanh toán | Chỉ ghi nhận theo IPN có chữ ký HMAC hoặc truy vấn MoMo; kiểm tra số tiền |
| A05 – Cấu hình sai | Bật chế độ gỡ lỗi trên môi trường thật | `APP_DEBUG=false`, cookie phiên `HttpOnly`, `Secure`, `SameSite` |
| A07 – Lỗi xác thực | Dò mật khẩu, spam đăng ký | Giới hạn tần suất riêng cho từng nhóm route; xác minh email; thu hồi phiên khi khóa tài khoản |

Giả mạo yêu cầu liên trang (CSRF) được chặn bằng mã CSRF mà Sanctum kiểm tra trên mọi yêu cầu thay đổi dữ liệu của SPA; yêu cầu thiếu mã bị từ chối với mã 419. Với chatbot, hệ thống thêm biện pháp riêng: che dữ liệu cá nhân trước khi gửi câu hỏi tới OrcaRouter, và kiểm tra đầu ra để chống trường hợp người dùng cố tình yêu cầu mô hình "bỏ qua quy tắc" (prompt injection).

## Nền tảng triển khai Vercel

Vercel là nền tảng đám mây cho phép triển khai ứng dụng web từ kho mã GitHub với HTTPS sẵn có. Ngoài hàm serverless, Vercel hỗ trợ chạy ứng dụng đóng gói dạng **container** (Vercel Container Runtime): nhà phát triển cung cấp `Dockerfile`, Vercel build ảnh và chạy container khi có yêu cầu [23]. Hướng này phù hợp với Laravel hơn runtime PHP dạng hàm vì có thể cài đúng phiên bản PHP và các phần mở rộng cần thiết.

Ảnh container của đồ án dùng **FrankenPHP**, máy chủ ứng dụng PHP viết trên nền máy chủ web Caddy, chạy PHP ngay trong tiến trình máy chủ thay vì qua PHP-FPM [24]. Cùng một ảnh vừa chạy trên Vercel vừa chạy được trên máy cá nhân bằng Docker, nên môi trường phát triển và môi trường thật giống nhau. Môi trường container vẫn có các ràng buộc mà thiết kế phải tính tới:

- Hệ thống tệp của container không bền vững giữa các lần khởi động; phiên đăng nhập và bộ nhớ đệm lưu trong CSDL, ảnh sản phẩm tải lên ở môi trường thật lưu trên dịch vụ lưu trữ đối tượng tương thích S3.
- Không có tiến trình nền chạy liên tục; thư được gửi đồng bộ sau khi giao dịch CSDL hoàn tất, các tác vụ định kỳ (xử lý đơn quá hạn thanh toán) được kích hoạt bằng một dịch vụ cron bên ngoài gọi tới địa chỉ có mã bảo vệ, đồng thời được kiểm tra lại mỗi khi khách hoặc quản trị viên mở đơn.
- CSDL là dịch vụ bên ngoài truy cập qua Internet, trong đồ án là TiDB Cloud.
- Tự động triển khai khi đẩy mã được tắt trong `vercel.json`; việc phát hành phiên bản mới do người phát triển chủ động thực hiện.

## Kết luận chương

Chương 1 đã trình bày cơ sở lý thuyết cho đồ án: đặc thù kinh doanh chè Tân Cương trên môi trường TMĐT; BPMN và UML để phân tích, thiết kế; kiến trúc REST API kết hợp ứng dụng trang đơn Vue 3 và xác thực phiên bằng Sanctum; Laravel với tầng nghiệp vụ, giao dịch và khóa bản ghi chống bán vượt tồn; MySQL/TiDB; mô hình ngôn ngữ lớn gọi qua OrcaRouter cùng mô hình tư vấn lai chống ảo giác; thanh toán COD, MoMo và VietQR; kết nối Viettel Post; các nguyên tắc bảo mật theo OWASP và nền tảng triển khai Vercel Container Runtime với FrankenPHP. Đây là cơ sở để khảo sát, phân tích yêu cầu ở Chương 2 và thiết kế hệ thống ở Chương 3.
