#!/bin/sh
set -e
cd /app
# Bộ nhớ đệm cấu hình, route, view được tạo lúc khởi động để đọc đúng biến môi trường.
php artisan config:cache
php artisan route:cache
php artisan view:cache
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
  php artisan migrate --force
fi
exec frankenphp run --config /etc/frankenphp/Caddyfile
