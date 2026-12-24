# ZashPOS Phase 7 — Fresh Installation, Setup Wizard & Upgrade Qualification

**Date:** 2026-12-23  
**Branch:** `qa/phase-7-first-customer` (`5ad77e086d4ce532fbe6b54bf8a2a2e65d8e9c6c` base)  
**Isolated Environments Tested:**
- `fresh-cli` (`D:\ZashPOS\qa-envs\fresh-cli`, SQLite `database/fresh.sqlite`, port `8011`)
- `fresh-web` (`D:\ZashPOS\qa-envs\fresh-web`, Browser `/do-setup` SQLite `database/database.sqlite` with `ns_` prefix, port `8012`)
- `fresh-mysql` (`D:\ZashPOS\qa-envs\fresh-mysql`, MariaDB 13.1.2 `127.0.0.1:3317` schema `zashpos_qa_fresh_mysql`, port `8013`)
- Upgraded baseline (`tests/database.sqlite`, migrated through all core + `ZashDine` + `ZashPay` update migrations)

---

## 1. CLI Fresh Installation (`php artisan ns:setup`) & Demo Seeding (`php artisan ns:demo`)

| Check | Driver | Command / Action | Result | Evidence |
|---|---|---|---|---|
| Weak admin password rejected | SQLite | `php artisan ns:setup --admin_password=password ...` | **PASS** | Exit code `1`; `PasswordPolicy` message returned (`At least 10 characters, with upper and lower case letters, a number and a symbol.`). |
| Missing DB env / already-installed exit code | SQLite / MySQL | `php artisan ns:setup` when DB env missing or already installed | **FIXED & PASS** | Fixed `app/Console/Commands/SetupCommand.php` lines 87 & 92: previously `return $this->error(...)` returned `null` (exit code `0`) on missing DB config or duplicate install; now returns `Command::FAILURE` (`1`). |
| Clean CLI SQLite install | SQLite | `php artisan ns:setup` with strong password | **PASS** | `SETUP_SQLITE_EXIT=0`; 77 core tables, 138 permissions, 5 roles, 4 core payment types, 25 accounting rules created. |
| Clean CLI MariaDB 13.1 install | MySQL / MariaDB 13.1.2 | `php artisan ns:setup` on `zashpos_qa_fresh_mysql` | **PASS** | `SETUP_MYSQL_EXIT=0`; 77 core tables + 11 module tables (`ZashDine` + `ZashPay` = 88 total), 144 permissions. |
| `php artisan ns:demo` idempotency | SQLite & MariaDB | Executed twice consecutively (`DEMO_RUN_1`, `DEMO_RUN_2`) | **PASS** | Both runs exited `0`; generated strong one-time random cashier password (`PasswordPolicy`-compliant); no duplicate roles, accounting rules (`25`), or rule lines (`55`). |

---

## 2. Browser Setup Wizard (`/wizard` & `/do-setup`) Hands-On Qualification

Executed in a real Chromium browser (`cursor-ide-browser`) against an uninstalled instance (`http://127.0.0.1:8012`) starting from `.env.example` with **no** pre-created `database/database.sqlite` and `APP_DEBUG=false`.

### Bugs Discovered & Fixed During Real Browser Installer Testing

1. **P0 — `/do-setup` HTTP 500 `Maximum execution time of 30 seconds exceeded` when `.env` default MySQL (`127.0.0.1:3306`) is unreachable**:
   - **Root cause**: `App::bypassesInstalledCache()` (`app/Services/Helpers/App.php`) bypassed cache on every `Helper::installed()` call during `GET /do-setup`, triggering 20+ sequential TCP connection timeouts (~2s each = 40s+ > 30s) within a single request before the wizard could even render.
   - **Fix**: Memoized connection-refused signatures per connection config within non-console HTTP requests in `app/Services/Helpers/App.php` and added `PDO::ATTR_TIMEOUT => 3` on `database.connections.test` in `SetupService::saveDatabaseSettings()`.
2. **P0 — `EnvEditor::writeKey()` corrupted Windows paths & `$` passwords, and `EnvEditor::set()` blanked `REVERB_APP_SECRET`**:
   - **Root cause**: `preg_replace($pattern, $line, $contents, 1)` interpreted `\\` and `$0`–`$99` in `$line`, turning `"D:\\...\\fresh-web\\..."` into `"D:\...\fresh-web\..."` where `\f` became ASCII Form Feed (`0x0C`) in `phpdotenv` (bouncing the wizard back from `#/configuration` to `#/database`), and corrupting any password containing `$1`. Additionally, `Str::uuid()` returned a `Stringable` object rejected by `is_string($value)`, writing `REVERB_APP_SECRET=""` on every browser install.
   - **Fix**: Replaced `preg_replace` with `preg_replace_callback` in `app/Services/EnvEditor.php`, accepted `\Stringable` values, cast `(string) Str::uuid()`, and normalized SQLite `DB_DATABASE` paths to forward slashes in `app/Services/SetupService.php`.
3. **P0 — Browser SQLite auto-creation & non-SQLite wipe bug**:
   - **Root cause**: `SetupService::saveDatabaseSettings()` called `DB::connection('test')->getPdo()` before creating `database/database.sqlite` (failing when absent) and truncated `database/database.sqlite` unconditionally even when configuring MySQL.
   - **Fix**: Created `database/database.sqlite` prior to `getPdo()` when `database_driver === 'sqlite'` and restricted truncation to `sqlite`.
4. **P0 — Browser `POST /api/setup/configuration` 30-second mid-migration fatal timeout & frozen spinner**:
   - **Root cause**: Running 140+ core/create/update migrations over HTTP exceeded PHP's default 30s web `max_execution_time` (`Illuminate\Database\Connection.php:584`), leaving a half-migrated database. Additionally, `setup-configuration.vue` passed `error.data` instead of `error.data || error` to `triggerFieldsErrors()`.
   - **Fix**: Added `@set_time_limit(300)` in `SetupService::runMigration()` and updated `resources/ts/pages/setup/setup-configuration.vue` error handling (rebuilt Vite bundle).
5. **P1 — Selecting `MariaDB` in Setup Wizard dropdown was unconfigured**:
   - **Root cause**: `database.vue` offered `MariaDB` (`mariadb`), but `config/database.php` had no `mariadb` connection, `SetupService::updateAppDBConfiguration()` skipped writing `.env` keys for `mariadb`, and `App::tableHasIndex()` threw `Unsupported database driver: mariadb`.
   - **Fix**: Added `mariadb` connection in `config/database.php`, handled `['mysql', 'mariadb']` in `SetupService::updateAppDBConfiguration()`, and added `case 'mariadb':` in `App::tableHasIndex()`.

### Browser Setup Wizard Verification Matrix (Post-Fix)

| Step | Action | Expected | Observed |
|---|---|---|---|
| 1 | Visit `/wizard` before install | `302` redirect to `/do-setup` | **PASS** (`HTTP 302 -> /do-setup#/`, renders Welcome screen in ~2s) |
| 2 | Submit unreachable MySQL (`localhost:3306`) | Reject cleanly in ≤3s without 500 | **PASS** (`HTTP 403` `"Unable to reach the host"` in ~3s) |
| 3 | Select `SQLite` with missing `database.sqlite` & click `Save Settings` | Auto-create `database.sqlite`, write valid `.env` + UUID `REVERB_APP_SECRET`, advance to `#/configuration` | **PASS** (`database.sqlite` created, `REVERB_APP_SECRET` populated, landed on `#/configuration`) |
| 4 | Submit weak password (`weakpassword1`) | Reject via `PasswordPolicy` (`HTTP 422`) | **PASS** (rejected, installation not executed) |
| 5 | Submit compliant admin credentials (`admin_web`) & click `Install` | Complete all migrations, redirect to `/sign-in` | **PASS** (completed cleanly, redirected to `/sign-in`) |
| 6 | Visit `/wizard` and `/do-setup` post-install | `/wizard` -> `/sign-in`; `/do-setup` -> `403` | **PASS** (`/wizard` -> `/sign-in`; `/do-setup` -> `HTTP 403`) |
| 7 | Sign in as `admin_web` | Land on `/dashboard` with 0 console/server errors | **PASS** (`Dashboard — ZashPOS UK Web Store` loaded cleanly) |

---

## 3. 4-Way Schema, Permission, Role, Payment-Priority & Accounting Parity

| Dimension | CLI `ns:setup` (SQLite) | Browser `/do-setup` (SQLite `ns_`) | CLI `ns:setup` + Modules (MariaDB 13.1) | Upgraded Schema (`tests/database.sqlite`) | Parity Verdict |
|---|---|---|---|---|---|
| Core tables | `77` | `77` | `77` (+ `11` module tables = `88`) | `88` | **100% Exact (`diff = []`)** |
| Permissions | `138` | `138` | `144` (`138` core + `6` module) | `144` | **100% Exact** |
| Roles | `5` (`admin`, `nexopos.store.administrator`, `nexopos.store.cashier`, `nexopos.store.customer`, `user`) | `5` (identical) | `5` (identical) | `5` (identical) | **100% Exact** |
| Default payment priorities | `cash-payment: 0`, `bank-payment: 1`, `account-payment: 2`, `card-standalone-pdq: 10` | Identical | Identical (+ inactive `card-integrated-pdq`) | Identical | **100% Exact (`cash-payment` first)** |
| Accounting rules | `25` rules / `55` lines | `25` rules / `55` lines | `25` rules / `55` lines | `25` rules / `55` lines | **100% Exact** |

---

## 4. Pre-PR-41 Historical Refund Upgrade Qualification

- **Bug Found & Fixed During Upgrade Review**:
  - Prior to PR #41 (`2026_12_16_100000_add_refunded_quantity_to_orders_products.php`), partial refunds reduced `OrderProduct::quantity` and `Order::total` while recording an `OrderRefund` row (`refunded_quantity = 0`).
  - While `OrdersService::refreshOrder()` checked `$hasRefunds && $refundedQuantity <= 0`, `OrdersService::allocateRefundPayout()` computed `$collected = min($order->tendered, $order->total)` and subtracted `$alreadyRefunded` — double-subtracting the historical refund on subsequent post-upgrade refunds (yielding a **£0.00 payout** instead of £10.00) and breaking `$order->change` once `refunded_quantity` became `> 0`.
  - **Fix**: Added `OrdersService::resolveLegacyReducedRefundTotal()` comparing historical `OrderProductRefund` quantities against `OrderProduct::refunded_quantity`, wired into both `allocateRefundPayout()` and `refreshOrder()`, and verified via `OrderRefundTest::test_legacy_partially_refunded_order_refunds_remaining_units_with_exact_payout_and_change`.
