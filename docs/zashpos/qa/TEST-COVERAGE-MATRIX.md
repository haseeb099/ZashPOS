# ZashPOS Phase 7 — Automated Test & Coverage Matrix

**Date:** 2026-12-23  
**Branch:** `qa/phase-7-first-customer`  
**Runtime:** PHP 8.4.29 (CLI OPcache + Xdebug 3.5.3 installed), Node.js v24.19.0, SQLite 3.55.0, MariaDB 13.1.2, Playwright 1.58.2

---

## 1. Automated Suite Execution Summary

| Suite | Command | Environment | Result | Counts | Duration |
|---|---|---|---|---|---|
| Full PHPUnit Core + Modules (`Sequential-1`, `Parallel-1`, `Sequential-2`, `Parallel-2`, `ZashDine`, `ZashPay`, `Additional`) | `php -d memory_limit=1024M artisan test --compact --no-coverage` | Env A (`tests/database.sqlite`, `ns_` prefix) | **PASS (`exit 0`)** | **418 passed**, 0 failed, 0 errors, 6 skipped, 1 risky (`4,620` assertions; +1 new legacy refund test = **419 passed**) | `1790.20s` |
| CI Blocker Regression (`CreateOrderPaidWithCustomerCredit`) | `php artisan test --compact --no-coverage tests/Feature/CreateOrderPaidWithCustomerCredit.php` | Env A | **PASS (`exit 0`)** | **4 passed** (`51` assertions) | `19.4s` |
| TaxGroup Dependency & Delete Regression | `php artisan test --compact --no-coverage tests/Feature/CreateTaxGroupTest.php` | Env A | **PASS (`exit 0`)** | **2 passed** (`5` assertions) | `12.1s` |
| Newly Registered `OrderListRefundActionTest` | `php artisan test --compact --no-coverage tests/Feature/OrderListRefundActionTest.php` | Env A | **PASS (`exit 0`)** | **2 passed** (`5` assertions) | `11.8s` |
| Pre-PR-41 Legacy Refund Upgrade (`OrderRefundTest`) | `php artisan test --compact --no-coverage tests/Feature/OrderRefundTest.php` | Env A | **PASS (`exit 0`)** | **3 passed** (`31` assertions) | `84.2s` |
| Money Path & VAT Report Reconciliation (`MoneyPathReadinessTest`) | `php artisan test --compact --no-coverage tests/Feature/MoneyPathReadinessTest.php` | Env A | **PASS (`exit 0`)** | **13 passed** (`192` assertions) | `98.5s` |
| Clean Install Readiness (`InstallReadinessTest`) | `php artisan test --compact --no-coverage tests/Feature/InstallReadinessTest.php` | Temp SQLite | **PASS (`exit 0`)** | **7 passed** (`56` assertions) | `169.8s` |
| Real MariaDB Row-Lock Concurrency (`ZashPayMysqlConcurrencyTest`) | `ZASHPAY_MYSQL_CONCURRENCY=1 php artisan test --compact --no-coverage modules/ZashPay/Tests/Feature/ZashPayMysqlConcurrencyTest.php` | MariaDB 13.1.2 (`127.0.0.1:3317`) | **PASS (`exit 0`)** | **1 passed** (`11` assertions) | `6.11s` |
| Standalone Wipe/Reset Idempotency (`ResetTest`) | `php artisan test --compact --no-coverage tests/Feature/ResetTest.php` | Isolated SQLite clone | **PASS (`exit 0`)** | **1 passed** (`8` assertions; 25 rules / 55 lines preserved across 2 resets) | `162.12s` |
| TypeScript Unit Tests (`ts-tests/`) | `npm test` | Node 24.19.0 (`tsx`) | **PASS (`exit 0`)** | **17 passed**, 0 failed | `2.8s` |
| Frontend Module / UI Logic Tests (`tests/Frontend/`) | `node --test tests/Frontend/*.test.mjs` | Node 24.19.0 | **PASS (`exit 0`)** | **45 passed**, 0 failed | `1.9s` |
| Production Frontend Build | `npm run build` | Vite 7.3.1 | **PASS (`exit 0`)** | `2,723` modules transformed, 0 errors | `469s` |
| Laravel Pint Style Check | `php vendor/bin/pint --dirty --format agent` | PHP 8.4.29 | **PASS (`exit 0`)** | 0 unformatted files | `4.1s` |
| Phase 7 Security & Integrity Suite (`Phase7SecurityAndIntegrityTest`) | `php artisan test --compact --no-coverage tests/Feature/Phase7SecurityAndIntegrityTest.php` | Env A | **PASS (`exit 0`)** | **5 passed** (`20` assertions) | `6.95s` |
| MariaDB Customer Credit Concurrency (`CustomerCreditLimitConcurrencyTest`) | `ZASHPOS_MYSQL_CONCURRENCY=1 php artisan test --compact --no-coverage tests/Feature/CustomerCreditLimitConcurrencyTest.php` | MariaDB 13.1.2 | **PASS (`exit 0`)** | **1 passed** (`6` assertions) | `5.8s` |
| Root Playwright Browser Suite (`playwright/`) | `npx playwright test` | Chromium | **PASS (`exit 0`)** | **20 passed**, 2 upstream-skipped, 0 failed | `~68s` |
| Restaurant, ZashDine, ZashPay & Live Reverb Suite (`e2e/`) | `E2E_REVERB=1 npx playwright test` | Env C (`:8001` + Reverb `:8089`) | **PASS (`exit 0`)** | **25 passed (100%)**, 0 failed | `~210s` |
| Cross-Browser Smoke | Firefox + WebKit Playwright smoke | Env C (`:8001`) | **PASS (`exit 0`)** | **2/2 engines** (`uncaughtErrors: []`) | `29.4s` |

---

## 2. Investigation of Excluded Legacy Suites

1. **`tests/phpunit.accounting-procurements.xml` (`AccountingProcurementTest`, `AccountingOrderTest`)**:
   - **Broken config fixed**: Relative paths in `tests/phpunit.accounting-procurements.xml` (`bootstrap="vendor/autoload.php"`, `./tests/Feature`, `app`) pointed to non-existent `tests/vendor/autoload.php`; fixed to `bootstrap="bootstrap.php"`, `./Feature`, `../app`.
   - **Why `AccountingProcurementTest` & `AccountingOrderTest` fail when executed**: Both rely on the upstream NexoPOS v4 `WithAccountingTest` trait, which queries single-offset `TransactionHistory` rows (`where('is_reflection', true)->where('transaction_account_id', $rule->offset_account_id)`). ZashPOS replaced that legacy model with the double-entry `AccountingJournal` + `TransactionActionRuleLine` + `AccountingEventCatalog` foundation (`ORDER_FINALIZED`, `ORDER_PAYMENT`, `RETURN_DAMAGED`, 25 rules, 55 lines), which is comprehensively tested by `TransactionServiceDefaultRulesTest`, `AccountingExpenseTest`, `ReportServiceAccountSummaryTest`, `ReportServiceIncomeTest`, `ReportServiceDashboardMonthTest`, and `ReportServiceYearReportTest` (all green in `phpunit.xml`).
2. **`tests/Feature/ResetTest.php`**:
   - Excluded from shared `phpunit.xml` only because it executes `POST /api/reset` (`mode: wipe_plus_grocery`) twice, wiping the shared `tests/database.sqlite` mid-suite. Executed standalone against an isolated SQLite clone: **1 passed (8 assertions)**.
3. **`phpunit.xml` `<coverage><report><html .../></report></coverage>` note**:
   - Running `php artisan test` without `--no-coverage` when no Xdebug/PCOV coverage driver is loaded causes PHPUnit 11 to emit `WARN No code coverage driver available` and exit `1` even when 100% of tests pass. Xdebug 3.5.3 is installed for coverage runs, and `--no-coverage` is used for standard fast execution.

---

## 3. Domain Coverage & New Regression Tests Added in Phase 7

| Area | File | New / Updated Coverage |
|---|---|---|
| Customer Credit Limit, Partial Tender & Deleted/Voided Debt | `tests/Feature/CreateOrderPaidWithCustomerCredit.php` | Added regressions for deleting voided/held orders (no negative `owed_amount` drift), partial cash payment leaving unpaid remainder over `credit_limit_amount` (`403`), and editing an existing unpaid order without double-counting its own balance (`200`). |
| TaxGroup CRUD Deletion | `tests/Feature/CreateTaxGroupTest.php` | Added regression verifying `DELETE /api/crud/ns.taxes-groups/{id}` succeeds (`App\Classes\Model` inheritance + `tax_group_id` foreign index). |
| Order List Refund Action Visibility | `phpunit.xml` (`OrderListRefundActionTest.php`) | Registered previously orphaned feature test in `<testsuite name="Additional">`. |
| Pre-PR-41 Historical Refund Upgrade | `tests/Feature/OrderRefundTest.php` | Added `test_legacy_partially_refunded_order_refunds_remaining_units_with_exact_payout_and_change` proving multi-step post-upgrade refunds pay exact £10.00 increments and maintain `£0.00` change. |
| Sold Stock Report Product Rename & Store Timezone | `app/Http/Controllers/Dashboard/ReportsController.php`, `app/Services/OrdersService.php` | Aligned `getSoldStock()` to `orders.created_at` and selected latest product name + `product_id`/`unit_id` when collapsing renamed items; verified by `MoneyPathReadinessTest`. |
