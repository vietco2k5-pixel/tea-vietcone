# Triển khai lên Vercel + TiDB Cloud

Ứng dụng chạy trên **Vercel Container Runtime** (đang Beta, có trên mọi gói) bằng image `Dockerfile.vercel` (FrankenPHP, PHP 8.4). CSDL là **TiDB Cloud** (tương thích MySQL, bắt buộc SSL).

## 1. Chuẩn bị TiDB

1. Mở cluster TiDB đã có → **Connect** → chọn *General*, ghi lại `host`, `port` (4000), `user`, `password`.
2. Tạo database: trong SQL Editor chạy `CREATE DATABASE IF NOT EXISTS tea_vietcone;`.

## 2. Tạo dự án Vercel

1. Vào https://vercel.com/new → **Import** repo `vietco2k5-pixel/tea-vietcone`.
2. Vercel tự nhận `vercel.json` (dịch vụ `app` chạy container từ `Dockerfile.vercel`). Nếu Vercel nhận nhầm framework, vào *Settings → Build and Deployment → Framework Preset* chọn **Container**.
3. Trước khi bấm Deploy, thêm biến môi trường (*Settings → Environment Variables*, môi trường *Production*):

| Biến | Giá trị |
| --- | --- |
| `APP_KEY` | chạy `php artisan key:generate --show` trên máy, dán kết quả |
| `APP_URL` | `https://<tên-dự-án>.vercel.app` (sửa lại sau lần deploy đầu nếu tên khác) |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` | lấy ở bước 1 |
| `DB_DATABASE` | `tea_vietcone` |
| `DB_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` |
| `SESSION_SECURE_COOKIE` | `true` |
| `SANCTUM_STATEFUL_DOMAINS` | `<tên-dự-án>.vercel.app` |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Gmail SMTP: `smtp`, `smtp.gmail.com`, `587`, địa chỉ Gmail, mật khẩu ứng dụng, địa chỉ Gmail |

Các biến cho thanh toán SePay, trợ lý AI (OrcaRouter), Viettel Post và cron xem mục 5.

4. Bấm **Deploy**. Mở `https://<tên-dự-án>.vercel.app/api/v1/health`, kết quả đúng là `{"status":"ok",...}`.

## 3. Tạo bảng và dữ liệu mẫu trên TiDB

Migration chạy như một bước riêng, không chạy lúc container khởi động. Trên máy đã có mã nguồn:

1. Tạo file `.env.tidb` (không commit) chép từ `.env.example`, điền các biến `DB_*` như bảng trên. Trên Windows, `DB_SSL_CA` trỏ tới bộ CA của Git, ví dụ `C:\Program Files\Git\mingw64\etc\ssl\certs\ca-bundle.crt`.
2. Chạy:

```bash
php artisan migrate --force --env=tidb
php artisan db:seed --force --env=tidb
```

3. Tạo tài khoản quản trị: đăng ký trên website, xác minh email, rồi chạy `php artisan shop:grant-admin <email> --env=tidb`.

## 4. Chạy thử bằng Docker trên máy

```bash
php artisan key:generate --show      # lấy APP_KEY
APP_KEY=<khóa> docker compose up -d --build
```

Mở http://localhost:8080. Compose dựng image giống hệt Vercel và một MySQL 8.4 cục bộ. CI trên GitHub chạy đúng bước này cho mỗi lần push.

## 5. Biến môi trường các đợt sau

- Tác vụ định kỳ (hết hạn thanh toán, nhắc và dọn giỏ hàng bỏ quên): `CRON_TOKEN` (chuỗi ngẫu nhiên dài, ví dụ `php -r "echo bin2hex(random_bytes(24));"`); để trống thì đường dẫn cron trả 404. Tạo job trên https://cron-job.org gọi `https://<tên-dự-án>.vercel.app/cron/payments/expire?token=<CRON_TOKEN>` mỗi 5 phút.
- Giỏ bỏ quên: `CART_REMIND_AFTER_DAYS` (mặc định 7), `CART_REMOVE_AFTER_DAYS` (mặc định 3, tính từ lúc gửi email nhắc). Cần chạy migration trước khi deploy bản có tính năng này.
- Thanh toán: `PAYMENT_TTL_MINUTES` (mặc định 30). `MAX_OPEN_ORDERS` (mặc định 5): số đơn chờ thanh toán và chờ xác nhận tối đa của một khách.
- Chuyển khoản QR qua SePay (thay MoMo). Web nhận webhook, và nếu có `SEPAY_API_TOKEN` thì tự hỏi lịch sử giao dịch SePay khi webhook không đến:
  - Tài khoản nhận tiền: `SEPAY_BANK` (short_name hoặc BIN ngân hàng, ví dụ `MBBank`, `Vietcombank`, `970422`), `SEPAY_ACCOUNT_NO`, `SEPAY_ACCOUNT_NAME` (viết hoa không dấu). Tài khoản này phải đã liên kết trong SePay. Thiếu một trong ba thì chuyển khoản QR bị ẩn ở trang đặt hàng. Biến cũ `VIETQR_*` vẫn được đọc nếu chưa đặt `SEPAY_*`.
  - Xác thực webhook, chọn một trong hai (trùng với kiểu chọn ở bước "Bảo mật" khi tạo webhook trên SePay):
    - "API Key": `SEPAY_API_KEY` = mã tự đặt (chuỗi ngẫu nhiên dài, ví dụ `php -r "echo bin2hex(random_bytes(24));"`), dán y hệt vào SePay. SePay gửi `Authorization: Apikey <SEPAY_API_KEY>`.
    - "HMAC-SHA256": `SEPAY_WEBHOOK_SECRET` = Secret Key SePay cấp cho webhook. SePay gửi `X-SePay-Signature` và `X-SePay-Timestamp`.
    Sai hoặc thiếu thì web trả 401 và SePay báo webhook lỗi.
  - Trên my.sepay.vn → Webhooks → Thêm webhook: sự kiện "Cả hai" (tiền vào để xác nhận đơn; tiền ra để tự đánh dấu đã hoàn tiền, chỉ một số ngân hàng hỗ trợ) hoặc "Có tiền vào", URL đúng tên miền production đang chạy bản mới (hiện là `https://app-ten-tawny-olnlz2g4lj.vercel.app/webhooks/sepay`, không dùng alias trỏ về bản deploy cũ), Content-Type `application/json` (dạng form cũng được). **Tắt** "Bỏ qua giao dịch không có code" nếu chưa khai báo cấu trúc mã thanh toán; nếu khai báo thì dùng tiền tố `CV` (mã đơn dạng `CV261220ABCD`).
  - `SEPAY_API_TOKEN` (khuyến nghị): my.sepay.vn → Cấu hình công ty → API Access → tạo API Token. Có token thì trang thanh toán của khách, cron và nút "Hỏi SePay ngay" ở trang Đối soát tự hỏi lịch sử giao dịch 2 ngày gần nhất, nên đơn vẫn được xác nhận khi webhook sai cấu hình.
  - Tiền về đúng số tiền: đơn tự chuyển sang "Chờ xác nhận", mã QR biến mất khỏi trang thanh toán. Khách quét trả lần nữa (chuyển trùng/thừa) hoặc tiền đến sau khi hủy: tự tạo yêu cầu hoàn tiền ở trang Hoàn tiền. Lệch số tiền hoặc chuyển vào đơn COD: tạo hồ sơ ở trang Đối soát. SePay gửi lại cùng giao dịch không bị ghi nhận hai lần. Trang Đối soát có khung SePay cho biết webhook lần cuối đến lúc nào và các giao dịch gần đây.
  - Hoàn tiền: khách hủy đơn đã trả khai ngân hàng + số tài khoản nhận hoàn; trang Hoàn tiền hiện mã VietQR (ảnh từ `img.vietqr.io`) đúng số tiền, nội dung `HOAN <mã đơn>`. Quản trị viên quét để chuyển, rồi bấm "Ghi kết quả" (hoặc để SePay tự xác nhận nếu webhook bật tiền ra).
  - Ảnh QR lấy từ `https://qr.sepay.vn/img` (đổi bằng `SEPAY_QR_URL`, mẫu `SEPAY_QR_TEMPLATE`, mặc định `compact`).
- MoMo đã ngừng: đơn MoMo cũ trong dữ liệu mẫu chỉ còn để xem; không nhận đơn MoMo mới, các biến `MOMO_*` có thể xóa.
- Trợ lý AI (OrcaRouter, chuẩn OpenAI): `ORCAROUTER_API_KEY` (khóa lấy trong tài khoản OrcaRouter), `ORCAROUTER_BASE_URL` (mặc định `https://api.orcarouter.ai/v1`), `ORCAROUTER_MODEL` (mặc định `orcarouter/free`), `ADVISOR_LLM_TIMEOUT` (giây, mặc định 8). Để trống khóa thì trợ lý vẫn chạy bằng bộ tư vấn theo luật; lỗi mạng, hết hạn mức hoặc quá thời gian chờ cũng tự chuyển sang luật. Số điện thoại, email và số thẻ trong câu hỏi được xóa trước khi gửi đi.

- Viettel Post (môi trường Dev/Test): `VTP_BASE_URL` (mặc định `https://partnerdev.viettelpost.vn/v2`), xác thực bằng **một trong hai**: `VTP_TOKEN` (token dài hạn 1 năm, tự gọi `/user/Login` rồi `/user/ownerconnect` để lấy) hoặc `VTP_USERNAME` + `VTP_PASSWORD` (tài khoản Development hiện ở trang partner2.viettelpost.vn → Bảng điều khiển; hệ thống gọi `/user/Login` rồi `/user/ownerconnect` để lấy token dài hạn). Thêm `VTP_SERVICE` (mã dịch vụ, mặc định `VCN`), `VTP_WEBHOOK_SECRET` (chuỗi ngẫu nhiên dài), tùy chọn `VTP_GROUPADDRESS_ID`, `VTP_CUS_ID`. Khi quản trị viên bấm "Bàn giao vận chuyển" mà không nhập mã, hệ thống tạo vận đơn trên Viettel Post (`/order/createOrderNlp`); lỗi từ hãng hiện ngay và đơn giữ trạng thái "Đang chuẩn bị" để thử lại hoặc nhập mã tay. Phí khách trả vẫn theo khu vực cửa hàng cấu hình. Thiếu thông tin đăng nhập thì dùng vận chuyển mô phỏng (mã `MP` + mã đơn). Trang Quản trị → Vận chuyển có nút "Kiểm tra kết nối".
  - Môi trường Dev không có bưu tá thật nên vận đơn không tự đổi trạng thái: khi `VTP_SANDBOX` bật (mặc định bật với `partnerdev`), trang chi tiết đơn đang giao có khung "Mô phỏng hành trình" (bước tiếp theo 105 → 200 → 300 → 400 → 500 → 501, hoặc chọn 506/505 giao thất bại, 508 phát tiếp, 504 chuyển hoàn). Mỗi bước đi qua đúng đường xử lý webhook. Mã trạng thái theo bảng "Luồng chuyển trạng thái đơn hàng" của Viettel Post (`config/viettelpost.php`).
- Thanh toán QR (SePay): đơn nhận đủ tiền thì tự chuyển "Đã xác nhận" (tắt bằng `AUTO_CONFIRM_PAID=false`); đơn đang có yêu cầu hủy thì vẫn chờ quản trị viên. Khách vẫn xin hủy được đơn trả trước đã tự xác nhận cho tới khi cửa hàng bắt đầu chuẩn bị hàng.
  - Webhook: partner2.viettelpost.vn → Bảng điều khiển → thẻ Development → Cấu hình webhook: điền URL `https://<tên-miền>/webhooks/viettelpost` và "Secret parameter" trùng `VTP_WEBHOOK_SECRET`, rồi bấm "Kiểm tra kết nối" (Viettel Post gửi secret trong trường `TOKEN` của thân request). Để trống `VTP_WEBHOOK_SECRET` thì webhook luôn trả 403. Mã 505/506/507/515 ghi giao thất bại, 504 nhập lại kho, 503 (tiêu hủy) và 101/107/201 chỉ nhắc quản trị xử lý.
  - Endpoint và bảng mã trạng thái (501 giao thành công; 505, 506, 507 giao không thành công) lấy từ tài liệu tích hợp công khai, chưa đối chiếu tài liệu chính thức; cần kiểm tra lại khi có tài khoản Dev/Test (`config/viettelpost.php`).

## Giới hạn cần biết

- Hệ thống file của container không bền. Ảnh sản phẩm có sẵn (thư mục `public/images`) đi kèm mã nguồn nên luôn hiển thị. Ảnh tải lên từ trang quản trị cần kho S3 tương thích (Cloudflare R2, AWS S3...): đặt `PRODUCT_IMAGE_DISK=s3` cùng `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION` (R2 dùng `auto`), `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_URL` (địa chỉ công khai của bucket). Chưa cấu hình thì trang quản trị báo lỗi rõ ràng khi tải ảnh, thay vì lưu ảnh vào ổ tạm rồi mất.
- Không có worker hàng đợi (`QUEUE_CONNECTION=sync`); email gửi ngay trong request.
- Container tắt sau 5 phút không có truy cập, lần truy cập kế tiếp chậm hơn vài giây.
