# QRMASTER — Render (render.com) Deployment Guide

Step-by-step instructions to deploy your personal QRMASTER platform on Render while **keeping every QR code, `/r/{code}` link, and scan count 100% permanent across deploys**.

---

## ⚠️ IMPORTANT: Keep QRs & Scan Counts Across Every Deploy (`DATABASE_URL`)

Render Free Web Service containers reset local files (`database.sqlite`) on every new deploy.  
To ensure **your created QR codes, scan counts, and posted `/r/{code}` links NEVER disappear on deploy**, connect a **Free External PostgreSQL** database (takes 2 minutes, free forever):

1. Create a free PostgreSQL database on **[Neon.tech](https://neon.tech)** or **[Supabase](https://supabase.com)** (or Render PostgreSQL).
2. Copy the PostgreSQL connection string (`postgresql://user:pass@host/dbname?sslmode=require`).
3. Open **Render Dashboard -> qrmaster -> Environment** and add:
   - **`DATABASE_URL`** = *(paste your `postgresql://...` connection string)*
   - Remove `DB_CONNECTION=sqlite` if present (or leave it — `entrypoint.sh` automatically switches to PostgreSQL whenever `DATABASE_URL` is set!).
4. Click **Save Changes** -> **Manual Deploy -> Deploy latest commit**.

Your database tables will migrate automatically and **every QR code & scan count will survive all future deploys forever!**

> You can also download & restore all QRs (`qrmaster-backup.json`) anytime inside **Settings -> QR Data Persistence & Backup** or **Reports -> Export QR Backup (JSON)**.

---

## 1. Quick Fallback Setup (Built-in SQLite — For Testing Only)

QRMASTER has built-in embedded SQLite support, so you do **NOT** need any external database to run live!

### In Render Dashboard:
1. Open your **qrmaster** service on [Render Dashboard](https://dashboard.render.com).
2. Click the **Environment** tab in the left sidebar.
3. Ensure or add these environment variables:

| Environment Variable | Value | Notes |
|---|---|---|
| `APP_NAME` | `QRMASTER` | Application Name |
| `APP_ENV` | `production` | Production mode |
| `APP_DEBUG` | `false` | Secure production error handling |
| `APP_KEY` | *(Your 32-char key or click Generate)* | Laravel application key |
| `APP_URL` | `https://qrmaster.onrender.com` | Your live Render URL |
| `LOG_CHANNEL` | `stderr` | Real-time logs in Render console |
| `SESSION_DRIVER` | `file` | Disk-based sessions (fast & reliable) |
| `CACHE_STORE` | `file` | Disk-based cache |
| `DB_CONNECTION` | `sqlite` | Embedded database (no setup needed!) |
| `RUN_MIGRATIONS` | `true` | Auto-runs `php artisan migrate --force` |
| `ADMIN_EMAIL` | `admin@qrmaster.local` | Default admin login email |
| `ADMIN_PASSWORD` | `admin123456` | Default admin login password |

> **Important:** Delete or remove any `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` variables if they are set to `127.0.0.1` or empty!

4. Click **Save Changes**.
5. Click **Manual Deploy** (top right) -> **Clear build cache & deploy**.

Your application will be live at `https://qrmaster.onrender.com/`!

---

## 2. Using Remote Cloud MySQL (Option 2: External MySQL)

If you wish to use an external MySQL database from [Aiven](https://aiven.io), [TiDB Cloud](https://tidbcloud.com), [Clever Cloud](https://clever-cloud.com), or AWS RDS:

In Render Dashboard -> **Environment**:

| Environment Variable | Value | Example |
|---|---|---|
| `DB_CONNECTION` | `mysql` | MySQL driver |
| `DB_HOST` | *(Cloud MySQL Hostname)* | `mysql-xxxx.aivencloud.com` (NEVER `127.0.0.1`) |
| `DB_PORT` | *(Cloud MySQL Port)* | `3306` or `12345` |
| `DB_DATABASE` | *(Cloud Database Name)* | `defaultdb` |
| `DB_USERNAME` | *(Cloud Username)* | `avnadmin` |
| `DB_PASSWORD` | *(Cloud Password)* | `your_secret_password` |
| `SESSION_DRIVER` | `file` | Keeps sessions snappy |

---

## 3. Logging into Your Live Dashboard

Once deployed, visit `https://qrmaster.onrender.com/login`:

- **Email:** `admin@qrmaster.local` (or what you set in `ADMIN_EMAIL`)
- **Password:** `admin123456` (or what you set in `ADMIN_PASSWORD`)

You can change your password anytime under **Profile / Admin Settings** in the dashboard!
