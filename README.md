# LinkScope Analytics

**Create. Track. Analyze. Optimize.**

LinkScope Analytics is a personal URL shortener and advanced link analytics application built with Laravel 12. Designed specifically for a single administrator, LinkScope provides high-performance HTTP 302 redirects, privacy-conscious visitor tracking (HMAC tokenization without raw IP persistence), approximate geographic insights, bot separation, QR code generation, and filtered CSV reports.

---

## Technical Stack

| Layer | Technology |
|---|---|
| **Framework** | Laravel 12 (PHP 8.2+) |
| **Database** | MySQL 8.x / MariaDB (InnoDB, UTC timestamps) |
| **Frontend UI** | Blade + Bootstrap 5.3 + Bootstrap Icons + Sass |
| **Asset Pipeline** | Vite + npm |
| **Data Visualization** | Chart.js 4.x |
| **Testing** | PHPUnit (Feature & Unit test suites) |
| **Architecture** | Modular Monolith |

---

## Key Product Decisions & Privacy Principles

- **Single Administrator:** No public registration, multi-tenancy, or billing complexities.
- **Privacy First:** Raw IP addresses are **never** persisted to disk or ordinary logs. Visitor and IP hashes are derived via HMAC-SHA256 with a high-entropy secret key.
- **Honest Metrics:** Bot clicks are classified and separated from human traffic. Geographic location is labeled as approximate.
- **Strict Redirect Safety:** Only destinations stored in the database are targeted (HTTP 302 by default); dangerous URI schemes (`javascript:`, `data:`, `file:`) and open redirects are rejected.

---

## Local Setup

### 1. Requirements
- PHP 8.2 or higher (with `pdo_mysql`, `curl`, `mbstring`, `openssl`, `pdo_sqlite`)
- Composer 2.x
- Node.js 18+ and npm
- MySQL 8.x or MariaDB 10.4+

### 2. Installation
```bash
# Clone the repository
cd linkscope-analytics

# Install PHP dependencies
composer install

# Install frontend dependencies
npm install

# Copy environment configuration
cp .env.example .env

# Generate application encryption key
php artisan key:generate

# Generate HMAC secret for visitor tracking
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
# Place this secret in .env as LINKSCOPE_HMAC_SECRET

# Configure your MySQL credentials in .env
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=linkscope_analytics
# DB_USERNAME=root
# DB_PASSWORD=

# Build frontend assets
npm run build

# Run automated tests
php artisan test
```

### 3. Running Development Server
```bash
# Start Laravel development server
php artisan serve

# In a separate terminal, compile assets with hot reload:
npm run dev
```

---

## Health Check Endpoint

LinkScope Analytics exposes an automated health check endpoint:
- **URL:** `GET /health`
- **Output:** JSON containing database connection status, storage writability, environment, and system timestamp.

Example response:
```json
{
  "status": "ok",
  "app": "LinkScope Analytics",
  "version": "1.0.0",
  "environment": "local",
  "database": {
    "status": "connected",
    "connection": "mysql",
    "database": "linkscope_analytics",
    "error": null
  },
  "storage": {
    "writable": true
  },
  "timestamp": "2026-11-23T10:00:00+00:00"
}
```

---

## 14-Milestone Delivery Plan

- [x] **M01 — Foundation:** Laravel 12 setup, PHP 8.2+ runtime, MySQL 8 connectivity, Blade, Bootstrap 5.3, Vite, Chart.js, `.env.example`, health check, and test suite.
- [ ] **M02 — Authentication:** Single admin login/logout, password hashing, session security, login throttling, Artisan admin creation.
- [ ] **M03 — Database & Schema:** Migrations, Eloquent models, relationships, foreign keys, indexes, and constraints.
- [ ] **M04 — UI Foundation:** Premium light-theme layout, sidebar navigation, reusable components, and empty states.
- [ ] **M05 — Link Management:** Link CRUD, random/custom slug generation, tags, expiry, optional password protection.
- [ ] **M06 — Redirect Engine:** Safe HTTP 302 redirects, slug resolution, status/expiry checks, open redirect prevention.
- [ ] **M07 — Click Tracking:** Event capture, HMAC visitor/IP hashing, UA parsing, bot separation, and counter caching.
- [ ] **M08 — Geo Analytics:** Optional local MaxMind GeoLite2 enrichment and graceful offline fallbacks.
- [ ] **M09 — Analytics Engine:** Aggregations for trends, geography, devices, browsers, referrers, and UTM campaigns.
- [ ] **M10 — Dashboard:** Interactive KPI cards, Chart.js traffic trend, top links, and breakdown widgets.
- [ ] **M11 — QR & UTM:** QR code generator with PNG/SVG downloads, and campaign tracking parameters.
- [ ] **M12 — Reports & Export:** Filtered CSV exports with spreadsheet formula-injection protection.
- [ ] **M13 — Security & QA:** Comprehensive security audit, regression tests, and optimization.
- [ ] **M14 — Deployment:** Production checklist, backup/restore procedures, and deployment documentation.

---

## License

Personal and proprietary use. All rights reserved.
