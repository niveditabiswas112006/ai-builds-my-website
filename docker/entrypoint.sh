#!/usr/bin/env bash
set -e

PORT_VALUE="${PORT:-8080}"

sed -i "s/Listen 80/Listen ${PORT_VALUE}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT_VALUE}>/g" /etc/apache2/sites-available/000-default.conf

chown -R www-data:www-data storage bootstrap/cache

if [ -n "${APP_KEY:-}" ]; then
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

if [ -n "${DB_HOST:-}" ] || [ "${DB_CONNECTION:-}" = "sqlite" ]; then
    php artisan migrate --force || true
fi

exec apache2-foreground
