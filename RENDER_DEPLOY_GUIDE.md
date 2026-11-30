# QRMASTER — Render (render.com) Deployment Guide

Step-by-step instructions to deploy your personal QRMASTER platform on Render for free.

---

## 1. Prerequisites

1. Your code pushed to GitHub: `https://github.com/PARTHDARJI9/qrmaster`
2. A free account on [Render.com](https://render.com)
3. A MySQL Database (You can use free cloud MySQL on [Aiven](https://aiven.io), [TiDB Cloud](https://tidbcloud.com), [Clever Cloud](https://clever-cloud.com), or Render PostgreSQL).

---

## 2. Deploying on Render (Option A: Recommended 1-Click Docker)

Render supports Docker web services out of the box with zero PHP version conflicts.

1. Go to your [Render Dashboard](https://dashboard.render.com).
2. Click **New +** > **Web Service**.
3. Select **Build and deploy from a Git repository**.
4. Connect your GitHub account and select **`PARTHDARJI9/qrmaster`**.
5. Render will automatically detect the **Dockerfile**:
   - **Name:** `qrmaster`
   - **Region:** Any (e.g. `Oregon (US West)` or `Frankfurt (EU)`)
   - **Branch:** `main`
   - **Runtime:** `Docker`
   - **Instance Type:** `Free`
6. Scroll down to **Environment Variables** and add the following keys:

| Environment Variable | Value | Description |
|---|---|---|
| `APP_NAME` | `QRMASTER` | Application Name |
| `APP_ENV` | `production` | Production mode |
| `APP_DEBUG` | `false` | Disable debug logs |
| `APP_KEY` | *(Click "Generate" or copy from local `.env`)* | 32-char encryption key |
| `APP_URL` | `https://your-service-name.onrender.com` | Your Render app URL |
| `DB_CONNECTION` | `mysql` | MySQL Database |
| `DB_HOST` | `your-db-host.com` | Remote MySQL Host |
| `DB_PORT` | `3306` | Port (usually 3306) |
| `DB_DATABASE` | `your_database_name` | Database Name |
| `DB_USERNAME` | `your_database_user` | Database Username |
| `DB_PASSWORD` | `your_database_password` | Database Password |
| `SESSION_DRIVER` | `database` | Database sessions |
| `CACHE_STORE` | `database` | Database cache |
| `FILESYSTEM_DISK` | `public` | Public storage disk |
| `RUN_MIGRATIONS` | `true` | Auto-runs `php artisan migrate --force` on start |

7. Click **Create Web Service**.
8. Render will build the container, install packages, compile Vite assets, run migrations, and launch your site!

---

## 3. Creating Your Administrator User on Render

Once your web service says **Live**:

1. In your Render Dashboard, click on your service (`qrmaster`).
2. In the left navigation menu, click **Shell**.
3. In the terminal, run:
   ```bash
   php artisan tinker
   ```
4. Paste the following command to create your owner login:
   ```php
   \App\Models\User::create([
       'name' => 'Admin Owner',
       'email' => 'admin@yourdomain.com',
       'password' => \Illuminate\Support\Facades\Hash::make('YourSecurePassword123!')
   ]);
   ```
5. Type `exit` and hit Enter.
6. Now visit your Render URL (e.g. `https://qrmaster.onrender.com/login`) and sign in with your email and password!
