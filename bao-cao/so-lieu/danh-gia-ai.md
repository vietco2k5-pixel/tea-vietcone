# Đánh giá trợ lý AI (40 tình huống)

Bộ tình huống: `database/data/ai_tests.json` (AI01–AI40). Lệnh: `php artisan advisor:evaluate --mode=<chế độ> --out=<tệp CSV>`.

## Chế độ theo luật (`--mode=rules`)

- Tệp chi tiết: `danh-gia-ai-rules.csv`.
- Môi trường: máy phát triển trong môi trường đám mây, PHP 8.4, SQLite, CSDL dựng bằng `php artisan migrate:fresh --seed` (đủ dữ liệu mẫu gồm 100 đơn hàng), không đặt khóa OrcaRouter.
- Thời điểm: 08:52 20/12/2026 (giờ Việt Nam), nhánh `dot-4-kiem-thu`.
- Kết quả: đạt 40/40 tình huống. Độ trễ xử lý trung vị 2 ms, lớn nhất 29 ms (thời gian chạy bộ luật và truy vấn SQLite, không gồm mạng).
- Trùng SKU với danh sách mong đợi: 26 tình huống có danh sách SKU mong đợi, 18 tình huống khớp hoàn toàn. Các tình huống còn lại vẫn đạt vì mọi gợi ý thỏa điều kiện (đúng loại, trong ngân sách, còn hàng); thứ tự khác do bộ luật ưu tiên điểm phù hợp, số đã bán rồi giá.

## Chế độ có mô hình ngôn ngữ (`--mode=auto`, OrcaRouter `orcarouter/free`)

Chưa chạy. Lý do: môi trường chạy kiểm thử chưa có khóa OrcaRouter (yêu cầu tới `api.orcarouter.ai` trả 401 "Invalid API key" lúc 08:52 20/12/2026). Sẽ chạy khi khóa được đặt làm Network secret của môi trường, hoặc người dùng chạy trên máy có khóa:

```
php artisan advisor:evaluate --mode=auto --out=bao-cao/so-lieu/danh-gia-ai-llm.csv
```
