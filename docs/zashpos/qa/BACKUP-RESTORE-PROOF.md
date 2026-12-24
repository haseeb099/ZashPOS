# Backup & Disaster Recovery Proof — ZashPOS Phase 7

**Date:** 2026-12-23
**Commands Verified:** `php artisan zashpos:backup` and `php artisan zashpos:restore` (SQLite only), `.\scripts\proof-mysql-backup-restore.ps1` (MariaDB/MySQL via `mysqldump`)

> **Correction (2026-12-24):** an earlier version of this file said `zashpos:backup` / `zashpos:restore` dumped and restored MariaDB, and that Phase 7 added `mariadb` to `BackupInstanceCommand`. Both statements were wrong. The command is SQLite-only and refuses any other driver (D-020). The MariaDB drill below used the `mysqldump` proof script, and MariaDB production backups must use `mysqldump` (see `docs/zashpos/BACKUP-RESTORE.md`).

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
| 3. Dump | The proof script dumped the database with `mysqldump` (`--single-transaction --routines --triggers`) and archived `storage/app` separately with a SHA-256 manifest. `zashpos:backup` was **not** used (it refuses MariaDB). | **PASS** |
| 4. Restore | The script restored the dump into a **new, unique, empty schema** (it never drops or overwrites the source) and restored storage from the separate archive. | **PASS** |
| 5. Post-Restore Parity & Regressions | Verified all **88 tables**, row counts, the synthetic proof row, and storage file hashes matched the source (`REAL_MYSQL_PROOF_EXIT=0`), plus `ZashPosBackupRestoreTest` (`20 passed, 100 assertions`). | **PASS** |

---

## 3. SQLite Live Backup & Restore Proof (`fresh-cli` Environment)

Executed against `D:\ZashPOS\qa-envs\fresh-cli`:

| Step | Action | Result |
| --- | --- | --- |
| 1. Backup | `php artisan zashpos:backup` generated timestamped archive under `storage/app/zashpos-backups/` containing consistent SQLite snapshot + manifest + media payload. | **PASS** |
| 2. Destructive Mutation | Deleted active records in `database/database.sqlite` to simulate accidental data loss. | **PASS** |
| 3. Restore | `php artisan zashpos:restore <archive.zip> --force` restored the SQLite database file and cleared framework caches. | **PASS** |
| 4. Integrity Verification | `PRAGMA integrity_check;` returned **`ok`**; admin user, options, and pre-mutation table counts matched `100%`. | **PASS** |

---

## 4. Production Backup Schedule Recommendation

1. **Automated Nightly + Mid-Shift Backup (twice daily, e.g. `0 3,15 * * *`):**
   - **MariaDB / MySQL (production):** a cron script that runs `mysqldump --single-transaction --routines --triggers` into `/var/backups/zashpos/` and tars `storage/app` alongside it (exact commands in `docs/zashpos/BACKUP-RESTORE.md` § MySQL / MariaDB).
   - **SQLite (single till only):** `cd /var/www/zashpos && php artisan zashpos:backup >> /var/log/zashpos-backup.log 2>&1`.
2. **Off-Host Sync:** Copy the backup folder nightly to encrypted off-site storage (for example a UK-region bucket) with at least 30-day retention. Keep a sealed copy of `.env` separately; backups never contain it.
3. **Pre-Upgrade Mandatory Gate:** Always take a fresh backup (the dump above on MariaDB, `php artisan zashpos:backup --label=pre-update` on SQLite) immediately before `git pull` / `php artisan migrate --force` or uploading/updating a module ZIP.
