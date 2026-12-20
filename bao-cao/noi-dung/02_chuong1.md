# Chương 1. Cơ sở lý thuyết

Chương này trình bày các kiến thức nền tảng được sử dụng trong đồ án. Trước hết là thương mại điện tử và đặc thù của sản phẩm chè Tân Cương, sau đó là các ngôn ngữ mô hình hóa BPMN và UML. Tiếp theo là các công nghệ dùng để xây dựng hệ thống: Laravel, MySQL/TiDB, Blade và Tailwind CSS, mô hình ngôn ngữ lớn Gemini, thanh toán MoMo và VietQR, các nguyên tắc bảo mật web và nền tảng triển khai Vercel. Với mỗi nội dung, báo cáo nêu rõ cách áp dụng vào đề tài.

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

Trong đồ án, BPMN được dùng ở Chương 2 để mô tả các quy trình: tư vấn sản phẩm, đặt hàng, thanh toán COD, MoMo, chuyển khoản VietQR và đối soát, xử lý đơn hàng, hủy đơn, giao thất bại và hoàn hàng.

## Ngôn ngữ mô hình hóa thống nhất UML

UML (Unified Modeling Language) là ngôn ngữ mô hình hóa trực quan dùng để đặc tả, xây dựng và lập tài liệu cho hệ thống phần mềm, được OMG chuẩn hóa ở phiên bản 2.5.1 [6]. UML chia thành nhóm sơ đồ cấu trúc (mô tả các thành phần tĩnh) và nhóm sơ đồ hành vi (mô tả hoạt động theo thời gian). Các sơ đồ UML được dùng trong đồ án được trình bày trong [@bang:uml].

Bảng: Các sơ đồ UML được sử dụng trong đồ án {#bang:uml widths=4,3,9}

| Sơ đồ | Nhóm | Mục đích trong đồ án |
|---|---|---|
| Use Case | Hành vi | Mô tả chức năng hệ thống theo góc nhìn tác nhân (khách hàng, quản trị viên, MoMo, Gemini) |
| Lớp (Class) | Cấu trúc | Mô tả các lớp thực thể (Model) và quan hệ giữa chúng |
| Thành phần (Component) | Cấu trúc | Mô tả các module Controller, Service, Model và dịch vụ ngoài |
| Triển khai (Deployment) | Cấu trúc | Mô tả nút triển khai: trình duyệt, Vercel, TiDB Cloud, Gemini, MoMo |
| Tuần tự (Sequence) | Hành vi | Mô tả trao đổi thông điệp khi đặt hàng, thanh toán MoMo, tư vấn AI |
| Hoạt động (Activity) | Hành vi | Mô tả luồng xử lý đặt hàng và đối soát thanh toán |
| Trạng thái (State Machine) | Hành vi | Mô tả vòng đời đơn hàng và giao dịch thanh toán |

Bên cạnh UML, mô hình dữ liệu được biểu diễn bằng sơ đồ thực thể – liên kết (ERD) theo ký hiệu "chân quạ" (crow's foot), thể hiện bảng, khóa chính, khóa ngoại và bản số của quan hệ.

## Kiến trúc ứng dụng web và framework Laravel

### Mô hình MVC và tầng dịch vụ

MVC (Model – View – Controller) là mẫu kiến trúc tách ứng dụng thành ba phần: **Model** quản lý dữ liệu và quy tắc truy cập dữ liệu, **View** hiển thị giao diện, **Controller** tiếp nhận yêu cầu, điều phối Model và chọn View để trả kết quả. Cách tách này giúp mã nguồn dễ đọc, dễ kiểm thử và dễ thay đổi giao diện mà không ảnh hưởng tới dữ liệu.

Khi nghiệp vụ phức tạp (đặt hàng, giữ tồn kho, xử lý thanh toán), nếu đặt toàn bộ logic trong Controller thì Controller sẽ phình to và khó tái sử dụng. Mẫu **tầng dịch vụ** (Service Layer) [26] giải quyết vấn đề này: mỗi nghiệp vụ được đóng gói trong một lớp dịch vụ có giao diện rõ ràng, Controller chỉ gọi dịch vụ. Đồ án áp dụng kiến trúc **MVC kết hợp tầng Service**, tổ chức theo kiểu "khối thống nhất chia module" (modular monolith): toàn bộ hệ thống là một ứng dụng duy nhất, nhưng mã nguồn được chia theo miền nghiệp vụ (tài khoản, danh mục, giỏ hàng, đơn hàng, thanh toán, tư vấn).

### Framework Laravel

Laravel là framework PHP mã nguồn mở theo mô hình MVC, cung cấp sẵn định tuyến, xác thực, ORM, hàng đợi, gửi mail, kiểm thử và nhiều thành phần khác [7]. Đồ án sử dụng Laravel 13 trên PHP 8.4. Các thành phần Laravel được dùng và vai trò của chúng như sau:

- **Route và Middleware**: route ánh xạ URL tới phương thức của Controller; middleware là lớp lọc chạy trước Controller, dùng để kiểm tra đăng nhập (`auth`), xác minh email (`verified`), quyền quản trị, chống CSRF và giới hạn tần suất truy cập (`throttle`).
- **Form Request**: lớp chuyên kiểm tra dữ liệu gửi lên (bắt buộc, kiểu dữ liệu, độ dài, tồn tại trong CSDL). Dữ liệu không hợp lệ bị chặn trước khi tới nghiệp vụ, kèm thông báo lỗi tiếng Việt.
- **Policy**: lớp định nghĩa quyền trên từng bản ghi, ví dụ khách hàng chỉ xem được đơn hàng của chính mình, chỉ quản trị viên được sửa sản phẩm.
- **Eloquent ORM**: mỗi bảng tương ứng một lớp Model; quan hệ một – nhiều, nhiều – một được khai báo bằng phương thức (`hasMany`, `belongsTo`). Eloquent dùng truy vấn tham số hóa nên tránh được lỗi chèn SQL.
- **Migration**: mô tả cấu trúc bảng bằng mã PHP, có phiên bản, giúp tạo lại CSDL giống nhau trên máy phát triển và máy chủ triển khai.
- **Giao dịch và khóa bản ghi**: `DB::transaction()` bảo đảm một nhóm thao tác hoặc thành công toàn bộ hoặc không có thao tác nào được ghi; `lockForUpdate()` khóa các dòng đang đọc để hai khách đặt cùng lúc không làm tồn kho bị trừ quá số lượng có thật.
- **Kiểm thử**: Laravel tích hợp PHPUnit [31], cho phép giả lập yêu cầu HTTP, giả lập dịch vụ ngoài (`Http::fake`) và kiểm tra kết quả trong CSDL.

Ngăn xếp công nghệ và luồng xử lý một yêu cầu trong hệ thống được minh họa ở [@hinh:ngan-xep].

![Ngăn xếp công nghệ và luồng xử lý yêu cầu của hệ thống](../so_do/png/c1_ngan_xep.png){#hinh:ngan-xep width=10.5}

## Hệ quản trị cơ sở dữ liệu MySQL và TiDB

MySQL là hệ quản trị CSDL quan hệ mã nguồn mở phổ biến. Phiên bản 8.4 (bản hỗ trợ dài hạn) sử dụng bộ máy lưu trữ InnoDB hỗ trợ giao dịch ACID, khóa mức dòng, khóa ngoại, kiểu dữ liệu JSON và bộ mã `utf8mb4` để lưu tiếng Việt đầy đủ [8]. Các tính chất ACID có ý nghĩa trực tiếp với hệ thống bán hàng: khi đặt hàng, việc tạo đơn, tạo chi tiết đơn, giữ tồn kho và ghi nhật ký phải diễn ra trọn vẹn trong một giao dịch.

TiDB là hệ CSDL phân tán tương thích giao thức và cú pháp MySQL, được cung cấp dưới dạng dịch vụ đám mây TiDB Cloud (gói Serverless có hạn mức miễn phí) [9]. Đồ án dùng MySQL 8.4 trên máy phát triển và TiDB Cloud cho bản triển khai trên Internet. Do tương thích MySQL, ứng dụng Laravel kết nối TiDB bằng driver `mysql` mà không phải sửa truy vấn; điểm khác biệt chính là TiDB Cloud bắt buộc kết nối mã hóa TLS và cổng mặc định là 4000.

## Giao diện với Blade, Tailwind CSS và Vite

**Blade** là bộ máy mẫu (template engine) của Laravel. Blade cho phép kế thừa bố cục, chia thành phần giao diện dùng lại và tự động mã hóa ký tự đặc biệt khi in dữ liệu bằng cú pháp `{{ }}`, nhờ đó hạn chế lỗi XSS [7].

**Tailwind CSS** là framework CSS theo hướng "lớp tiện ích" (utility-first): giao diện được dựng bằng cách ghép các lớp nhỏ như `flex`, `p-4`, `text-sm` trực tiếp trong HTML thay vì viết tệp CSS riêng cho từng thành phần [10]. Cách này giúp giao diện nhất quán và dễ đáp ứng nhiều kích thước màn hình.

**Vite** là công cụ đóng gói tài nguyên front-end, biên dịch Tailwind CSS và JavaScript thành tệp tĩnh đã tối ưu, kèm mã băm trong tên tệp để trình duyệt lưu đệm hiệu quả [11]. Đồ án chọn hướng giao diện kết xuất phía máy chủ (server-side rendering) thay vì ứng dụng trang đơn (SPA) vì phù hợp quy mô cửa hàng, thân thiện với công cụ tìm kiếm và giảm độ phức tạp.

## Mô hình ngôn ngữ lớn và Google Gemini

### Mô hình ngôn ngữ lớn

Mô hình ngôn ngữ lớn (LLM) là mạng nơ-ron học sâu dựa trên kiến trúc Transformer, được huấn luyện trên lượng văn bản rất lớn để dự đoán từ tiếp theo. Nhờ đó, LLM có khả năng hiểu câu hỏi tự nhiên, tóm tắt, trích xuất thông tin và sinh văn bản trôi chảy. Tuy nhiên, LLM có hiện tượng **"ảo giác"** (hallucination): sinh ra nội dung nghe hợp lý nhưng sai hoặc không có trong dữ liệu nguồn [14]. Với một cửa hàng, ảo giác là rủi ro nghiêm trọng: chatbot có thể giới thiệu sản phẩm không tồn tại, báo sai giá hoặc hứa hẹn chính sách (miễn phí giao hàng, công dụng chữa bệnh) mà cửa hàng không có.

Một hướng giảm ảo giác phổ biến là **sinh có truy xuất** (Retrieval-Augmented Generation): trước khi sinh câu trả lời, hệ thống truy xuất dữ liệu liên quan từ nguồn tin cậy và yêu cầu mô hình chỉ trả lời dựa trên dữ liệu đó [15].

### Google Gemini và đầu ra có cấu trúc

Gemini là họ mô hình ngôn ngữ lớn đa phương thức của Google, được cung cấp qua Gemini API và công cụ Google AI Studio [12]. Ứng dụng gọi API bằng yêu cầu HTTPS tới phương thức `generateContent`, gửi kèm khóa API trong tiêu đề. Đồ án dùng mô hình thuộc dòng Flash-Lite, là dòng có độ trễ thấp và chi phí thấp, phù hợp với tác vụ hỏi đáp ngắn.

Gemini hỗ trợ **đầu ra có cấu trúc** (structured output): ứng dụng khai báo một lược đồ JSON (`responseSchema`) và kiểu `application/json`, mô hình sẽ trả về JSON đúng lược đồ thay vì văn bản tự do [13]. Tính năng này cho phép dùng LLM như một bộ **trích xuất tiêu chí**: từ câu "Mua chè làm quà biếu bố, khoảng 500 nghìn, thích vị dịu", mô hình trả về `{"intent":"recommend","budget_max_vnd":500000,"purpose":"gift","flavor":"dịu"}`, sau đó phần mã của ứng dụng xử lý tiếp các tiêu chí này một cách xác định.

### Hệ gợi ý và mô hình lai giữa quy tắc và LLM

Hệ gợi ý (recommender system) là hệ thống đề xuất các mục phù hợp với người dùng [17]. Hai hướng cơ bản là **lọc dựa trên nội dung** (so khớp thuộc tính sản phẩm với nhu cầu) và **lọc cộng tác** (dựa trên hành vi của nhiều người dùng). **Hệ gợi ý lai** kết hợp nhiều kỹ thuật để bù trừ nhược điểm của nhau [16]. Với cửa hàng mới có ít dữ liệu hành vi, lọc dựa trên nội dung là phù hợp vì chỉ cần thuộc tính sản phẩm: loại chè, giá, khối lượng, quy cách, hương vị.

Đồ án xây dựng mô hình **lai giữa quy tắc và LLM** ([@hinh:mo-hinh-lai]):

1. Gemini chỉ làm nhiệm vụ hiểu ngôn ngữ: trích xuất tiêu chí từ câu hỏi theo lược đồ JSON.
2. Phần lọc và chấm điểm sản phẩm do mã của ứng dụng thực hiện trên dữ liệu thật (giá, tồn kho tại thời điểm hỏi), nên không thể gợi ý sản phẩm không có hoặc hết hàng.
3. Gemini viết lời giải thích chỉ từ danh sách sản phẩm đã chọn; ứng dụng kiểm tra lại mọi mã SKU và giá xuất hiện trong câu trả lời, nếu có thông tin nằm ngoài danh sách thì loại bỏ câu trả lời.
4. Khi Gemini lỗi, quá thời gian hoặc trả kết quả không hợp lệ, hệ thống chuyển sang bộ tư vấn theo quy tắc để luôn có câu trả lời.

Với câu hỏi về cách pha và bảo quản, hệ thống áp dụng tinh thần sinh có truy xuất: tìm các bài hướng dẫn phù hợp trong kho kiến thức pha chè của cửa hàng, rồi yêu cầu Gemini trả lời dựa trên các bài đó.

![Mô hình tư vấn lai giữa quy tắc và mô hình ngôn ngữ lớn](../so_do/png/c1_mo_hinh_lai.png){#hinh:mo-hinh-lai width=15.5}

### Cá nhân hóa dựa trên hành vi

Bên cạnh chatbot, hệ thống ghi nhận một số tương tác của khách hàng đã đăng nhập (xem sản phẩm, thêm vào giỏ) để ưu tiên hiển thị các sản phẩm cùng danh mục khách quan tâm. Khách hàng có thể tắt tính năng cá nhân hóa trong trang hồ sơ. Đây là dạng cá nhân hóa đơn giản dựa trên hành vi, minh bạch và có quyền từ chối theo tinh thần của Nghị định 13/2023/NĐ-CP [27].

## Thanh toán điện tử

### Thanh toán khi nhận hàng (COD)

COD (Cash on Delivery) là hình thức khách trả tiền mặt cho người giao hàng khi nhận hàng. Đây vẫn là phương thức phổ biến với khách hàng mua lần đầu. Về phía hệ thống, COD không có giao dịch trực tuyến, nhưng cửa hàng cần ghi nhận khoản tiền đã thu (phiếu thu COD) khi đơn giao thành công để đối chiếu doanh thu.

### Ví điện tử MoMo và cơ chế IPN

MoMo cung cấp cổng thanh toán cho phép website chuyển khách sang ứng dụng hoặc trang thanh toán của MoMo [18]. Luồng thanh toán một lần ([@hinh:momo-ipn]) gồm các bước chính:

1. Website gửi yêu cầu tạo giao dịch tới MoMo, gồm mã đơn, số tiền, địa chỉ chuyển hướng (`redirectUrl`) và địa chỉ nhận thông báo (`ipnUrl`).
2. MoMo trả về `payUrl`; website chuyển khách tới địa chỉ này để xác nhận thanh toán.
3. Sau khi xử lý, MoMo gọi tới `ipnUrl` của website (IPN – thông báo kết quả thanh toán tức thời), gửi kết quả giao dịch [19]. Website cập nhật trạng thái thanh toán theo IPN, không tin vào tham số trên trình duyệt khi khách quay về.
4. Nếu chưa nhận được IPN, website có thể chủ động gọi API truy vấn trạng thái giao dịch [30].

Mọi yêu cầu và thông báo đều được ký bằng **HMAC-SHA256** [25]: hai bên ghép các trường dữ liệu theo thứ tự quy định thành chuỗi, rồi tính mã HMAC bằng khóa bí mật (`secretKey`) chỉ hai bên biết. Bên nhận tính lại chữ ký và so sánh; nếu dữ liệu bị sửa trên đường truyền hoặc có bên thứ ba giả mạo IPN, chữ ký sẽ không khớp và thông báo bị từ chối. Đồ án dùng môi trường MoMo Sandbox nên không phát sinh giao dịch tiền thật.

![Luồng thanh toán MoMo và thông báo IPN](../so_do/png/c1_momo_ipn.png){#hinh:momo-ipn width=13}

### Chuyển khoản qua mã VietQR

VietQR là chuẩn mã QR thanh toán liên ngân hàng tại Việt Nam do NAPAS triển khai, xây dựng trên đặc tả mã QR thanh toán của EMVCo [21]. Một mã VietQR chứa mã ngân hàng nhận (BIN gồm 6 chữ số), số tài khoản, số tiền và nội dung chuyển khoản; khách chỉ cần quét bằng ứng dụng ngân hàng để chuyển đúng số tiền và nội dung. Dịch vụ VietQR.io cung cấp "Quick Link" tạo ảnh mã QR từ các tham số trên URL mà không cần đăng ký [20].

Trong đồ án, mỗi đơn chuyển khoản có một **mã nội dung chuyển khoản** riêng. Khách quét mã VietQR để chuyển tiền; quản trị viên đối chiếu sao kê ngân hàng theo mã nội dung rồi xác nhận đã nhận tiền. Đơn quá hạn chưa xác nhận được đưa vào danh sách "cần đối soát" để quản trị viên kiểm tra, tránh tự động hủy khi khách có thể đã chuyển tiền.

## Bảo mật ứng dụng web

OWASP Top 10 là danh sách mười nhóm rủi ro an ninh phổ biến nhất của ứng dụng web do tổ chức OWASP công bố, phiên bản 2021 [22]. Các rủi ro liên quan trực tiếp tới hệ thống bán hàng và biện pháp áp dụng trong đồ án được tóm tắt trong [@bang:owasp].

Bảng: Rủi ro bảo mật theo OWASP Top 10 và biện pháp áp dụng {#bang:owasp widths=5,5,7}

| Rủi ro (OWASP 2021) | Ví dụ trong hệ thống | Biện pháp |
|---|---|---|
| A01 – Kiểm soát truy cập hỏng | Khách xem đơn của người khác bằng cách đổi mã đơn trên URL; khách vào trang quản trị | Policy kiểm tra chủ sở hữu bản ghi; middleware quyền quản trị; trả 403/404 |
| A02 – Lỗi mã hóa | Lộ mật khẩu, khóa API | Băm mật khẩu bằng bcrypt; HTTPS; khóa bí mật chỉ nằm trong biến môi trường |
| A03 – Chèn mã (SQLi, XSS) | Chèn SQL qua ô tìm kiếm; chèn `<script>` vào tên địa chỉ | Truy vấn tham số hóa qua Eloquent; Blade tự mã hóa đầu ra |
| A04 – Thiết kế không an toàn | Tin tham số trả về trên trình duyệt để xác nhận thanh toán | Chỉ cập nhật theo IPN có chữ ký HMAC; kiểm tra số tiền |
| A05 – Cấu hình sai | Bật chế độ gỡ lỗi trên môi trường thật | `APP_DEBUG=false`, cookie phiên `HttpOnly`, `Secure`, `SameSite` |
| A07 – Lỗi xác thực | Dò mật khẩu | Giới hạn số lần đăng nhập; xác minh email; thu hồi phiên khi khóa tài khoản |

Ngoài ra, giả mạo yêu cầu liên trang (CSRF) được chặn bằng mã thông báo CSRF mà Laravel tự gắn vào mọi biểu mẫu; yêu cầu thiếu mã sẽ bị từ chối với mã 419. Với chatbot, hệ thống thêm biện pháp riêng: không đưa dữ liệu cá nhân vào câu lệnh gửi Gemini, và kiểm tra đầu ra để chống trường hợp người dùng cố tình yêu cầu mô hình "bỏ qua quy tắc" (prompt injection).

## Nền tảng triển khai Vercel

Vercel là nền tảng đám mây cho phép triển khai ứng dụng web trực tiếp từ kho mã GitHub: mỗi lần đẩy mã, Vercel tự động build và phát hành phiên bản mới với HTTPS [23]. Mã phía máy chủ chạy dưới dạng **hàm serverless** (Vercel Functions): mỗi yêu cầu được xử lý bởi một phiên bản hàm được khởi tạo theo nhu cầu, không có máy chủ chạy thường trực.

Vercel không hỗ trợ PHP chính thức, nhưng cộng đồng duy trì runtime `vercel-php` cho phép chạy ứng dụng PHP như một hàm serverless [24]. Mô hình serverless kéo theo các ràng buộc mà thiết kế phải tính tới:

- Hệ thống tệp chỉ đọc, chỉ thư mục `/tmp` được ghi và dữ liệu trong đó không tồn tại lâu dài; vì vậy phiên đăng nhập và bộ nhớ đệm lưu trong CSDL, ảnh minh họa sản phẩm được đóng gói cùng mã nguồn.
- Không có tiến trình nền chạy liên tục; hàng đợi được xử lý đồng bộ và các tác vụ định kỳ (đánh dấu đơn quá hạn thanh toán) được kích hoạt bằng một dịch vụ cron bên ngoài gọi tới địa chỉ nội bộ có khóa bảo vệ.
- CSDL phải là dịch vụ bên ngoài truy cập qua Internet, trong đồ án là TiDB Cloud.

## Kết luận chương

Chương 1 đã trình bày cơ sở lý thuyết cho đồ án: đặc thù kinh doanh chè Tân Cương trên môi trường TMĐT; BPMN và UML để phân tích, thiết kế; Laravel, MySQL/TiDB, Blade và Tailwind CSS để xây dựng hệ thống; mô hình ngôn ngữ lớn Gemini cùng mô hình tư vấn lai chống ảo giác; thanh toán COD, MoMo và VietQR; các nguyên tắc bảo mật theo OWASP và nền tảng triển khai Vercel. Đây là cơ sở để khảo sát, phân tích yêu cầu ở Chương 2 và thiết kế hệ thống ở Chương 3.
