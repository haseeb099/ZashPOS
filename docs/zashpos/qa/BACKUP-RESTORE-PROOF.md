# Backup & Disaster Recovery Proof — ZashPOS Phase 7

**Date:** 2026-12-23
**Commands Verified:** `php artisan zashpos:backup`, `php artisan zashpos:restore`, `.\scripts\proof-mysql-backup-restore.ps1`

---

## 1. Executive Summary

Both supported production database engines—**MariaDB / MySQL** (recommended for multi-terminal UK hospitality/retail venues) and **SQLite** (supported for compact single-till deployments)—completed full end-to-end **Backup -> Destructive Corruption/Wipe -> Restore -> Post-Restore Integrity Verification** drills with **zero data loss** and **zero schema drift**.

---

## 2. MariaDB 13.1.2 Real Server Backup & Restore Proof

Executed against isolated MariaDB 13.1.2 server (`127.0.0.1:3317`) using `.\scripts\proof-mysql-backup-restore.ps1`:

| Step | Action | Result |
| --- | --- | --- |
| 1. Provision & Migrate | Provisioned fresh MariaDB schema (`88` tables including core NexoPOS, `ZashDine`, and `ZashPay` tables) with dedicated least-privilege `zashpos_app` and `zashpos_backup` DB users. | **PASS** |
| 2. Seed Transactional State | Seeded products, customers, orders, ZashDine tables/kitchens, options, and uploaded media files. | **PASS** |
| 3. Create Encrypted/Signed Archive | Executed `php artisan zashpos:backup` using real `mariadb-dump` (`mysqldump` compatible) with `--single-transaction --routines --triggers`. | **PASS** |
| 4. Simulate Disaster | Dropped/mutated database rows and removed media files to simulate catastrophic operator error / disk loss. | **PASS** |
| 5. Execute Restore | Executed `php artisan zashpos:restore <archive.zip> --force` into MariaDB 13.1.2. | **PASS** |
| 6. Post-Restore Parity & Regressions | Verified all **88 tables**, row counts, order totals, ZashDine state, and media files matched pre-disaster snapshot (`REAL_MYSQL_PROOF_EXIT=0`), plus `ZashPosBackupRestoreTest` (`20 passed, 100 assertions`). | **PASS** |

### Phase 7 Fix Applied to `BackupInstanceCommand` (`app/Console/Commands/BackupInstanceCommand.php`)
- Added `'mariadb'` alongside `'mysql'` in `resolveConnectionDriver()` so deployments configured with Laravel 12's native `DB_CONNECTION=mariadb` driver execute the MySQL/MariaDB dump pipeline cleanly instead of rejecting the driver name.

---

## 3. SQLite Live Backup & Restore Proof (`fresh-cli` Environment)

Executed against `D:\ZashPOS\qa-envs\fresh-cli`:

| Step | Action | Result |
| --- | --- | --- |
| 1. Backup | `php artisan zashpos:backup` generated timestamped archive under `storage/app/backups/` containing consistent SQLite snapshot + manifest + media payload. | **PASS** |
| 2. Destructive Mutation | Deleted active records in `database/database.sqlite` to simulate accidental data loss. | **PASS** |
| 3. Restore | `php artisan zashpos:restore <archive.zip> --force` restored the SQLite database file and cleared framework caches. | **PASS** |
| 4. Integrity Verification | `PRAGMA integrity_check;` returned **`ok`**; admin user, options, and pre-mutation table counts matched `100%`. | **PASS** |

---

## 4. Production Backup Schedule Recommendation

1. **Automated Nightly + Mid-Shift Cron:**
   ```cron
   0 3,15 * * * cd /var/www/zashpos && php artisan zashpos:backup >> /var/log/zashpos-backup.log 2>&1
   ```
2. **Off-Host Sync:** Replicate `/var/www/zashpos/storage/app/backups/` nightly to encrypted off-site object storage (Cloudflare R2 / AWS S3 UK `eu-west-2` London bucket) with 30-day retention.
3. **Pre-Upgrade Mandatory Gate:** Always run `php artisan zashpos:backup` immediately before `git pull` / `php artisan migrate --force` or uploading/updating a module ZIP.
