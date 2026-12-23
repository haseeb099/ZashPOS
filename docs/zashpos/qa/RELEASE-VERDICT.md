# First-Customer Release Verdict — ZashPOS Phase 7

**Date:** 2026-12-23
**Qualification Branch:** `qa/phase-7-first-customer`
**Baseline Evaluated:** `master` (`5ad77e0`) + 17 Phase 7 bug/security/reliability fixes verified on `qa/phase-7-first-customer`

---

## Release Decision: **GO FOR FIRST UK CUSTOMER DEPLOYMENT** *(Subject to On-Site Physical Hardware Checklist)*

ZashPOS (Core POS, Accounting, Inventory, Registers, Reporting, **ZashDine** restaurant floor/KDS/modifiers/live Reverb, and **ZashPay** standalone PDQ payment workflow) has passed end-to-end functional, penny-level UK VAT & refund reconciliation, real-time WebSocket, MariaDB 13.1 production staging, security hardening, and full backup/restore disaster recovery qualification.

---

## 1. Quantitative Qualification Summary

| Verification Pillar | Result |
| --- | --- |
| **PHPUnit Automated Suites** | **425+ passed, 0 failed, 0 errors** (Core Sequential/Parallel/Additional + `ZashDine` + `ZashPay` + `AccountingTest` + `ResetTest` + MariaDB `CustomerCreditLimitConcurrencyTest` + 5 new `Phase7SecurityAndIntegrityTest` regressions) |
| **Frontend & TypeScript Suites** | **17 / 17** Vitest (`npm test`) + **45 / 45** Node frontend tests (`node --test tests/Frontend/*.test.mjs`) + clean Vite `npm run build` |
| **Playwright Browser Suites** | **20 / 20** active root `playwright/` specs + **25 / 25 (100%)** `e2e/` restaurant/ZashDine/ZashPay/live-Reverb specs + **Firefox & WebKit** cross-browser smoke (`0` uncaught errors) |
| **MariaDB 13.1 Financial & UK VAT Reconciliation** | **`£0.00` variance** across `£774.40` gross sales, `£128.00` UK 20% VAT (`exclusive` + `inclusive`), `£6.00` async cash change (`RecordOrderChangeJob`), split cash/PDQ tender, `£6.40` (`£1.42 + £1.42 + £3.56`) 3-step refund, 33-order endurance, `£509.00` Z-report close, and 77 accounting journals |
| **Disaster Recovery Proofs** | **PASS (`0` data loss)** on both real **MariaDB 13.1.2** (`88` tables via `proof-mysql-backup-restore.ps1`) and **SQLite** (`PRAGMA integrity_check = ok`) |
| **Module Packaging Proof** | **PASS** — `zash-dine:package` (`72` files, SHA-256 `ac0269b4690e375bfddbfc8bdc5cb5b6d3b5f360edea96fcfaa2c51368433b3a`) + `zash-dine:validate-package-install` (`status: "success"`) |

---

## 2. Critical & High-Impact Defects Caught and Resolved in Phase 7

1. **Customer Credit Limit Concurrency, Partial-Tender Bypass & Void Leak** (`OrdersService.php`, `OrderAfterPaymentStatusChangedEventListener.php`, `UncountDeletedOrderForCustomerJob.php`) — Fixed CI blocker `CreateOrderPaidWithCustomerCredit:182` and hardened real concurrent credit enforcement under MariaDB row locks.
2. **Module ZIP Upload RCE & Zip-Slip Vulnerability** (`ModulesService.php`) — Eliminated shell `exec('chmod -R ...')`, blocked `../` archive traversal, and enforced strict `<namespace>` regex validation.
3. **Negative Flat Discount Exploit & `discount_percentage` Precedence Bug** (`OrdersService.php`) — Blocked negative flat discounts (`NotAllowedException`) and fixed PHP operator precedence when `discount_percentage` is omitted.
4. **MariaDB Strict-Mode `CustomerService::create()` Crash** (`CustomerService.php`, `CustomerCrud.php`) — Populated required `nexopos_users.username`, `email`, `password`, and `group_id` defaults when omitted on API/service customer creation.
5. **KDS & Floor Stale-Poll Race Condition** (`kitchen-script.blade.php`, `floor-script.blade.php`) — Added monotonic request sequence + mutation epoch guards so in-flight 5s background polls never overwrite freshly bumped tickets or occupied tables.
6. **Production `config:cache` Breaking Reverb Echo Footer** (`dashboard-footer.blade.php`) — Replaced raw `env('BROADCAST_DRIVER')` calls with `config('broadcasting.*')` and enabled `['ws', 'wss']` transports.
7. **Unreachable-DB Request Hang (`App::installed()`) & MariaDB Setup/Backup Parity** (`App.php`, `SetupService.php`, `SetupCommand.php`, `EnvEditor.php`, `BackupInstanceCommand.php`, `ResetService.php`, `setup-configuration.vue`, `TaxGroup.php`, `Unit.php`, `Product.php`, `NsDependable.php`, `AboutSettings.php`).
8. **CI & Dependabot Drift** (`.github/workflows/laravel.yml`, `.github/workflows/build.yml`, `.github/dependabot.yml`) — Aligned SQLite DB path, removed Xdebug coverage slowdowns, added frontend & `zash-dine:package` gates, and fixed Dependabot paths/reviewer.

---

## 3. Conditions & Pre-Go-Live Actions

1. **Mandatory On-Site Peripheral Sign-Off:** Complete `docs/zashpos/qa/HARDWARE-ACCEPTANCE.md` on the customer's physical counter terminal, thermal receipt printer, RJ11 cash drawer, barcode scanner, standalone PDQ terminal, and KDS tablet before opening live trade.
2. **Production `.env` & Supervisor Rules:** Follow `docs/zashpos/qa/DEPLOYMENT-QUALIFICATION.md` (`SESSION_DRIVER=file`/`redis`, `CACHE_DRIVER=file`/`redis`, and run `reverb:start` under Supervisor whenever `BROADCAST_DRIVER=reverb`).
3. **Composer Security Audit Clean (`0` Advisories):** Owner-approved targeted `composer update` (`D-023`) applied on `qa/phase-7-first-customer` (`guzzlehttp/guzzle` `7.19.1`, `laravel/reverb` `v1.15.0`, `laravel/pint` `v1.33.0`, `league/commonmark` `2.11.1`, `predis/predis` `v3.8.2`, `symfony/*` `v7.4.27`, `symfony/string` `v8.2.2`); `composer audit` reports **`No security vulnerability advisories found.`** Open Dependabot PRs left untouched for manual review per owner direction.
