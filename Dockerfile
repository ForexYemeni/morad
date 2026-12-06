# ============================================
# Dockerfile — Medvion LMS (Laravel 12 + PHP 8.4)
# Render: Runtime = Docker, Plan = Free ($0)
# ============================================

# --- المرحلة 1: بناء أصول Vite ---
FROM node:20-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
RUN npm run build

# --- المرحلة 2: تطبيق PHP ---
FROM php:8.4-cli-bookworm

# امتدادات PHP المطلوبة لـ Laravel + PostgreSQL + Filament
RUN apt-get update && apt-get install -y \
    libpq-dev \
    libicu-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    libssl-dev \
    unzip \
    curl \
    git \
    && docker-php-ext-configure gd --with-jpeg --with-freetype \
    && docker-php-ext-install \
        pdo_pgsql \
        pgsql \
        intl \
        zip \
        gd \
        bcmath \
        opcache \
        pcntl \
        sockets \
    && rm -rf /var/lib/apt/lists/*

# OPcache — تسريع التنفيذ
COPY docker/opcache.ini /usr/local/etc/php/conf.d/opcache.ini

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    APP_ENV=production \
    APP_DEBUG=false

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

# نسخ الأصول المبناء من المرحلة الأولى (Vite)
COPY --from=assets /app/public/build public/build

# تهيئة مؤقتة لنشر أصول Filament + package discover (بدون .env نهائي)
RUN cp .env.example .env \
    && php artisan key:generate --force \
    && php artisan package:discover --ansi \
    && php artisan filament:assets \
    && php artisan storage:link \
    && rm -f .env \
    && rm -rf bootstrap/cache/*.php storage/framework/cache/* storage/framework/sessions/* storage/framework/views/* storage/logs/* 2>/dev/null || true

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
    && chmod -R 775 storage bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# سكربت بدء التشغيل
COPY docker-entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Render يحقن $PORT (عادة 10000)
EXPOSE 10000

HEALTHCHECK --interval=60s --timeout=5s --start-period=30s --retries=3 \
    CMD curl -fsS "http://127.0.0.1:${PORT:-10000}/" >/dev/null || exit 1

ENTRYPOINT ["entrypoint.sh"]
