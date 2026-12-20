# Đo tải nhẹ

- Địa chỉ: http://127.0.0.1:8000 (máy phát triển trong môi trường đám mây (4 vCPU), FrankenPHP v1.14.2 php-server, SQLite; không phải Vercel)
- Thời điểm: 07:33:33 20/12/2026 (giờ Việt Nam)
- Tham số: 10 kết nối đồng thời, 20 giây cho mỗi endpoint, chạy lần lượt bằng autocannon

| Endpoint | Đường dẫn | Số request | Request/giây | p50 (ms) | p97,5 (ms) | p99 (ms) | Tỉ lệ lỗi |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Trang chủ (SPA) | `/` | 1443 | 72.2 | 135 | 183 | 197 | 0,00 % |
| Danh sách sản phẩm | `/api/v1/products` | 1335 | 66.8 | 145 | 204 | 218 | 0,00 % |
| Tìm kiếm | `/api/v1/products?q=moc+cau` | 1435 | 71.8 | 137 | 185 | 197 | 0,00 % |
| Chi tiết sản phẩm | `/api/v1/products/che-moc-cau-gia-dinh` | 1457 | 72.9 | 135 | 180 | 194 | 0,00 % |
| Danh mục | `/api/v1/categories` | 1545 | 77.3 | 127 | 170 | 182 | 0,00 % |

Tỉ lệ lỗi gồm lỗi kết nối và phản hồi không phải 2xx. autocannon báo các phân vị p50, p97,5 và p99 (không có p95).
