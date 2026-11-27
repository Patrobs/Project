#!/usr/bin/env sh
set -e

PORT="${PORT:-80}"

# Update Apache listening port for cloud PaaS providers (e.g. Render, Railway, Fly)
sed -ri "s/Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/*.conf

# Ensure writable Laravel directories exist
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

# Generate app key automatically in local mode if missing
if [ -z "${APP_KEY:-}" ] && [ "${APP_ENV:-production}" = "local" ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
    echo "Generated temporary local APP_KEY."
fi

# Create storage symlink if not already present
if [ ! -e public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

# Cache config, routes, and views in production
if [ "${APP_ENV:-production}" = "production" ]; then
    php artisan config:cache --no-interaction
    php artisan route:cache --no-interaction
    php artisan view:cache --no-interaction
fi

# Optionally run database migrations on startup
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

exec "$@"
