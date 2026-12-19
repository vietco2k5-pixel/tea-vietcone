# Thiết kế: Xây dựng lại website chè Tân Cương và hoàn thiện báo cáo đến tuần 10

Ngày: 19/12/2026 · Sinh viên: Hoàng Quốc Việt (DTC235200835, CNTT K22I) · GVHD: TS. Nguyễn Thanh Hải
Đề tài: *Xây dựng website thương mại điện tử kinh doanh chè Tân Cương Thái Nguyên tích hợp AI Chatbot tư vấn và gợi ý sản phẩm.*
Thời gian đồ án: 12/11/2026 – 21/01/2027. Hôm nay đang ở tuần 6, còn khoảng 4,5 tuần.

Thay thế phần website của thiết kế ngày 18/12/2026 (`E:\DO_AN_TOT_NGHIEP\thiet_ke\2026-12-18-thiet-ke-bao-cao-va-website.md`, bản sao trong thư mục chung của project: `2026-12-18-thiet-ke-bao-cao-va-website.md`). Các quyết định nghiệp vụ và quyết định ở mục 9 của tài liệu đó vẫn giữ, trừ chỗ tài liệu này ghi khác.

## 1. Mục đích

Sinh viên cần một website chạy thật trên Internet và một quyển báo cáo khớp với website đó, đủ để hội đồng chấm theo các PI 1.1–4.2 của đề cương. Người dùng quyết định **bỏ mã nguồn cũ** (`D:\Projects\DA_TEA_viet`) và viết lại từ đầu trong repo `github.com/vietco2k5-pixel/tea-vietcone`. Bản mới phải deploy được lên **Vercel** và có kiến trúc tách **Web API** và **Web client** đúng như PI 2.2, 3.2 và yêu cầu A.1 của `đặc tả.docx` (mở rộng sang ứng dụng di động qua API). Mức hoàn thành là toàn bộ tiến độ 10 tuần: web đầy đủ chức năng, đã triển khai, đã kiểm thử, có dữ liệu thử nghiệm, báo cáo `.docx` và `.pdf` hoàn chỉnh.

## 2. Mục tiêu, không làm, phản mục tiêu

**Mục tiêu**
- Laravel REST API `/api/v1` cùng giao diện Vue 3 SPA trong một repo, deploy cùng nhau lên Vercel và chạy với CSDL TiDB Cloud (tương thích MySQL).
- Đủ 34 FR, các NFR, quy tắc nghiệp vụ, BPM và UC trong tài liệu v2.0, `đặc tả.docx`, `PHAN_TICH.docx` và đề cương.
- Phần mở rộng: phiếu bán hàng PDF, nhập câu hỏi cho chatbot bằng giọng nói (Web Speech API của trình duyệt), trả hàng trong 3 ngày, API vận chuyển Viettel Post **mô phỏng** (ghi rõ là mô phỏng).
- Giao diện kiểu landing page. Header hiển thị đủ các chức năng. Nút chatbot nổi trên mọi trang.
- Dữ liệu thử nghiệm đạt PI 4.2, lấy từ `kho_du_lieu_che_tan_cuong.xlsx` và đổi sang thương hiệu riêng "Chè Việt Tân Cương".
- Báo cáo dựng lại theo code mới; số liệu chương 4 là kết quả chạy thật.

**Không làm**
- Không chép code từ repo cũ. Bản cũ chỉ được đọc để tham khảo cách hiểu nghiệp vụ.
- Không tích hợp Viettel Post thật, không dùng MoMo môi trường thật, không phát hành hóa đơn điện tử có giá trị thuế.
- Không dùng ảnh hay tên thương hiệu của cửa hàng khác.

**Phản mục tiêu (chạy được nhưng vẫn coi là thất bại)**
- Báo cáo mô tả bảng, endpoint hay màn hình không có trong code, hoặc code có mà báo cáo không nhắc tới.
- Số liệu kiểm thử, hiệu năng hay AI bị bịa hoặc ước lượng mà trình bày như kết quả thật.
- Chatbot đưa ra sản phẩm, giá hoặc tồn kho không có trong CSDL.
- Bán vượt tồn, trừ kho hai lần, ghi nhận một thanh toán hai lần, hoặc tự kết luận giao dịch thất bại chỉ vì cổng thanh toán không phản hồi.
- Commit `.env`, khóa bí mật hoặc mật khẩu lên repo.
- Đến 21/01/2027 vẫn chưa có bản chạy trên Vercel.

## 3. Ràng buộc

- **Nguồn yêu cầu** (`E:\DO_AN_TOT_NGHIEP`, chỉ đọc): đề cương `H01_..._CNTT K22I.docx`, `PHAN_TICH.docx`, `đặc tả.docx`, `TÀI LIỆU CẬP NHẬT YÊU CẦU VÀ QUY TRÌNH NGHIỆP VỤ.docx` (v2.0: 11 quyết định nghiệp vụ, FR-01…FR-34, NFR, các nhóm quy tắc ACC/INV/SHP/PAY/CAN/AI/PDF/RET, BPM-01…BPM-23, UC-01…UC-37), `kho_du_lieu_che_tan_cuong.xlsx`, `mau_bc.pdf`. Mã FR, UC, BPM của v2.0 dùng làm hệ thống mã truy vết xuyên suốt code, test và báo cáo.
- **Quyết định đã chốt** (18/12 và 19/12): thương hiệu "Chè Việt Tân Cương"; TiDB Cloud (người dùng chấp nhận dùng tài khoản root cho bản demo, báo cáo ghi điều này ở phần hạn chế); Gmail SMTP với mật khẩu ứng dụng; người dùng tự điền khóa Gemini sau, hệ thống luôn có phương án dự phòng theo luật; ảnh sản phẩm là ảnh minh họa tự tạo, người dùng sẽ chép đè bằng ảnh tự chụp.
- **Vercel**: dùng Container Runtime (bản Beta, có trên mọi gói) theo [hướng dẫn Laravel với Docker của Vercel](https://vercel.com/kb/guide/laravel-php-with-docker): image `dunglas/frankenphp` PHP 8.4. Hệ thống file không bền, không có scheduler chạy trong tiến trình, không có worker hàng đợi (`QUEUE_CONNECTION=sync`), migration chạy như một bước riêng, log ghi ra stderr. Nếu Container Runtime không chạy được với tài khoản của người dùng, phương án dự phòng là runtime cộng đồng `vercel-php` (xem mục 4.3).
- **Thời gian**: hạn 21/01/2027. Tuần 10 (14–21/01) chỉ dành cho rà soát, sửa lỗi nhỏ và dựng bản báo cáo cuối.
- **Quy ước**: giao diện và thông báo lỗi bằng tiếng Việt; tiền là VND kiểu số nguyên; khối lượng tính bằng gram; múi giờ Asia/Ho_Chi_Minh.
- **Việc chỉ người dùng làm được**: tạo tài khoản và liên kết Vercel với repo, tạo cluster TiDB, tạo Gmail và mật khẩu ứng dụng, lấy khóa Gemini, cung cấp số tài khoản ngân hàng nhận VietQR, điền biến môi trường. Người xây dựng viết hướng dẫn từng bước cho các việc này.

## 4. Các phương án đã cân nhắc

### 4.1 Viết lại hay giữ code cũ (người dùng chọn: viết lại bằng Laravel)

| Phương án | Đánh đổi |
| --- | --- |
| **Viết lại từ đầu, vẫn Laravel** (đã chọn) | Kiến trúc sạch, có API thật, chạy được trên Vercel. Chương 1 và 2 của báo cáo dùng lại được phần lớn, chương 3 và 4 phải làm lại |
| Viết lại bằng Next.js | Hợp Vercel nhất, nhưng đổi hẳn công nghệ so với phân tích ban đầu, báo cáo phải viết lại nhiều nhất, rủi ro thời gian cao |
| Giữ code cũ và hoàn thiện | Nhanh nhất, nhưng trái với quyết định bỏ code cũ của người dùng và không có Web API tách riêng |

### 4.2 Kiến trúc giao diện (người dùng chọn: API + Vue tách riêng)

| Phương án | Đánh đổi |
| --- | --- |
| **REST API `/api/v1` + SPA Vue 3** (đã chọn) | Khớp đúng PI 2.2 và 3.2, dùng lại API được cho ứng dụng di động. Khối lượng việc lớn nhất, SEO kém hơn render phía server |
| Blade, chỉ một số phần dùng API | Nhanh hơn, nhưng API chỉ có một phần nên phải giải thích trong báo cáo |
| Inertia + Vue | Giao diện hiện đại nhưng không có API dùng chung, yếu nhất ở PI 2.2 |

### 4.3 Cách chạy Laravel trên Vercel (quyết định của người viết thiết kế)

| Phương án | Đánh đổi |
| --- | --- |
| **Container Runtime + FrankenPHP** (chọn) | Cách chính thức của Vercel, PHP 8.4 đầy đủ extension, dễ chạy giống hệt trên máy bằng Docker. Đang ở bản Beta |
| Runtime cộng đồng `vercel-php` | Bản cũ đã dùng. Phụ thuộc người duy trì bên ngoài, khó kiểm soát extension và đường dẫn ghi tạm |

## 5. Kiến trúc

```
Trình duyệt (Vue 3 SPA)  ──HTTPS──►  Vercel Container (FrankenPHP + Laravel 13)
                                        ├─ /api/v1/*  REST API (JSON)
                                        ├─ /payments/momo/ipn, /cron/*  (webhook, tác vụ định kỳ)
                                        └─ /*  trả index.html của SPA, tài nguyên đã build
                                     ──► TiDB Cloud (MySQL, SSL)
                                     ──► Gemini API · MoMo Sandbox · VietQR (Quick Link) · Gmail SMTP
                                     ──► Viettel Post mô phỏng (module nội bộ)
```

- **Backend**: Laravel 13, PHP 8.4. Xác thực SPA bằng Sanctum (cookie phiên cùng tên miền và CSRF), phân quyền `customer` / `admin` bằng Policy và Gate. Tổ chức theo module nghiệp vụ: `Auth`, `Account`, `Catalog`, `Inventory`, `Cart`, `Shipping`, `Order`, `Payment` (COD, MoMo, VietQR, đối soát, hoàn tiền), `Returns`, `Advisor` (AI), `TeaGuide`, `Invoice` (PDF), `Delivery` (Viettel Post mô phỏng), `Reporting`, `Audit`. Mỗi module gồm Controller mỏng, Form Request, API Resource, Service hoặc Action chứa nghiệp vụ, Policy. Các thao tác đổi tồn kho, trạng thái đơn và thanh toán chạy trong transaction có khóa bản ghi (`lockForUpdate`).
- **Frontend**: Vue 3 (Composition API), Vue Router, Pinia, Tailwind CSS 4, Vite. Build ra `public/` để Laravel phục vụ. Gọi API qua một lớp client dùng chung, xử lý lỗi 401, 403, 419 và 422 thống nhất.
- **Tài liệu API**: OpenAPI 3 sinh từ code (Scribe hoặc Scramble, người xây dựng tự chọn), có trang `/docs/api`. Dùng cho chương 3.
- **Tác vụ định kỳ**: hết hạn thanh toán và chuyển sang đối soát được kiểm tra theo hai đường. (1) Kiểm tra ngay khi có truy cập liên quan tới đơn đó. (2) Endpoint `/cron/payments/expire` có token bí mật, gọi mỗi 5 phút bởi dịch vụ cron bên ngoài miễn phí (ví dụ cron-job.org), vì cron của Vercel gói Hobby chỉ chạy một lần mỗi ngày. Tác vụ phải chạy lại nhiều lần mà kết quả không đổi.
- **Ảnh**: ảnh dữ liệu mẫu nằm sẵn trong repo. Ảnh do quản trị viên tải lên lưu vào Vercel Blob nếu có token, khi chạy trên máy thì lưu ổ đĩa cục bộ. Báo cáo ghi rõ cách lưu ảnh.
- **Email**: gửi đồng bộ qua SMTP (xác minh email, đặt lại mật khẩu, thông báo đơn hàng). Lỗi gửi email không được làm hỏng giao dịch đặt hàng.

## 6. Dữ liệu (định hướng, người xây dựng chốt chi tiết)

Các nhóm bảng: người dùng và địa chỉ; danh mục, sản phẩm, biến thể (SKU, khối lượng, bao bì, giá, trạng thái), ảnh, thuộc tính hương vị (khẩu vị, độ chát 1–5, mục đích); tồn kho theo biến thể (`on_hand`, `reserved`, khả dụng = hiệu của hai giá trị) và sổ biến động kho; giỏ hàng; khu vực giao hàng, tỉnh thuộc khu vực, phí, hỗ trợ COD, ngưỡng miễn phí; đơn hàng (lưu lại giá, địa chỉ, phí tại thời điểm đặt, hạn thanh toán ban đầu), dòng đơn, lịch sử trạng thái; giao dịch thanh toán (phương thức, mã tham chiếu, mã giao dịch của cổng, số tiền, trạng thái, dữ liệu thô đã ký) với ràng buộc duy nhất để chống xử lý trùng; đối soát; hoàn tiền; yêu cầu hủy; giao hàng thất bại, giao lại, hàng hoàn; yêu cầu trả hàng; lịch sử đổi phương thức thanh toán; hội thoại AI và tin nhắn (chế độ `gemini` hoặc `rules`, độ trễ, tiêu chí đã trích, biến thể đã gợi ý); kiến thức pha và bảo quản chè; hành vi xem và mua (phục vụ cá nhân hóa); nhật ký quản trị; các bảng của Laravel (sessions, cache, jobs, password resets).

Báo cáo chương 3 lấy ERD và bảng mô tả từ chính migration của repo.

## 7. Nghiệp vụ trọng tâm

Theo đúng tài liệu v2.0. Các điểm phải có test riêng:
- Đặt hàng: kiểm tra lại giá, tồn và phí ở backend; giữ hàng; với thanh toán trực tuyến, đặt hạn thanh toán 30 phút một lần duy nhất (đổi hoặc thử lại phương thức không gia hạn); xóa khỏi giỏ đúng các dòng đã đặt.
- Hết hạn: nếu đã xác định chắc chắn không có giao dịch thành công thì hủy đơn và trả hàng về kho; nếu chưa xác định được thì chuyển sang chờ đối soát và **không** trả hàng.
- MoMo: tạo giao dịch với chữ ký HMAC-SHA256, kiểm tra chữ ký IPN, xử lý idempotent, có truy vấn trạng thái khi chưa rõ kết quả. Mặc định dùng bộ khóa sandbox công khai của MoMo.
- VietQR: tạo mã theo Quick Link với mã tham chiếu duy nhất, không bao giờ tự xác nhận đã thanh toán; quản trị viên đối soát thủ công. Không cho đổi phương thức khi mã cũ vẫn còn nhận được tiền.
- Yêu cầu hủy đang chờ xử lý thì chặn thao tác xác nhận đơn. Chấp nhận hủy một đơn đã thanh toán thì tạo yêu cầu hoàn tiền.
- Giao thất bại thì có hai lựa chọn: giao lại, hoặc hoàn hàng về kho (chỉ cộng kho một lần).
- Trả hàng trong 3 ngày sau khi nhận với các lý do theo PHAN_TICH; quá 3 ngày chỉ được xử lý khi lỗi thuộc về cửa hàng.
- Phiếu PDF chỉ xuất cho đơn đã hoàn thành và đã thanh toán, kiểm tra quyền sở hữu mỗi lần xuất, ghi rõ "không phải hóa đơn GTGT".

## 8. AI Chatbot

Mô hình lai, AI không bao giờ tự quyết định sản phẩm:
1. Gemini trích tiêu chí từ câu tiếng Việt thành JSON theo schema cố định: ý định (tư vấn mua / hỏi cách pha, bảo quản / hỏi thông tin sản phẩm / khác), mục đích, ngân sách, khẩu vị, khối lượng, bao bì, loại chè.
2. Backend chuẩn hóa tiêu chí, lọc sản phẩm trên CSDL (đang bán, còn hàng khả dụng, trong ngân sách), rồi chấm điểm phù hợp. Có điểm cộng cá nhân hóa từ lịch sử của khách nếu đã đăng nhập.
3. Thiếu thông tin quan trọng (chẳng hạn chưa có ngân sách hay mục đích) thì hỏi lại.
4. Gemini chỉ viết lời tư vấn dựa trên danh sách sản phẩm do backend đưa vào. Backend kiểm tra đầu ra: SKU và số tiền xuất hiện phải thuộc danh sách, sai thì thay bằng lời giải thích dựng sẵn.
5. Câu hỏi về cách pha và bảo quản chỉ được trả lời từ bảng kiến thức chè (quản trị viên thêm, sửa, tắt được).
6. Thiếu khóa, lỗi, quá thời gian chờ hoặc vượt hạn mức thì chuyển sang bộ tư vấn theo luật và gắn cờ `rules`. Không gửi thông tin cá nhân lên Gemini. Tên mô hình đọc từ cấu hình.
7. Khách đã đăng nhập: lưu hội thoại, xem lại và tiếp tục được. Khách vãng lai: giữ ngữ cảnh trong phiên.
8. Thẻ sản phẩm gợi ý gồm ảnh, tên, giá, lý do đề xuất, nút xem chi tiết và nút thêm vào giỏ.
9. Lệnh `advisor:evaluate` chạy 40 tình huống trong sheet `ai_tests` và xuất bảng đạt/không đạt, chế độ chạy, độ trễ cho chương 4.

## 9. Giao diện

Người dùng giao cho người xây dựng tự thiết kế, với ba yêu cầu: kiểu landing page, header hiển thị đủ chức năng, nút chatbot nổi ở mọi trang.

Tham khảo: [tancuongxanh.vn](https://tancuongxanh.vn/) (header nhiều tầng có thanh tìm kiếm và từ khóa nhanh, mỗi danh mục một khối sản phẩm, thẻ sản phẩm có nút "Chi tiết" và "Đặt hàng", nút liên hệ nổi) và các trang trà, cà phê được tổng hợp ở [Webcitz](https://www.webcitz.com/blog/best-coffee-websites/) (ảnh lớn ở hero, bảng màu khớp bao bì, thanh mức độ hiển thị trên thẻ sản phẩm, đánh giá của khách ngay trên trang chủ).

Hướng thị giác: nền kem sáng, xanh lá chè đậm làm màu chính, điểm nhấn màu vàng đồng; tiêu đề dùng font serif có dấu tiếng Việt đẹp (ví dụ Playfair Display hoặc Lora), nội dung dùng sans (ví dụ Be Vietnam Pro); ảnh lớn, khoảng trắng rộng.

```
┌────────────────────────────────────────────────────────────────────────┐
│ Hotline · Miễn phí ship từ … · Tra cứu đơn          Đăng nhập | Đăng ký │
│ [Logo Chè Việt]  [ Tìm chè, ví dụ "móc câu 200g" … 🔍 ]   ♡  👤  🛒(2) │
│ Trang chủ  Sản phẩm▾  Quà biếu  Tư vấn AI  Cách pha chè  Về chúng tôi  Liên hệ │
├────────────────────────────────────────────────────────────────────────┤
│ HERO: ảnh đồi chè · "Chè Tân Cương chính gốc" · [Mua ngay] [Hỏi AI]   │
│ Danh mục (6 ô ảnh) · Sản phẩm nổi bật · Khối "AI chọn chè giúp bạn"   │
│ Quà biếu theo ngân sách · Hướng dẫn pha · Đánh giá · Cam kết · Footer  │
│                                                          ( 💬 Tư vấn ) │ ← nổi mọi trang
└────────────────────────────────────────────────────────────────────────┘
```

Trang khách: trang chủ, danh sách sản phẩm (lọc theo danh mục, giá, khối lượng, bao bì; sắp xếp theo giá, mới nhất, phổ biến, phù hợp với bạn), chi tiết (chọn biến thể thì giá và tồn đổi theo; có hướng dẫn pha), giỏ hàng, thanh toán, trang mã QR hoặc chuyển sang MoMo, kết quả thanh toán, tài khoản (hồ sơ, sổ địa chỉ, đổi mật khẩu, đơn hàng, chi tiết đơn có dòng thời gian trạng thái, hủy, trả hàng, đổi phương thức, xuất PDF), lịch sử hội thoại AI, tư vấn AI toàn trang, cách pha chè, liên hệ (form, Zalo, Messenger, điện thoại), chính sách. Trên điện thoại, header thu thành menu trượt; tìm kiếm và giỏ hàng luôn hiện.

Khung chatbot nổi: mở thành ngăn chat ở góc màn hình (toàn màn hình trên điện thoại), có gợi ý câu hỏi nhanh, nút micro, thẻ sản phẩm có nút thêm vào giỏ, liên kết "mở toàn trang".

Trang quản trị (bố cục riêng, có thanh bên): tổng quan (doanh thu, đơn theo trạng thái, sản phẩm bán chạy, tồn thấp, biểu đồ), danh mục, sản phẩm và biến thể, ảnh, tồn kho (nhập, xuất, điều chỉnh, lịch sử), khách hàng (khóa, mở), đơn hàng (xử lý theo trạng thái), yêu cầu hủy, đối soát, hoàn tiền, trả hàng, vận chuyển (khu vực, phí, ngưỡng miễn phí, COD), kiến thức chè, hội thoại AI (xem để đánh giá), nhật ký.

Mockup cho PI 2.3: chụp từ chính giao diện đã làm, kèm wireframe của các màn hình chính.

## 10. Kiểm thử và số liệu cho chương 4

- PHPUnit Feature và Unit cho mọi API và quy tắc nghiệp vụ, đánh mã TC theo FR. Test chạy trên SQLite và một lượt trên MySQL/TiDB cho các phần có khóa bản ghi.
- Vitest cho store và component quan trọng của Vue. Playwright cho các luồng đầu cuối chính (đăng ký → đặt COD; MoMo sandbox; VietQR → đối soát; chatbot) và chụp màn hình tự động.
- Lệnh đánh giá AI 40 tình huống; 20–30 giao dịch thanh toán thử nghiệm đủ các trạng thái; đo tải nhẹ trên bản Vercel (công cụ do người xây dựng chọn); kiểm tra bảo mật theo OWASP (SQLi, XSS, CSRF, IDOR, giới hạn tần suất).
- Seeder đọc Excel (đưa bản CSV/JSON xuất từ Excel vào repo): gộp 40 SKU thành sản phẩm và biến thể, đổi thương hiệu, nhập kho qua sổ biến động, tạo 80 khách thử nghiệm (email `.invalid`) và 100 đơn với đủ trạng thái bằng chính các service nghiệp vụ. Chạy lại không tạo trùng. Nạp vào cả MySQL trên máy và TiDB.

## 11. Báo cáo

- Dùng lại quy trình đang có ở `E:\DO_AN_TOT_NGHIEP\bao_cao`: nội dung từng chương viết bằng Markdown, sơ đồ dạng code xuất PNG, script Python dựng `.docx`, sau đó cập nhật mục lục và xuất PDF. Mã nguồn báo cáo đặt trong repo ở thư mục `bao-cao/`. Kết quả xuất ra thư mục mới `E:\DO_AN_TOT_NGHIEP\bao_cao_v2\`, không ghi đè bản cũ.
- Cấu trúc và định dạng giữ như thiết kế ngày 18/12 (mục 5.1, 5.2): 4 chương theo đề cương, trình bày theo `mau_bc.pdf`, khoảng 80–100 trang.
- Chương 1 và 2 viết lại từ bản cũ cho khớp công nghệ mới (Vue SPA, REST API, Sanctum, Vercel Container, FrankenPHP). Chương 3 và 4, kết luận, phụ lục viết mới theo code mới. Bảng truy vết FR → UC → endpoint → màn hình → TC đặt ở chương 3 hoặc phụ lục.
- Lời cảm ơn và lời cam đoan theo mẫu thông dụng; người dùng tự đọc lại và ký.

## 12. Thứ tự thực hiện (bám tiến độ đề cương)

| Đợt | Thời gian | Kết quả |
| --- | --- | --- |
| 1 | 19–23/12 (tuần 6) | Khung repo, Docker và Vercel, CSDL và migration, xác thực, catalog, tồn kho, seeder từ Excel, giao diện khung (header, trang chủ, nút chat), deploy bản đầu lên Vercel |
| 2 | 24–30/12 (tuần 7) | Giỏ hàng, đặt hàng, vận chuyển, COD, MoMo, VietQR, đối soát, hủy, giao thất bại, trả hàng, PDF, trang quản trị đơn |
| 3 | 31/12–06/01 (tuần 8) | AI chatbot đầy đủ, kiến thức chè, cá nhân hóa, giọng nói, thống kê quản trị, Viettel Post mô phỏng |
| 4 | 07–13/01 (tuần 9) | Kiểm thử đầy đủ, đánh giá AI, thử thanh toán, đo tải, chụp màn hình; viết chương 1–3 song song với các đợt trước |
| 5 | 14–21/01 (tuần 10) | Chương 4, kết luận, phụ lục, dựng `.docx` và `.pdf` cuối, rà chính tả, đối chiếu PI/CLO, tài liệu hướng dẫn và kịch bản demo |

Bản trên Vercel được deploy liên tục từ nhánh `main` ngay từ đợt 1, để lỗi triển khai lộ ra sớm.

## 13. Quyết định của người viết thiết kế sau vòng rà soát (người dùng có thể sửa)

- **Đọc tài liệu trên máy người dùng**: báo cáo cũ (`E:\DO_AN_TOT_NGHIEP\bao_cao\noi_dung\*.md`, `build\dung_bao_cao.py`) được đọc qua quyền truy cập thư mục đã cấp, sao vào repo `bao-cao/` rồi sửa tiếp.
- **Giao báo cáo**: dựng `.docx` và `.pdf` ngay trong môi trường làm việc (LibreOffice cập nhật mục lục và xuất PDF), lưu vào repo và thư mục chung của project, rồi ghi vào `E:\DO_AN_TOT_NGHIEP\bao_cao_v2\` (xin quyền ghi một lần cho riêng thư mục này). Người dùng có thể mở bằng Word và cập nhật mục lục lần cuối nếu muốn.
- **Repo và triển khai**: code đẩy thẳng lên `main` của `tea-vietcone`. Bản chạy được bằng Docker trên máy luôn có sẵn, để tiến độ không phụ thuộc vào thời điểm tài khoản Vercel/TiDB sẵn sàng.
- **Dữ liệu đơn thử nghiệm**: chạy lại 100 đơn của Excel qua chính các service nghiệp vụ, đặt đồng hồ giả lập theo ngày đặt đơn trong Excel để hạn thanh toán và lịch sử trạng thái đúng thời gian. Giá và tổng tiền được tính lại theo biến thể sau khi gộp nên có thể lệch với Excel. Báo cáo dùng số liệu sinh ra, không dùng số liệu trong Excel.
- **Quà biếu**: không thêm danh mục giả. "Quà biếu" là bộ lọc theo mục đích `quà biếu`/`biếu tặng` và bao bì hộp, cộng thêm khoảng ngân sách. Ô danh mục trên trang chủ hiển thị đúng các danh mục có trong dữ liệu.
- **Chấm 40 tình huống AI**: giữ mã SKU gốc (TC001…TC040) làm SKU của biến thể. Một tình huống đạt khi mọi sản phẩm được gợi ý đều còn hàng, trong ngân sách, đúng loại chè hoặc danh mục được yêu cầu và không có sản phẩm bịa. Báo cáo có thêm một cột phụ ghi việc có trùng SKU mong đợi hay không.

## 14. Để người xây dựng tự quyết

Thư viện tạo PDF, công cụ sinh tài liệu OpenAPI, công cụ vẽ sơ đồ, công cụ đo tải, schema chi tiết từng bảng, thuật toán điểm phù hợp và trọng số, cách tạo ảnh minh họa, nội dung các trang chính sách, chi tiết bảng màu và font trong khuôn khổ mục 9.
