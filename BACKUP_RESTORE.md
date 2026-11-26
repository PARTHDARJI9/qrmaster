# LinkScope Analytics — Backup & Disaster Recovery Guide

This document describes the operational procedures for backing up, verifying, and restoring LinkScope Analytics database records, configuration, and media storage.

---

## 1. Backup Strategy Overview

| Component | Target Location | Recommended Frequency | Backup Tool |
|---|---|---|---|
| **Database** | MySQL `linkscope_analytics` | Daily (Full Dump) | `mysqldump` / cron |
| **Secrets & Config** | `.env` file | On every config update | Encrypted cold storage |
| **GeoIP Database** | `storage/app/geoip/*.mmdb` | Weekly | Rsync / File copy |
| **Application Code** | Git repository | Continuous | Git remote / mirror |

---

## 2. Automated Daily Database Backup Script

Create a backup script at `/usr/local/bin/linkscope-backup.sh`:

```bash
#!/usr/bin/env bash
set -euo pipefail

BACKUP_DIR="/var/backups/linkscope"
DATE=$(date +'%Y-%m-%d_%H%M%S')
DB_NAME="linkscope_analytics"
DB_USER="root"
# Alternatively read password from ~/.my.cnf

mkdir -p "$BACKUP_DIR"

# 1. Export MySQL Database with single transaction (InnoDB consistent read)
mysqldump --user="$DB_USER" \
          --single-transaction \
          --quick \
          --routines \
          --triggers \
          "$DB_NAME" | gzip -9 > "$BACKUP_DIR/linkscope_db_${DATE}.sql.gz"

# 2. Backup application environment secrets
tar -czf "$BACKUP_DIR/linkscope_env_${DATE}.tar.gz" -C /var/www/linkscope .env

# 3. Retain only the last 30 days of backups
find "$BACKUP_DIR" -type f -name "linkscope_*.gz" -mtime +30 -delete

echo "[$(date)] LinkScope backup completed successfully: linkscope_db_${DATE}.sql.gz"
```

Make the script executable:
```bash
sudo chmod +x /usr/local/bin/linkscope-backup.sh
```

Add to cron (`sudo crontab -e`):
```cron
# Run daily at 02:00 AM UTC
0 2 * * * /usr/local/bin/linkscope-backup.sh >> /var/log/linkscope-backup.log 2>&1
```

---

## 3. Database Restoration Procedure

In the event of hardware failure, database corruption, or disaster recovery:

### Step 1: Put Application into Maintenance Mode
```bash
cd /var/www/linkscope
php artisan down --secret="emergency-restore-token"
```

### Step 2: Prepare Fresh Database
```bash
mysql -u root -p -e "DROP DATABASE IF EXISTS linkscope_analytics; CREATE DATABASE linkscope_analytics CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### Step 3: Restore Database Dump
```bash
# Decompress and import
gunzip < /var/backups/linkscope/linkscope_db_YYYY-MM-DD_HHMMSS.sql.gz | mysql -u root -p linkscope_analytics
```

### Step 4: Run Migrations (if restoring across releases)
```bash
php artisan migrate --force
```

### Step 5: Clear and Rebuild Caches
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Step 6: Verify System Health
```bash
# Test health check endpoint
curl -s -H "Accept: application/json" http://127.0.0.1:8000/health
```

### Step 7: Bring Application Back Online
```bash
php artisan up
```

---

## 4. Disaster Recovery Verification Checklist

- [ ] Database restored and table row counts match pre-incident metrics.
- [ ] Administrator login is functional with existing credentials (`/login`).
- [ ] Active short links redirect correctly with HTTP 302 to destination URLs.
- [ ] Visitor tracking persists click events without storing raw IP addresses.
- [ ] `/health` endpoint reports `"status": "ok"` and database `"connected"`.
- [ ] CSV report exports stream correctly and formula injection defense is verified.
