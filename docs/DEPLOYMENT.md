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

Các biến cho MoMo, VietQR, trợ lý AI (OrcaRouter), Viettel Post và cron xem mục 5.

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

- Tác vụ định kỳ (hết hạn thanh toán): `CRON_TOKEN` (chuỗi ngẫu nhiên dài, ví dụ `php -r "echo bin2hex(random_bytes(24));"`); để trống thì đường dẫn cron trả 404. Tạo job trên https://cron-job.org gọi `https://<tên-dự-án>.vercel.app/cron/payments/expire?token=<CRON_TOKEN>` mỗi 5 phút.
- Thanh toán: `PAYMENT_TTL_MINUTES` (mặc định 30).
- VietQR: `VIETQR_BANK_ID` (mã BIN ngân hàng, ví dụ 970436), `VIETQR_ACCOUNT_NO`, `VIETQR_ACCOUNT_NAME` (viết hoa không dấu). Thiếu một trong ba thì khách chọn VietQR sẽ nhận thông báo "chưa cấu hình", các phương thức khác vẫn chạy. VietQR không bao giờ tự xác nhận: quản trị viên đối chiếu sao kê rồi bấm xác nhận.
- MoMo: `MOMO_ENDPOINT` = `https://payment.momo.vn` (production) hoặc `https://test-payment.momo.vn` (sandbox, mặc định), cùng `MOMO_PARTNER_CODE`, `MOMO_ACCESS_KEY`, `MOMO_SECRET_KEY`. Sandbox để trống khóa thì dùng bộ khóa thử nghiệm công khai; production bắt buộc khóa thật từ tài khoản MoMo Business (M4B) đã xác minh, thiếu thì MoMo tự ẩn khỏi trang thanh toán. `APP_URL` phải là địa chỉ https thật của trang để MoMo gọi IPN `/payments/momo/ipn`.
- Trợ lý AI (OrcaRouter, chuẩn OpenAI): `ORCAROUTER_API_KEY` (khóa lấy trong tài khoản OrcaRouter), `ORCAROUTER_BASE_URL` (mặc định `https://api.orcarouter.ai/v1`), `ORCAROUTER_MODEL` (mặc định `orcarouter/free`), `ADVISOR_LLM_TIMEOUT` (giây, mặc định 8). Để trống khóa thì trợ lý vẫn chạy bằng bộ tư vấn theo luật; lỗi mạng, hết hạn mức hoặc quá thời gian chờ cũng tự chuyển sang luật. Số điện thoại, email và số thẻ trong câu hỏi được xóa trước khi gửi đi.

## Giới hạn cần biết

- Hệ thống file của container không bền. Ảnh sản phẩm có sẵn (thư mục `public/images`) đi kèm mã nguồn nên luôn hiển thị. Ảnh tải lên từ trang quản trị cần kho S3 tương thích (Cloudflare R2, AWS S3...): đặt `PRODUCT_IMAGE_DISK=s3` cùng `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION` (R2 dùng `auto`), `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_URL` (địa chỉ công khai của bucket). Chưa cấu hình thì trang quản trị báo lỗi rõ ràng khi tải ảnh, thay vì lưu ảnh vào ổ tạm rồi mất.
- Không có worker hàng đợi (`QUEUE_CONNECTION=sync`); email gửi ngay trong request.
- Container tắt sau 5 phút không có truy cập, lần truy cập kế tiếp chậm hơn vài giây.
