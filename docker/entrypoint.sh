#!/bin/sh
# 容器啟動時執行：設定 Apache 埠號、快取設定、跑 migration，第一次部署時建立測試資料
set -e

# Render 會透過 PORT 指定要聽的埠號
PORT="${PORT:-80}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Render 產生的隨機值沒有 base64: 前綴，這裡補上，Laravel 才認得
case "$APP_KEY" in
  base64:*) ;;
  "") echo "缺少 APP_KEY" >&2; exit 1 ;;
  *) export APP_KEY="base64:${APP_KEY}" ;;
esac

php artisan config:cache
php artisan route:cache
php artisan view:cache

# 讓管理員上傳的檔案（storage/app/public）可以從 /storage 網址讀到
php artisan storage:link --force || true

php artisan migrate --force

# 資料庫還沒有任何帳號時（第一次部署），寫入測試帳號、教室等資料
if [ "$(php artisan tinker --execute='echo \App\Models\User::count();' 2>/dev/null | tail -n 1)" = "0" ]; then
  echo "資料庫是空的，寫入測試資料"
  php artisan db:seed --force
fi

exec apache2-foreground
