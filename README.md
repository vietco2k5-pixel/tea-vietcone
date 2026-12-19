# Chè Việt Tân Cương

Website thương mại điện tử kinh doanh chè Tân Cương Thái Nguyên, tích hợp AI Chatbot tư vấn và gợi ý sản phẩm. Đồ án tốt nghiệp — Hoàng Quốc Việt (CNTT K22I, ICTU).

- Backend: Laravel 13 (REST API `/api/v1`, Sanctum), MySQL/TiDB.
- Frontend: Vue 3 SPA, Vue Router, Pinia, Tailwind CSS 4, Vite.
- Triển khai: Vercel Container Runtime (FrankenPHP) + TiDB Cloud. Xem [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

## Chạy trên máy

```bash
composer install && npm ci
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm run dev   # cửa sổ 1
php artisan serve   # cửa sổ 2
```

Hoặc dùng Docker: `docker compose up -d --build`, rồi mở http://localhost:8080.

## Kiểm thử

```bash
php artisan test          # API và nghiệp vụ
vendor/bin/pint --test    # định dạng mã PHP
npm test                  # component Vue
npm run e2e               # Playwright (cần ứng dụng đang chạy)
```

Thiết kế: [docs/superpowers/specs](docs/superpowers/specs). Kế hoạch: [docs/superpowers/plans](docs/superpowers/plans).
