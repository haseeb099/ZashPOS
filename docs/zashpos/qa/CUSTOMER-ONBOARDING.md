# First-Customer UK Onboarding Runbook — ZashPOS Phase 7

**Date:** 2026-12-23
**Target:** First UK Retail / Hospitality Customer Go-Live

---

## 1. Pre-Provisioning Server Checklist

1. **Provision Host:** Ubuntu 24.04 LTS (minimum 2 vCPU, 4 GB RAM, 40 GB NVMe SSD in UK London region or on-premise mini-PC), Nginx, PHP 8.4 (`bcmath`, `curl`, `gd`, `intl`, `mbstring`, `mysql`, `pdo_mysql`, `sqlite3`, `xml`, `zip`), MariaDB 10.11+/11.x, Supervisor, and TLS certificate (Let's Encrypt or Cloudflare Origin CA).
2. **Create Dedicated MariaDB Database & Users:**
   ```sql
   CREATE DATABASE zashpos_prod CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'zashpos_app'@'127.0.0.1' IDENTIFIED BY '<STRONG_RANDOM_PASSWORD>';
   GRANT ALL PRIVILEGES ON zashpos_prod.* TO 'zashpos_app'@'127.0.0.1';
   FLUSH PRIVILEGES;
   ```
3. **Configure `.env` from `.env.production.example`:**
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://pos.<customer-domain>.co.uk`
   - `DB_CONNECTION=mariadb` (or `mysql`), `DB_DATABASE=zashpos_prod`
   - `SESSION_DRIVER=file` and `CACHE_DRIVER=file` *(do NOT set `database`)*
   - `QUEUE_CONNECTION=database`
   - `BROADCAST_DRIVER=reverb` *(if running Supervisor `reverb:start` for ZashDine; otherwise `log`)*
   - Configure SMTP (`MAIL_MAILER=smtp`, Resend / Postmark / customer SMTP) for password recovery & receipts.

---

## 2. Clean Installation & Module Activation (10 Minutes)

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate --force
php artisan storage:link

php artisan ns:setup \
  --admin_username=admin \
  --admin_email=owner@<customer-domain>.co.uk \
  --admin_password='<INITIAL_STRONG_PASSWORD>' \
  --store_name='<Customer Trading Name>' \
  --language=en

php artisan modules:enable ZashPay
# Enable ZashDine for restaurant / cafe / hospitality customers:
php artisan modules:enable ZashDine
php artisan migrate --force
php artisan config:cache
php artisan view:cache
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl restart all
```

---

## 3. UK Store Localization & Tax Setup (15 Minutes)

1. Sign in at `https://pos.<customer-domain>.co.uk/sign-in` as `admin`.
2. **Settings -> General:**
   - Currency Symbol: `£` | Currency ISO: `GBP` | Position: `Before` | Precision: `2` | Timezone: `Europe/London`.
3. **Taxes -> Tax Groups & Taxes:**
   - Create `UK Standard VAT 20%` (`20%` rate) and `UK Zero Rated 0%` (`0%` rate); add `UK Reduced Rate 5%` (`5%`) if applicable (e.g., specific energy/hospitality rules).
4. **Settings -> POS:**
   - Enable **Cash Registers** (`Yes`), select **Product Taxes** (`products_vat`) and default VAT mode (**Inclusive** for B2C UK retail/hospitality menus, or **Exclusive** if B2B trade counter).
   - Enable **Allow Unpaid Orders** (`Yes`) if using ZashDine table tabs.
5. **Settings -> Invoices:**
   - Enter Store Legal Name, Address, Phone, and UK **VAT Registration Number (`GB...`)** on receipt header/footer.
6. **Settings -> ZashPay:**
   - Confirm **Standalone PDQ (`card-standalone-pdq`)** is enabled and terminal simulator remains disabled in production.

---

## 4. Staff Roles, Registers, Catalog & Floor Setup (20 Minutes)

1. **POS -> Create Register:** Create `Till 1 — Main Counter` (and `Till 2 — Bar` if applicable).
2. **Users -> Create User:** Create individual named accounts for Store Manager and Cashiers/Waiters (`Store Cashier` role — never share `admin` credentials at the till).
3. **Inventory -> Categories, Units & Products:** Import or create categories, units (`Each` / `Portion` / `Pint`), and menu/retail items with SKU/barcode, selling price, VAT group, and opening stock.
4. **ZashDine (Hospitality Venues Only):**
   - Create **Areas** (`Main Dining`, `Patio`, `Bar`), **Tables** (`T1`–`T20` with seat counts), **Kitchens** (`Hot Kitchen`, `Bar`) mapped to product categories, and **Modifier Groups** (`Steak Temperature`, `Milk Choice`, `Sides`).

---

## 5. Pre-Opening Smoke Test & First Backup (5 Minutes)

1. Run through `docs/zashpos/qa/HARDWARE-ACCEPTANCE.md` on the physical counter terminal, receipt printer, cash drawer, PDQ, and KDS tablet.
2. Process and void/refund one `£1.00` test sale, then close & re-open `Till 1` with the real morning cash float (e.g., `£100.00`).
3. Take the baseline clean production backup. `php artisan zashpos:backup` supports **SQLite only** and refuses MariaDB/MySQL, so on a MariaDB install use `mysqldump` plus a separate `storage/app` archive (see `docs/zashpos/BACKUP-RESTORE.md`):
   ```bash
   export MYSQL_PWD='<from secret store>'
   mysqldump --single-transaction --routines --triggers -h127.0.0.1 -uzashpos_app zashpos_prod \
     > /var/backups/zashpos/db-$(date +%Y%m%d%H%M%S).sql
   unset MYSQL_PWD
   tar -czf /var/backups/zashpos/storage-$(date +%Y%m%d%H%M%S).tar.gz -C /var/www/zashpos storage/app
   ```
   On an SQLite install, `php artisan zashpos:backup` is the supported command.
4. Schedule the same dump twice daily (for example a root cron at `0 3,15 * * *` calling a script that runs the commands above), copy the files off the server, and keep a sealed copy of `.env` separately. Do one test restore into a new, empty schema before opening. The venue is ready for live trading.
