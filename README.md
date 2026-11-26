# LinkScope Analytics

**Create. Track. Analyze. Optimize.**

LinkScope Analytics is a personal URL shortener and advanced link analytics application built with **Laravel 12**, **MySQL 8**, **Bootstrap 5.3**, **Vite**, and **Chart.js**. Designed specifically for a single administrator, LinkScope delivers high-speed HTTP 302 redirects, privacy-conscious visitor tracking (cryptographic HMAC tokenization without raw IP persistence), local offline GeoLite2 geographic insights, heuristic crawler/bot separation, vector SVG QR code generation, interactive UTM campaign builders, and memory-shielded CSV exports with formula injection defense.

---

## Technical Stack & Architecture

| Layer | Technology | Description |
|---|---|---|
| **Framework** | Laravel 12.x (PHP 8.2+) | Modular monolith architecture |
| **Database** | MySQL 8.x (InnoDB, utf8mb4) | SQLite supported for in-memory automated test suite |
| **Frontend UI** | Blade + Bootstrap 5.3 + Sass | Component-based cards, KPI counters, and interactive modals |
| **Asset Pipeline** | Vite 7 + Laravel Vite Plugin | Fast builds and hot module replacement |
| **Visualizations** | Chart.js 4.6+ | Responsive line charts & doughnut breakdowns |
| **QR Code Engine** | BaconQrCode 3.x | Crisp vector SVG generation without image extensions |
| **Geo IP Engine** | GeoIP2 / MaxMind GeoLite2 | Fast local city & country resolution without external calls |
| **Testing Suite** | PHPUnit 11 | 134 automated unit & feature tests (710 assertions) |

---

## Key Features & Privacy Principles

1. **Single Administrator Architecture**:
   - Zero public registration (returns HTTP 404).
   - Rate-limited login throttling (5 attempts per minute).
   - Inactive account lockouts and session fixation defense.
   - Command-line administrator provisioning via `php artisan linkscope:create-admin`.

2. **Strict Redirection Safety & Performance**:
   - High-throughput HTTP 302 temporary redirects (ensures every click registers before destination).
   - Regex slug routing (`[a-zA-Z0-9_\-]+`) with collision retry loops.
   - Reserved system keyword protection (prevents overwriting core endpoints like `/dashboard`, `/qr`, `/health`, `/settings`).
   - Open redirect defense: Destination URL must use valid HTTP/HTTPS schemes; arbitrary query destination overriding is rejected.
   - Optional link password protection (BCrypt hashed, 5-attempt brute-force throttling).

3. **Privacy-First Tracking (Zero Raw IP Persistence)**:
   - Raw IP addresses are **never** persisted to disk, database, or ordinary log files.
   - Visitor tokens (`ls_vid` 1-year first-party cookie) and IP addresses are tokenized using `HMAC-SHA256` salted with a high-entropy secret key.
   - Query strings containing tracking parameters (e.g. `fbclid`, `gclid`, session identifiers) are stripped from referrers before saving.
   - Automatic separation of automated search bots and crawlers from genuine human visitors.

4. **Offline Geographic Intelligence**:
   - Local MaxMind GeoLite2 City database resolution.
   - Private, reserved, and loopback IP addresses (e.g. `127.0.0.1`, `192.168.x.x`) are automatically bypassed.
   - Graceful fallback when the database file is not installed—redirects never fail.

5. **Analytics Engine & Interactive Visualizations**:
   - Real-time KPI summaries: Total clicks, human clicks, bot traffic, unique visitors, top countries, top referrers.
   - Continuous daily timeseries with zero-fill (no missing dates in charts).
   - Multi-dimensional breakdowns: Hardware devices, operating systems, browsers, countries, and UTM acquisition.
   - Link-specific scoping and custom date range filters (`today`, `7d`, `30d`, `all`).

6. **Vector QR Codes & UTM Campaign Tagging**:
   - Vector SVG QR code generation for short links with instant download.
   - Interactive UTM Campaign Builder for standard parameters (`utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`).

7. **Secure Data Export & Reports**:
   - Streaming CSV downloads using chunked database cursors for zero server memory exhaustion.
   - **Formula Injection Defense**: Automatically neutralizes spreadsheet DDE attacks by escaping leading sensitive characters (`=`, `+`, `-`, `@`, tabs) with a single quote.

8. **Dual-Mode System Health Diagnostic**:
   - `/health` serves a real-time HTML dashboard with system diagnostics for browsers.
   - Seamlessly returns JSON (`{"status": "ok", ...}`) for API clients, automated monitors, and test suites.

---

## Local Development & Setup

### 1. Requirements
- PHP 8.2 or higher (extensions: `pdo_mysql`, `curl`, `mbstring`, `openssl`, `pdo_sqlite`)
- Composer 2.x
- Node.js 18+ and npm
- MySQL 8.x or MariaDB 10.4+

### 2. Step-by-Step Installation

```bash
# 1. Clone the repository
git clone https://github.com/your-repo/linkscope-analytics.git
cd linkscope-analytics

# 2. Install PHP dependencies
composer install

# 3. Install frontend dependencies and compile assets
npm install
npm run build

# 4. Copy environment configuration
cp .env.example .env

# 5. Generate application encryption key
php artisan key:generate

# 6. Generate and set the HMAC secret key for privacy tracking
php -r "echo 'LINKSCOPE_HMAC_SECRET=' . bin2hex(random_bytes(32)) . PHP_EOL;"
# Copy this value into your .env file

# 7. Configure MySQL database credentials in .env:
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=linkscope_analytics
# DB_USERNAME=root
# DB_PASSWORD=

# 8. Run database migrations
php artisan migrate

# 9. Create your single administrator account
php artisan linkscope:create-admin

# 10. Run the test suite
php artisan test
```

### 3. Running Development Server
```bash
# Start PHP built-in server
php artisan serve

# In another terminal, watch assets with Vite:
npm run dev
```

Visit `http://127.0.0.1:8000/login` to log into your console!

---

## Automated Test Suite

LinkScope includes comprehensive automated tests covering all unit services and feature endpoints:
```bash
php artisan test
```
**Current Status:** `134 passed (710 assertions)`

---

## Completed 14-Milestone Delivery Plan

- [x] **M01 — Foundation**: Laravel 12 setup, PHP 8.2+ runtime, MySQL 8 connectivity, Blade, Bootstrap 5.3, Vite, Chart.js, `.env.example`, dual-mode health check, and test suite.
- [x] **M02 — Authentication**: Single admin login/logout, password hashing, session security, login throttling, Artisan admin creation CLI.
- [x] **M03 — Database & Schema**: Migrations, Eloquent models, relationships, foreign keys, indexes, and soft deletes.
- [x] **M04 — UI Foundation**: Master admin layout, responsive sidebar navigation, reusable components, KPI cards, and empty states.
- [x] **M05 — Link Management**: Link CRUD, cryptographic slug generator, collision retry loop, tags, expiry, optional password protection.
- [x] **M06 — Redirect Engine**: Safe HTTP 302 redirects, slug resolution, status/expiry checks, open redirect prevention.
- [x] **M07 — Click Tracking**: Event capture, HMAC visitor/IP hashing, UA parsing, bot separation, and counter caching.
- [x] **M08 — Geo Analytics**: Local MaxMind GeoLite2 enrichment, private IP bypassing, and graceful offline fallbacks.
- [x] **M09 — Analytics Engine**: Aggregations for trends, geography, devices, browsers, referrers, and UTM campaigns with zero-fill timeseries.
- [x] **M10 — Dashboard & Visualizations**: Real-time KPI cards, Chart.js traffic trend line charts, device distribution doughnuts, top links, and deep Traffic & Insights suite.
- [x] **M11 — QR & UTM Campaign Builder**: Vector SVG QR code generator, interactive UTM builder, and QR code library with instant downloads.
- [x] **M12 — Reports & Export**: Memory-shielded streaming CSV exports with spreadsheet formula injection protection.
- [x] **M13 — Security & QA**: Comprehensive security audit test suite, login rate limiting, route collision hardening, and profile/settings management.
- [x] **M14 — Deployment**: Production checklist, backup/restore procedures, and deployment documentation.

---

## Documentation Links

- [Deployment Guide (DEPLOYMENT.md)](./DEPLOYMENT.md)
- [Backup & Disaster Recovery Procedures (BACKUP_RESTORE.md)](./BACKUP_RESTORE.md)

---

## License

Personal and proprietary use. All rights reserved.
