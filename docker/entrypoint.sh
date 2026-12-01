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
# 1. If Render/Neon/Supabase/Cloud DATABASE_URL or DB_URL is set, use it and clear conflicting legacy DB_* vars.
if [ -z "${DB_URL}" ] && [ -n "${DATABASE_URL}" ]; then
    export DB_URL="${DATABASE_URL}"
fi

if [ -n "${DB_URL}" ]; then
    case "${DB_URL}" in
        postgres://*|postgresql://*)
            echo "[QRMASTER] Persistent PostgreSQL database detected via DB_URL/DATABASE_URL."
            export DB_CONNECTION=pgsql
            export DB_SSLMODE=require
            unset DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD
            ;;
        mysql://*|mariadb://*)
            echo "[QRMASTER] Persistent MySQL database detected via DB_URL/DATABASE_URL."
            export DB_CONNECTION=mysql
            unset DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD
            ;;
    esac
elif [ -n "${DB_HOST}" ] && [ "${DB_HOST}" != "127.0.0.1" ] && [ "${DB_HOST}" != "localhost" ]; then
    echo "[QRMASTER] Persistent external database host detected (${DB_CONNECTION:-mysql} @ ${DB_HOST})."
else
    # Fallback to SQLite (honors persistent disk path if DB_DATABASE is explicitly configured)
    export DB_CONNECTION=sqlite
    export DB_DATABASE=${DB_DATABASE:-/var/www/database/database.sqlite}
    echo "[QRMASTER] Using SQLite database (${DB_DATABASE})..."
    mkdir -p "$(dirname "${DB_DATABASE}")"
    if [ ! -f "${DB_DATABASE}" ]; then
        touch "${DB_DATABASE}"
    fi
    chmod 666 "${DB_DATABASE}" || true
fi

# Ensure storage, logs, and database directories exist and have full write permissions
mkdir -p /var/www/storage/logs \
         /var/www/storage/framework/cache/data \
         /var/www/storage/framework/sessions \
         /var/www/storage/framework/testing \
         /var/www/storage/framework/views \
         /var/www/storage/app/public/qrmaster/qrcodes \
         /var/www/storage/app/public/qrmaster/files \
         /var/www/storage/app/public/qrmaster/logos \
         /var/www/storage/app/public/qrmaster/backups \
         /var/www/storage/app/backups \
         /var/www/database

touch /var/www/storage/logs/laravel.log
chmod 666 /var/www/storage/logs/laravel.log

if [ ! -f /var/www/database/database.sqlite ]; then
    touch /var/www/database/database.sqlite
fi
chmod 666 /var/www/database/database.sqlite

chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache /var/www/database
chmod -R 777 /var/www/storage /var/www/bootstrap/cache /var/www/database
chmod -R 755 /var/www/public

# Clear any old cached config so current Render environment applies immediately
php artisan config:clear >/dev/null 2>&1 || true

# Run migrations regardless of RUN_MIGRATIONS if the users table is missing (supports Neon cold starts)
SHOULD_MIGRATE="${RUN_MIGRATIONS:-true}"
if [ "${SHOULD_MIGRATE}" != "true" ]; then
    if ! php -r 'require "/var/www/vendor/autoload.php"; $app = require "/var/www/bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); exit(Illuminate\Support\Facades\Schema::hasTable("users") ? 0 : 1);' 2>/dev/null; then
        echo "[QRMASTER] Core tables missing in ${DB_CONNECTION}; forcing initial migrations..."
        SHOULD_MIGRATE="true"
    fi
fi

if [ "${SHOULD_MIGRATE}" = "true" ]; then
    echo "Running database migrations (${DB_CONNECTION})..."
    MIGRATE_OK=0
    for attempt in 1 2 3 4; do
        if php artisan migrate --force; then
            MIGRATE_OK=1
            break
        fi
        echo "Migration attempt ${attempt} failed; waiting 3s for database readiness..."
        sleep 3
    done

    if [ "${MIGRATE_OK}" = "1" ]; then
        echo "Ensuring initial administrator exists..."
        php artisan db:seed --class=AdminUserSeeder --force || true
    else
        echo "WARNING: Startup migrations did not complete cleanly; EnsureDatabaseMigrated middleware will retry on first request."
    fi
fi

# Cache configuration & routes for fast PHP-FPM responses
if [ "${APP_ENV:-production}" = "production" ]; then
    echo "Caching config and routes..."
    php artisan config:cache || true
    php artisan route:cache || true
fi

# Re-apply ownership after root-run migrations & cache generation
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache /var/www/database || true
chmod -R 777 /var/www/storage /var/www/bootstrap/cache /var/www/database || true

echo "Starting Nginx + PHP-FPM via supervisord..."
exec "$@"
