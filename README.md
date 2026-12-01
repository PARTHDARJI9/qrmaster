# QRMASTER – Advanced Personal QR Code Generator & Management Platform

[![Laravel 12](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat&logo=laravel)](https://laravel.com)
[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat&logo=php)](https://php.net)
[![Livewire 3](https://img.shields.io/badge/Livewire-3.x-FB70A9?style=flat&logo=livewire)](https://livewire.laravel.com)
[![Tailwind CSS](https://img.shields.io/badge/TailwindCSS-3.x-38B2AC?style=flat&logo=tailwind-css)](https://tailwindcss.com)
[![DomPDF](https://img.shields.io/badge/PDF-DomPDF%203.x-orange?style=flat)](https://github.com/barryvdh/laravel-dompdf)
[![Tests Passing](https://img.shields.io/badge/Tests-279%2B%20Passing-brightgreen?style=flat)](tests/)

**QRMASTER** is an independent, production-grade personal QR Code Studio and Management Web Application built with **Laravel 12**, **Livewire 3**, **Tailwind CSS**, **Alpine.js**, **MySQL 8**, **BaconQrCode**, and **Laravel DomPDF**.

Inspired by the functionality of ME-QR, QRMASTER is engineered exclusively for **personal, single-owner use**. It operates entirely free of external subscription services, paid tiers, advertisements, or multi-tenant overhead. The application owner maintains complete ownership of their dynamic destinations, designs, uploaded media, and scan analytics.

---

## 1. Core Architecture & Philosophy

- **Zero-Subscription Sovereignty**: Generate unlimited static and dynamic QR codes without monthly recurring fees or external API dependencies.
- **Single Authorized Owner**: Strict perimeter security with no public user registration, inactive account locks, and rate-limited brute-force protection.
- **Bilingual Experience**: Built-in support for **English (`en`)** as the primary language and **Gujarati (`ગુજરાતી` / `gu`)** as the secondary language, selectable instantly via the header locale switcher.
- **Currency Support**: Built-in default currency format in **INR (`₹`)** where needed (such as UPI payment QR codes).

---

## 2. Technology Stack

| Layer | Technologies | Role & Highlights |
|---|---|---|
| **Backend Framework** | Laravel 12.x (PHP 8.2+) | Modular architecture, Form Requests, Policies, Middleware |
| **Frontend Reactive** | Livewire 3 / 4 & Alpine.js | Real-time reactive wizard, live canvas preview, debounced search |
| **Styling & Theme** | Tailwind CSS & Bootstrap 5.3 | Clean ivory & white aesthetic, indigo accents, card hierarchy |
| **Vector Engine** | BaconQrCode 3.x | Scalable SVG generation, custom module shapes, eye corners |
| **Raster Engine** | Native PHP GD | Blazing-fast PNG & JPG rendering up to 2400px (300 DPI print quality) |
| **Document Engine** | Laravel DomPDF (v3.x) | Vector PDF cards and multi-QR sticker sheets |
| **Database** | MySQL 8.x / SQLite | Indexed lookups, soft deletes, JSON payloads, audit logs |
| **Testing Suite** | PHPUnit 11 | **279+ tests passing (1,365+ assertions)** across 12 milestone phases |

---

## 3. Comprehensive Feature Matrix

### A. Supported QR Types (12+ Payload Generators)
1. **Basic**:
   - **Website / URL**: Standard web links with protocol validation.
   - **Plain Text**: Unformatted text, notes, and messages.
   - **Phone**: `tel:+1234567890` for instant one-tap dialing.
   - **SMS**: `SMSTO:number:body` prefilled messaging.
   - **Email**: `mailto:` with subject, body, and address.
2. **Personal**:
   - **vCard 3.0 Contact**: Full name, organization, phone, email, address, website.
   - **Wi-Fi Network**: `WIFI:T:WPA;S:SSID;P:Key;;` with hidden network support.
   - **WhatsApp**: Direct chat links with optional URL-encoded greeting text.
   - **Geo Location**: `geo:lat,lng` and Google Maps deep links.
3. **Business & Commerce**:
   - **Payment UPI**: Standard NPCI format `upi://pay?pa=handle&pn=name&am=amount&cu=INR` with rupee currency support.
   - **Business Profile**: Multi-field business cards and landing destinations.
4. **Controlled File QRs**:
   - **PDF, Image, Document**: Secure uploads stored in date-partitioned storage (`qrmaster/files/{Y}/{m}`) and served strictly through controlled application endpoints (`/f/{uuid}` and `/f/{uuid}/download`), never exposing physical file paths.
5. **Secure Personal Document Sharing & Rotating QR (`/secure-sharing`)**:
   - Upload personal documents/images or safely import from HTTPS URLs (with DNS/redirect SSRF defense) into isolated private storage (`storage/app/private`).
   - Automatically issues 256-bit hashed temporary QR codes that rotate every 5 minutes (configurable 1–15 min) with server-enforced expiry, independent protected viewer sessions (`View Only` / `Allow Download` / password lock / immediate revocation), and privacy-preserving access history.
6. **India Geographic Analytics (`/qr/geo-analytics`) & 8×8 QR Geometry Studio**:
   - Interactive 36-state India Map, State/City/Device/QR-wise breakdowns, Date Filters, Zero-Refresh Live Scan Feed, and 8 Module Patterns × 8 Corner Eye Styles.

---

### B. Static vs. Dynamic QR System
- **Static QR Codes**:
  - Encodes the raw payload directly into the QR matrix.
  - Requires no server redirect; functions permanently offline.
- **Dynamic QR Codes (`/r/{public_id}`)**:
  - Encodes a short, collision-resistant random identifier (`[a-zA-Z0-9_\-]+`).
  - Database resolves the destination URL on scan.
  - Allows the owner to update destinations anytime without re-printing.
  - Full audit trail in `qr_redirect_histories` with 1-click destination rollback.
  - **Lifecycle States**: `active`, `paused` (410 Paused view), `archived` (410 Archived view), `expired` (410 Expired view).
  - **Scan Limits**: Optional maximum scan threshold (`scan_limit`).
  - **Password Protection**: Optional BCrypt password protection on redirect landing pages with rate-limiting (5 attempts per minute).

---

### C. Advanced QR Design Studio
- **Color Customization**: Foreground color, solid background color, and transparent background option.
- **Module Shapes**: Square modules, Dot modules (`dots`), and Rounded modules (`rounded`).
- **Corner Eye Styles**: Square, rounded, and pointy eye styles with dedicated eye color overrides.
- **Logo Integration**: Upload custom logos (PNG/JPG/SVG) positioned at the exact center with automatic white protective badge padding and auto-upgrade to Error Correction Level `H` (30% recovery).
- **Call-to-Action Frames**: "SCAN ME", "SCAN HERE", top banners, and polaroid card styles with contrast preservation.

---

### D. Download & Export Center
Access via dedicated `/qr/{qrCode}/export` studio:
- **Vector SVG**: Infinitely scalable vector graphics for digital media and Adobe Illustrator / Figma workflows.
- **Raster PNG & JPG**:
  - Size presets: Small (300px), Medium (600px), Large (1200px), Print Ultra (2400px / 300 DPI).
  - Custom dimension slider (100px to 4000px).
  - Transparent background toggle for PNG.
- **Single-Page PDF**: Printable single-item QR specifications card.
- **Multi-QR Print Sheet Studio**:
  - Paper formats: A4 (210 × 297 mm), US Letter (8.5 × 11 in), A5 (148 × 210 mm).
  - Page orientation: Portrait or Landscape.
  - Grid layouts:
    - `1x1`: Single large display poster / table stand.
    - `2x2`: 4 table tent cards per page.
    - `2x3`: 6 badges / product inserts per page.
    - `3x4`: 12 stickers / bottle labels per page.
    - `4x6`: 24 small product stickers per page.
  - Configurable dashed cut lines and label/caption toggles.

---

### E. QR Management Library
- **Dual View Modes**: Responsive Grid View (with vector thumbnails) and compact Table List View.
- **Search & Filters**: Debounced instant search, filtering by mode (Static/Dynamic), lifecycle status, type, folder, category, and favorites.
- **Organization**: Folders, categories, and tags.
- **Actions**: Rename, edit destination, duplicate, move to folder, trash, restore, delete forever.
- **Bulk Actions**: Batch trash, batch move, and batch status transitions.

---

### F. Privacy-Conscious QR Analytics
- **Privacy First**: Raw IP addresses are **never** stored in plain text. Visitor identities and IP addresses are tokenized using salted `HMAC-SHA256`.
- **Zero-Filled Time-Series**: Continuous scan volume tracking over time (Today, Yesterday, 7 Days, 30 Days, 90 Days, Custom Range).
- **24-Hour Peak Heatmap**: Bar chart breakdown of scan traffic across hours `00:00` to `23:00`.
- **Hardware & Geography**: Device category (Mobile, Desktop, Tablet, Bot), Browser, Operating System, Referrer, and City/Country via local MaxMind database.
- **Drill-down Analytics**: Scoped analytics for individual QR codes at `/qr/{qrCode}/analytics`.

---

### G. Bulk QR Generation Studio
- Route: `/qr/bulk`
- **Data Input**: Comma-separated list or full CSV format with header (`name,destination_url,type`).
- **Batch Processing**: Generates up to 100 QR codes in a single atomic transaction.
- **ZIP Export**: Generates a downloadable ZIP archive containing SVG codes for every item plus a structured `manifest.csv`.

---

### H. Studio Backup & Data Portability
- **CLI Command**:
  ```bash
  # Generate comprehensive ZIP archive with database dump and physical files
  php artisan qrmaster:backup

  # Export plain JSON manifest
  php artisan qrmaster:backup --json
  ```
- **Web Download**: 1-click full backup download via `/qr/backup/download`.

---

## 4. Security & Hardening Safeguards

1. **Strict Access Perimeter**: Public registration (`/register`) returns `404 Not Found`. All studio routes require authentication.
2. **Open Redirect & SSRF Defense**: Dynamic redirect destinations are strictly restricted to `http` and `https` schemes with verified hostnames. Dangerous protocols (`javascript:`, `data:`, `file:`, `php:`, `phar:`, `vbscript:`) are rejected.
3. **SVG XSS Defense**: All frame text, titles, and attributes inside SVG outputs are sanitized and XML-escaped (`ENT_XML1`). Script tags and inline DOM handlers are blocked.
4. **Public Endpoint Rate Limiting**: Dynamic redirect `/r/{publicId}` is rate-limited to 120 requests/min; password verification `/r/{publicId}/verify` is rate-limited to 5 attempts/min.
5. **Database Indexing**: Composite indexes on `(status, mode)`, `public_id`, `uuid`, `is_favorite`, and foreign keys ensure sub-millisecond query execution.

---

## 5. Installation & Local Development

### Prerequisites
- PHP 8.2+ with `gd`, `zip`, `pdo_mysql`, `mbstring`, `bcmath` extensions enabled.
- Composer 2.x
- Node.js 18+ & NPM
- MySQL 8.0+

### Setup Commands
```bash
# 1. Clone repository
git clone https://github.com/your-username/qrmaster.git
cd qrmaster

# 2. Install PHP and NPM dependencies
composer install
npm install

# 3. Environment configuration
cp .env.example .env
php artisan key:generate

# 4. Configure Database in .env
# DB_CONNECTION=mysql
# DB_DATABASE=qrmaster

# 5. Run Database Migrations
php artisan migrate

# 6. Create Authorized Owner Account
php artisan tinker
# >>> \App\Models\User::create(['name' => 'Owner', 'email' => 'owner@qrmaster.local', 'password' => \Illuminate\Support\Facades\Hash::make('YourSecurePassword')]);

# 7. Compile Assets and Start Server
npm run build
php artisan serve
```

---

## 6. Automated Test Suite

QRMASTER includes a comprehensive test suite of **279+ automated tests** verifying every module:

```bash
# Run all tests
php artisan test

# Run milestone test suites
php artisan test tests/Feature/QRMASTER/Phase9ExportAndPrintTest.php
php artisan test tests/Feature/QRMASTER/Phase10LifecycleAndBackupTest.php
php artisan test tests/Feature/QRMASTER/Phase11SecurityAuditTest.php
php artisan test tests/Feature/QRMASTER/Phase12LocalizationAndPolishTest.php
```

---

## 7. License & Credits

- Built with [Laravel 12](https://laravel.com), [Livewire](https://livewire.laravel.com), [Tailwind CSS](https://tailwindcss.com), [BaconQrCode](https://github.com/Bacon/BaconQrCode), and [Laravel DomPDF](https://github.com/barryvdh/laravel-dompdf).
- Developed for independent personal use.
