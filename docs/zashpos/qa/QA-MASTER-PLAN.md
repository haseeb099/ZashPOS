# ZashPOS Phase 7 — First-Customer Release Qualification Master Plan

## 1. Objective
Execute complete end-to-end release qualification of ZashPOS from `origin/master` (`5ad77e086d4ce532fbe6b54bf8a2a2e65d8e9c6c`, post-PR #41) in an isolated Git worktree (`D:\ZashPOS\ZashPOS-phase7`, branch `qa/phase-7-first-customer`), resolve release-blocking defects with minimal safe commits and regression tests, perform real browser exploratory QA across all supported workflows and viewports, reconcile every financial calculation to the penny, audit security and dependencies, verify packaging/backup/restore/staging readiness, and deliver evidence-backed release verdicts across all eight target scopes.

## 2. QA Environment Architecture
To guarantee zero cross-contamination between automated test suites, clean installer tests, E2E browser suites, and production-like MySQL/MariaDB staging, four isolated environments are maintained:

| Env | Purpose | DB Engine | DB Location / Schema | Host / Port | Cookie / Cache Isolation | Debug / Env |
| --- | --- | --- | --- | --- | --- | --- |
| **Env A** | Automated PHPUnit core + module suites | SQLite | `D:\ZashPOS\ZashPOS-phase7\tests\database.sqlite` | In-process HTTP kernel | `SESSION_DRIVER=array`, `CACHE_DRIVER=array` | `APP_ENV=TESTING`, `APP_DEBUG=true` |
| **Env B** | Fresh customer install (CLI `ns:setup` & Browser `/do-setup/`) + pre-PR-41 upgrade | SQLite & MariaDB | `D:\ZashPOS\qa-envs\fresh-cli\database\fresh.sqlite`, `D:\ZashPOS\qa-envs\fresh-web\database\fresh-web.sqlite` | `127.0.0.1:8011` / `127.0.0.1:8012` | `zashpos_qa_fresh_*` | `APP_ENV=local`, `APP_DEBUG=false` |
| **Env C** | ZashDine / ZashPay Playwright E2E + simulator & exploratory restaurant/retail QA | SQLite | `D:\ZashPOS\ZashPOS-phase7\database\e2e.sqlite` (via `.env.e2e`) + `database\root-e2e.sqlite` | `127.0.0.1:8001` (E2E) / `127.0.0.1:8002` (Root E2E) | `zashpos_e2e_p7` / `zashpos_root_e2e_p7` | `APP_ENV=local` (simulator enabled) |
| **Env D** | Production-like MariaDB/MySQL staging + Reverb + Queue + Scheduler + Mailpit | MariaDB 13.1 / MySQL | Dedicated schema `zashpos_qa_staging` (restore drill target: unique `zashpos_rstr_*`) | `127.0.0.1:8016` (App) + Reverb WS (`127.0.0.1:8085`) + Mailpit (`127.0.0.1:31025`/`38025`) | `zashpos_prod_qa_session` / `zashpos_prod_qa_cache` | `APP_ENV=production`, `APP_DEBUG=false` |

## 3. Execution Workstreams
1. **Repository & Context Recovery** (`REPOSITORY-BASELINE.md`, `BRANCH-AUDIT.md`)
2. **Prerequisite Toolchain Verification** (PHP 8.4.29 + Xdebug 3.5.3, PHP 8.5.11 cross-check, Composer 2.10.3, Node 24.19.0, SQLite 3.55.0, MariaDB 13.1.2, Playwright Chromium/Firefox/WebKit, Mailpit)
3. **CI Blocker Investigation & Fix** (`CI-FAILURE-ANALYSIS.md` — `CreateOrderPaidWithCustomerCredit`, `UncountDeletedOrderForCustomerJob`, `OrdersService::__checkOrderPayments`, customer debt lifecycle)
4. **Full Automated Test Execution** (`TEST-COVERAGE-MATRIX.md` — Core PHPUnit, ZashDine, ZashPay, Pint, TS tests, Frontend node tests, excluded Accounting & Reset suites, Vite build)
5. **Dual Playwright Suites** (Root Playwright suite + 15-spec `e2e/` suite + live Reverb `E2E_REVERB=1`)
6. **Fresh Install & Upgrade Verification** (`INSTALLATION-AND-UPGRADE.md` — CLI `ns:setup`, Browser `/wizard` & `/do-setup/`, `ns:demo` idempotency, schema/permission parity, pre-PR-41 historical refund upgrade)
7. **Exploratory Browser QA** (`BROWSER-QA-REPORT.md` — Auth/RBAC, 30+ consecutive Retail POS sales, Register/Cashier lifecycle, ZashDine 12-table multi-session restaurant flow, Realtime/Failure recovery, ZashPay standalone + simulator, Inventory/Procurement/Accounting, All Admin Settings & CRUDs, 7 viewports + Chromium/Firefox/WebKit + accessibility)
8. **Financial & UK VAT Reconciliation** (`FINANCIAL-RECONCILIATION.md` — GBP / `Europe/London` / 2dp exact arithmetic, £20+20%=£24, partial tenders, change, £6.40 split refund `1.42 + 1.42 + 3.56`, Z-report/Sales/Tax/Profit/Category/Accounting reconciliation, D-025 update)
9. **Security & Performance Audits** (`SECURITY-REVIEW.md`, `PERFORMANCE-REPORT.md`)
10. **Packaging, Backup/Restore DR, Deployment, Hardware & Onboarding** (`HARDWARE-ACCEPTANCE.md`, `CUSTOMER-ONBOARDING.md`, `RELEASE-CHECKLIST.md`)
11. **CI Hardening & Final Release Verdict** (`RELEASE-VERDICT.md`, `QA-STATE.md`)
