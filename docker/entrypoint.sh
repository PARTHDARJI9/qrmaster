#!/bin/sh
set -e

# Default PORT to 10000 if not set by Render
export PORT=${PORT:-10000}
echo "Starting QRMASTER on port ${PORT}..."

# Substitute PORT in Nginx configuration
envsubst '${PORT}' < /etc/nginx/nginx.conf.template > /etc/nginx/http.d/default.conf

# Ensure storage directories exist and are writable
mkdir -p /var/www/storage/framework/cache/data
mkdir -p /var/www/storage/framework/sessions
mkdir -p /var/www/storage/framework/testing
mkdir -p /var/www/storage/framework/views
mkdir -p /var/www/storage/app/public/qrmaster/qrcodes
mkdir -p /var/www/storage/app/public/qrmaster/files
mkdir -p /var/www/storage/app/public/qrmaster/logos
mkdir -p /var/www/storage/app/public/qrmaster/backups
mkdir -p /var/www/storage/app/backups
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
chmod -R 775 /var/www/storage /var/www/bootstrap/cache

# Create storage symlink
php artisan storage:link || true

# Run migrations if configured
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force || echo "Migration skipped or database connection pending."
fi

# Cache configuration, routes, and views in production
if [ "${APP_ENV:-production}" = "production" ]; then
    echo "Caching configuration, routes, and views..."
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

# Execute main process (starts supervisord)
exec "$@"
