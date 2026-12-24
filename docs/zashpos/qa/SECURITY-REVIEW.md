# Security Review & Dependency Audit — ZashPOS Phase 7

**Date:** 2026-12-23
**Branch:** `qa/phase-7-first-customer`

---

## 1. Application Security Controls Verified & Hardened

| Security Domain | Finding / Verification | Action Taken | Regression Proof |
| --- | --- | --- | --- |
| **Module ZIP Upload RCE & Zip-Slip (`ModulesService::extract`)** | **HIGH (Fixed):** `ModulesService::extract()` previously interpolated `$module['namespace']` into `exec('chmod -R ...')` and called `$zip->extractTo()` without checking `../` traversal entries. | Removed shell `exec()` completely, added pre-extraction Zip-Slip path traversal validation (`..`, leading `/`, Windows drive prefixes), enforced strict `^[A-Za-z][A-Za-z0-9]{1,63}$` `<namespace>` validation, and replaced `chmod` shell calls with native PHP `RecursiveDirectoryIterator`. | `Phase7SecurityAndIntegrityTest::test_module_upload_rejects_zip_slip_traversal_and_unsafe_namespace` (**PASS**) |
| **Negative Flat Discount Total Inflation (`OrdersService::computeOrderDiscount`)** | **HIGH (Fixed):** Passing `discount_type: "flat"` with `discount: -50.00` via API previously bypassed validation and inflated order totals / accounting entries. | Added explicit `< 0` rejection throwing `NotAllowedException` and fixed operator precedence on `discount_percentage`. | `Phase7SecurityAndIntegrityTest::test_flat_discount_without_discount_percentage_succeeds_and_negative_flat_discount_is_rejected` + MariaDB `staging-prod` check (**PASS**) |
| **Spoofed Integrated Card Tender (`ZashPay`)** | **CRITICAL Control Verified:** Posting `identifier: "card-integrated-pdq"` directly to `OrdersService::create()` without a verified terminal transaction must never mark an order paid. | Verified `ZashPay` listener rejects direct `card-integrated-pdq` tender injection; verified `TerminalPaymentService::start()` blocks simulator execution when `APP_ENV=production`. | `ZashPay` PHPUnit suite + MariaDB `staging-prod` live check (**PASS**) |
| **About Settings Information Disclosure (`AboutSettings.php`)** | **MEDIUM (Fixed):** `/dashboard/settings/about` exposed host filesystem paths (`base_path()`, `storage_path()`, `PHP_INI_SCAN_DIR`) and exact runtime details to authenticated dashboard users. | Removed filesystem paths and sensitive host configuration strings from `AboutSettings`. | Verified on `/dashboard/settings/about` (`HTTP 200`, zero host paths exposed) |
| **Production Error Handling (`APP_DEBUG=false`)** | **Verified:** Non-existent routes and exceptions in `staging-prod` (`APP_ENV=production`, `APP_DEBUG=false`) return clean HTTP status pages with zero stack trace, vendor path, or Ignition leak. | Verified via automated probe (`GET /non-existent-production-route-p7` -> `404`, `not_found_leaks_stack: false`). | Live `staging-prod` HTTP probe (**PASS**) |
| **Authentication, RBAC, POS Permissions & MCP Guards** | **Verified:** Cashier vs Admin role isolation, register session ownership, Sanctum token issuance, and MCP tool authorization gates all enforced. | Verified across `AuthorizationHardeningTest`, `PosPermissionIsolationTest`, `StoreCashier*PermissionTest`, `ApiTokenIssuanceSecurityTest`, `McpAuthorizationSecurityTest`, and Playwright `e2e/specs/permissions.spec.ts`. | PHPUnit + Playwright `permissions.spec.ts` (**PASS**) |
| **`.env` Special-Character Corruption (`EnvEditor.php`)** | **MEDIUM (Fixed):** Passwords containing `$1` or `\2` were corrupted by `preg_replace` backreference interpolation during setup. | Replaced `preg_replace` replacement strings with `preg_replace_callback` and `\Stringable` support. | `Phase7SecurityAndIntegrityTest::test_env_editor_preserves_dollar_and_backslash_sequences_and_stringables` (**PASS**) |

---

## 2. Dependency Vulnerability Audit (`composer audit` & `npm audit`)

Following owner approval on **2026-12-23**, targeted semver patch updates were applied per `D-023`, bringing **`composer audit` to `0` advisories (`No security vulnerability advisories found.`)**:

### 2.1 PHP Composer Audit (`composer audit` — **CLEAN / 0 Advisories**)
All 41 previously reported advisories across 12 packages were resolved via targeted `composer update --with-dependencies` (`0 installs, 16 updates, 0 removals` — `laravel/framework` kept locked):
- `guzzlehttp/guzzle`: `7.18.0` -> **`7.19.1`** (`guzzlehttp/psr7`: `2.13.7` -> **`2.13.8`**)
- `laravel/pint`: `v1.29.3` -> **`v1.33.0`**
- `laravel/reverb`: `v1.10.2` -> **`v1.15.0`**
- `league/commonmark`: `2.10.12` -> **`2.11.1`**
- `predis/predis`: `v3.8.0` -> **`v3.8.2`**
- `symfony/{console,error-handler,http-client,http-foundation,http-kernel,mailer,mime,process,routing}`: `v7.4.26` -> **`v7.4.27`**
- `symfony/string`: `v8.2.1` -> **`v8.2.2`**
- **Post-patch `composer audit` output:** `No security vulnerability advisories found.` (`exit 0`).

### 2.2 Node / Frontend Audit (`npm audit --json`)
80 advisories reported (`1 critical`, `71 high`, `3 moderate`, `5 low`):
- **Scope Assessment:** ZashPOS compiles frontend assets ahead-of-time via Vite into static CSS/JS bundles under `public/build/`. Node.js does **not** run as an internet-facing server in production. Almost all reported `high` counts originate in build/dev tooling chains (`webpack`/`laravel-mix` legacy transitive dev packages or test/build dependencies) rather than shipped runtime Vue 3 / Echo / Axios client code.
- **Dependabot Hygiene:** `.github/dependabot.yml` was cleaned up in Phase 7 (removed broken `/ns` directory targets, switched schedule from noisy `daily` to `weekly`, and updated reviewer from upstream `blair2004` to `haseeb099`). Existing open Dependabot PRs should be closed or superseded by a single reviewed dependency-maintenance PR after first-customer cutover.
