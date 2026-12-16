# Lean Fit Gym

A single-gym Laravel 12 app for owners, trainers, and members. The database starts
with gym settings and a chart of accounts. The owner creates membership plans and
staff accounts before adding gym records.

## Run locally

Use PHP 8.2 or newer with Composer, PDO SQLite, DOM, mbstring, and iconv.

```sh
composer install
cp .env.example .env
touch database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan gym:create-admin owner@example.com
php artisan serve --port=3000
php artisan test
```

The web server must serve Laravel's `public` directory. Use HTTPS for camera
check-in. Set `APP_URL` for your deployment and leave debug mode disabled.

## Workflows

- Owners create plans and members, record payments, and manage staff permissions
  in **Staff accounts**. A member account links to one member record.
- A trainer with **Training** access can assign activities to members and see
  sessions on their schedule. Members with scheduling access can choose a date,
  game, and trainer.
- **Check-ins** includes a staff form and a self-service screen. Member IDs and
  QR codes share the same daily attendance record.
- **Progress** on a member record saves one measurement per month. The portal
  shows weight and waist charts, and monthly statements are printable and
  downloadable as PDFs.
- Membership payments post to the ledger automatically. **Accounts** also
  records income, expenses, capital movements, and transfers. **Reports**
  provides a date filter and CSV download.

The self-hosted QR libraries are jsQR 1.4.0 (Apache-2.0) and qrcode-generator 2.0.4
(MIT). The gym photo is sourced from Unsplash.

## Deploy on Vercel

The repo includes `vercel.json` and `api/index.php`, which run Laravel on the
community [`vercel-php`](https://github.com/vercel-community/php) runtime.
Vercel's file system is read-only and temporary, so use Postgres (for example
Neon from the Vercel Marketplace) instead of SQLite, and set these project
environment variables:

```
APP_KEY=base64:...            # php artisan key:generate --show
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain
DB_CONNECTION=pgsql
DB_URL=<Postgres connection URL>
DB_SSLMODE=require
LOG_CHANNEL=stderr
SESSION_SECURE_COOKIE=true
TRUST_PROXIES=*
VIEW_COMPILED_PATH=/tmp
APP_CONFIG_CACHE=/tmp/config.php
APP_EVENTS_CACHE=/tmp/events.php
APP_PACKAGES_CACHE=/tmp/packages.php
APP_ROUTES_CACHE=/tmp/routes.php
APP_SERVICES_CACHE=/tmp/services.php
SETUP_TOKEN=<long random string>
```

After the first deploy, open `/setup/<SETUP_TOKEN>/migrate` once: it runs the
migrations, then asks for the owner account. Open it again after later deploys
that add migrations. Remove `SETUP_TOKEN` to turn the page off.
