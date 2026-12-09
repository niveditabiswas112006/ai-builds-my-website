#!/usr/bin/env bash
set -e

PORT_VALUE="${PORT:-8080}"

sed -i "s/Listen 80/Listen ${PORT_VALUE}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT_VALUE}>/g" /etc/apache2/sites-available/000-default.conf

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app/private storage/app/public bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Strip accidental surrounding double quotes if pasted into host UI
clean_var() {
    local val="$1"
    val="${val#\"}"
    val="${val%\"}"
    printf '%s' "$val"
}

export APP_NAME="$(clean_var "${APP_NAME:-AI Builds My Website}")"
export APP_ENV="$(clean_var "${APP_ENV:-production}")"
export APP_KEY="$(clean_var "${APP_KEY:-}")"
export APP_DEBUG="$(clean_var "${APP_DEBUG:-false}")"
export APP_URL="$(clean_var "${APP_URL:-}")"
export LOG_CHANNEL="$(clean_var "${LOG_CHANNEL:-stderr}")"
export SESSION_DRIVER="$(clean_var "${SESSION_DRIVER:-database}")"
export CACHE_STORE="$(clean_var "${CACHE_STORE:-database}")"
export QUEUE_CONNECTION="$(clean_var "${QUEUE_CONNECTION:-database}")"
export FILESYSTEM_DISK="$(clean_var "${FILESYSTEM_DISK:-local}")"
export DB_CONNECTION="$(clean_var "${DB_CONNECTION:-sqlite}")"
export DB_HOST="$(clean_var "${DB_HOST:-}")"
export DB_PORT="$(clean_var "${DB_PORT:-3306}")"
export DB_DATABASE="$(clean_var "${DB_DATABASE:-/var/www/html/database/database.sqlite}")"
export DB_USERNAME="$(clean_var "${DB_USERNAME:-}")"
export DB_PASSWORD="$(clean_var "${DB_PASSWORD:-}")"
export GEMINI_API_KEY="$(clean_var "${GEMINI_API_KEY:-}")"
export GEMINI_MODEL="$(clean_var "${GEMINI_MODEL:-gemini-3.5-flash-lite}")"
export GEMINI_BASE_URL="$(clean_var "${GEMINI_BASE_URL:-https://generativelanguage.googleapis.com/v1beta}")"
export WEB_SEARCH_PROVIDER="$(clean_var "${WEB_SEARCH_PROVIDER:-serper}")"
export WEB_SEARCH_API_KEY="$(clean_var "${WEB_SEARCH_API_KEY:-}")"
export WEB_SEARCH_ENDPOINT="$(clean_var "${WEB_SEARCH_ENDPOINT:-https://google.serper.dev/search}")"
export ADMIN_EMAIL="$(clean_var "${ADMIN_EMAIL:-}")"
export ADMIN_REPORT_TOKEN="$(clean_var "${ADMIN_REPORT_TOKEN:-}")"
export ADMIN_NOTIFY_WEBHOOK_URL="$(clean_var "${ADMIN_NOTIFY_WEBHOOK_URL:-}")"

if [ "${DB_CONNECTION}" = "sqlite" ] || [ -z "${DB_HOST}" ]; then
    export DB_CONNECTION="sqlite"
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "${DB_FILE}")"
    touch "${DB_FILE}"
    chown -R www-data:www-data "$(dirname "${DB_FILE}")" "${DB_FILE}"
    chmod 664 "${DB_FILE}"
fi

echo "==> Runtime DB_CONNECTION=${DB_CONNECTION} LOG_CHANNEL=${LOG_CHANNEL}"

php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

php artisan migrate --force

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
