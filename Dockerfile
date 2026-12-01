# Stage 1: Build Frontend Assets via Node.js 20
FROM node:20-alpine AS node_builder
WORKDIR /app
COPY package*.json ./
RUN npm ci --prefer-offline --no-audit || npm install
COPY . .
RUN npm run build

# Stage 2: Production PHP 8.2 Application with Nginx & PHP-FPM
FROM php:8.2-fpm-alpine

WORKDIR /var/www

# Install system dependencies, Nginx, Supervisor, and required libraries
RUN apk add --no-cache \
    nginx \
    supervisor \
    bash \
    curl \
    gettext \
    git \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    zip \
    unzip \
    icu-dev \
    oniguruma-dev \
    sqlite \
    sqlite-dev \
    mysql-client \
    postgresql-dev

# Configure and install PHP extensions needed for Laravel 12 & BaconQrCode
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        pdo_pgsql \
        pdo_sqlite \
        gd \
        zip \
        bcmath \
        intl \
        opcache \
        exif \
        pcntl

# Install Composer
COPY --from=composer:2.7 /usr/bin/composer /usr/bin/composer

# Copy application files
COPY . .

# Copy compiled frontend assets from Stage 1
COPY --from=node_builder /app/public/build ./public/build

# Copy Docker configurations
COPY docker/nginx.conf.template /etc/nginx/nginx.conf.template
COPY docker/supervisord.conf /etc/supervisord.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/custom.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh \
    && sed -i 's/;clear_env = no/clear_env = no/' /usr/local/etc/php-fpm.d/www.conf || true

# Install production PHP packages (no dev)
RUN composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts

# Discover packages and create storage symlink during image build
RUN php artisan package:discover --ansi || true \
    && php artisan storage:link || true

# Create necessary directories and set full permissions
RUN mkdir -p storage/logs \
             storage/framework/cache/data \
             storage/framework/sessions \
             storage/framework/testing \
             storage/framework/views \
             storage/app/public/qrmaster/qrcodes \
             storage/app/public/qrmaster/files \
             storage/app/public/qrmaster/logos \
             storage/app/public/qrmaster/backups \
             storage/app/backups \
             database \
    && touch storage/logs/laravel.log \
    && touch database/database.sqlite \
    && chown -R www-data:www-data /var/www \
    && chmod -R 777 /var/www/storage /var/www/bootstrap/cache /var/www/database

# Expose Render standard port
EXPOSE 10000

# Entrypoint & Command
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]
