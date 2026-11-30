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
    mysql-client \
    postgresql-dev

# Configure and install PHP extensions needed for Laravel 12 & BaconQrCode
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        pdo_pgsql \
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
RUN chmod +x /usr/local/bin/entrypoint.sh

# Install production PHP packages (no dev)
RUN composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts

# Set file permissions for Nginx and PHP-FPM
RUN chown -R www-data:www-data /var/www \
    && chmod -R 775 /var/www/storage /var/www/bootstrap/cache

# Expose Render standard port
EXPOSE 10000

# Entrypoint & Command
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]
