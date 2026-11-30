#!/bin/sh
set -e

# Default PORT to 10000 if not set by Render
export PORT=${PORT:-10000}
echo "Starting QRMASTER on port ${PORT}..."

# Substitute PORT in Nginx configuration
envsubst '${PORT}' < /etc/nginx/nginx.conf.template > /etc/nginx/http.d/default.conf

# Ensure storage, logs, and database directories exist and have full write permissions
mkdir -p /var/www/storage/logs
mkdir -p /var/www/storage/framework/cache/data
mkdir -p /var/www/storage/framework/sessions
mkdir -p /var/www/storage/framework/testing
mkdir -p /var/www/storage/framework/views
mkdir -p /var/www/storage/app/public/qrmaster/qrcodes
mkdir -p /var/www/storage/app/public/qrmaster/files
mkdir -p /var/www/storage/app/public/qrmaster/logos
mkdir -p /var/www/storage/app/public/qrmaster/backups
mkdir -p /var/www/storage/app/backups
mkdir -p /var/www/database

touch /var/www/storage/logs/laravel.log
chmod 666 /var/www/storage/logs/laravel.log

# Ensure SQLite file exists if SQLite is active or fallback
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] || [ "${DB_HOST}" = "127.0.0.1" -a -z "${DB_PASSWORD}" ]; then
    if [ ! -f /var/www/database/database.sqlite ]; then
        touch /var/www/database/database.sqlite
    fi
    chmod 666 /var/www/database/database.sqlite
fi

chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache /var/www/database
chmod -R 777 /var/www/storage /var/www/bootstrap/cache /var/www/database

# Create storage symlink
php artisan storage:link || true

# Run migrations if configured
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force || echo "Migration skipped or database connection pending."
fi

# Clear old configuration caches to prevent stale keys
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# Cache configuration, routes, and views in production if possible
if [ "${APP_ENV:-production}" = "production" ]; then
    echo "Caching configuration, routes, and views..."
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

# Execute main process (starts supervisord)
exec "$@"
