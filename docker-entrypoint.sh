#!/bin/sh
# ============================================
# سكربت بدء تشغيل حاوية منصة مهارة
# ============================================
set -e

cd /var/www/html

echo "==> تجهيز المجلدات..."
mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/app/private \
    storage/logs \
    bootstrap/cache

chmod -R 775 storage bootstrap/cache 2>/dev/null || true

echo "==> التحقق من المفتاح..."
if [ -z "$APP_KEY" ]; then
    echo "خطأ: APP_KEY غير محدد! أضفه في Render Environment Variables"
    exit 1
fi

echo "==> نشر أصول Filament (CSS/JS)..."
php artisan filament:assets || echo "تحذير: فشل نشر الأصول"

echo "==> تشغيل الترحيلات..."
php artisan migrate --force || {
    echo "تحذير: فشل الترحيل — تحقق من اتصال قاعدة البيانات (DATABASE_URL)"
}

echo "==> بذر البيانات (أدوار + مدير)..."
php artisan db:seed --force || echo "تحذير: فشل البذر"

echo "==> تجهيز الكاش الكامل (config + routes + views)..."
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true
php artisan storage:link || true

echo "==> تشغيل الخادم على المنفذ ${PORT:-10000}..."
exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
