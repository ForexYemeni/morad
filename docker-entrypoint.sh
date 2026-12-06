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
if [ -n "$DATABASE_URL" ]; then
    export DB_CONNECTION="${DB_CONNECTION:-pgsql}"
fi

echo "==> اكتشاف الحزم..."
php artisan package:discover --ansi || echo "تحذير: فشل package:discover"

echo "==> نشر أصول Filament..."
php artisan filament:assets || echo "تحذير: فشل نشر الأصول"

echo "==> تشغيل الترحيلات..."
if ! php artisan migrate --force; then
    echo "خطأ فادح: فشل الترحيل — تحقق من DATABASE_URL / DB_* وصلاحيات القاعدة"
    exit 1
fi

echo "==> التحقق من الجداول الحرجة..."
php artisan migrate:status >/dev/null 2>&1 || true
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$required = ["users","courses","payments","payment_wallets","health_articles","enrollments"];
$missing = [];
foreach ($required as $t) {
    if (!Illuminate\Support\Facades\Schema::hasTable($t)) { $missing[] = $t; }
}
if ($missing) {
    fwrite(STDERR, "جداول مفقودة: ".implode(", ", $missing)."\n");
    exit(1);
}
echo "جميع الجداول الحرجة موجودة.\n";
' || {
    echo "خطأ فادح: جداول مفقودة بعد الترحيل"
    exit 1
}

echo "==> بذر البيانات الأولية (أدوار + مدير + دورة التمريض)..."
php artisan db:seed --force || echo "تحذير: فشل البذر"

echo "==> تجهيز الكاش..."
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true
php artisan storage:link || true

PORT="${PORT:-10000}"
# عمال متعددون: php -S بخيط واحد يعطل الويب هوك أثناء أي طلب (Livewire poll)
# ويسبّب deadlock للاختبار الذاتي (cURL 28)
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-8}"
echo "==> تشغيل الخادم على المنفذ ${PORT} (workers=${PHP_CLI_SERVER_WORKERS})..."
exec php artisan serve --host=0.0.0.0 --port="${PORT}"
