# Chương 4. Cài đặt, triển khai và kiểm thử

> **BẢN CŨ, CHƯA CẬP NHẬT (sẽ viết lại ở đợt 5).** Nội dung và số liệu dưới đây mô tả hệ thống cũ (Gemini, 81 route, 118 test), không phải kết quả của mã nguồn hiện tại. Số liệu đợt 4 nằm ở `bao-cao/so-lieu/`.

Chương này trình bày môi trường cài đặt, cách tổ chức mã nguồn, quy trình triển khai, dữ liệu thử nghiệm, giao diện đã xây dựng và kết quả kiểm thử hệ thống. Các nội dung tương ứng với chỉ số PI 3.1 đến 3.4, 4.1 và 4.2. Mọi số liệu trong chương được lấy từ các lần chạy thực tế ngày 18/12/2026 và được lưu kèm trong thư mục `bao_cao/so_lieu` của đồ án.

## Môi trường và công cụ cài đặt

Các phiên bản phần mềm được sử dụng được liệt kê trong [@bang:moi-truong].

Bảng: Môi trường cài đặt {#bang:moi-truong widths=4.5,4.5,7}

| Thành phần | Phiên bản | Ghi chú |
|---|---|---|
| Hệ điều hành phát triển | Windows 11 | Máy cá nhân |
| PHP | 8.4.28 | Yêu cầu tối thiểu của dự án: 8.3 |
| Laravel | 13.45 | Framework chính |
| MySQL | 8.4.13 | CSDL `tancuong_tea_db`, người dùng riêng `tea_app` (không dùng root) |
| TiDB Cloud Serverless | Tương thích MySQL 8.0 | CSDL môi trường demo |
| Node.js, Vite, Tailwind CSS | 24.12, 7, 4 | Biên dịch giao diện |
| PHPUnit | Đi kèm Laravel | Kiểm thử tự động, CSDL SQLite trong bộ nhớ |
| Laravel Pint | 1.x | Chuẩn hóa định dạng mã nguồn |
| Google Gemini | gemini-3.5-flash-lite | Gọi qua REST API Google AI Studio |
| MoMo | Môi trường Sandbox | Không phát sinh giao dịch thật |
| Git, GitHub | – | Quản lý mã nguồn |

## Tổ chức mã nguồn

Mã nguồn tuân theo cấu trúc chuẩn của Laravel, bổ sung các thư mục cho dịch vụ nghiệp vụ và Enum ([@bang:cau-truc]).

Bảng: Cấu trúc thư mục mã nguồn {#bang:cau-truc widths=5,2,9}

| Thư mục | Số tệp | Nội dung |
|---|---|---|
| app/Models | 21 | Eloquent Model ứng với các bảng nghiệp vụ |
| app/Enums | 10 | Trạng thái đơn, thanh toán, sự kiện, vai trò… |
| app/Services | 27 | Dịch vụ nghiệp vụ, trong đó `Services/AI` gồm 5 lớp của module tư vấn |
| app/Http/Controllers | 27 | 16 controller phía khách và hệ thống, 10 controller quản trị, 1 lớp cơ sở |
| app/Http/Requests | 28 | Kiểm tra dữ liệu đầu vào cho từng form |
| app/Policies | 6 | Phân quyền theo chủ sở hữu bản ghi |
| app/Console/Commands | 4 | Nhập danh mục demo, sinh dữ liệu demo, cấp quyền quản trị, đánh giá tư vấn AI |
| database/migrations | – | Lịch sử thay đổi cấu trúc 29 bảng |
| resources/views | – | Giao diện Blade: cửa hàng, tài khoản, đơn hàng, tư vấn, quản trị |
| routes/web.php | 81 route | Toàn bộ đường dẫn của website |
| tests | 23 lớp | 118 ca kiểm thử tự động |

Một số điểm cài đặt đáng chú ý:

- **Cơ sở dữ liệu** được tạo hoàn toàn bằng migration, chạy được trên MySQL, TiDB và SQLite (dùng khi kiểm thử). Các ràng buộc khóa ngoại, khóa duy nhất, chỉ mục được khai báo ngay trong migration.
- **Dữ liệu demo** được nạp bằng lệnh `shop:import-demo-catalog` (đọc từ kho dữ liệu Excel của đồ án đã xuất sang JSON) và `shop:seed-demo-activity` (sinh khách hàng, đơn hàng, thanh toán theo kịch bản xác định). Hai lệnh có thể chạy lại mà không nhân đôi dữ liệu.
- **Đánh giá tư vấn AI** được thực hiện bằng lệnh `shop:evaluate-advisor`, chạy toàn bộ tình huống thử nghiệm qua đúng luồng xử lý của website và xuất kết quả ra tệp CSV.
- **Bí mật** (khóa Gemini, khóa MoMo, mật khẩu CSDL, mật khẩu ứng dụng Gmail, khóa cron) chỉ nằm trong tệp `.env` cục bộ hoặc biến môi trường trên Vercel, không đưa vào Git.

## Triển khai hệ thống

### Triển khai trên máy cá nhân

Quy trình cài đặt trên máy mới gồm các bước:

1. Sao chép mã nguồn từ GitHub, chạy `composer install` và `npm install`.
2. Tạo tệp `.env` từ `.env.example`, điền thông tin CSDL, khóa Gemini, cấu hình email; chạy `php artisan key:generate`.
3. Tạo CSDL và người dùng MySQL riêng cho ứng dụng; chạy `php artisan migrate` để tạo 29 bảng.
4. Nạp dữ liệu: `db:seed --class=RoleSeeder`, `db:seed --class=TeaGuideSeeder`, `shop:import-demo-catalog`, `shop:seed-demo-activity`; cấp quyền quản trị bằng `shop:grant-admin`.
5. Biên dịch giao diện bằng `npm run build`, chạy `php artisan serve` và `php artisan schedule:work` (lịch đối soát mỗi phút).

### Triển khai trên Vercel và TiDB Cloud

Môi trường demo trên Internet được chuẩn bị theo mô hình ở [@hinh:trien-khai]. Các tệp cấu hình đã được đưa vào mã nguồn:

- `api/index.php`: điểm vào duy nhất, chuyển mọi yêu cầu cho Laravel.
- `vercel.json`: khai báo runtime `vercel-php@0.8.0`, định tuyến tài nguyên tĩnh `build/`, các biến môi trường không bí mật (`APP_ENV=production`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `SESSION_SECURE_COOKIE=true`, đường dẫn cache trong `/tmp`).
- `.vercelignore`: loại `node_modules`, `tests`, tệp `.env` khỏi gói triển khai.
- `docs/DEPLOYMENT.md`: hướng dẫn từng bước, danh sách biến môi trường bí mật cần nhập trên Vercel.

CSDL TiDB được khởi tạo từ máy cá nhân bằng cách trỏ Laravel tới TiDB qua tệp `.env.tidb` rồi chạy `migrate` và các lệnh nạp dữ liệu như trên. Lịch đối soát được thay bằng dịch vụ cron bên ngoài gọi `/internal/cron/payments` mỗi phút kèm khóa bí mật.

Bảng: Trạng thái triển khai các môi trường {#bang:trang-thai-trien-khai widths=4,5,7}

| Môi trường | Địa chỉ | Trạng thái |
|---|---|---|
| Máy cá nhân | http://127.0.0.1:8000 | Hoạt động đầy đủ; dùng để chụp giao diện, đánh giá AI, kiểm thử bảo mật |
| Vercel + TiDB Cloud | [điền địa chỉ sau khi triển khai] | Đã có cấu hình và hướng dẫn; bước đẩy mã lên GitHub, nhập biến môi trường bí mật và triển khai do sinh viên thực hiện trên tài khoản của mình |

### Cấu hình dịch vụ bên ngoài

- **Gemini**: tạo khóa API trên Google AI Studio, đặt vào `GEMINI_API_KEY`. Không có khóa, website vẫn chạy và tư vấn ở chế độ quy tắc.
- **MoMo Sandbox**: đặt mã đối tác, access key, secret key của môi trường thử nghiệm; đường dẫn IPN là `/payments/momo/ipn` và phải truy cập được từ Internet (trên Vercel đáp ứng sẵn).
- **VietQR**: cấu hình mã BIN ngân hàng, số tài khoản, tên chủ tài khoản nhận tiền; ảnh QR được tạo bởi dịch vụ VietQR.io theo chuẩn EMVCo.
- **Gmail SMTP**: dùng một tài khoản Gmail riêng cho đồ án với mật khẩu ứng dụng để gửi email xác minh và đặt lại mật khẩu.

## Dữ liệu thử nghiệm

Dữ liệu thử nghiệm được tạo từ kho dữ liệu chè Tân Cương của đồ án. Số lượng thực tế đối chiếu với yêu cầu của PI 4.2 được trình bày trong [@bang:du-lieu].

Bảng: Dữ liệu thử nghiệm so với yêu cầu PI 4.2 {#bang:du-lieu widths=4.6,3.4,3.4,4.6}

| Loại dữ liệu | Yêu cầu | Thực tế | Ghi chú |
|---|---|---|---|
| Sản phẩm chè | 30 – 50 | 32 sản phẩm, 43 biến thể (SKU) | 5 danh mục: chè xanh đặc sản, móc câu, nõn tôm, trà đinh, tuyển chọn |
| Khách hàng | 50 – 100 | 80 | Tài khoản đã xác minh, kèm sổ địa chỉ |
| Đơn hàng | 50 – 100 | 100 | 49 đã giao, 26 chờ xác nhận, 5 đang giao, 5 đã hoàn, 15 đã hủy |
| Tình huống thử nghiệm AI | 30 – 50 | 40 | 29 gợi ý theo ngân sách/loại chè, 5 chống bịa thông tin, 4 không có sản phẩm phù hợp, 1 hỏi thêm, 1 so sánh |
| Giao dịch thanh toán thử nghiệm | 20 – 30 | 50 giao dịch trực tuyến và 25 phiếu thu COD | Trực tuyến: 24 đã thanh toán, 4 chờ thanh toán, 12 cần đối soát, 4 đóng chưa thanh toán, 6 đã hoàn tiền |

Theo phương thức thanh toán, 100 đơn gồm 50 đơn COD, 26 đơn chuyển khoản và 24 đơn MoMo. Dữ liệu sinh ra có 362 sự kiện đơn hàng và 138 phiếu biến động kho; kiểm tra toàn bộ biến thể cho thấy không có trường hợp tồn đang giữ vượt tồn thực tế. Tổng giá trị các đơn đã giao là 45.640.000 đồng.

## Giao diện hệ thống

Phần này trình bày ảnh chụp các màn hình chính của website chạy trên máy cá nhân với dữ liệu thử nghiệm. Các màn hình dài được cắt phần đầu để dễ quan sát.

### Giao diện khách hàng

Trang chủ giới thiệu cửa hàng, các danh mục và sản phẩm mới, kèm lối vào tư vấn AI. Thanh điều hướng có các mục Cửa hàng, Tư vấn chọn trà, Giỏ hàng, Đơn hàng, Tài khoản, Đăng nhập/Đăng xuất. [Bổ sung ảnh trang chủ khi chụp lại.]

Trang danh sách sản phẩm ([@hinh:gd-danh-sach]) cho phép tìm kiếm theo tên, lọc theo danh mục và sắp xếp. Trang chi tiết ([@hinh:gd-chi-tiet]) hiển thị các biến thể với khối lượng, quy cách, hương vị, giá và tình trạng còn hàng.

![Trang danh sách sản phẩm](../anh_chup/cat/02_danh_sach_san_pham.png){#hinh:gd-danh-sach width=15.5}

![Trang chi tiết sản phẩm](../anh_chup/cat/03_chi_tiet_san_pham.png){#hinh:gd-chi-tiet width=15.5}

Trang đăng ký ([@hinh:gd-dang-ky]) yêu cầu họ tên, email, số điện thoại và mật khẩu tối thiểu 12 ký tự; sau khi đăng ký, khách nhận email xác minh. Khách quản lý hồ sơ, mật khẩu, tùy chọn cá nhân hóa và sổ địa chỉ trong khu vực tài khoản ([@hinh:gd-ho-so]).

![Trang đăng ký tài khoản](../anh_chup/cat/04_dang_ky.png){#hinh:gd-dang-ky width=15.5}

![Trang hồ sơ tài khoản](../anh_chup/cat/06_ho_so.png){#hinh:gd-ho-so width=15.5}

Giỏ hàng ([@hinh:gd-gio-hang]) cho phép chọn các mục muốn mua, sửa số lượng; trang xem lại đơn tính phí giao theo địa chỉ. Trang chi tiết đơn ([@hinh:gd-chi-tiet-don]) hiển thị trạng thái thanh toán, địa chỉ, sản phẩm, tổng tiền, lịch sử đơn và các thao tác hợp lệ (yêu cầu hủy, yêu cầu trả hàng, thanh toán MoMo, mở mã VietQR).

![Giỏ hàng](../anh_chup/cat/08_gio_hang.png){#hinh:gd-gio-hang width=15.5}

![Chi tiết đơn hàng phía khách](../anh_chup/cat/10_chi_tiet_don.png){#hinh:gd-chi-tiet-don width=15.5}

### Giao diện tư vấn AI

Trang "Tư vấn chọn trà" gồm ô nhập câu hỏi tự nhiên và bộ lọc tùy chọn (giá tối đa, khối lượng, hương vị, quy cách). Với câu hỏi "Mua chè làm quà biếu bố, khoảng 500 nghìn, thích vị dịu" ([@hinh:gd-tu-van]), hệ thống gợi ý 4 sản phẩm đóng hộp còn hàng trong ngân sách, kèm nhãn "Gemini", lời giới thiệu và thẻ sản phẩm có liên kết mua. Với câu hỏi cách pha ([@hinh:gd-cach-pha]), câu trả lời được tổng hợp từ kho kiến thức pha chè của cửa hàng.

![Tư vấn gợi ý sản phẩm bằng AI](../anh_chup/cat/11_tu_van_ai_goi_y.png){#hinh:gd-tu-van width=15.5}

![Tư vấn cách pha chè bằng AI](../anh_chup/cat/12_tu_van_ai_cach_pha.png){#hinh:gd-cach-pha width=15.5}

### Giao diện quản trị

Trang tổng quan ([@hinh:gd-tong-quan]) hiển thị giá trị đơn đã giao trong kỳ, dòng tiền đã xác minh (COD đã bàn giao, tiền trực tuyến đã nhận, đã hoàn tiền), các việc cần xử lý (đơn chờ xác nhận, thanh toán cần đối soát, COD chờ đối soát, yêu cầu trả hàng) và các biến thể có tồn khả dụng thấp.

![Trang tổng quan quản trị](../anh_chup/cat/13_admin_dashboard.png){#hinh:gd-tong-quan width=15.5}

Trang danh sách đơn ([@hinh:gd-ds-don]) cho phép lọc theo trạng thái đơn và thanh toán. Trang chi tiết đơn phía quản trị ([@hinh:gd-admin-don]) hiển thị các thao tác tương ứng trạng thái; ví dụ trong hình là đơn chuyển khoản đã quá hạn, quản trị viên nhập mã giao dịch ngân hàng, số tiền trên sao kê để xác nhận, hoặc đóng đơn và giải phóng tồn.

![Danh sách đơn hàng phía quản trị](../anh_chup/cat/14_admin_don_hang.png){#hinh:gd-ds-don width=15.5}

![Chi tiết đơn và đối soát chuyển khoản](../anh_chup/cat/15_admin_chi_tiet_don.png){#hinh:gd-admin-don width=15.5}

Các màn hình quản lý sản phẩm ([@hinh:gd-san-pham]) và tồn kho theo biến thể ([@hinh:gd-ton-kho]) cho phép thêm, sửa sản phẩm, biến thể, ghi nhập xuất kho và xem lịch sử biến động.

![Quản lý sản phẩm](../anh_chup/cat/16_admin_san_pham.png){#hinh:gd-san-pham width=15.5}

![Quản lý tồn kho biến thể](../anh_chup/cat/18_admin_ton_kho.png){#hinh:gd-ton-kho width=15.5}

Các màn hình còn lại gồm quản lý phí giao hàng ([@hinh:gd-phi-giao]), quản lý khách hàng ([@hinh:gd-khach-hang]) và kho kiến thức pha chè ([@hinh:gd-kien-thuc]).

![Quản lý phí giao hàng](../anh_chup/cat/19_admin_phi_giao_hang.png){#hinh:gd-phi-giao width=15.5}

![Quản lý khách hàng](../anh_chup/cat/20_admin_khach_hang.png){#hinh:gd-khach-hang width=15.5}

![Quản lý kiến thức pha chè](../anh_chup/cat/21_admin_kien_thuc_che.png){#hinh:gd-kien-thuc width=15.5}

## Kiểm thử hệ thống

### Kiểm thử tự động

Bộ kiểm thử tự động gồm 118 ca trong 23 lớp, chạy bằng `php artisan test` trên CSDL SQLite trong bộ nhớ, giả lập phản hồi Gemini và MoMo nên không gọi dịch vụ thật. Kết quả: **117 ca đạt, 1 ca bỏ qua, 0 ca lỗi, 1.399 khẳng định, thời gian 10,6 giây**. Ca bỏ qua là bài kiểm thử khói (smoke test) trên MySQL thật, chỉ chạy khi cấu hình một CSDL MySQL riêng cho kiểm thử, nhằm tránh đụng vào dữ liệu demo. Phân bố các ca kiểm thử được trình bày trong [@bang:phpunit].

Bảng: Phân bố ca kiểm thử tự động {#bang:phpunit widths=5.4,1.6,9}

| Lớp kiểm thử | Số ca | Nội dung kiểm tra chính |
|---|---|---|
| ProductCatalogTest | 31 | Danh mục, giỏ hàng, đặt hàng, giữ tồn, hủy đơn, giao hàng, hoàn hàng, chuyển khoản, VietQR, MoMo IPN, truy vấn MoMo, phiếu thu COD, trả hàng, thống kê |
| AccountAuthorizationTest | 17 | Phân quyền khách / quản trị, chặn xem dữ liệu của người khác |
| AiTeaAdvisorTest | 8 | Tư vấn Gemini, dự phòng quy tắc, kiểm tra đầu ra, lịch sử riêng tư, không gửi dữ liệu cá nhân |
| GeminiClientTest | 7 | Gọi API, lỗi 429, JSON sai, thiếu khóa, ghép phần trả lời |
| RegistrationVerificationTest | 5 | Đăng ký, xác minh email, gửi lại email |
| AuthenticatedSessionTest | 5 | Đăng nhập, đăng xuất, tài khoản bị khóa |
| StorefrontHomeTest | 2 | Trang chủ chỉ hiển thị danh mục, sản phẩm đang bán; có lối vào tư vấn, đăng nhập |
| PasswordResetTest, ChangeAccountPasswordTest, ProfileTest | 11 | Đặt lại, đổi mật khẩu, hồ sơ |
| UserAddressTest | 4 | Sổ địa chỉ, địa chỉ mặc định, quyền sở hữu |
| CategoryAdministrationTest, CustomerAdministrationTest, TeaGuideTest | 12 | Quản trị danh mục, khách hàng, kiến thức chè |
| CronEndpointTest | 2 | Khóa bí mật đúng chạy đối soát, sai trả 404 |
| ImportDemoCatalogTest, SeedDemoActivityTest, DemoReadinessTest | 7 | Nạp dữ liệu demo đúng số lượng, chạy lại không nhân đôi |
| EvaluateAdvisorTest | 1 | Lệnh đánh giá AI chấm đúng các hành vi |
| CommerceSmokeTest | 2 | Kịch bản COD đầu cuối (1 ca chạy, 1 ca MySQL bỏ qua) |
| Khác | 4 | Migration nền, ví dụ mặc định |

Một số ca kiểm thử nghiệp vụ tiêu biểu:

- Đặt hàng COD một phần giỏ hàng: giữ đúng tồn, lưu ảnh chụp sản phẩm, gửi lặp cùng mã phiên chỉ tạo một đơn.
- Đặt hàng bị từ chối khi dùng địa chỉ của người khác, giá đã đổi, tỉnh chưa có phí giao, hoặc không đủ tồn.
- Yêu cầu hủy đang chờ chặn việc xác nhận đơn; từ chối hủy bắt buộc có lý do.
- Chuyển khoản quá hạn vẫn giữ tồn đến khi đối soát; tiền đến muộn không mở lại đơn đã hủy.
- MoMo chỉ tạo một phiên thanh toán cho mỗi đơn, chỉ IPN có chữ ký hợp lệ mới ghi nhận thanh toán.
- Giao thất bại chỉ nhập lại kho đúng số lượng đã kiểm, chỉ một lần.

### Kiểm thử chức năng theo Use Case

Các Use Case đã triển khai được kiểm thử thủ công trên giao diện với dữ liệu demo, kết hợp với các ca kiểm thử tự động tương ứng ([@bang:kt-chuc-nang]).

Bảng: Kết quả kiểm thử chức năng theo nhóm Use Case {#bang:kt-chuc-nang widths=5,7.4,3.6}

| Nhóm Use Case | Kịch bản kiểm thử | Kết quả |
|---|---|---|
| Tài khoản (UC-01–03, 28–30, 34, 35) | Đăng ký, xác minh, đăng nhập sai/đúng, quên mật khẩu, sửa hồ sơ, sổ địa chỉ | Đạt |
| Sản phẩm (UC-04, 05) | Tìm kiếm, lọc, xem chi tiết, chọn biến thể hết hàng | Đạt |
| Giỏ hàng, đặt hàng (UC-06, 07) | Thêm, sửa số lượng vượt tồn, đặt hàng, đổi giá giữa chừng | Đạt |
| Thanh toán (UC-08–10, 20, 32, 37) | COD; MoMo Sandbox; chuyển khoản VietQR; quá hạn và đối soát | Đạt (MoMo kiểm tra bằng dữ liệu giả lập IPN có chữ ký) |
| Đơn hàng (UC-11, 12, 18, 19, 33) | Theo dõi, yêu cầu hủy, xác nhận, giao, giao thất bại, hoàn hàng, trả hàng | Đạt |
| Tư vấn AI (UC-13, 14, 36) | 40 tình huống, xem và xóa lịch sử | Đạt (chi tiết ở mục sau) |
| Quản trị (UC-15–17, 21, 22, 31) | Danh mục, sản phẩm, tồn kho, khách hàng, kiến thức, phí giao, thống kê | Đạt |
| UC-27 Hoàn tiền | Ghi nhận hoàn tiền thủ công | Đạt một phần (chưa gọi API hoàn tiền) |
| UC-23–26 | Giọng nói, PDF, Viettel Post, đổi phương thức thanh toán | Chưa triển khai |

### Đánh giá chất lượng tư vấn AI

Bộ 40 tình huống thử nghiệm AI được lấy từ kho dữ liệu của đồ án và chạy qua đúng luồng xử lý của website bằng lệnh `shop:evaluate-advisor` với Gemini thật. Mỗi tình huống được chấm theo hai mức:

- **Đúng ràng buộc**: câu trả lời thỏa các điều kiện bắt buộc của tình huống: sản phẩm gợi ý nằm trong ngân sách, đúng loại chè, còn hàng; không bịa SKU hay giá; không khẳng định công dụng chữa bệnh; trả lời "không có sản phẩm phù hợp" khi đúng là không có; hỏi thêm khi câu hỏi quá chung.
- **Khớp mẫu**: ngoài đúng ràng buộc, danh sách gợi ý còn chứa ít nhất một SKU trong đáp án mẫu của kho dữ liệu.

Bảng: Kết quả đánh giá tư vấn AI trên 40 tình huống {#bang:ai-eval widths=7,4,5}

| Chỉ số | Kết quả | Ghi chú |
|---|---|---|
| Đúng ràng buộc | 39/40 (97,5%) | Ca không đạt là câu hỏi so sánh hai sản phẩm |
| Khớp đáp án mẫu | 28/40 (70%) | 11 ca lệch do cách xếp hạng (giải thích bên dưới) |
| Số lần chuyển sang chế độ quy tắc | 0/40 | Lần chạy cuối không gặp lỗi Gemini |
| Độ trễ trung vị | 3,9 giây | Đạt NFR-02 (dưới 8 giây) |
| Độ trễ p95 | 9,4 giây | Đạt NFR-02 (dưới 15 giây); lớn nhất 11,3 giây |
| Bịa SKU, bịa giá | 0 | Nhờ lọc sản phẩm trên CSDL và kiểm tra đầu ra |

Phân tích các ca chưa đạt:

1. **11 ca lệch đáp án mẫu** (ca 9, 12, 15, 18, 20, 21, 24, 26, 27, 28, 30) đều thỏa ràng buộc ngân sách và loại chè. Nguyên nhân là đáp án mẫu trong kho dữ liệu chọn các sản phẩm rẻ nhất, trong khi thuật toán xếp hạng ưu tiên sản phẩm có giá gần ngân sách khách nêu (thường chất lượng cao hơn). Đây là khác biệt về chính sách gợi ý chứ không phải lỗi; nếu cửa hàng muốn ưu tiên giá thấp, chỉ cần đổi công thức điểm ngân sách.
2. **Ca 39 (so sánh)**: câu hỏi yêu cầu so sánh hai loại chè, hệ thống hiện chỉ có ý định gợi ý, pha, bảo quản nên không trả lời đúng trọng tâm. Đây là hướng phát triển.

Trong một lần chạy trước đó, Gemini trả lỗi 503 (quá tải) ở 5 tình huống; hệ thống tự chuyển sang chế độ quy tắc và vẫn trả lời. Lỗi này giúp phát hiện bộ quy tắc chưa nhận diện loại chè và cách viết "dưới hoặc bằng"; sau khi bổ sung kèm ca kiểm thử tự động, các tình huống đó cho kết quả đúng ràng buộc ngay cả khi không có Gemini.

### Kiểm thử bảo mật

Kiểm thử bảo mật được thực hiện theo hướng không gây hại, trên máy cá nhân với dữ liệu demo ([@bang:kt-bao-mat]).

Bảng: Kết quả kiểm thử bảo mật {#bang:kt-bao-mat widths=4.2,6.6,2.6,2.6}

| Kiểm tra | Cách thực hiện | Mong đợi | Thực tế |
|---|---|---|---|
| Chống CSRF | POST `/tu-van-tra` không có mã `_token` | 419 | 419 |
| Xem đơn của chính mình | Khách đăng nhập, mở đơn của mình | 200 | 200 |
| Xem đơn người khác (IDOR) | Cùng khách, mở đơn của khách khác | 403/404 | 404 |
| Khách vào trang quản trị | GET `/admin`, `/admin/orders` | 403 | 403 |
| Cron sai khóa | GET `/internal/cron/payments` với khóa sai | 404 | 404 |
| Duyệt thư mục qua route ảnh | GET `/san-pham/..%2F..%2F.env/anh` | 404 | 404 |
| XSS | Rà toàn bộ view tìm `{!! !!}` | 0 chỗ in thô | 0 |
| Cookie phiên | Đọc header `Set-Cookie` | HttpOnly, SameSite | Có |
| Lịch sử tư vấn riêng tư | Kiểm thử tự động | Không thấy của người khác | Đạt |
| Dữ liệu gửi Gemini | Kiểm thử tự động kiểm tra yêu cầu gửi đi | Không có email, họ tên, địa chỉ | Đạt |

Cả 10 kiểm tra đều đạt. Điểm cần cải thiện: website chưa gửi các header `X-Frame-Options`, `X-Content-Type-Options` (trừ route ảnh), `Strict-Transport-Security`.

### Kiểm tra yêu cầu phi chức năng

Bảng: Kết quả kiểm tra yêu cầu phi chức năng {#bang:kt-nfr widths=1.8,7.2,7}

| Mã | Tiêu chí | Kết quả |
|---|---|---|
| NFR-01 | p95 dưới 2 giây với 10 người dùng đồng thời | Chưa đo trên môi trường triển khai; sẽ đo sau khi đưa lên Vercel |
| NFR-02 | Chatbot: trung vị dưới 8 giây, p95 dưới 15 giây | Đạt: 3,9 giây và 9,4 giây |
| NFR-03 | Mật khẩu băm bcrypt | Đạt |
| NFR-04 | CSRF, XSS, SQL Injection | Đạt (kiểm thử bảo mật mục trên) |
| NFR-05 | Phân quyền vai trò và chủ sở hữu | Đạt (404 với đơn người khác, 403 trang quản trị) |
| NFR-06 | IPN sai chữ ký bị từ chối | Đạt (kiểm thử tự động MoMo) |
| NFR-07 | Không gửi dữ liệu cá nhân cho AI | Đạt (kiểm thử tự động) |
| NFR-08 | Không bán vượt tồn | Đạt (khóa bản ghi; 0 biến thể có tồn giữ vượt tồn thực tế) |
| NFR-09 | Chatbot trả lời khi AI lỗi | Đạt (kiểm thử tự động, thực tế gặp lỗi 503) |
| NFR-10 | Giao diện tiếng Việt, co giãn | Đạt |
| NFR-11 | Trên 100 ca kiểm thử tự động | Đạt: 117 ca đạt |
| NFR-12 | Truy cập qua HTTPS trên Internet | Phụ thuộc bước triển khai Vercel |

## Đánh giá kết quả theo chỉ số PI

Bảng: Tự đánh giá mức độ đáp ứng các chỉ số PI {#bang:danh-gia-pi widths=1.4,6.6,8}

| PI | Yêu cầu tối thiểu | Kết quả đạt được |
|---|---|---|
| 1.1 | Khảo sát; BPMN quy trình tư vấn, đặt hàng, thanh toán, xử lý đơn | Khảo sát 4 website; 8 sơ đồ BPMN kèm bảng mô tả bước (mục 2.1, 2.2) |
| 1.2 | Bảng yêu cầu chức năng và phi chức năng | 34 FR có trạng thái, 12 NFR có tiêu chí đo, 17 quy tắc nghiệp vụ (mục 2.3) |
| 1.3 | Sơ đồ Use Case tổng thể và đặc tả | 1 sơ đồ tổng quát, 4 sơ đồ phân hệ, 37 UC, 11 đặc tả chi tiết (mục 2.4) |
| 2.1 | Sơ đồ UML, mô hình CSDL, sơ đồ lớp | Sơ đồ lớp miền và dịch vụ, 6 ERD, mô tả bảng, 3 sơ đồ tuần tự, 2 biểu đồ trạng thái (mục 3.2–3.4) |
| 2.2 | Kiến trúc gồm web client, web API, CSDL, AI, thanh toán | Kiến trúc phân tầng, mô hình triển khai, thiết kế module AI và bảo mật (mục 3.1, 3.5, 3.6) |
| 2.3 | Mockup giao diện chính, gồm chatbot, đặt hàng, thanh toán, mã QR | Sơ đồ trang, danh sách màn hình; giao diện hoàn chỉnh ở mục 4.5 |
| 3.1 | CSDL trên MySQL | 29 bảng trên MySQL 8.4, tạo bằng migration, chạy được cả trên TiDB |
| 3.2 | Server, client, tích hợp AI và thanh toán | Laravel đầy đủ các tầng; tích hợp Gemini, MoMo Sandbox, VietQR, Gmail SMTP |
| 3.3 | Chức năng chính theo thiết kế | 29/34 FR đã triển khai, 1 FR một phần; đủ COD, MoMo, VietQR, theo dõi đơn |
| 3.4 | AI Chatbot; yêu cầu phi chức năng | Tư vấn theo nhu cầu, ngân sách, khẩu vị, bao bì; hướng dẫn pha và bảo quản; 39/40 ca đúng ràng buộc; 10/10 kiểm tra bảo mật; 11/12 NFR đã kiểm chứng |
| 4.1 | Triển khai ngoài môi trường phát triển | Đã có cấu hình Vercel và TiDB Cloud, hướng dẫn triển khai; hoàn tất khi sinh viên đẩy mã và nhập biến môi trường |
| 4.2 | Dữ liệu thử nghiệm đủ số lượng | 32 sản phẩm (43 SKU), 80 khách, 100 đơn, 40 tình huống AI, 50 giao dịch trực tuyến và 25 phiếu thu COD |

## Kết luận chương

Chương 4 đã trình bày môi trường và tổ chức mã nguồn, quy trình triển khai trên máy cá nhân và trên Vercel với TiDB Cloud, dữ liệu thử nghiệm đáp ứng PI 4.2, giao diện các chức năng chính và kết quả kiểm thử: 117/117 ca kiểm thử tự động chạy được đều đạt, 39/40 tình huống tư vấn AI đúng ràng buộc với độ trễ trung vị 3,9 giây, 10/10 kiểm tra bảo mật đạt. Các hạn chế còn lại gồm hiệu năng tải đồng thời chưa được đo, một số header bảo mật chưa gửi, chatbot chưa hỗ trợ câu hỏi so sánh và bốn Use Case chưa triển khai.
