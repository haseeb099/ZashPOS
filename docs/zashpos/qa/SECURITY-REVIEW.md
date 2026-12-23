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

Per `AGENTS.md` (*"Do not change the application's dependencies without approval"*), `composer.lock` and `package-lock.json` were **not** modified without owner approval. Both lockfiles were audited on **2026-12-23** and triaged below for owner decision:

### 2.1 PHP Composer Audit (`composer audit --format=json`)
41 advisories reported across 10 packages (primarily recent Symfony 7.x / Reverb / Guzzle advisories):
- **High severity (9 advisories):**
  - `symfony/http-foundation` (`CVE-2026-149628`, `CVE-2026-151726`, `CVE-2026-149603`)
  - `symfony/http-kernel` (`CVE-2026-149617`)
  - `symfony/mime` (`CVE-2026-149604`, `CVE-2026-149605`, `CVE-2026-149606`)
  - `guzzlehttp/guzzle` (1 high advisory)
  - `laravel/reverb` (1 high, 1 medium, 3 low advisories)
- **Medium / Low severity:** `symfony/http-client` (7), `symfony/routing` (3), `symfony/mailer` (2), `symfony/error-handler` (1), `league/commonmark` (1), `laravel/pint` (1 dev-only), `predis/predis` (1 low).
- **Mitigation & Recommended Action (per `D-023`):** Deploy behind Nginx/Cloudflare TLS reverse proxy (mitigates `http-foundation` trusted-header/proxy edge cases), restrict admin/SMTP access, and—once approved by the repository owner—run targeted minor/patch updates:
  ```bash
  composer update symfony/http-foundation symfony/http-kernel symfony/mime symfony/http-client symfony/routing symfony/mailer symfony/error-handler guzzlehttp/guzzle laravel/reverb league/commonmark predis/predis --with-dependencies
  ```

### 2.2 Node / Frontend Audit (`npm audit --json`)
80 advisories reported (`1 critical`, `71 high`, `3 moderate`, `5 low`):
- **Scope Assessment:** ZashPOS compiles frontend assets ahead-of-time via Vite into static CSS/JS bundles under `public/build/`. Node.js does **not** run as an internet-facing server in production. Almost all reported `high` counts originate in build/dev tooling chains (`webpack`/`laravel-mix` legacy transitive dev packages or test/build dependencies) rather than shipped runtime Vue 3 / Echo / Axios client code.
- **Dependabot Hygiene:** `.github/dependabot.yml` was cleaned up in Phase 7 (removed broken `/ns` directory targets, switched schedule from noisy `daily` to `weekly`, and updated reviewer from upstream `blair2004` to `haseeb099`). Existing open Dependabot PRs should be closed or superseded by a single reviewed dependency-maintenance PR after first-customer cutover.
