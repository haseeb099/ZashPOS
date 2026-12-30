# ZashPOS on Northflank

This runbook deploys the existing ZashPOS application (retail POS, ZashDine, ZashPay, inventory, registers, accounting, refunds, staff permissions, receipts) to Northflank. It does not create paid resources. Stay on the free Developer Sandbox until you approve an upgrade.

Secret-free environment template: [`.env.northflank.example`](../../.env.northflank.example).

## Existing infrastructure this guide assumes

| Item | Value |
| --- | --- |
| Region | Europe West (London) |
| Plan | Free Developer Sandbox |
| MySQL addon | `zashpos-db` (MySQL 8.4.11, 0.2 vCPU, 512 MB, 6 GB NVMe) |
| Networking | Private, TLS enabled |
| Sandbox limits | 2 services, 2 jobs, 1 database addon |

Do not create a second database, Redis addon, or extra services without approval.

## Architecture that fits the sandbox

| Workload | Northflank type | Role env | Public port |
| --- | --- | --- | --- |
| `zashpos-web` | Combined/deployment service | `ZASHPOS_ROLE=web` | HTTP 8080, HTTPS terminated by Northflank |
| `zashpos-realtime` | Combined/deployment service | `ZASHPOS_ROLE=realtime` | HTTP/WebSocket 8080, WSS terminated by Northflank |
| `zashpos-scheduler` | Cron job | `ZASHPOS_ROLE=scheduler` | none |
| `zashpos-setup` | Manual job | `ZASHPOS_ROLE=setup` | none |

One Docker image serves all four workloads. The container entrypoint never runs `ns:demo`, never regenerates `APP_KEY`, and never runs destructive migrations.

Redis is not required. Queues, sessions, and cache use MySQL. Reverb runs as a single instance (`REVERB_SCALING_ENABLED=false`). Kitchen and Floor keep 5-second polling if a WebSocket drops.

## 1. Persistent storage (required for business files)

Northflank service filesystems are ephemeral. Product images, store logos, receipts/documents, module upload temp files, snapshots, and Modules UI uploads are business files. Do not keep them on ephemeral disks.

Northflank documents Multi Read/Write volumes (`ReadWriteMany`, storage class `nf-multi-rw`, **minimum 5 GB**) as attachable to multiple services **and jobs**. Available storage classes depend on the region. Before creating any volume:

1. In the London project, confirm the volume UI or API offers Multi Read/Write / `nf-multi-rw`.
2. Confirm both services and jobs can attach that volume (`nfObject.type` is `service` or `job`).
3. If either check fails, stop. Do not fall back to ephemeral storage.

Create **one** Multi Read/Write volume and add two mount rules on every workload:

| Workload | Container mount path | Volume mount path |
| --- | --- | --- |
| `zashpos-web` | `/var/www/html/storage` | `storage` |
| `zashpos-web` | `/var/www/html/modules` | `modules` |
| `zashpos-realtime` | `/var/www/html/storage` | `storage` |
| `zashpos-realtime` | `/var/www/html/modules` | `modules` |
| `zashpos-scheduler` | `/var/www/html/storage` | `storage` |
| `zashpos-scheduler` | `/var/www/html/modules` | `modules` |
| `zashpos-setup` | `/var/www/html/storage` | `storage` |
| `zashpos-setup` | `/var/www/html/modules` | `modules` |

A Single Read/Write volume can attach to only one workload and is not suitable here. Do not mount the volume over `/var/www/html`.

The image copies baked ZashDine and ZashPay into `/opt/zashpos/bundled-modules`. On boot, the entrypoint copies any missing baked namespace into `modules/` and never overwrites an existing module directory. That keeps first-party modules present on a first empty volume mount and keeps later Modules UI uploads across web, workers, jobs, and redeploy.

If the sandbox region cannot create a Multi Read/Write volume, stop and ask before using ephemeral storage. The compatible off-platform alternative is S3-compatible object storage such as Cloudflare R2. That path needs application work: NexoPOS media currently writes through `Storage::disk('public')` on the local disk, so R2 is not a drop-in env-only switch.

Persistent disks on Northflank Cloud are billed at about $0.12 per GiB-month and count against the sandbox $20 monthly credit. A 5 GB Multi Read/Write volume is therefore a small extra charge, not a free ephemeral disk. Approve that volume before creating it.

## 2. Build settings (all services and jobs)

| Setting | Value |
| --- | --- |
| Source | `https://github.com/haseeb099/ZashPOS.git` |
| Branch | `feature/northflank-deployment` until merged, then the release branch |
| Build type | Dockerfile |
| Dockerfile path | `/Dockerfile` |
| Build context | `/` |
| Node / PHP in image | Node 24, PHP 8.4, Composer 2, Nginx, PHP-FPM, Supervisor |

Do not put secrets in build arguments.

## 3. Secret group and MySQL linking

Create one secret group, for example `zashpos-runtime`, and attach it to both services and both jobs.

Link these addon secrets from `zashpos-db`:

| Addon field | Environment variable |
| --- | --- |
| host | `DB_HOST` |
| port | `DB_PORT` |
| database | `DB_DATABASE` |
| username | `DB_USERNAME` |
| password | `DB_PASSWORD` |

Add these values yourself (no secret values belong in Git):

| Variable | Notes |
| --- | --- |
| `DB_CONNECTION` | `mysql` |
| `MYSQL_ATTR_SSL_CA` | `/etc/ssl/certs/ca-certificates.crt` (Let's Encrypt / ISRG Root X1 is in the image CA store) |
| `APP_KEY` | Generate once locally with `php artisan key:generate --show`. Never rotate on container start. |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | Public HTTPS URL of `zashpos-web` |
| `SESSION_DRIVER` | `database` |
| `CACHE_DRIVER` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `SESSION_DOMAIN` | `null` or the web hostname |
| `SANCTUM_STATEFUL_DOMAINS` | Web hostname, no scheme |
| `CORS_ALLOWED_ORIGINS` | `https://` + web hostname |
| `BROADCAST_DRIVER` | `reverb` |
| `REVERB_APP_ID` / `REVERB_APP_KEY` / `REVERB_APP_SECRET` | Generate once; share across web and realtime. Never put `REVERB_APP_SECRET` in frontend assets. |
| `REVERB_HOST` | Public hostname of `zashpos-realtime` (no scheme) |
| `REVERB_PORT` | `443` |
| `REVERB_SCHEME` | `https` |
| `REVERB_BROADCAST_HOST` | `zashpos-realtime` (project-internal DNS) |
| `REVERB_BROADCAST_PORT` | `8080` |
| `REVERB_BROADCAST_SCHEME` | `http` |
| `REVERB_VERIFY_TLS` | `true` |
| `REVERB_ALLOWED_ORIGINS` | Web hostname only (comma-separated if you add a custom domain) |
| `REVERB_SCALING_ENABLED` | `false` |
| `LOG_CHANNEL` | `stderr` |
| `TELESCOPE_ENABLED` | `false` |
| `ZASHPOS_SETUP_TOKEN` | Long random string used only while the installer is reachable |
| `MAIL_*` | Optional until SMTP is configured. Mail-dependent features stay inactive without SMTP. |

Certificate verification stays on. Do not set `MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=false`. The application enables verified TLS whenever `MYSQL_ATTR_SSL_CA` is set.

Before the first deploy, open `zashpos-db` connection details and confirm:

- `TLS_ENABLED` is true
- `HOST` is the addon hostname, not an IP address
- the container CA store at `/etc/ssl/certs/ca-certificates.crt` contains the Let's Encrypt / ISRG Root X1 certificate Northflank uses for addon TLS

Connect with that injected `HOST`. Hostname verification fails if the client uses a forwarded IP. Live confirmation against the actual addon is required at deploy time; this repository does not disable verification to work around a mismatch.

PHP-FPM is capped at 6 workers so web + queue + Reverb + scheduler stay under a 32-connection budget.

## 4. Create `zashpos-web`

1. Create a deployment service named `zashpos-web`.
2. Use the Dockerfile settings above.
3. Runtime command: leave the image entrypoint. Set `ZASHPOS_ROLE=web`.
4. Port: HTTP `8080`, public.
5. Health checks:
   - Startup / liveness: HTTP `GET /up` on port 8080
   - Readiness: HTTP `GET /up/ready` on port 8080
6. Attach the shared volume with both mounts: `/var/www/html/storage` and `/var/www/html/modules`.
7. Attach the secret group.
8. Suggested sandbox size: 0.2–0.5 vCPU and 512 MB–1 GB RAM. Raise only with approval.

`/up` returns plain `OK` and no environment data. `/up/ready` returns `OK` or `UNAVAILABLE`.

Northflank terminates HTTPS. Laravel trusts `X-Forwarded-*` so generated URLs and secure cookies stay HTTPS.

## 5. Create `zashpos-realtime`

1. Create a deployment service named `zashpos-realtime`.
2. Same Dockerfile and image.
3. `ZASHPOS_ROLE=realtime`.
4. Port: HTTP `8080`, public, WebSocket capable. Northflank HTTPS termination provides WSS.
5. Health check: TCP or HTTP on port 8080. Reverb accepts connections on that port; `/up` is not served by this role.
6. Attach the same volume mounts (`storage` and `modules`) and secret group.
7. Suggested sandbox size: 0.1–0.2 vCPU and 256–512 MB RAM.

Supervisor starts `php artisan reverb:start --host=0.0.0.0 --port=8080` and `php artisan queue:work --sleep=1 --tries=3 --max-time=3600 --memory=128`, and restarts either process if it exits.

Browsers load the POS from `zashpos-web` and open Echo against the public `REVERB_HOST` with TLS. Laravel on the web service broadcasts to `zashpos-realtime:8080` on the private network.

Authenticated channels already used by ZashDine:

- `zash-dine.kitchen`
- `zash-dine.floor`
- `App.User.{id}` for waiter-ready alerts

## 6. Create `zashpos-scheduler`

Create a cron job named `zashpos-scheduler`:

| Setting | Value |
| --- | --- |
| Schedule | `* * * * *` |
| Concurrency | Forbid |
| Command / role | `ZASHPOS_ROLE=scheduler` (runs `php artisan schedule:run`) |
| Volume | same `storage` and `modules` mounts; confirm the job UI can attach the volume before creating the scheduler |

`Forbid` plus Laravel cache locks prevents overlapping scheduler runs. Database cache is required for those locks across containers.

## 7. Initial installation (`zashpos-setup`)

Create a **manual** job named `zashpos-setup` with `ZASHPOS_ROLE=setup`. Attach the same `storage` and `modules` volume mounts.

Safe first run (no install):

- Leave `ZASHPOS_RUN_SETUP=false`
- Confirm the job can reach MySQL over TLS
- Set `ZASHPOS_SETUP_TOKEN` before `zashpos-web` is made public. Production web refuses to start the installer while the token is empty.

One-time install:

1. Set `ZASHPOS_RUN_SETUP=true`
2. Set `NS_SETUP_STORE_NAME`, `NS_SETUP_ADMIN_USERNAME`, `NS_SETUP_ADMIN_EMAIL`, `NS_SETUP_ADMIN_PASSWORD`
3. Run the job once
4. Immediately set `ZASHPOS_RUN_SETUP=false` and delete the admin password from the job environment

The job refuses to install if ZashPOS is already installed. It does not run `ns:demo`. If a previous run left tables without `nexopos_options`, the job exits non-zero and does not rerun `ns:setup`.

After a completed install, the job enables ZashDine and ZashPay, runs their migrations, and verifies enabled state plus pending migrations. Any enable or migrate failure exits non-zero. Rerunning the job on an already installed database retries module activation without repeating `ns:setup`.

Browser installer alternative: open `https://<web-host>/do-setup?setup_token=<ZASHPOS_SETUP_TOKEN>`. After installation, `/do-setup` is blocked by the existing not-installed middleware. Production installer routes return 403 until the token is set.

ZashPay integrated PDQ stays disabled until `zash_pay_integrated_enabled` is turned on. The simulator connector is blocked when `APP_ENV=production`.

## 8. Safe later migrations

Do not migrate automatically on web startup.

For a reviewed upgrade:

1. Take a MySQL dump and a `storage/app` archive
2. Deploy the new image
3. Run `zashpos-setup` with `ZASHPOS_RUN_MIGRATIONS=true`. The job runs Laravel root `migrate --force`, then `php artisan zashpos:migrate-pending` so nested `database/migrations/{core,create,update}` files execute through `UpdateService` and are recorded in the ZashPOS `migrations` table. It then migrates ZashDine/ZashPay and fails if anything remains pending.
4. Confirm `/up/ready`, login, POS, Kitchen, and Floor

Never run `migrate:fresh`, `migrate:reset`, or `ns:demo` on this database.

The new `sessions`, `cache`, and `cache_locks` tables are created by core migrations on fresh install and by `database/migrations/update/2026_12_30_000001_create_sessions_and_cache_tables.php` on upgrade. Container startup also runs `php artisan zashpos:ensure-runtime-tables`, which creates those three tables if they are missing and never drops data.

## 9. SMTP, hardware, and payments

These stay inactive until you configure them:

- SMTP (`MAIL_HOST`, credentials, from address)
- Physical receipt printers, cash drawers, barcode scanners, kitchen printers
- Standalone PDQ logging works as a payment type; live integrated terminals need a later provider connector and keys

Do not treat unconfigured integrations as operational.

## 10. Custom domains

1. Add the domain on the `zashpos-web` public port.
2. Add a separate hostname on `zashpos-realtime` if browsers should use `wss://realtime.example.com`.
3. Update `APP_URL`, `SANCTUM_STATEFUL_DOMAINS`, `CORS_ALLOWED_ORIGINS`, `REVERB_HOST`, and `REVERB_ALLOWED_ORIGINS`.
4. Redeploy web so Blade Echo config picks up the new runtime values. Reverb secrets stay server-side.

## 11. Backups and recovery

`php artisan zashpos:backup` is SQLite-only and will refuse MySQL.

For this addon:

```bash
mysqldump --single-transaction --routines --triggers \
  -h"$DB_HOST" -P"$DB_PORT" -u"$DB_USERNAME" "$DB_DATABASE" \
  > zashpos-db.sql
```

Also archive the persistent volume (`storage/app`, especially `storage/app/public`).

Restore only into an isolated schema for a drill. Keep `APP_KEY` with the backup; encrypted cookies and values cannot be recovered without it.

Northflank addon backups, if enabled on your plan, are additional protection, not a substitute for a tested restore.

## 12. Troubleshooting

| Symptom | Check |
| --- | --- |
| Web health fails | `APP_KEY` present; MySQL TLS CA path; `/up` vs `/up/ready` |
| SQLSTATE SSL errors | `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt`; use the addon `HOST`, not an IP; do not disable verification |
| Login works then CSRF/401 | `APP_URL`, `SANCTUM_STATEFUL_DOMAINS`, `SESSION_SECURE_COOKIE=true` |
| Installer 403 on a fresh production site | Set `ZASHPOS_SETUP_TOKEN` and pass `?setup_token=` |
| Kitchen/Floor stay on polling only | Realtime service public, `REVERB_HOST`/`443`/`https`, `REVERB_ALLOWED_ORIGINS` equals the web host, matching `REVERB_APP_KEY` on both services |
| Mixed content / WS blocked | `REVERB_SCHEME=https` and port 443 |
| Uploaded images or modules vanish | Shared RWX volume `storage` and `modules` mounts missing on web |
| Setup job reports success but ZashDine is disabled | Job logs must show `zashpos:assert-modules-ready`; a non-zero exit is a failed activation |
| Queue jobs never finish | `zashpos-realtime` queue process running; `QUEUE_CONNECTION=database` |
| Scheduler never ticks | Cron job schedule `* * * * *`, concurrency Forbid |
| Too many connections | Keep one web replica, FPM `max_children=6`, one queue worker |
| Installer 403 | Pass `setup_token` or use the setup job |

## 13. Upgrade to production hosting

Northflank documents the Developer Sandbox as unsuitable for production. For the first paying customers:

1. Upgrade the Northflank plan (approval required)
2. Keep the same image and two-service layout
3. Increase MySQL connections, storage, and RAM
4. Enable automated addon backups
5. Add a custom domain and monitored SMTP
6. Keep Redis optional; add it later only if queue/cache load requires it
7. Re-run the backup/restore drill on the production addon

## 14. Local development

Local `.env.example` defaults are unchanged: file sessions/cache, sync queues, optional Reverb. Docker deployment files are unused by `php artisan serve` and Vite.
