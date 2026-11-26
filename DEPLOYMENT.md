# LinkScope Analytics — Production Deployment Guide

This guide details best practices for deploying LinkScope Analytics into a hardened, high-availability production environment on Linux (Ubuntu / Debian / RHEL).

---

## 1. System Requirements

- **Operating System:** Ubuntu 22.04 LTS / 24.04 LTS, Debian 12, or AlmaLinux 9
- **Web Server:** Nginx 1.22+ (recommended) or Apache 2.4+
- **PHP Version:** PHP 8.2 or 8.3 with FPM (`php-fpm`)
  - Required Extensions: `bcmath`, `curl`, `dom`, `fileinfo`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`
- **Database:** MySQL 8.0+ or MariaDB 10.11+
- **Node.js:** Node.js 18+ (LTS) & npm (for build stage)
- **SSL Certificate:** TLS 1.3 certificate (Let's Encrypt / Certbot or custom CA)

---

## 2. Server Provisioning & Configuration

### A. Environment Configuration (`.env`)
Ensure the following variables are strictly set in your production `.env` file:

```dotenv
APP_NAME="LinkScope Analytics"
APP_ENV=production
APP_KEY=base64:your_production_app_key_here
APP_DEBUG=false
APP_URL=https://yourdomain.com

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=linkscope_analytics
DB_USERNAME=linkscope_user
DB_PASSWORD=your_strong_database_password

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_PATH=/
SESSION_DOMAIN=yourdomain.com
SESSION_SECURE_COOKIE=true

# High-entropy secret for visitor & IP HMAC anonymization
LINKSCOPE_HMAC_SECRET=your_64_character_hex_secret_here

# Retention window for raw click events (in days)
LINKSCOPE_RETENTION_DAYS=90

# Optional: Path to MaxMind GeoLite2-City.mmdb
GEOIP_DATABASE_PATH=/var/www/linkscope/storage/app/geoip/GeoLite2-City.mmdb
```

Generate the secrets on the server:
```bash
php artisan key:generate
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;" # Set as LINKSCOPE_HMAC_SECRET
```

---

## 3. Nginx Web Server Configuration

Create `/etc/nginx/sites-available/linkscope.conf`:

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name yourdomain.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name yourdomain.com;
    root /var/www/linkscope/public;

    # SSL Certificates
    ssl_certificate /etc/letsencrypt/live/yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/yourdomain.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    index index.php;
    charset utf-8;

    # Fast redirection caching policy for assets
    location ~* \.(ico|css|js|gif|jpe?g|png|svg|woff2?|eot|ttf)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    # Core Laravel routing
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    # PHP-FPM processing
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    # Block access to hidden files
    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Enable the site:
```bash
sudo ln -s /etc/nginx/sites-available/linkscope.conf /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl reload nginx
```

---

## 4. File Permissions & Directory Ownership

Ensure web server user (`www-data`) owns the application files with write access to `storage` and `bootstrap/cache`:

```bash
cd /var/www/linkscope

sudo chown -R www-data:www-data .
sudo find . -type f -exec chmod 644 {} \;
sudo find . -type d -exec chmod 755 {} \;

# Writable directories
sudo chmod -R 775 storage bootstrap/cache
```

---

## 5. Production Optimization Commands

Run these Laravel commands during deployment:

```bash
# 1. Install production dependencies without dev tools
composer install --no-dev --optimize-autoloader

# 2. Build frontend assets for production
npm ci
npm run build

# 3. Run database migrations
php artisan migrate --force

# 4. Cache configuration, routes, and Blade views
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Create storage symbolic link
php artisan storage:link
```

---

## 6. MaxMind GeoLite2 Automated Updates

To keep your local GeoLite2 city database updated automatically, install the official `geoipupdate` tool:

```bash
sudo apt-get install geoipupdate
```

Configure `/etc/GeoIP.conf` with your MaxMind account credentials:
```conf
AccountID YOUR_ACCOUNT_ID
LicenseKey YOUR_LICENSE_KEY
EditionIDs GeoLite2-City
DatabaseDirectory /var/www/linkscope/storage/app/geoip
```

Add a weekly cron job to update the database:
```bash
0 3 * * 3 /usr/bin/geoipupdate
```

---

## 7. Background Scheduler & Crontab

Configure the Laravel task scheduler in `/etc/cron.d/linkscope`:

```cron
* * * * * www-data cd /var/www/linkscope && php artisan schedule:run >> /dev/null 2>&1
```

---

## 8. Health Check Verification

Verify the system status via CLI or external uptime monitor (e.g. Uptime Kuma, Pingdom):

```bash
curl -i -H "Accept: application/json" https://yourdomain.com/health
```

Expected response:
```http
HTTP/2 200
content-type: application/json

{"status":"ok","app":"LinkScope Analytics","version":"1.0.0",...}
```

For human administrators, visiting `https://yourdomain.com/health` in a browser displays the real-time LinkScope status dashboard.
