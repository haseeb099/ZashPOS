# ZashPOS Repository Baseline (Phase 7 Recovery)

## Confirmed Baseline Snapshot (2026-12-23 UTC)

| Attribute | Value |
| --- | --- |
| Repository | `https://github.com/haseeb099/ZashPOS` |
| Default branch | `master` |
| Latest `origin/master` SHA | `5ad77e086d4ce532fbe6b54bf8a2a2e65d8e9c6c` |
| Latest merged PR | [#41](https://github.com/haseeb099/ZashPOS/pull/41) (`qa/pilot-fixes`, merged `2026-12-16T11:07:36Z`) |
| Newer commits since Dec 16 review | **None** (`master` and `origin/master` are at `5ad77e086d4ce532fbe6b54bf8a2a2e65d8e9c6c`) |
| Upstream fork base tag | `v6.3.0` (NexoPOS v6.3.0, Laravel 12.77.0, Vue 3.5.28, Tailwind CSS v4) |
| Active QA worktree | `D:\ZashPOS\ZashPOS-phase7` on branch `qa/phase-7-first-customer` (branched from `origin/master` `5ad77e086`) |
| Main checkout status (`D:\ZashPOS\ZashPOS`) | Clean (`git status --short` empty, on `master` `5ad77e086`) |
| Tracked first-party modules | `modules/ZashDine` (v1.0.0), `modules/ZashPay` (v1.0.0) |
| Open PRs | 20 Dependabot PRs (`#1`–`#20`, opened `2026-11-02`); 0 open feature/fix PRs |

## Reviewed PR History (#21–#41)

| PR | Title | Branch | Merge Commit | Summary of Delivered Scope |
| --- | --- | --- | --- | --- |
| [#21](https://github.com/haseeb099/ZashPOS/pull/21) | Workflow rules, changelog and ZashPOS docs | `chore/cursor-workflow-docs` | `33e77d9e7` | `.cursor/rules/zashpos-workflow.mdc`, `CHANGELOG.md`, `docs/zashpos/DECISIONS.md`, `ZASHDINE.md`. |
| [#22](https://github.com/haseeb099/ZashPOS/pull/22), [#24](https://github.com/haseeb099/ZashPOS/pull/24) | Visible rebrand NexoPOS to ZashPOS | `phase-0-rebrand` | `c01c22e33`, `cee1c7768` | Visible UI rebranding + "Based on NexoPOS" GPL attribution while keeping `App\*`, `ns_*`, `nexopos.*` internals intact. |
| [#23](https://github.com/haseeb099/ZashPOS/pull/23) | Phase 1: ZashDine module skeleton | `phase-1-skeleton` | `e10d26e4c` | `modules/ZashDine`, `zash.dine.{manage,waiter,chef}` permissions, initial `zash_dine_*` migrations, settings & smoke test. |
| [#25](https://github.com/haseeb099/ZashPOS/pull/25) | Phase 2a: Areas/Tables CRUD and floor view | `phase-2a-tables-crud` | `0e6e3c56b` | Areas & Tables CRUDs, unique `(area_id, name)`, Floor dashboard with 5s polling. |
| [#26](https://github.com/haseeb099/ZashPOS/pull/26) | Phase 2b: Dine-in POS order type & waiter actions | `phase-2b-dine-in-pos` | `bb2a8289f` | `dine-in` order type, locked table occupancy, `zash_dine_order_items`, waiter cancel-meal/note APIs, `customer.group` eager load, fail-closed `minimal_credit_payment`, `e2e/` Playwright suite. |
| [#27](https://github.com/haseeb099/ZashPOS/pull/27) | Canonical IANA timezones | `fix/timezone-canonical-identifiers` | `ff0ec5cd9` | Remaps legacy `Canada/*` links to canonical IANA zones at runtime. |
| [#28](https://github.com/haseeb099/ZashPOS/pull/28) | Phase 2c: Vue table picker & Floor popups | `phase-2c-vue-popups` | `3b2ac5e2b` | Replaced native `prompt`/`confirm` with `Popup.show` Vue modals, race handling, tablet viewport sizing. |
| [#29](https://github.com/haseeb099/ZashPOS/pull/29) | Phase 3a: Kitchen routing & status workflow | `phase-3a-kitchen-routing` | `4bd50e374` | Kitchens CRUD with exclusive category routing, chef KDS screen, `pending -> preparing -> ready / rejected`, locked transitions, order-edit protection. |
| [#30](https://github.com/haseeb099/ZashPOS/pull/30) | Phase 3b: Realtime kitchen/floor & waiter-ready alerts | `phase-3b-realtime-waiter-ready` | `808681c0d` | Private Reverb channels (`zash-dine.kitchen`, `zash-dine.floor`, `App.User.{id}`), after-commit broadcasts, `Order.author_id` ready alerts, 5s polling fallback. |
| [#31](https://github.com/haseeb099/ZashPOS/pull/31) | Phase 4: ZashDine modifiers | `phase-4-modifiers` | `3c6dfce9e` | Modifier groups/modifiers, product form tab, POS popup, baked `unit_price` surcharge, snapshots, `sale-adjustment`/`return-adjustment` ingredient stock deltas. |
| [#32](https://github.com/haseeb099/ZashPOS/pull/32) | Phase 5: ZashDine packaging & UK VAT receipt checks | `phase-5-package-validation` | `afca66362` | Deterministic `zash-dine:package`, `CoreCompatibilityService`, `zash-dine:validate-package-install`, exclusive/inclusive VAT receipt checks. |
| [#33](https://github.com/haseeb099/ZashPOS/pull/33) | Phase 5: Deployment readiness | `phase-5-deployment-readiness` | `a08b5c589` | `/up` health probe, SQLite-only `zashpos:backup`/`restore` (`VACUUM INTO`), `.env.production.example`, deployment/rollback docs. |
| [#34](https://github.com/haseeb099/ZashPOS/pull/34) | Phase 5: Remote staging prep & billing spec | `phase-5-remote-staging` | `bc4f39222` | `deploy/` nginx/Supervisor templates, hardened `scripts/proof-mysql-backup-restore.sh`, `CLIENT-SUBSCRIPTION-BILLING.md` spec. |
| [#35](https://github.com/haseeb099/ZashPOS/pull/35) | Preserve HTTP exception statuses when `APP_DEBUG=false` | `phase-5-http-exception-status` | `dea8b3d59` | Prevented production renderer from turning intentional 403/429 HTTP exceptions into 500s. |
| [#36](https://github.com/haseeb099/ZashPOS/pull/36) | Phase 6: Standalone PDQ + ZashPay integrated simulator | `phase-6-card-payments` | `6cdad7170` | `card-standalone-pdq` in core + optional `ZashPay` module (`card-integrated-pdq` simulator, blocked in `production`, trusted settlement & attempt locks). |
| [#37](https://github.com/haseeb099/ZashPOS/pull/37) | Security: patch Laravel CVE-2026-114509 & upstream sync | `security-staging-dependency-fixes` | `6cbef0135` | Upgraded `laravel/framework` to 12.77.0, patched Composer advisories, merged upstream NexoPOS security/register ownership commits. |
| [#38](https://github.com/haseeb099/ZashPOS/pull/38) | Money path: refunds, drawer, tax, reports & receipts | `cursor/money-path-readiness-0c0a` | `ba7d1c1a7` | Product VAT calculation, rounding, cash-only drawer movement, Z-report fixes, coupon daily window, order tax 422 validation. |
| [#39](https://github.com/haseeb099/ZashPOS/pull/39) | POS, ZashDine, and admin UX fixes | `cursor/pos-zashdine-admin-ux-af08` | `4d26ac30c` | Register picker click-blocking fix, occupied till cashier name, close summary modal, decimal keypads, barcode scan qty=1, partial tender `publishOrder()`. |
| [#40](https://github.com/haseeb099/ZashPOS/pull/40) | Fresh install matches upgraded database | `cursor/fresh-install-readiness-08ee` | `c525efcb5` | `ns:setup` runs `database/migrations/update`, Walk-in Customer default, Cash first payment type, Store Cashier `nexopos.use.registers` + `nexopos.read.orders`, PHP 8.4 CI. |
| [#41](https://github.com/haseeb099/ZashPOS/pull/41) | Pilot fixes: password policy, refund totals, polish | `qa/pilot-fixes` | `5ad77e086` | `PasswordPolicy` (10+ chars, mixed case, digit, symbol, uncompromised in prod), `ns:demo` removes `Password123!` default, refunds preserve sold `orders.total` via `refunded_quantity` (D-025 partially superseded in docs — needs doc sync), `AccountingExpenseTest` history truncate fix. |

## Discrepancies Identified During Baseline Recovery
1. **Master CI Red (`49782280852`)**: `Tests\Feature\CreateOrderPaidWithCustomerCredit` failed on `master` push after PR #41 (`Expected credit-limit 403, got 200`).
2. **README Stale Text**: `README.md` line 76 still states ``a store cashier (`cashier` / `Password123!`)``, whereas PR #41 removed that hardcoded password in `DemoCoreService` in favour of `ZASHPOS_DEMO_PASSWORD` or a generated one-time random password, and `README.md` line 76 vs `CHANGELOG.md` line 52 conflict on whether `ns:demo` seeds `ns_store_address`.
3. **Decision `D-025` Stale Text**: `docs/zashpos/DECISIONS.md` `D-025` still describes PR #38's order-total-reducing refund model, whereas PR #41 (`0939311c3`) changed refunds to preserve `orders.total` and track `refunded_quantity` with `Sales`, `Refunds`, and `Net Total` on registers/Z-reports.
4. **`composer.json` License Metadata vs `LICENSE`**: `composer.json` lists `"license": "MIT"` while `LICENSE` and `README.md` are `GPL-3.0-only` / `GPL-3.0-or-later`.
5. **Runtime Version Alignment**: `composer.lock` requires PHP `>= 8.4.1`; `.github/workflows/laravel.yml` runs PHP `8.4` on legacy `actions/checkout@v2` (emitting Node 20 deprecation warnings); `.github/workflows/build.yml` uses `lts/*` with `npm install` instead of `24.x` with `npm ci`.
