# ============================================
# Dockerfile — منصة مهارة التعليمية (Laravel 12)
# ============================================

# --- المرحلة 1: بناء الأصول الأمامية (Vite/Tailwind) ---
FROM node:20-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN npm run build

# --- المرحلة 2: تطبيق PHP ---
FROM php:8.4-cli-bookworm

# امتدادات PHP المطلوبة
RUN apt-get update && apt-get install -y \
    libpq-dev \
    libicu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    unzip \
    curl \
    git \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install \
        pdo_pgsql \
        intl \
        zip \
        gd \
        bcmath \
        opcache \
        pcntl \
    && rm -rf /var/lib/apt/lists/*

# OPcache — تسريع التنفيذ
COPY docker/opcache.ini /usr/local/etc/php/conf.d/opcache.ini

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# تثبيت الحزم أولاً (طبقة مخزنة مؤقتاً)
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --optimize-autoloader \
    --no-scripts \
    --no-interaction \
    --no-progress

# نسخ المشروع
COPY . .

# نسخ الأصول المبناء من المرحلة الأولى
COPY --from=assets /app/public/build public/build

# نشر أصول Filament (CSS/JS) — تحتاج مفتاح مؤقت للبناء فقط
RUN cp .env.example .env 2>/dev/null || true \
    && php artisan key:generate --force 2>/dev/null || true \
    && php artisan filament:assets 2>/dev/null || true \
    && rm -f .env

# الصلاحيات والمجلدات المطلوبة
RUN mkdir -p \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        storage/framework/testing \
        storage/app/public \
        storage/app/private \
        storage/logs \
        bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# سكربت بدء التشغيل
COPY docker-entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# المنفذ الذي تحدده Render عبر متغير PORT
EXPOSE 10000

ENTRYPOINT ["entrypoint.sh"]
