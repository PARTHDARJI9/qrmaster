#!/bin/sh
set -e

# Default PORT to 10000 if not set by Render
export PORT=${PORT:-10000}
echo "Starting QRMASTER on port ${PORT}..."

# Substitute PORT in Nginx configuration
envsubst '${PORT}' < /etc/nginx/nginx.conf.template > /etc/nginx/http.d/default.conf

# Set robust production defaults for session, cache, and logging
export LOG_CHANNEL=${LOG_CHANNEL:-stderr}
export SESSION_DRIVER=${SESSION_DRIVER:-file}
export CACHE_STORE=${CACHE_STORE:-file}

# Intelligent Database Connection Selection:
# If DB_CONNECTION is unset, sqlite, or if mysql is specified with 127.0.0.1/localhost (no local daemon in container),
# auto-switch to embedded SQLite so the web app boots smoothly without connection errors.
if [ -z "${DB_CONNECTION}" ] || [ "${DB_CONNECTION}" = "sqlite" ] || { [ "${DB_CONNECTION}" = "mysql" ] && { [ -z "${DB_HOST}" ] || [ "${DB_HOST}" = "127.0.0.1" ] || [ "${DB_HOST}" = "localhost" ]; }; }; then
    echo "ℹ️ [QRMASTER] Using SQLite database (/var/www/database/database.sqlite)..."
    export DB_CONNECTION=sqlite
    export DB_DATABASE=/var/www/database/database.sqlite
fi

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

if [ ! -f /var/www/database/database.sqlite ]; then
    touch /var/www/database/database.sqlite
fi
chmod 666 /var/www/database/database.sqlite

chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache /var/www/database
chmod -R 777 /var/www/storage /var/www/bootstrap/cache /var/www/database
chmod -R 755 /var/www/public

# Create storage symlink
php artisan storage:link || true

# Clear stale caches before running migrations and caching
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true
php artisan cache:clear || true

# Run database migrations and seed default administrator
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force || echo "Migration note: check database connection."
    
    echo "Ensuring initial administrator exists..."
    php artisan db:seed --class=AdminUserSeeder --force || true
fi

# Cache configuration, routes, and views in production for high performance
if [ "${APP_ENV:-production}" = "production" ]; then
    echo "Caching configuration, routes, and views..."
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

# Execute main process (starts supervisord: nginx + php-fpm)
exec "$@"
