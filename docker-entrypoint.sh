#!/bin/sh
# ============================================
# سكربت بدء تشغيل حاوية Medvion على Render
# ============================================
set -e

cd /var/www/html

echo "==> تجهيز المجلدات..."
mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/framework/testing \
    storage/app/private \
    storage/app/public \
    storage/logs \
    bootstrap/cache

chmod -R 775 storage bootstrap/cache 2>/dev/null || true

echo "==> التحقق من المفتاح..."
if [ -z "$APP_KEY" ]; then
    echo "خطأ: APP_KEY غير محدد!"
    echo "أضفه في Render → Environment Variables (ولّده بـ: php artisan key:generate --show)"
    exit 1
fi

# Render Postgres يعطي DATABASE_URL — Laravel يستخدم DB_URL
if [ -n "$DATABASE_URL" ] && [ -z "$DB_URL" ]; then
    export DB_URL="$DATABASE_URL"
fi
if [ -n "$DATABASE_URL" ] && [ -z "$DB_CONNECTION" ]; then
    export DB_CONNECTION="pgsql"
fi

echo "==> نشر أصول Filament..."
php artisan filament:assets || echo "تحذير: فشل نشر الأصول"

echo "==> تشغيل الترحيلات..."
php artisan migrate --force || {
    echo "تحذير: فشل الترحيل — تحقق من اتصال قاعدة البيانات (DATABASE_URL / DB_*)"
}

echo "==> بذر البيانات الأولية (أدوار + مدير + دورة التمريض)..."
php artisan db:seed --force || echo "تحذير: فشل البذر"

echo "==> تجهيز الكاش..."
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true
php artisan storage:link || true

PORT="${PORT:-10000}"
echo "==> تشغيل الخادم على المنفذ ${PORT}..."
exec php artisan serve --host=0.0.0.0 --port="${PORT}"
