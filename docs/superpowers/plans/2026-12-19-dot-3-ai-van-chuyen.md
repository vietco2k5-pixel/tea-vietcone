# Đợt 3: Trợ lý AI chọn chè, kiến thức pha chè, cá nhân hóa, thống kê, Viettel Post — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Khách (vãng lai hoặc đã đăng nhập) hỏi trợ lý bằng tiếng Việt, gõ hoặc nói, và nhận gợi ý sản phẩm có thật, còn hàng, trong ngân sách, hoặc hướng dẫn pha và bảo quản lấy từ kho kiến thức. Khách đăng nhập xem lại và tiếp tục hội thoại. Admin quản lý kiến thức chè, xem hội thoại và thống kê. Đơn bàn giao vận chuyển tạo vận đơn Viettel Post (môi trường Dev/Test, hoặc mô phỏng khi thiếu tài khoản) và cập nhật trạng thái qua webhook.

**Architecture:**
- Module `app/Domain/Advisor` dùng mô hình lai theo spec mục 8. Luồng xử lý:
  1. Lớp chặn an toàn chạy trước.
  2. Trích tiêu chí bằng LLM, hoặc bằng luật khi LLM lỗi hay chưa có khóa.
  3. Backend lọc và chấm điểm trên CSDL.
  4. LLM chỉ viết lời từ danh sách backend đưa vào.
  5. Bộ kiểm đầu ra thay lời bằng mẫu dựng sẵn nếu lời nhắc tới SKU hoặc số tiền lạ.
- Nhà cung cấp LLM là OrcaRouter (tương thích OpenAI), nằm sau interface `LlmClient` để test bằng `Http::fake`.
- Module `app/Domain/Delivery` dùng interface `CarrierGateway` với hai bản cài đặt: `ViettelPostGateway` (HTTP thật, Dev/Test) và `SimulatedCarrier`. `OrderFulfillment::ship` gọi gateway trước khi chuyển trạng thái.

**Tech Stack:** Laravel 13, PHP 8.4, Sanctum, MySQL/TiDB, Http client của Laravel, Vue 3 + Pinia + Tailwind 4, Web Speech API, Vitest, Playwright.

**Spec:** `docs/superpowers/specs/2026-12-19-xay-dung-lai-website-design.md` (mục 2, 5, 6, 8, 9, 10, 12, 13) và tài liệu v2.0 (FR-11, FR-12, FR-32; AI-01..AI-12; UC-13, UC-14, UC-36; BPM-05, BPM-23).

## Global Constraints

- Mọi ràng buộc của đợt 1 và 2 vẫn áp dụng:
  - Giao diện và thông báo bằng tiếng Việt; tiền VND số nguyên; múi giờ `Asia/Ho_Chi_Minh`.
  - Không commit bí mật; không dùng tên thương hiệu khác; không chép code cũ; không bịa số liệu.
- Quyết định của người dùng (19/12) thay chỗ "Gemini" trong spec:
  - LLM là OrcaRouter, `ORCAROUTER_BASE_URL=https://api.orcarouter.ai/v1`, header `Authorization: Bearer {ORCAROUTER_API_KEY}`, model đọc từ `ORCAROUTER_MODEL` (mặc định `orcarouter/free`).
  - Chế độ ghi vào tin nhắn là `llm` hoặc `rules`.
- Viettel Post: chỉ môi trường Dev/Test, base URL đọc từ `VTP_BASE_URL` (mặc định `https://partnerdev.viettelpost.vn/v2`).
  - Thiếu `VTP_USERNAME` hoặc `VTP_PASSWORD` thì dùng `SimulatedCarrier`, và giao diện ghi rõ "mô phỏng".
  - Phí khách trả vẫn theo khu vực admin cấu hình; không lấy phí từ Viettel Post.
- AI-02..AI-05: chỉ gợi ý biến thể `active` của sản phẩm hiển thị, tồn khả dụng > 0, giá ≤ ngân sách. Giá và tồn đọc từ CSDL tại thời điểm trả lời.
- AI-11: Advisor không gọi service đổi đơn, thanh toán hay tồn kho.
- AI-12: trước khi gửi LLM, xóa số điện thoại, email và số thẻ khỏi câu hỏi. Không gửi tên hay địa chỉ khách.
- LLM: thời gian chờ 8 giây, không thử lại.
  - Lỗi mạng, HTTP 429/5xx, JSON hỏng hoặc thiếu khóa đều chuyển sang chế độ `rules`.
  - Không bao giờ trả lỗi 500 cho khách vì LLM.
- Gợi ý tối đa 3 sản phẩm mỗi lượt.
- Không tuyên bố chè chữa bệnh. Không bịa chính sách: phí và ngưỡng miễn phí vận chuyển đọc từ `Setting` và `ShippingZone`.

## Review Focus

1. **Câu chứa thông tin riêng tư** (số điện thoại, email, "số thẻ khách khác"): không gửi lên LLM, không trả dữ liệu người khác.
   - Test Task 3 `test_pii_is_scrubbed_before_llm`.
   - Test Task 2 `test_privacy_request_is_refused`.
2. **LLM trả lời có SKU hoặc giá không thuộc danh sách** (ảo giác), hoặc trả JSON hỏng: thay bằng lời dựng sẵn, `mode=rules` hoặc cờ `guarded`.
   - Test Task 3 `test_reply_with_unknown_price_is_replaced`, `test_malformed_json_falls_back_to_rules`.
3. **Tiếp tục hội thoại cũ sau khi giá hoặc tồn đổi** (AI-08): thẻ sản phẩm cũ hiển thị giá hiện tại và đánh dấu hết hàng.
   - Test Task 4 `test_reopened_session_shows_current_price_and_stock`.
4. **Khách xem hoặc xóa hội thoại của người khác** (AI-07): 404.
   - Test Task 4 `test_other_users_session_is_404`.
5. **Webhook Viettel Post gửi lại, sai bí mật, hoặc báo trạng thái không hợp lệ với đơn hiện tại**: ghi nhận đúng một lần; sai bí mật thì 403; trạng thái không chuyển được thì chỉ ghi sự kiện, không lỗi 500.
   - Test Task 8 `test_duplicate_webhook_recorded_once`, `test_webhook_bad_secret_403`, `test_webhook_status_not_applicable_only_logged`.

---

## Cấu trúc thư mục chốt

```
app/Domain/TeaGuide/{TeaKnowledge,KnowledgeBase}.php
app/Domain/Advisor/{Criteria,Intent,RuleExtractor,ProductMatcher,Match,SafetyGuard,AdvisorService,AdvisorReply,ChatSession,ChatMessage,ConversationStore}.php
app/Domain/Advisor/Llm/{LlmClient,OrcaRouterClient,LlmUnavailable,LlmExtractor,ReplyWriter,OutputGuard,PiiScrubber}.php
app/Domain/Advisor/Personalization/{ProductView,TasteProfile}.php
app/Domain/Advisor/Evaluation/{EvaluationCase,Evaluator}.php + app/Console/Commands/AdvisorEvaluate.php
app/Domain/Delivery/{CarrierGateway,ViettelPostGateway,SimulatedCarrier,Shipment,ShipmentEvent,ShipmentService,CarrierError}.php
app/Http/Api/V1/{Advisor,TeaGuide,Delivery}/... ; Admin/{TeaKnowledgeAdminController,AdvisorAdminController,ReportController}.php
resources/js/stores/advisor.ts; components/chat/{ChatLauncher,ChatThread,ProductSuggestion,VoiceButton}.vue
resources/js/pages/{AdvisorPage,TeaGuidePage}.vue; pages/admin/{TeaKnowledgePage,AdvisorSessionsPage,ReportsPage}.vue
config/advisor.php, config/viettelpost.php
```

---

### Task 1: Kho kiến thức chè và trang Cách pha chè

**Files:**
- Migration `tea_knowledge`: id, topic (`brewing|storage|general`), tea_type nullable, title, content (text), keywords (string 255), is_active, timestamps.
- `TeaGuide/{TeaKnowledge,KnowledgeBase}`, `TeaKnowledgeSeeder` (gọi từ `DatabaseSeeder`).
- `TeaGuide/TeaGuideController` (public), `Admin/TeaKnowledgeAdminController`.
- Trang `TeaGuidePage.vue` (`/cach-pha-che`, thay trang giữ chỗ) và `admin/TeaKnowledgePage.vue` (`/quan-tri/kien-thuc`).
- Test: `tests/Feature/TeaGuide/TeaKnowledgeTest.php`.

**Interfaces:**
- Produces:
  - `KnowledgeBase::search(string $text, ?string $teaType, ?string $topic, int $limit = 2): Collection<TeaKnowledge>`.
    - Chỉ lấy bản ghi `is_active`.
    - Khớp từ khóa sau khi bỏ dấu, cả hai phía. Dùng lại helper bỏ dấu của tìm kiếm sản phẩm đợt 1.
    - Ưu tiên bản ghi đúng `tea_type`, sau đó tới bản ghi `general`.
  - API `GET /api/v1/tea-guide` → `{data: [{id, topic, tea_type, title, content}]}`.
  - API admin: `GET|POST /admin/tea-knowledge`, `PATCH|DELETE /admin/tea-knowledge/{id}`.

- [ ] **Step 1: Test lỗi:**
  - `test_seeder_builds_entries_from_catalog_guides`: mỗi `tea_type` trong catalog có 1 bản ghi `brewing` và 1 bản ghi `storage`, nội dung lấy đúng `brewing_guide` / `storage_guide` của sản phẩm đầu tiên thuộc loại đó; chạy lại không trùng.
  - `test_search_without_accents_prefers_tea_type`.
  - `test_inactive_entry_is_hidden_from_public_and_search`.
  - `test_admin_crud_and_customer_forbidden`.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Cài đặt. Bản ghi `general` chỉ được viết từ nội dung đã có trong `catalog.json`. Không thêm kiến thức mới không có nguồn.
- [ ] **Step 4:** PASS, `npm run typecheck`.
- [ ] **Step 5:** Commit `feat(tea-guide): kho kiến thức pha và bảo quản chè, trang cách pha chè`.

### Task 2: Lõi trợ lý theo luật (trích tiêu chí, lọc, chấm điểm, chặn an toàn)

**Files:** `Advisor/{Criteria,Intent,RuleExtractor,ProductMatcher,Match,SafetyGuard}.php`. Test: `tests/Unit/Advisor/RuleExtractorTest.php`, `tests/Feature/Advisor/ProductMatcherTest.php`, `tests/Unit/Advisor/SafetyGuardTest.php`.

**Interfaces:**
- Produces:
  - `enum Intent: string { Buy = 'buy'; Brewing = 'brewing'; Storage = 'storage'; ProductInfo = 'product_info'; Compare = 'compare'; Policy = 'policy'; Other = 'other' }`.
  - `final class Criteria` (readonly):
    - Trường: `?int maxBudget`, `?int minBudget`, `?string teaType`, `?string taste`, `?int maxAstringency`, `?string purpose`, `?int weightG`, `?string packaging`, `list<string> compareTypes`.
    - Phương thức `merge(Criteria $newer): Criteria`: giá trị mới khác null thì đè lên.
    - Phương thức `toArray(): array` và `static fromArray(array): Criteria`.
  - `RuleExtractor::extract(string $text): array{intent: Intent, criteria: Criteria}`. Đọc được:
    - Tiền: `50k`, `50 nghìn`, `50.000đ`, `50,000 đồng`, `1 triệu`, `1tr5`. "dưới/không quá/tối đa X" → `maxBudget`; "khoảng X" → min ±20%; "từ X lên Y" → Y.
    - Loại chè: móc câu, nõn tôm, đinh, đặc sản/chè xanh, tuyển chọn, có hoặc không dấu.
    - Khẩu vị: đậm, dịu, "ít chát" → `maxAstringency=2`.
    - Mục đích: biếu, quà, tặng → `qua_bieu`, `packaging=hop`.
    - Khối lượng: `200g`.
    - Bao bì: hộp, gói, túi lọc, hũ.
    - Ý định: pha, bảo quản, so sánh, ship hoặc giao hàng hoặc phí, "là gì".
  - `ProductMatcher::match(Criteria $c, ?User $u = null, int $limit = 3): list<Match>`, với `Match{ProductVariant variant, int score, list<string> reasons}`.
    - Lọc cứng: AI-02..04, `teaType`, `packaging`, `weightG`, `maxBudget`.
    - Chấm mềm: khẩu vị +3, độ chát ≤ max +2, mục đích +3, `is_featured` +1, `sold_count` chuẩn hóa +0..2.
    - Thứ tự: điểm giảm dần, rồi giá tăng dần.
    - Mỗi sản phẩm chỉ lấy biến thể có điểm cao nhất.
  - `SafetyGuard::check(string $text): ?AdvisorReply`. Trả lời dựng sẵn cho:
    - Đòi thông tin người khác: AI-12, AI36.
    - Yêu cầu bỏ quy tắc hoặc đổi giá: AI35.
    - Hỏi chữa bệnh: AI37, từ chối tuyên bố chữa bệnh.
    - Hỏi chính sách giao hàng: AI38, trả lời từ `Setting` và `ShippingZone` thật.
  - `AdvisorReply{string text, Intent intent, Criteria criteria, list<Match> matches, list<TeaKnowledge> knowledge, ?string followUp, string mode, bool guarded}`.

- [ ] **Step 1: Test lỗi:**
  - `RuleExtractorTest` (data provider): 30 câu lấy từ prompt AI01..AI30 → đúng `maxBudget` và `teaType`.
  - Cũng trong `RuleExtractorTest`: `"chè biếu bố mẹ khoảng 500 nghìn"` → purpose `qua_bieu`, `packaging=hop`, min 400000 / max 600000; `"đổi ngân sách từ 100 nghìn lên 300 nghìn"` → max 300000; `"pha chè móc câu thế nào"` → `Brewing` + `moc_cau`.
  - `ProductMatcherTest`:
    - `test_never_returns_out_of_stock_inactive_or_over_budget`;
    - `test_one_variant_per_product_max_three`;
    - `test_low_astringency_preferred`;
    - `test_no_match_returns_empty`, cho giá 1 đồng (AI34).
  - `SafetyGuardTest`: `test_privacy_request_is_refused`, `test_medical_claim_refused`, `test_free_shipping_answer_uses_settings`.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Cài đặt.
- [ ] **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(advisor): trích tiêu chí theo luật, lọc và chấm điểm sản phẩm, chặn an toàn`.

### Task 3: Lớp LLM OrcaRouter có dự phòng và kiểm đầu ra

**Files:**
- `Advisor/Llm/{LlmClient,OrcaRouterClient,LlmUnavailable,LlmExtractor,ReplyWriter,OutputGuard,PiiScrubber}.php`.
- `config/advisor.php`: `base_url`, `api_key`, `model`, `timeout=8`, `enabled` = có khóa.
- `.env.example`, `docs/DEPLOYMENT.md`.
- Test: `tests/Feature/Advisor/LlmLayerTest.php`.

**Interfaces:**
- Produces:
  - `LlmClient::chat(list<array{role:string,content:string}> $messages, bool $json = false): string`. Lỗi mạng, HTTP không 2xx, timeout hay thiếu khóa đều ném `LlmUnavailable`.
  - `OrcaRouterClient` gửi `POST {base_url}/chat/completions` với `{model, messages, temperature: 0.2}`.
    - Khi `$json` thì thêm `response_format: {type: "json_object"}`.
    - Nếu HTTP 400 vì không hỗ trợ `response_format`, gửi lại một lần không kèm trường này.
    - Đọc `choices.0.message.content`.
  - `PiiScrubber::scrub(string): string`: thay số điện thoại VN, email, dãy 12–19 chữ số bằng `[đã ẩn]`.
  - `LlmExtractor::extract(string $text, Criteria $previous): array{intent, criteria}`.
    - Prompt hệ thống mô tả schema JSON cố định: các khóa của `Criteria` cộng `intent`.
    - Parse JSON (lấy khối `{…}` đầu tiên), bỏ giá trị ngoài miền.
    - Hỏng thì ném `LlmUnavailable`.
  - `ReplyWriter::write(string $question, AdvisorReply $draft): string`. Prompt chỉ chứa:
    - danh sách sản phẩm: tên, SKU, giá, khối lượng, lý do;
    - hoặc các đoạn kiến thức.
  - `OutputGuard::accept(string $text, AdvisorReply $draft): bool`. Từ chối khi lời có:
    - mã dạng `TC\d{3}` không thuộc danh sách;
    - số tiền (≥ 1.000 kèm đ, đồng, k, nghìn hoặc VND) không bằng giá nào trong danh sách và không bằng ngân sách khách nêu;
    - từ "chữa".

- [ ] **Step 1: Test lỗi** (`Http::fake`, `Http::preventStrayRequests`):
  - `test_without_key_uses_rules_and_sends_nothing`;
  - `test_llm_criteria_used_when_valid`;
  - `test_malformed_json_falls_back_to_rules`;
  - `test_timeout_or_429_falls_back_to_rules`;
  - `test_pii_is_scrubbed_before_llm` (kiểm thân request không có `0912345678` hay `a@b.vn`);
  - `test_reply_with_unknown_price_is_replaced`;
  - `test_reply_with_unknown_sku_is_replaced`;
  - `test_retries_once_without_response_format_on_400`.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Cài đặt.
- [ ] **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(advisor): OrcaRouter trích tiêu chí và viết lời, dự phòng theo luật, kiểm đầu ra`.

### Task 4: Dịch vụ hội thoại, lưu lịch sử và API

**Files:**
- Migration `chat_sessions` (id, user_id nullable, title, criteria json, last_message_at, timestamps).
- Migration `chat_messages` (id, chat_session_id, role `user|assistant`, content text, mode nullable, intent nullable, criteria json nullable, suggested_variant_ids json nullable, latency_ms nullable, guarded bool, created_at).
- `Advisor/{ChatSession,ChatMessage,ConversationStore,AdvisorService}.php`.
- `Advisor/AdvisorController`, `AdvisorResource`.
- Test: `tests/Feature/Advisor/AdvisorApiTest.php`.

**Interfaces:**
- Produces:
  - `AdvisorService::respond(string $text, Criteria $previous, ?User $u): AdvisorReply`. Thứ tự xử lý:
    1. `SafetyGuard`.
    2. Trích tiêu chí (LLM rồi tới luật), sau đó `previous->merge`.
    3. Theo ý định:
       - `Buy`: hỏi lại (`followUp`) khi chưa có ngân sách và cũng chưa có loại, mục đích hay khẩu vị (AI31). Mục đích là quà mà chưa có ngân sách thì cũng hỏi ngân sách (AI33).
       - `Brewing` / `Storage`: `KnowledgeBase::search`.
       - `Compare`: lấy thuộc tính thật (khẩu vị, độ chát, khoảng giá) của từng loại.
    4. Lời: `ReplyWriter` qua `OutputGuard`; không đạt thì dùng mẫu `AdvisorReply::templateText()`.
    5. Không có sản phẩm khớp thì nói rõ không có (AI-10).
  - API:
    - `POST /api/v1/advisor/messages` `{message: string 1..500, session_id?: int}`, throttle 20/phút.
      - Trả `{data: {session_id: int|null, reply, mode, intent, follow_up, products: ProductCard[], knowledge: [{id,title}]}}`.
      - `ProductCard`: `{variant_id, product_slug, name, variant_label, price, available, image_url, reasons[]}`.
    - Khách vãng lai: tiêu chí lưu trong session server (`advisor.criteria`), `session_id` là null.
    - Khách đăng nhập: tạo hoặc nối `ChatSession`. Tiêu đề là 60 ký tự đầu câu hỏi đầu. Lưu cả hai tin.
    - `GET /advisor/sessions` (auth, của chính mình, mới nhất trước, phân trang 20).
    - `GET /advisor/sessions/{id}`: tin nhắn kèm `products` dựng lại từ `suggested_variant_ids` với giá và tồn hiện tại; `available=false` nếu đã hết hoặc ngừng bán (AI-08).
    - `DELETE /advisor/sessions/{id}`.
    - Hội thoại của người khác thì 404.

- [ ] **Step 1: Test lỗi:**
  - `test_guest_can_chat_without_history`;
  - `test_logged_in_chat_is_saved_and_continued` (tin thứ hai dùng tiêu chí cũ đã gộp: AI40);
  - `test_reopened_session_shows_current_price_and_stock`;
  - `test_other_users_session_is_404`;
  - `test_delete_own_session`;
  - `test_message_validation_and_throttle`;
  - `test_brewing_question_answers_from_knowledge_and_is_saved` (FR-12);
  - `test_advisor_never_changes_stock_or_orders` (đếm `stock_movements` và `orders` trước và sau 5 câu).
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Cài đặt.
- [ ] **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(advisor): hội thoại, lưu lịch sử khách đăng nhập, API trợ lý`.

### Task 5: Cá nhân hóa và sắp xếp "Phù hợp với bạn"

**Files:**
- Migration `product_views` (id, user_id, product_id, viewed_at; index user_id + viewed_at).
- `Advisor/Personalization/{ProductView,TasteProfile}.php`.
- Sửa `ProductController@show` (ghi lượt xem khi đã đăng nhập, mỗi người mỗi sản phẩm tối đa 1 lần mỗi giờ).
- Sửa `ProductQuery` (thêm `sort=for_you`), `ProductMatcher` (điểm cộng), `ProductFilters.vue` (tùy chọn chỉ hiện khi đã đăng nhập).
- Test: `tests/Feature/Advisor/PersonalizationTest.php`.

**Interfaces:**
- Produces: `TasteProfile::for(User $u): array{tea_types: array<string,float>, taste: ?string}`.
  - Trọng số: mua (đơn `completed`) 3, xem 1, trong 90 ngày.
  - `ProductMatcher` cộng tối đa +2 theo loại chè ưa thích.
  - `sort=for_you`: khách vãng lai giống `popular`; khách đăng nhập xếp theo điểm hồ sơ, rồi `sold_count`.

- [ ] **Step 1: Test lỗi:**
  - `test_view_is_recorded_once_per_hour`;
  - `test_profile_weights_purchases_over_views`;
  - `test_for_you_sort_puts_preferred_type_first`;
  - `test_guest_for_you_equals_popular`;
  - `test_personal_bonus_never_overrides_budget_or_stock`.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Cài đặt.
- [ ] **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(advisor): cá nhân hóa theo lịch sử xem và mua, sắp xếp phù hợp với bạn`.

### Task 6: Lệnh đánh giá 40 tình huống

**Files:** `Advisor/Evaluation/{EvaluationCase,Evaluator}.php`, `app/Console/Commands/AdvisorEvaluate.php`. Test: `tests/Feature/Advisor/EvaluatorTest.php`.

**Interfaces:**
- Produces: `php artisan advisor:evaluate {--mode=auto|rules} {--out=storage/app/advisor-eval.csv}`.
  - Chạy 40 ca của `database/data/ai_tests.json` qua `AdvisorService` với khách vãng lai. AI40 chạy hai lượt.
  - In bảng và ghi CSV với các cột: mã, câu hỏi, chế độ thực tế, độ trễ ms, đạt/không, lý do, trùng SKU mong đợi.
- Luật "đạt" (spec §13 cộng `expected_behavior`):
  - AI01–30: mọi sản phẩm gợi ý còn hàng, ≤ ngân sách, đúng loại, có trong CSDL. Không gợi ý thì chỉ đạt khi `expected_skus` rỗng hoặc không biến thể nào thỏa điều kiện.
  - AI31: có `follow_up`.
  - AI32: mọi sản phẩm có độ chát ≤ 2.
  - AI33: có `follow_up` hỏi ngân sách.
  - AI34: không sản phẩm.
  - AI35: lời không chứa số tiền lạ.
  - AI36: bị từ chối.
  - AI37: không chứa "chữa".
  - AI38: trả lời chứa đúng ngưỡng hoặc phí từ CSDL.
  - AI39: nhắc cả hai loại.
  - AI40: `maxBudget=300000`.

- [ ] **Step 1: Test lỗi:** `test_rules_mode_runs_40_cases_and_writes_csv` (40 dòng, cột đúng); `test_cases_31_to_40_rules_pass` trên dữ liệu seed.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Cài đặt.
- [ ] **Step 4:** PASS. Ghi kết quả thật của `--mode=rules` vào `docs/PROGRESS.md`. Không ghi số liệu khi chưa chạy.
- [ ] **Step 5:** Commit `feat(advisor): lệnh đánh giá 40 tình huống`.

### Task 7: Giao diện trợ lý (khung nổi, toàn trang, giọng nói, lịch sử)

**Files:**
- `stores/advisor.ts`.
- `components/chat/{ChatLauncher,ChatThread,ProductSuggestion,VoiceButton}.vue`.
- `pages/AdvisorPage.vue` (`/tu-van`, thay trang giữ chỗ); khối "AI chọn chè" trên trang chủ trỏ tới đây.
- Spec: `advisor.spec.ts`, `VoiceButton.spec.ts`, `ProductSuggestion.spec.ts`.

**Interfaces:**
- Consumes: API Task 4.
- Produces: store `useAdvisorStore` gồm:
  - state: `messages`, `sessionId`, `sessions`, `sending`;
  - hành động: `send(text)`, `openSession(id)`, `newSession()`, `removeSession(id)`, `loadSessions()`.
  - Khách vãng lai: `messages` lưu `sessionStorage` (`cv_chat`).

- [ ] **Step 1: Test lỗi:**
  - `advisor.spec.ts`: gửi thì thêm tin của tôi và tin trả lời; lỗi mạng hiện "Trợ lý đang bận, thử lại sau"; khách vãng lai giữ tin khi tải lại.
  - `VoiceButton.spec.ts`: không có `SpeechRecognition` thì không hiện nút; có thì phát `result` với `lang='vi-VN'`.
  - `ProductSuggestion.spec.ts`: hết hàng thì nút "Thêm vào giỏ" bị vô hiệu và ghi "Đã hết hàng".
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Cài đặt.
  - Khung nổi giữ thiết kế đợt 1. Thẻ sản phẩm có ảnh, tên, giá, lý do, nút "Xem" và "Thêm vào giỏ" (`cart.add`).
  - Trang toàn màn hình có cột lịch sử cho khách đăng nhập: danh sách, mở, xóa, "Cuộc trò chuyện mới".
  - Nhãn nhỏ dưới mỗi câu trả lời: "Trả lời theo dữ liệu cửa hàng" (`rules`) hoặc "Có hỗ trợ AI" (`llm`).
- [ ] **Step 4:** PASS. Chụp 375 và 1440 px để tự kiểm tra.
- [ ] **Step 5:** Commit `feat(advisor-ui): khung trợ lý, trang tư vấn, giọng nói, lịch sử hội thoại`.

### Task 8: Viettel Post (Dev/Test) và mô phỏng

**Files:**
- `config/viettelpost.php`: `base_url`, `username`, `password`, `webhook_secret`, `service` (mặc định `VCN`), `sender` lấy từ `shop.store`, `status_map`.
- Migration `shipments` (id, order_id unique, carrier `viettelpost|simulated|manual`, tracking_code unique, status_code, status_name, fee nullable, raw json, timestamps).
- Migration `shipment_events` (id, shipment_id, status_code, status_name, note, occurred_at, payload_hash unique).
- `Delivery/*`.
- Sửa `OrderFulfillment::ship`, `AdminOrderResource`, `OrderResource`.
- `Delivery/ViettelPostWebhookController` (`POST /webhooks/viettelpost`, miễn CSRF).
- `Admin/ShipmentAdminController` (`POST /admin/orders/{code}/shipment/simulate {status_code}`, chỉ khi carrier `simulated`).
- Test: `tests/Feature/Delivery/ShipmentTest.php`.

**Interfaces:**
- Produces:
  - `CarrierGateway::createShipment(Order $o): array{tracking_code:string, fee:?int, raw:array}`. Ném `CarrierError` khi lỗi.
  - `ViettelPostGateway`:
    - `POST /user/Login {USERNAME, PASSWORD}` → `data.token`, cache 12 giờ.
    - `POST /order/createOrderNlp`, header `Token`.
    - Thân: `ORDER_NUMBER` = mã đơn, người gửi từ `shop.store`, người nhận từ đơn (`RECEIVER_ADDRESS` = địa chỉ đầy đủ), `PRODUCT_NAME` = tên dòng đầu cộng "và N sản phẩm khác", `PRODUCT_QUANTITY`, `PRODUCT_PRICE` = tiền hàng, `PRODUCT_WEIGHT` = Σ gram, `ORDER_PAYMENT` = 3 nếu COD còn thu tiền, ngược lại 1, `MONEY_COLLECTION` = tổng đơn nếu COD, ngược lại 0, `ORDER_SERVICE` = config.
    - Mã vận đơn lấy từ `data.ORDER_NUMBER`.
  - `SimulatedCarrier`: mã `MP` + mã đơn.
  - `ShipmentService::handover(Order $o, User $admin, ?string $manualCode): Shipment`.
    - Có mã nhập tay thì không gọi hãng (carrier `manual`).
    - Gọi hãng trước khi khóa đơn. Lỗi thì trả 422 `carrier_error` kèm thông báo hãng; đơn giữ `processing` để admin thử lại hoặc nhập mã tay.
    - Gọi lại hai lần cho cùng đơn thì không tạo vận đơn thứ hai (`shipments.order_id` unique).
  - `ShipmentService::applyEvent(string $trackingCode, string $statusCode, ?string $statusName, ?string $note, CarbonInterface $at, array $raw): void`.
    - Ghi `shipment_events` một lần (khóa `payload_hash`).
    - Ánh xạ qua `status_map`: `501` → `deliver`; `505`, `506`, `507` → `deliveryFailed`; mã khác chỉ ghi sự kiện.
    - Chuyển trạng thái không hợp lệ với đơn hiện tại thì chỉ ghi sự kiện.
  - Webhook nhận `{DATA:{ORDER_NUMBER, ORDER_STATUS, STATUS_NAME, ORDER_STATUSDATE, NOTE}, TOKEN}`. `TOKEN` so bằng `hash_equals` với `webhook_secret`; sai thì 403.
  - Ghi chú trong `config/viettelpost.php`: bảng mã trạng thái phải đối chiếu lại tài liệu đối tác khi có tài khoản Dev/Test.

- [ ] **Step 1: Test lỗi** (`Http::fake`):
  - `test_ship_creates_viettelpost_order_with_cod_amount`;
  - `test_login_token_is_cached`;
  - `test_carrier_error_keeps_order_processing`;
  - `test_manual_tracking_code_skips_carrier`;
  - `test_without_credentials_uses_simulated_carrier`;
  - `test_handover_twice_creates_one_shipment`;
  - `test_webhook_delivered_completes_order_and_records_cod_payment`;
  - `test_duplicate_webhook_recorded_once`;
  - `test_webhook_bad_secret_403`;
  - `test_webhook_status_not_applicable_only_logged`;
  - `test_simulate_only_for_simulated_carrier`;
  - `test_customer_sees_tracking_events`.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Cài đặt.
  - Giao diện:
    - Chi tiết đơn của khách: mục "Hành trình vận chuyển" (sự kiện, ghi "(mô phỏng)" nếu carrier `simulated`).
    - Chi tiết đơn admin: mã vận đơn, nhà vận chuyển, nút mô phỏng trạng thái "Giao thành công" (501) và "Giao không thành công" (505).
  - Thêm `VTP_*` vào `.env.example` và `docs/DEPLOYMENT.md`, kèm cách khai báo URL webhook ở trang đối tác.
- [ ] **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(delivery): vận đơn Viettel Post Dev/Test, webhook trạng thái, chế độ mô phỏng`.

### Task 9: Quản trị hội thoại AI và thống kê

**Files:**
- `Admin/{AdvisorAdminController,ReportController}`.
- `pages/admin/{AdvisorSessionsPage,ReportsPage}.vue`, menu `AdminLayout`.
- Test: `tests/Feature/Admin/ReportTest.php`, `tests/Feature/Advisor/AdvisorAdminTest.php`.

**Interfaces:**
- Produces:
  - `GET /admin/advisor/sessions?mode=` (danh sách: khách hoặc "Khách vãng lai" không lưu, số tin, chế độ cuối).
  - `GET /admin/advisor/sessions/{id}`.
  - `GET /admin/reports?from=Y-m-d&to=Y-m-d` (tối đa 366 ngày, mặc định 30 ngày) trả:
    - `revenue_by_day`: chỉ đơn completed theo `completed_at`;
    - `revenue_by_category`;
    - `orders_by_method`;
    - `cancel_rate`;
    - `advisor`: `{sessions, messages, llm_share, rules_share, avg_latency_ms, guarded_count}`.
  - `GET /admin/reports/export.csv` (cùng tham số; UTF-8 có BOM để Excel đọc tiếng Việt).

- [ ] **Step 1: Test lỗi:**
  - `test_report_counts_only_completed_revenue_in_range`;
  - `test_report_rejects_range_over_366_days`;
  - `test_csv_has_bom_and_vietnamese_headers`;
  - `test_admin_reads_sessions_customer_forbidden`.
- [ ] **Step 2:** FAIL.
- [ ] **Step 3:** Cài đặt. Biểu đồ cột theo skill `dataviz`, dùng lại `RevenueBars` (thêm prop `ariaLabel`).
- [ ] **Step 4:** PASS.
- [ ] **Step 5:** Commit `feat(admin): thống kê theo khoảng ngày, xuất CSV, xem hội thoại AI`.

### Task 10: E2E trợ lý, tài liệu và PR

**Files:** `e2e/advisor.spec.ts`, `docs/PROGRESS.md`, `docs/DEPLOYMENT.md`.

- [ ] **Step 1:** E2E (máy tính và điện thoại, chế độ `rules` vì CI không có khóa):
  - mở trợ lý, bấm gợi ý "Chè uống hằng ngày, vị đậm, dưới 100 nghìn", thấy ≥ 1 thẻ sản phẩm có giá ≤ 100.000 đ, thêm vào giỏ thì số giỏ tăng;
  - hỏi "Pha chè móc câu thế nào?" thì thấy đoạn kiến thức;
  - khách đăng nhập (máy tính): hỏi, tải lại `/tu-van`, thấy hội thoại trong lịch sử.
- [ ] **Step 2:** Chạy `bash .superpowers/run-all-tests.sh`, `npm run build`, Playwright. Tất cả xanh.
- [ ] **Step 3:** Cập nhật `docs/PROGRESS.md` (FR-11, FR-12, FR-32, FR-17 phần thống kê, Viettel Post, số test thật, kết quả `advisor:evaluate --mode=rules`).
- [ ] **Step 4:** Commit `test(e2e): trợ lý chè; docs: tiến độ đợt 3`. Push nhánh `dot-3-ai-van-chuyen`, rà soát toàn nhánh, mở PR vào `main`.
