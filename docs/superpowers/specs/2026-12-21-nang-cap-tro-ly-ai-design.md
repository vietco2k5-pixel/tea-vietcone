# Nâng cấp trợ lý AI: Agentic Harness + Contextual Hybrid RAG (21/12/2026)

Tài liệu tham khảo: `FEATURES_AGENTIC_AI_HARNESS_RAG.md` (hệ thống AI cho nhà hàng, PostgreSQL + FastAPI).
Bản này **viết lại cho nghiệp vụ bán chè Tân Cương** trên kiến trúc hiện có: Laravel 13 + Vue 3, CSDL TiDB (MySQL),
LLM qua OrcaRouter (tương thích OpenAI), thanh toán SePay (webhook `/webhooks/sepay`), deploy Vercel (container).
Không dựng thêm dịch vụ Python: toàn bộ harness chạy trong PHP để deploy một container như cũ.

## 1. Trước và sau

| Hạng mục | Trước | Sau |
|---|---|---|
| Vai trò AI | Trợ lý chọn chè chỉ đọc (trích tiêu chí → lọc sản phẩm → LLM viết lại lời) | Agent gọi công cụ (tool calling) có phạm vi quyền: tư vấn, tra chính sách, tính phí ship, xem giỏ, tra đơn, **đề xuất đặt hàng / hủy đơn** chờ khách xác nhận, chuyển quản trị duyệt khi rủi ro |
| Kho tri thức | Bảng `tea_knowledge`, khớp từ khóa | `kb_documents` + `kb_chunks` dựng sống từ sản phẩm, kiến thức chè và chính sách (phí ship, thanh toán SePay, đổi trả, hủy đơn, quyền hạn AI) |
| Truy xuất | Đếm từ khóa không dấu | **Hybrid**: BM25 tiếng Việt (bỏ dấu, stopword, bigram, nhân đôi trọng số tiêu đề) + vector (embedding Voyage AI `voyage-4`, input_type document/query, tùy chọn) + **Weighted RRF** + mở rộng đoạn liền kề |
| Contextual Retrieval | Không | Mỗi đoạn có phần đầu ngữ cảnh 2 dòng (xác định, hoặc LLM viết khi bật, có bộ kiểm cấm bịa số) + cache SHA-256 để không tốn quota khi dữ liệu không đổi |
| Ghi dữ liệu | AI không ghi gì | AI **không bao giờ ghi trực tiếp**: chỉ tạo `ai_action_requests`. Ghi đơn chỉ qua 2 cổng: khách bấm xác nhận, hoặc quản trị duyệt (HITL) |
| Thanh toán | Khách tự sang trang thanh toán | Đơn đặt qua chat chọn SePay → thẻ QR ngay trong khung chat, tự cập nhật khi webhook SePay báo tiền về |
| Trí nhớ | Gộp tiêu chí, không gửi lịch sử cho LLM | Gửi tối đa 24 tin gần nhất + neo câu hỏi đầu và tiêu chí đã biết; khách đăng nhập đọc toàn bộ lịch sử phiên từ CSDL |
| Quản trị | Xem hội thoại | Trang **Trung tâm AI**: hàng đợi duyệt, đồng bộ kho tri thức, nhật ký công cụ, chỉ số |

## 2. Vì sao không dùng pgvector

CSDL là TiDB (giao thức MySQL), test chạy SQLite. Vector lưu JSON trong `kb_chunks.embedding`, cosine tính trong PHP
(kho vài trăm đoạn nên đủ nhanh). Thiếu `VOYAGE_API_KEY` hoặc gọi embedding lỗi thì chỉ dùng BM25, không hỏng chat.

## 3. Công cụ và phạm vi quyền

| Công cụ | Scope | Cần đăng nhập | Việc làm |
|---|---|---|---|
| `search_knowledge` | read_kb | Không | Hybrid RAG trên chính sách + kiến thức chè |
| `search_products` | read_db | Không | Lọc sống (đang bán, còn hàng, ngân sách, loại, vị, độ chát, mục đích, bao bì) + xếp hạng RAG theo câu hỏi |
| `get_product_detail` | read_db | Không | Biến thể, giá, tồn, cách pha của một sản phẩm |
| `quote_shipping` | read_calc | Không | Phí giao theo tỉnh/thành và tiền hàng, ngưỡng miễn phí |
| `suggest_add_to_cart` | propose_client | Không | Thẻ "Thêm vào giỏ" để khách tự bấm (không ghi gì phía server) |
| `view_cart` | read_db | Có | Giỏ hàng của chính khách |
| `my_orders` | read_db | Có | Đơn của chính khách (chống IDOR: chỉ `user_id` đang đăng nhập) |
| `propose_order` | propose_write | Có | Tạo đề xuất đặt hàng (giá, phí ship, tổng, phương thức), kèm cờ HITL |
| `propose_cancel_order` | propose_write | Có | Đề xuất gửi yêu cầu hủy đơn của chính khách |

### Cổng ghi dữ liệu
1. `ActionGate::confirm()` – khách bấm xác nhận trên thẻ: đơn không dính cờ HITL → `PlaceOrder` (cùng transaction, giữ kho, Idempotency-Key `ai-action-{id}`), SePay thì tạo QR ngay.
2. `ActionGate::adminDecide()` – quản trị duyệt/từ chối đơn dính cờ HITL ở Trung tâm AI.
3. Thanh toán vẫn đi qua webhook SePay có sẵn (không thêm đường tắt "báo đã trả").

### Quy tắc HITL (bắt buộc quản trị duyệt)
- `high_value`: tổng đơn ≥ `AI_HITL_MAX_TOTAL` (mặc định 3.000.000 ₫)
- `bulk_quantity`: một dòng ≥ 10 gói hoặc tổng ≥ 20 gói (mua sỉ)
- `cod_high_value`: COD và tổng ≥ `AI_HITL_COD_MAX` (mặc định 1.500.000 ₫)
- `special_request`: ghi chú có xuất hóa đơn VAT/công ty, chiết khấu/giảm giá, in logo/khắc chữ, giao gấp/hẹn giờ

Hủy đơn qua chat tạo `CancellationRequest` như trang đơn hàng, nên vẫn do quản trị duyệt ở trang Yêu cầu hủy.

## 4. Guardrail
- Chặn sẵn (giữ `SafetyGuard`): OTP/mật khẩu, thông tin khách khác, đổi giá/bỏ quy tắc, hỏi chữa bệnh.
- `PromptShield`: gỡ thẻ giả (`<system>`, `<tool_call>`, `<|im_start|>`…), chặn mẫu vượt quyền (`reveal system prompt`, `SELECT * FROM`, `set price = 0`, "bạn là admin").
- `PiiScrubber` trước khi gửi LLM; công cụ không trả SĐT/địa chỉ đầy đủ.
- Bộ kiểm đầu ra: số tiền và mã SKU trong lời AI phải có trong dữ liệu công cụ trả về; không có chữ "chữa". Sai thì thay bằng lời dựng sẵn.
- Khách vãng lai gọi công cụ cần đăng nhập → công cụ trả `login_required`, giao diện hiện nút Đăng nhập.
- Mọi lần gọi công cụ ghi `ai_tool_logs` (tên, scope, tham số, kết quả tóm tắt, trạng thái, độ trễ).

## 5. Dự phòng
- Không có `ORCAROUTER_API_KEY`, OrcaRouter lỗi, hoặc model không hỗ trợ tool calling → chạy trợ lý theo luật cũ (`AdvisorService`)
  cộng định tuyến luật cho tra đơn và hỏi chính sách (vẫn dùng RAG). Chat không bao giờ chết vì LLM.

## 6. API mới
| Method | Path | Ghi chú |
|---|---|---|
| POST | `/api/v1/advisor/messages` | Giữ nguyên, thêm `cards` trong phản hồi |
| GET | `/api/v1/advisor/actions/{id}` | Trạng thái đề xuất + trạng thái thanh toán đơn (polling) |
| POST | `/api/v1/advisor/actions/{id}/confirm` | Cổng 1 |
| POST | `/api/v1/advisor/actions/{id}/dismiss` | Khách bỏ đề xuất |
| GET | `/api/v1/admin/ai/overview` | KPI, kho tri thức, nhật ký |
| GET | `/api/v1/admin/ai/actions` | Hàng đợi |
| POST | `/api/v1/admin/ai/actions/{id}/approve` · `/reject` | Cổng 2 |
| POST | `/api/v1/admin/ai/kb/sync` | Đồng bộ kho tri thức |

Lệnh: `php artisan ai:kb-sync [--contextualize] [--embed]`.

## 7. Biến môi trường mới
`AI_HARNESS_ENABLED` (mặc định true), `AI_HARNESS_TIMEOUT` (25), `AI_HARNESS_MAX_STEPS` (4),
`VOYAGE_API_KEY` (trống = tắt vector), `VOYAGE_EMBEDDING_MODEL` (voyage-4), `AI_EMBEDDING_DIMENSIONS` (512; Voyage nhận 256/512/1024/2048),
`AI_EMBEDDING_PROVIDER` (voyage | orcarouter, trống = voyage khi có khóa), `AI_EMBEDDING_MODEL` (chỉ cho orcarouter). Vector lưu kèm chữ ký `nhà cung cấp:model:số chiều`; đổi một trong ba thì lần đồng bộ sau tạo lại vector.
`AI_KB_CONTEXTUALIZE_LLM` (false), `AI_KB_AUTO_SYNC_MINUTES` (60), `AI_HITL_MAX_TOTAL`, `AI_HITL_COD_MAX`, `AI_HITL_LINE_QTY`, `AI_HITL_TOTAL_QTY`.
