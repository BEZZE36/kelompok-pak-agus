#!/bin/sh
set -e

cd /var/www/html

export PORT="${PORT:-8080}"

# Render konfigurasi Nginx dengan port yang diberikan Railway.
envsubst '${PORT}' < /etc/nginx/tnll.conf.template > /etc/nginx/sites-available/tnll

# Cache konfigurasi dengan env runtime (bukan saat build image).
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Migration aman & idempotent saat boot (tanpa seeding), lewat koneksi
# direct Neon — pooler tidak cocok untuk operasi schema/session-level.
php artisan migrate --database=pgsql_direct --force

# Warm public query and response caches
php artisan app:warm-public-cache || true

exec supervisord -c /etc/supervisor/supervisord.conf
