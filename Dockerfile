# ============================================================
# TNLL Explore — Railway hosting image (satu-satunya deployment)
#
# Stage 1: node:20-alpine — build aset Vue 3 + Vite
# Stage 2: php:8.3-fpm    — Laravel 12 di Nginx + PHP-FPM,
#          Supervisor menjalankan scheduler, queue worker,
#          dan Reverb (websocket chat).
#          PostgreSQL client 17 (pg_dump/pg_restore/psql)
#          disertakan untuk fitur backup & restore ke Neon.
# ============================================================

# ---------- Stage 1: frontend assets ----------
FROM node:20-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY vite.config.js ./
COPY scripts ./scripts
COPY resources ./resources
RUN npm run build

# ---------- Stage 2: application ----------
FROM php:8.3-fpm-bookworm

# System dependencies, Nginx, Supervisor, dan PostgreSQL client 17
# (pg_dump / pg_restore / psql harus kompatibel dengan Neon).
RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates curl gnupg lsb-release gettext-base \
        libpng-dev libjpeg-dev libfreetype6-dev \
        libonig-dev libxml2-dev libzip-dev libicu-dev libpq-dev \
        nginx supervisor \
    && curl -fsSL https://www.postgresql.org/media/keys/ACCC4CF8.asc \
        | gpg --dearmor -o /etc/apt/trusted.gpg.d/postgresql.gpg \
    && echo "deb http://apt.postgresql.org/pub/repos/apt $(lsb_release -cs)-pgdg main" \
        > /etc/apt/sources.list.d/pgdg.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client-17 \
    && rm -rf /var/lib/apt/lists/*

# PHP extensions — PostgreSQL only (tanpa pdo_mysql)
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_pgsql gd zip bcmath pcntl intl opcache \
    && docker-php-ext-enable opcache

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

# PHP dependencies (layer cache)
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist

# Application code
COPY . .

# Aset frontend hasil build stage 1 (bundle + service worker PWA di root)
COPY --from=frontend /app/public/build ./public/build
COPY --from=frontend /app/public/sw.js ./public/sw.js
COPY --from=frontend /app/public/workbox-*.js ./public/

# Autoloader final + Laravel package discovery
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi

# Konfigurasi hosting
COPY deploy/nginx.conf /etc/nginx/tnll.conf.template
COPY deploy/php.ini /usr/local/etc/php/conf.d/tnll.ini
COPY deploy/supervisord.conf /etc/supervisor/conf.d/tnll.conf
COPY deploy/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && rm -f /etc/nginx/sites-enabled/default \
    && ln -sf /etc/nginx/sites-available/tnll /etc/nginx/sites-enabled/tnll \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 8080

ENTRYPOINT ["entrypoint.sh"]
