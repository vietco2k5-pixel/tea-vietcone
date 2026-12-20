#!/bin/sh
set -e
cd /app
# Bộ nhớ đệm cấu hình, route, view được tạo lúc khởi động để đọc đúng biến môi trường.
php artisan config:cache
php artisan route:cache
php artisan view:cache
# Ảnh tải lên ở ổ "public" (chỉ dùng khi chạy thử bằng Docker trên máy).
php artisan storage:link >/dev/null 2>&1 || true
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  php artisan migrate --force
fi
# Nạp dữ liệu mẫu (sản phẩm, khách, đơn, phí ship, kiến thức chè). Các seeder không tạo trùng
# khi chạy lại, nhưng nên tắt biến này sau lần deploy đầu tiên.
if [ "${RUN_SEED:-false}" = "true" ]; then
  php artisan db:seed --force
fi
exec frankenphp run --config /etc/frankenphp/Caddyfile
