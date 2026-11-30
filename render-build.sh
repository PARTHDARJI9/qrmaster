#!/usr/bin/env bash
# Exit on error
set -o errexit

echo "--- 🚀 Running Render Build for QRMASTER ---"

# Install PHP dependencies
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction

# Install NPM dependencies & build Vite assets
npm ci --prefer-offline --no-audit || npm install
npm run build

# Ensure storage directories exist
mkdir -p storage/framework/{cache/data,sessions,testing,views}
mkdir -p storage/app/public/qrmaster/{qrcodes,files,logos,backups}
mkdir -p storage/app/backups
chmod -R 775 storage bootstrap/cache

# Optimize and cache configuration
php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "--- ✅ Render Build Completed Successfully ---"
