# Production Deployment Qualification — ZashPOS Phase 7

**Date:** 2026-12-23
**Qualified Target Topology:** Ubuntu 24.04 LTS + Nginx + PHP 8.4-FPM + MariaDB 10.11+/11.x (or MySQL 8.4) + Supervisor (`queue:work` + `reverb:start`) + TLS Reverse Proxy

---

## 1. Production-Like Staging Verification (`staging-prod`)

Tested end-to-end against real MariaDB 13.1.2 (`APP_ENV=production`, `APP_DEBUG=false`, `QUEUE_CONNECTION=database`, `MAIL_MAILER=smtp` -> Mailpit):

| Production Gate | Verification Result |
| --- | --- |
| `php artisan ns:setup` Headless Provisioning | **PASS** — Exit code `0`, creates admin user, roles, permissions, payment types, and migrates all **88 tables** cleanly on MariaDB strict mode. |
| Browser `/do-setup/` Wizard | **PASS** — Supports `MariaDB`, `MySQL`, `SQLite`, and `PostgreSQL`; auto-creates SQLite file if needed; enforces 3s DB connection timeout; redirects cleanly to `/sign-in`. |
| Production Cache Compatibility (`config:cache`, `route:cache`, `view:cache`) | **PASS** — Fixed raw `env()` reads in `resources/views/common/dashboard-footer.blade.php` to use `config('broadcasting.*')` so Reverb WebSocket credentials survive `php artisan config:cache`. |
| Health Endpoint (`GET /up`) | **PASS** — Returns `HTTP 200 OK`. |
| Production Error Sanitization (`APP_DEBUG=false`) | **PASS** — `404`/`500` responses leak zero stack traces, vendor paths, or environment variables. |
| Transactional Queue Pipeline (`QUEUE_CONNECTION=database`) | **PASS** — `Bus::chain` (`IncreaseCashierStatsJob` -> `ProcessCustomerOwedAndRewardsJob` -> `ResolveInstalmentJob` -> `ComputeDayReportJob` -> `RecordOrderChangeJob`) + `ResetPasswordMail` processed **100%** with `failed_jobs = 0`. |
| SMTP Mail Delivery (`ResetPasswordMail`) | **PASS** — Queued password reset email delivered to Mailpit (`cashier@zashpos.uk`). |
| Module Packaging (`php artisan zash-dine:package`) | **PASS** — Reproducible `ZashDine` ZIP (`72` files, `88,247` bytes, SHA-256 `ac0269b4690e375bfddbfc8bdc5cb5b6d3b5f360edea96fcfaa2c51368433b3a`), verified by `php artisan zash-dine:validate-package-install` (`status: "success"`). |

---

## 2. Critical Production `.env` & Supervisor Requirements (Empirical Findings)

During live production staging qualification, two critical configuration rules were verified and must be followed on every customer deployment:

1. **Use `SESSION_DRIVER=file` (or `redis`) and `CACHE_DRIVER=file` (or `redis`) — NEVER `database`:**
   - ZashPOS intentionally omits Laravel's default `sessions` and `cache` DB tables (shipping `jobs` and `failed_jobs` for `QUEUE_CONNECTION=database`), matching `.env.production.example`.
   - Setting `SESSION_DRIVER=database` or `CACHE_DRIVER=database` will fail with `SQLSTATE[42S02]: Base table or view not found: sessions`. Keep `SESSION_DRIVER=file` (single-node) or `redis` (multi-node).
2. **Match `BROADCAST_DRIVER` to Supervisor `reverb:start`:**
   - When `BROADCAST_DRIVER=reverb` is set (recommended for ZashDine multi-tablet Floor + KDS real-time updates), Supervisor **must** keep `php artisan reverb:start` running alongside `php artisan queue:work`.
   - If a retail-only customer does **not** run Reverb, set `BROADCAST_DRIVER=log` in `.env` so queued `BroadcastEvent` jobs do not fail with `BroadcastException: Failed to connect` into `failed_jobs`.

---

## 3. Recommended Supervisor Configuration (`/etc/supervisor/conf.d/zashpos.conf`)

```ini
[program:zashpos-queue]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/zashpos/artisan queue:work database --sleep=2 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/zashpos/storage/logs/queue-worker.log
stopwaitsecs=3600

[program:zashpos-reverb]
command=php /var/www/zashpos/artisan reverb:start --host=127.0.0.1 --port=8080
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/zashpos/storage/logs/reverb.log
```

And in Nginx, proxy `/app` and `/apps` with WebSocket upgrade headers (`Upgrade $http_upgrade; Connection "Upgrade";`) to `http://127.0.0.1:8080`.
