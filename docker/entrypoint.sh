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
# 1. If Render/Neon/Supabase/Cloud DATABASE_URL or DB_URL is set, use it (overrides default sqlite so deploys keep all data!).
if [ -z "${DB_URL}" ] && [ -n "${DATABASE_URL}" ]; then
    export DB_URL="${DATABASE_URL}"
fi

if [ -n "${DB_URL}" ]; then
    case "${DB_URL}" in
        postgres://*|postgresql://*)
            echo "✅ [QRMASTER] Persistent PostgreSQL database detected via DB_URL/DATABASE_URL."
            export DB_CONNECTION=pgsql
            export DB_SSLMODE=${DB_SSLMODE:-require}
            ;;
        mysql://*|mariadb://*)
            echo "✅ [QRMASTER] Persistent MySQL database detected via DB_URL/DATABASE_URL."
            export DB_CONNECTION=mysql
            ;;
    esac
elif [ -n "${DB_HOST}" ] && [ "${DB_HOST}" != "127.0.0.1" ] && [ "${DB_HOST}" != "localhost" ]; then
    echo "✅ [QRMASTER] Persistent external database host detected (${DB_CONNECTION:-mysql} @ ${DB_HOST})."
else
    # Fallback to SQLite (honors persistent disk path if DB_DATABASE is explicitly configured, e.g., /var/data/database.sqlite)
    export DB_CONNECTION=sqlite
    export DB_DATABASE=${DB_DATABASE:-/var/www/database/database.sqlite}
    echo "ℹ️ [QRMASTER] Using SQLite database (${DB_DATABASE})..."
    mkdir -p "$(dirname "${DB_DATABASE}")"
    if [ ! -f "${DB_DATABASE}" ]; then
        touch "${DB_DATABASE}"
    fi
    chmod 666 "${DB_DATABASE}" || true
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

# Clear stale config/route/view caches before running migrations
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# Run database migrations and seed default administrator
# Also auto-migrate if RUN_MIGRATIONS is true OR if SQLite DB exists with missing core tables
SHOULD_MIGRATE="${RUN_MIGRATIONS:-true}"
if [ "${DB_CONNECTION}" = "sqlite" ] && [ "${SHOULD_MIGRATE}" != "true" ]; then
    if ! php -r 'try { $pdo = new PDO("sqlite:" . getenv("DB_DATABASE")); exit($pdo->query("SELECT 1 FROM sessions LIMIT 1") ? 0 : 1); } catch (Throwable $e) { exit(1); }' 2>/dev/null; then
        echo "ℹ️ [QRMASTER] Core tables missing in SQLite; forcing automatic migration..."
        SHOULD_MIGRATE="true"
    fi
fi

if [ "${SHOULD_MIGRATE}" = "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force || echo "Migration note: check database connection."

    echo "Ensuring initial administrator exists..."
    php artisan db:seed --class=AdminUserSeeder --force || true
fi

php artisan cache:clear || true

# Cache configuration, routes, and views in production for high performance
if [ "${APP_ENV:-production}" = "production" ]; then
    echo "Caching configuration, routes, and views..."
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

# Re-apply ownership after root-run migrations & cache generation so www-data (PHP-FPM) can always write SQLite/caches
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache /var/www/database || true
chmod -R 777 /var/www/storage /var/www/bootstrap/cache /var/www/database || true

# Execute main process (starts supervisord: nginx + php-fpm)
exec "$@"
