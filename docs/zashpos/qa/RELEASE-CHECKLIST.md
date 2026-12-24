# First-Customer Release Gate Checklist — ZashPOS Phase 7

**Date:** 2026-12-23
**Branch:** `qa/phase-7-first-customer`

| # | Release Qualification Gate | Evidence Document | Status |
| --- | --- | --- | --- |
| 1 | Repository baseline, PR #21–#41 history, and stale branch audit complete | `REPOSITORY-BASELINE.md`, `BRANCH-AUDIT.md` | **PASS** |
| 2 | CI blocker `CreateOrderPaidWithCustomerCredit:182` root-caused, fixed (`SELECT ... FOR UPDATE` + partial-credit check + void reversal), and concurrency-tested on MariaDB | `CI-FAILURE-ANALYSIS.md` | **PASS** |
| 3 | Clean CLI (`ns:setup`), browser `/do-setup/` wizard (`sqlite`/`mysql`/`mariadb`/`pgsql`), demo idempotency, and pre-PR-#41 upgrade migration verified | `INSTALLATION-AND-UPGRADE.md` | **PASS** |
| 4 | All PHPUnit suites green (`425+` tests across Core, `ZashDine`, `ZashPay`, `AccountingTest`, `ResetTest`, MariaDB concurrency, and `Phase7SecurityAndIntegrityTest` — `0` failures, `0` errors) | `TEST-COVERAGE-MATRIX.md` | **PASS** |
| 5 | All TypeScript (`npm test` — `17/17`) & Frontend (`node --test` — `45/45`) tests + `npm run build` green | `TEST-COVERAGE-MATRIX.md` | **PASS** |
| 6 | Root Playwright browser suite (`20/20` active tests) + Cross-browser Firefox & WebKit smoke (`0` uncaught errors) green | `BROWSER-QA-REPORT.md` | **PASS** |
| 7 | Restaurant, ZashDine, ZashPay & Live Reverb WebSocket `e2e/` Playwright suite (`25/25` tests = `100%`) green | `BROWSER-QA-REPORT.md` | **PASS** |
| 8 | Responsive layout verified across all 7 target viewports (`1920x1080` down to `375x812`) and `light`/`dark`/`phosphor` themes | `BROWSER-QA-REPORT.md` | **PASS** |
| 9 | UK 20% VAT (`exclusive` & `inclusive`), 0% VAT, over-tender cash change (`RecordOrderChangeJob`), split cash+PDQ tender, 3-step `£6.40` (`£1.42+£1.42+£3.56`) refund, 33-order endurance, Z-report (`£509.00`), and 77 accounting journals reconciled to `£0.00` variance on MariaDB 13.1 | `FINANCIAL-RECONCILIATION.md` | **PASS** |
| 10 | Security hardening complete (Zip-Slip & shell `exec` RCE removed in `ModulesService`, negative flat discount blocked, spoofed integrated PDQ blocked, simulator blocked in `production`, `AboutSettings` sanitized, `EnvEditor` `$`/`\` safe) + `composer`/`npm` audits documented | `SECURITY-REVIEW.md` | **PASS** |
| 11 | Performance & unreachable-DB boot hang (`App::installed()`) fixed and benchmarked | `PERFORMANCE-REPORT.md` | **PASS** |
| 12 | Reproducible `ZashDine` module ZIP package (`zash-dine:package` + `zash-dine:validate-package-install`) verified | `DEPLOYMENT-QUALIFICATION.md` | **PASS** |
| 13 | Real MariaDB 13.1 (`88` tables, `mysqldump` proof script) & SQLite (`zashpos:backup` -> wipe -> `zashpos:restore`) disaster recovery drills passed (`100%` parity) | `BACKUP-RESTORE-PROOF.md` | **PASS** |
| 14 | Production-like MariaDB + Mailpit SMTP + database queue + healthcheck (`/up`) + `.env`/Supervisor runbook qualified | `DEPLOYMENT-QUALIFICATION.md` | **PASS** |
| 15 | On-site physical hardware acceptance checklist & UK customer onboarding runbook prepared | `HARDWARE-ACCEPTANCE.md`, `CUSTOMER-ONBOARDING.md` | **PASS** |
| 16 | GitHub Actions CI workflows (`laravel.yml`, `build.yml`) and `.github/dependabot.yml` hardened, `vendor/bin/pint --dirty` clean | `CI-FAILURE-ANALYSIS.md`, `RELEASE-VERDICT.md` | **PASS** |
