# Đợt 4: Kiểm thử đầy đủ, số liệu chương 4, ảnh màn hình, chương 1–3 — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Có đủ bằng chứng chạy thật cho chương 4 (bảng TC theo FR, kiểm tra bảo mật OWASP, 24 giao dịch thanh toán thử nghiệm, đánh giá AI 40 tình huống ở cả hai chế độ, đo tải, ảnh màn hình), sửa các lỗi nhỏ còn lại từ đợt 2–3, và có bản nháp chương 1–3 dựng được thành `.docx`.

**Architecture:**
- Không thêm tính năng mới cho người dùng. Mọi việc là test, lệnh artisan, công cụ trong `tools/` và nguồn báo cáo trong `bao-cao/`.
- Mỗi công cụ ghi kết quả ra CSV hoặc Markdown trong `bao-cao/so-lieu/`, kèm môi trường chạy (máy, CSDL, URL, thời điểm). Báo cáo chỉ dẫn số liệu từ các file này.
- Các lượt chạy cần mạng ngoài (OrcaRouter, MoMo sandbox, bản Vercel, TiDB) gom vào Task 9, chạy khi môi trường đã được mở mạng hoặc do người dùng chạy và gửi lại file.

**Tech Stack:** Laravel 13 / PHPUnit (JUnit XML), Playwright, `autocannon` (npm) để đo tải, Python 3 + `python-docx` dựng báo cáo, `@mermaid-js/mermaid-cli` vẽ sơ đồ (Chromium tại `/opt/pw-browsers/chromium`).

**Spec:** `docs/superpowers/specs/2026-12-19-xay-dung-lai-website-design.md` (mục 2, 10, 11, 12, 13) và tài liệu v2.0 (FR, NFR, UC, BPM).

## Global Constraints

- Ràng buộc các đợt trước vẫn áp dụng. Giao diện và thông báo bằng tiếng Việt; tiền VND số nguyên; múi giờ `Asia/Ho_Chi_Minh`.
- Không commit bí mật. Khóa OrcaRouter, mật khẩu TiDB và khóa MoMo thật chỉ nằm trong biến môi trường.
- **Không bịa số liệu.** Mỗi con số trong `bao-cao/so-lieu/` phải do một lệnh trong plan sinh ra. File ghi rõ môi trường chạy. Phần chưa chạy được ghi "chưa chạy" kèm lý do, không ước lượng.
- Spec mục 10: 40 tình huống AI; 20–30 giao dịch thanh toán thử nghiệm đủ các trạng thái; đo tải nhẹ trên bản Vercel; OWASP: SQLi, XSS, CSRF, IDOR, giới hạn tần suất. Test chạy trên SQLite và một lượt trên MySQL (job `php-mysql` của CI).
- MoMo chỉ dùng sandbox `https://test-payment.momo.vn`. Viettel Post chỉ Dev/Test hoặc mô phỏng.
- Lệnh sinh dữ liệu thử nghiệm từ chối chạy khi `APP_ENV=production` trừ khi có `--force`, và chỉ dùng tài khoản email đuôi `.invalid`.
- `E:\DO_AN_TOT_NGHIEP` chỉ đọc. Đợt này không ghi vào `bao_cao_v2` (để đợt 5). Bản nháp `.docx` lưu trong repo và `/mnt/project-files/bao-cao/`.
- Báo cáo ghi "40 SKU (biến thể), 29 sản phẩm"; mã truy vết dùng FR/UC/BPM của tài liệu v2.0.
- `vercel.json` giữ `"git": {"deploymentEnabled": false}`.

## Review Focus

1. **Giới hạn tần suất chéo route**: khách vãng lai dùng hết lượt ở một route (giỏ, liên hệ) không được làm khóa đăng nhập/đăng ký. Test Task 1 `test_guest_limits_are_per_route`.
2. **IDOR trên mọi tài nguyên có mã**: đơn, phiếu PDF, địa chỉ, yêu cầu trả, hội thoại của người khác trả 404, không lộ dữ liệu. Test Task 2 `test_other_customers_resources_are_404`.
3. **Webhook/IPN nhận trường không phải chuỗi** (mảng, số rất lớn): trả 4xx, không 500. Test Task 1 `test_webhook_rejects_non_scalar_fields` và Task 2 `test_momo_ipn_rejects_non_scalar_fields`.
4. **Lệnh số liệu chạy hai lần**: `payments:trial` chạy lại không nhân đôi đơn thử nghiệm cũ và không đụng đơn thật. Test Task 4 `test_trial_is_rerunnable_and_isolated`.
5. **Bảng TC thiếu hoặc thừa FR**: FR không có test nào phải hiện là "chưa có test", không bị bỏ khỏi bảng. Test Task 3 `test_fr_without_tests_is_listed`.

---

### Task 1: Sửa lỗi nhỏ còn lại từ đợt 2–3

**Files:**
- Modify: `routes/api.php`, `app/Http/Controllers/Webhooks/ViettelPostWebhookController.php` (đường dẫn thực tế theo repo), `app/Domain/Delivery/ShipmentService.php`, `app/Domain/Advisor/Llm/PiiScrubber.php`, `app/Http/Api/V1/Admin/ReportController.php`, `resources/js/stores/advisor.ts`, controller confirm-transfer/resolvePaid, `.gitignore`
- Test: `tests/Feature/Security/RateLimitTest.php`, `tests/Feature/Delivery/ShipmentTest.php`, `tests/Feature/Advisor/LlmLayerTest.php`, `tests/Feature/Admin/ReportTest.php`, `resources/js/stores/__tests__/advisor.spec.ts`, `tests/Feature/Payment/ConfirmTransferTest.php`

**Interfaces:**
- Produces: mỗi route có throttle dùng prefix riêng dạng `throttle:N,M,<tên>` (`register`, `login`, `forgot`, `reset`, `contact`, `cart-preview`, `invoice`, `orders`, `payments`, `cancel`, `return`, `pay-method`).

- [ ] **Step 1: Viết test đỏ**
  - `RateLimitTest::test_guest_limits_are_per_route`: gọi `POST /api/v1/cart/preview` 60 lần thì lần 61 → 429; ngay sau đó `POST /api/v1/register` dữ liệu hợp lệ → 201.
  - `ShipmentTest::test_webhook_rejects_non_scalar_fields`: `TOKEN` là mảng → 403; `DATA.ORDER_NUMBER` là mảng (token đúng) → 422.
  - `ShipmentTest::test_resend_without_date_recorded_once`: gửi hai lần cùng payload thiếu `ORDER_STATUSDATE` → `shipment_events` có 1 dòng.
  - `ShipmentTest::test_late_event_does_not_rewind_status`: 501 lúc 10:00 rồi 500 lúc 09:00 → `shipments.status_code` vẫn `501`, có 2 sự kiện.
  - `ShipmentTest::test_handover_holds_lock`: khi `Cache::lock("handover:{id}")` đang bị giữ, gọi ship → 409 với thông báo "Đơn đang được bàn giao, thử lại sau.", không gọi HTTP hãng.
  - `LlmLayerTest::test_scrubber_masks_phone_without_leading_zero`: "sđt 912345678" → không còn chuỗi `912345678`.
  - `ReportTest::test_csv_neutralises_formula_cells`: danh mục tên `=HYPERLINK("x")` → ô CSV bắt đầu bằng `'=`.
  - `advisor.spec.ts` "khi gửi vào hội thoại đã bị xóa (404) thì mở hội thoại mới và gửi lại": lần 1 trả 404, lần 2 gửi không có `session_id` và trả lời hiện ra.
  - `ConfirmTransferTest::test_duplicate_reference_is_422`: mã tham chiếu đã dùng cho đơn khác → 422, không 500.
- [ ] **Step 2: Chạy, xác nhận đỏ.** Run: `php artisan test --filter='per_route|non_scalar|without_date|late_event|holds_lock|leading_zero|formula|duplicate_reference'` và `npx vitest run advisor`. Expected: các test trên FAIL.
- [ ] **Step 3: Sửa.** Webhook kiểm `is_string`/`is_scalar` trước khi so bí mật (TOKEN không phải chuỗi → 403). Hash sự kiện dùng chuỗi ngày gốc (`''` khi thiếu) thay vì `now()`. Chỉ cập nhật `shipments.status_code` khi `occurred_at` ≥ sự kiện mới nhất. `handover` lấy `Cache::lock("handover:{$order->id}", 30)` trước khi gọi hãng. `PiiScrubber` che dãy 9 chữ số bắt đầu bằng 3/5/7/8/9. CSV thêm `'` trước ô bắt đầu bằng `= + - @`. Store advisor bắt 404 → `newSession()` rồi gửi lại đúng một lần. Bắt `UniqueConstraintViolationException` ở confirm-transfer/resolvePaid → 422 "Mã tham chiếu đã được dùng cho giao dịch khác.". `.gitignore` thêm `__pycache__/`, `*.pyc` và `git rm --cached` các file `.pyc`.
- [ ] **Step 4: Chạy lại** lệnh Step 2. Expected: PASS. Rồi `bash .superpowers/run-all-tests.sh` → exit 0.
- [ ] **Step 5: Commit** `fix: giới hạn tần suất theo route, webhook chặt hơn, khóa bàn giao, các lỗi nhỏ đợt 2–3`.

### Task 2: Kiểm tra bảo mật theo OWASP

**Files:**
- Create: `tests/Feature/Security/{SqlInjectionTest,XssTest,CsrfTest,IdorTest}.php`, `bao-cao/so-lieu/bao-mat.md`
- Modify: `tests/Feature/Payment/MomoTest.php`

**Interfaces:**
- Produces: nhóm PHPUnit `#[Group('security')]` trên các lớp trên và `RateLimitTest`.

- [ ] **Step 1: Viết test**
  - `SqlInjectionTest::test_search_and_filters_treat_input_as_text`: `GET /api/v1/products?q=' OR 1=1--` và `?sort=price;DROP TABLE users` → 200 hoặc 422, không 500, không trả toàn bộ sản phẩm với `q` độc; bảng `users` còn nguyên.
  - `XssTest::test_review_and_contact_are_stored_as_text`: đánh giá có `<script>alert(1)</script>` → API trả đúng chuỗi đó dạng text; `grep -r "v-html" resources/js` rỗng (assert bằng `File::allFiles`).
  - `CsrfTest::test_stateful_post_without_token_is_419`: có `Referer` của SPA, không có `X-XSRF-TOKEN` → `POST /api/v1/cart/items` trả 419.
  - `IdorTest::test_other_customers_resources_are_404`: khách B gọi `GET orders/{mãA}`, `GET orders/{mãA}/invoice.pdf`, `PUT addresses/{idA}`, `POST orders/{mãA}/return-request`, `GET advisor/sessions/{idA}` → đều 404; khách thường gọi `/api/v1/admin/orders` → 403.
  - `MomoTest::test_momo_ipn_rejects_non_scalar_fields`: `orderId` là mảng → 400, không 500.
- [ ] **Step 2: Chạy** `php artisan test --group=security`. Test nào đỏ là lỗi thật: sửa theo superpowers:systematic-debugging, ghi vào ledger.
- [ ] **Step 3: Viết `bao-cao/so-lieu/bao-mat.md`**: bảng hạng mục OWASP → cách kiểm → tên test → kết quả lấy từ lượt chạy Step 2 (ghi lệnh, ngày giờ, số test đạt).
- [ ] **Step 4: Commit** `test(security): kiểm tra SQLi, XSS, CSRF, IDOR, giới hạn tần suất`.

### Task 3: Bảng test case theo FR

**Files:**
- Create: `tools/tc_report.py`, `tools/test_tc_report.py`, `bao-cao/so-lieu/test-cases.csv`, `bao-cao/so-lieu/tong-hop-kiem-thu.md`
- Modify: các lớp test trong `tests/Feature/**`, `tests/Unit/**` (thêm `#[Group('FR-xx')]`), `.superpowers/run-all-tests.sh` không đổi

**Interfaces:**
- Produces: `python3 tools/tc_report.py --tests tests --junit build/junit.xml --fr docs/PROGRESS.md --out bao-cao/so-lieu/test-cases.csv` → CSV cột `ma_tc,fr,lop,phuong_thuc,ket_qua,thoi_gian_ms`; mã `TC-FR06-01` đánh số theo thứ tự lớp rồi phương thức.

- [ ] **Step 1: Viết test pytest** trong `tools/test_tc_report.py` với thư mục test giả và JUnit giả:
  - `test_groups_map_methods_to_fr`: lớp có `#[Group('FR-06')]` → mọi phương thức `test_*` có `fr=FR-06`, mã `TC-FR06-01`, `TC-FR06-02`.
  - `test_fr_without_tests_is_listed`: FR có trong bảng PROGRESS nhưng không có test → một dòng `ma_tc` rỗng, `ket_qua=chưa có test`.
  - `test_result_from_junit`: testcase có `<failure>` → `ket_qua=lỗi`; có `<skipped>` → `bỏ qua`; còn lại `đạt`.
- [ ] **Step 2: Chạy** `python3 -m pytest tools/test_tc_report.py -q`. Expected: FAIL (chưa có module).
- [ ] **Step 3: Viết `tools/tc_report.py`** (chỉ thư viện chuẩn: `re`, `xml.etree`, `csv`). Một lớp có thể mang nhiều group FR: tạo một dòng cho mỗi FR. Thêm `#[Group('FR-xx')]` cho từng lớp test theo cột "Test" của bảng FR trong `docs/PROGRESS.md`.
- [ ] **Step 4: Chạy thật** `php artisan test --log-junit build/junit.xml` rồi lệnh Produces. Viết `tong-hop-kiem-thu.md`: số test theo bộ (PHPUnit, Vitest, Playwright, pytest), số TC theo FR, kết quả job `php-mysql` của CI cho commit đã đẩy (dẫn link run). Expected: không FR nào "chưa có test"; nếu có thì viết test cho FR đó trước khi đi tiếp.
- [ ] **Step 5: Commit** `test: gắn mã FR cho test và sinh bảng test case`.

### Task 4: 24 giao dịch thanh toán thử nghiệm

**Files:**
- Create: `app/Console/Commands/PaymentsTrial.php`, `app/Domain/Payment/Trial/TrialScenario.php`, `tests/Feature/Payment/PaymentsTrialTest.php`

**Interfaces:**
- Consumes: service đặt hàng, `MomoGateway`, xử lý IPN MoMo, `VietQr`, `OrderFulfillment`, đối soát của đợt 2.
- Produces: `php artisan payments:trial [--out=bao-cao/so-lieu/thanh-toan.csv] [--live-momo] [--force]`. CSV cột `stt,kich_ban,phuong_thuc,trang_thai_cuoi_don,trang_thai_thanh_toan,so_ban_ghi_payment,goi_cong_that,ghi_chu`.

Kịch bản (24 dòng, mỗi kịch bản chạy 2 lần trừ khi ghi khác): COD giao thành công; COD giao thất bại rồi hoàn; MoMo IPN thành công; MoMo IPN thất bại (resultCode ≠ 0); MoMo IPN gửi trùng (chỉ ghi 1 payment); MoMo IPN sai chữ ký (bị từ chối, đơn vẫn chờ); MoMo không phản hồi → chờ đối soát; VietQR admin xác nhận trước hạn; VietQR quá hạn → hủy; VietQR tiền đến sau khi hủy → hồ sơ đối soát; đổi phương thức MoMo → COD; hủy theo yêu cầu khách trước xác nhận.

- [ ] **Step 1: Viết test**
  - `test_trial_covers_all_scenarios`: chạy lệnh trên SQLite với `Http::fake` cho MoMo → CSV 24 dòng, đủ 12 kịch bản, dòng "IPN gửi trùng" có `so_ban_ghi_payment=1`, dòng "không phản hồi" có trạng thái thanh toán chờ đối soát.
  - `test_trial_is_rerunnable_and_isolated`: có sẵn 1 đơn thật; chạy lệnh hai lần → đơn thật không đổi; số đơn thử nghiệm sau lần 2 vẫn là 24 (lần chạy mới xóa đơn thử nghiệm cũ qua khách `trial.*@example.invalid`).
  - `test_refuses_production_without_force`: `APP_ENV=production` → exit khác 0, không tạo đơn.
- [ ] **Step 2: Chạy** `php artisan test --filter=PaymentsTrialTest`. Expected: FAIL.
- [ ] **Step 3: Viết lệnh.** IPN MoMo được dựng và ký HMAC-SHA256 bằng khóa sandbox rồi đưa qua đúng controller IPN (gọi nội bộ `$this->app->handle(Request::create(...))`), nên kiểm chữ ký là thật. Với `--live-momo`, bước tạo giao dịch gọi thật `test-payment.momo.vn` và cột `goi_cong_that=có`; không có cờ thì dùng phản hồi giả lập và ghi `không`. Đồng hồ dùng `Carbon::setTestNow` để chạy kịch bản quá hạn.
- [ ] **Step 4: Chạy** lại test → PASS; chạy thật `php artisan payments:trial` trên SQLite cục bộ, lưu CSV.
- [ ] **Step 5: Commit** `feat(tools): lệnh 24 giao dịch thanh toán thử nghiệm`.

### Task 5: Đo tải nhẹ

**Files:**
- Create: `tools/load/run.mjs`, `tools/load/scenarios.json`, `tools/load/summarize.test.mjs`
- Modify: `package.json` (devDependency `autocannon`, script `"load": "node tools/load/run.mjs"`)

**Interfaces:**
- Produces: `npm run load -- --url <gốc> --duration 30 --connections 10 --out bao-cao/so-lieu/tai-<nhan>.md`. Kịch bản: `/`, `/api/v1/products`, `/api/v1/products?q=moc+cau`, `/api/v1/products/{slug đầu tiên}`, `/api/v1/categories`. Bảng: endpoint, số request, req/s, p50, p95, p99 (ms), tỉ lệ lỗi, cùng URL, thời điểm, tham số.
- Ràng buộc: tối đa 20 kết nối và 60 giây mỗi endpoint (tải nhẹ, không gây quá tải bản miễn phí).

- [ ] **Step 1: Viết test** `summarize.test.mjs` (chạy bằng `node --test`): hàm `summarize(result)` nhận kết quả autocannon mẫu → đúng p50/p95/p99, `errorRate = (errors+non2xx)/requests`; `--connections 50` bị chặn về 20 và in cảnh báo.
- [ ] **Step 2: Chạy** `node --test tools/load/` → FAIL.
- [ ] **Step 3: Viết `run.mjs`** dùng API lập trình của autocannon, chạy tuần tự từng endpoint.
- [ ] **Step 4: Chạy** test → PASS; chạy thật với server cục bộ (`php artisan serve`, SQLite) → `tai-cuc-bo.md`, ghi rõ "máy phát triển, không phải Vercel".
- [ ] **Step 5: Commit** `feat(tools): đo tải nhẹ bằng autocannon`.

### Task 6: Ảnh màn hình tự động

**Files:**
- Create: `e2e/screenshots.spec.ts`, `bao-cao/hinh/man-hinh/` (PNG), `bao-cao/hinh/man-hinh/README.md`
- Modify: `playwright.config.ts` (bỏ qua spec này trừ khi `SCREENSHOTS=1`)

**Interfaces:**
- Produces: ảnh tên `NN-ten-man-hinh-{desktop|mobile}.png` (desktop 1440×900, mobile thiết bị `Pixel 7`), danh sách tối thiểu: trang chủ, danh sách sản phẩm có lọc, chi tiết sản phẩm, giỏ hàng, thanh toán, đặt hàng thành công VietQR, đơn của tôi + theo dõi vận đơn, đăng nhập, đăng ký, cách pha chè, trợ lý `/tu-van` có thẻ gợi ý, nút chat nổi mở, quản trị: tổng quan, sản phẩm, tồn kho, đơn hàng chi tiết, đối soát, khách hàng, thống kê, kiến thức chè, hội thoại AI, khu vực giao hàng. README liệt kê ảnh ↔ FR ↔ màn hình.

- [ ] **Step 1:** Viết spec, mỗi ảnh chờ trạng thái ổn định (`networkidle` và phần tử chính hiện) rồi chụp `fullPage`; ẩn caret và tắt animation (`reducedMotion: 'reduce'`).
- [ ] **Step 2: Chạy** `SCREENSHOTS=1 npx playwright test e2e/screenshots.spec.ts --trace off` trên server cục bộ đã seed. Expected: pass, đủ số ảnh trong README; mở vài ảnh kiểm tra không có ô trống hay chữ chồng.
- [ ] **Step 3: Commit** `test(e2e): chụp màn hình cho báo cáo`.

### Task 7: Nguồn báo cáo và công cụ dựng `.docx`

**Files:**
- Create: `bao-cao/noi-dung/` (sao từ `E:\DO_AN_TOT_NGHIEP\bao_cao\noi_dung\*.md`), `bao-cao/build/dung_bao_cao.py` (sao từ `build\dung_bao_cao.py` rồi sửa), `bao-cao/so-do/*.mmd`, `bao-cao/build/test_dung_bao_cao.py`, `tools/api_table.py`, `tools/erd_from_schema.py`
- Modify: `.superpowers/run-all-tests.sh` (thêm pytest cho `bao-cao/build`)

**Interfaces:**
- Produces:
  - `python3 tools/api_table.py` đọc `php artisan route:list --json --path=api` → `bao-cao/so-lieu/api.md` (phương thức, đường dẫn, quyền, controller, FR).
  - `python3 tools/erd_from_schema.py` đọc `php artisan db:show --json` và `db:table --json` trên SQLite đã migrate → `bao-cao/so-do/erd.mmd`.
  - `python3 bao-cao/build/dung_bao_cao.py --out bao-cao/dist/bao-cao-nhap.docx` dựng từ `noi-dung/*.md` + ảnh, định dạng theo `mau_bc.pdf` (giữ thiết lập của script cũ).
  - Sơ đồ: `npx mmdc -i bao-cao/so-do/X.mmd -o bao-cao/hinh/so-do/X.png -p puppeteer.json` (puppeteer dùng `/opt/pw-browsers/chromium`).

- [ ] **Step 1:** Xin quyền đọc `E:\DO_AN_TOT_NGHIEP\bao_cao` (một lần, chỉ đọc), sao các file vào repo. Đây là nội dung của chính người dùng, không phải code cũ của website.
- [ ] **Step 2: Viết test pytest** `test_dung_bao_cao.py`: dựng từ 2 file md mẫu → docx có heading "CHƯƠNG 1", bảng đúng số dòng, ảnh được chèn, chú thích "Hình 1.1". Chạy → đỏ nếu script cũ chưa nhận đường dẫn mới; sửa cho xanh.
- [ ] **Step 3:** Viết `api_table.py`, `erd_from_schema.py` kèm một test pytest mỗi file (đầu vào JSON mẫu → bảng/ERD mong đợi). Chạy thật, commit kết quả.
- [ ] **Step 4: Commit** `docs(bao-cao): nguồn báo cáo, công cụ dựng docx, bảng API và ERD`.

### Task 8: Viết chương 1–3

**Files:**
- Modify: `bao-cao/noi-dung/chuong-1*.md`, `chuong-2*.md`, `chuong-3*.md`; Create: `bao-cao/so-do/{usecase-*,bpm-*,sequence-*,kien-truc}.mmd`, `bao-cao/so-lieu/truy-vet.csv`

**Interfaces:**
- Consumes: `api.md`, `erd.mmd`, `test-cases.csv` (Task 3), ảnh màn hình (Task 6).
- Produces: `truy-vet.csv` cột `fr,uc,endpoint,man_hinh,ma_tc` sinh bằng `tools/trace_table.py` (ghép PROGRESS, `api.md`, README ảnh, `test-cases.csv`).

- [ ] **Step 1: Chương 1** (tổng quan): giữ phần khảo sát của bản cũ; sửa phần công nghệ cho khớp code mới: Laravel 13 REST `/api/v1`, Sanctum SPA, Vue 3 + Pinia + Tailwind 4, TiDB Cloud, Vercel Container Runtime + FrankenPHP, OrcaRouter, MoMo sandbox, VietQR, Viettel Post Dev/Test.
- [ ] **Step 2: Chương 2** (cơ sở lý thuyết): REST, SPA, xác thực phiên Sanctum, mô hình lai luật + LLM cho tư vấn, chữ ký HMAC của cổng thanh toán, khóa bản ghi chống bán vượt tồn.
- [ ] **Step 3: Chương 3** (phân tích thiết kế): tác nhân và UC, BPM chính, kiến trúc, ERD, danh sách API, thiết kế giao diện (ảnh Task 6), bảng truy vết. Mọi bảng, endpoint, màn hình nhắc tới phải có trong code: kiểm bằng `tools/trace_table.py --check` (endpoint trong chương 3 mà không có trong `route:list` → lỗi).
- [ ] **Step 4:** Dựng `bao-cao-nhap.docx`, mở bằng LibreOffice headless cập nhật mục lục và xuất PDF, chép cả hai vào `/mnt/project-files/bao-cao/`.
- [ ] **Step 5: Commit** `docs(bao-cao): chương 1–3 bản nháp theo code mới`.

### Task 9: Lượt chạy trên môi trường thật, tổng hợp, PR

Cần trước khi chạy: bản Vercel đã deploy; mạng tới `api.orcarouter.ai`, `test-payment.momo.vn`, `*.vercel.app`, host TiDB; biến `ORCAROUTER_API_KEY` và thông tin TiDB. Nếu thiếu, người dùng chạy các lệnh dưới trên máy mình và gửi lại file; phần nào không chạy được thì ghi "chưa chạy" vào file tương ứng.

- [ ] **Step 1:** `php artisan advisor:evaluate --mode=auto --out=bao-cao/so-lieu/danh-gia-ai-llm.csv` (OrcaRouter thật) và chạy lại `--mode=rules` → `danh-gia-ai-rules.csv`.
- [ ] **Step 2:** `php artisan payments:trial --live-momo --out=bao-cao/so-lieu/thanh-toan.csv`.
- [ ] **Step 3:** `npm run load -- --url https://<bản vercel> --out bao-cao/so-lieu/tai-vercel.md`.
- [ ] **Step 4:** Seeder và `php artisan test --group=FR-07` (phần khóa tồn) trên TiDB, ghi vào `tong-hop-kiem-thu.md`.
- [ ] **Step 5:** Cập nhật `docs/PROGRESS.md` (đợt 4, đường dẫn từng file số liệu), chạy `bash .superpowers/run-all-tests.sh` và toàn bộ Playwright → xanh; đẩy nhánh `dot-4-kiem-thu`, rà soát toàn nhánh, mở PR vào `main`.
