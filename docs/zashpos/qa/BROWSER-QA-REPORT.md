# Browser QA Report — ZashPOS Phase 7 First-Customer Qualification

**Date:** 2026-12-23
**Branch:** `qa/phase-7-first-customer`
**Environments Tested:**
- **Env B (`fresh-cli`):** Clean SQLite install (`http://127.0.0.1:8011`) + Browser `/do-setup/` wizard (`http://127.0.0.1:8012`)
- **Env C (`e2e`):** SQLite + Live Laravel Reverb WebSocket server (`http://127.0.0.1:8001` + `ws://127.0.0.1:8089`)
- **Env D (`staging-prod`):** Production-like MariaDB 13.1.2 (`APP_ENV=production`, `APP_DEBUG=false`, `QUEUE_CONNECTION=database`, UK `£` GBP, `Europe/London`, `http://127.0.0.1:8014`)

---

## 1. Automated Browser Suites Summary

| Suite | Browser Engine | Spec Files | Active Tests | Skipped | Result |
| --- | --- | --- | --- | --- | --- |
| Root `playwright/` suite (`playwright.config.ts`) | Chromium | 6 (`auth.setup`, `taxes.setup`, `dashboard`, `pos`, `auth`, `products-tax`) | **20** | 2 (upstream placeholder skips) | **20 / 20 PASS** |
| Restaurant & Payments `e2e/` suite (`e2e/playwright.config.ts`) | Chromium | 15 (`dine-in-pos`, `dine-in-floor`, `dine-in-hold`, `dine-in-modifiers`, `dine-in-receipt`, `kitchen`, `realtime-reverb` w/ `E2E_REVERB=1`, `table-picker`, `order-types`, `settings-and-crud`, `permissions`, `reports`, `module-lifecycle`, `zashpay-standalone`, `zashpay-terminal-sim`) | **25** | 0 | **25 / 25 PASS** |
| Cross-Browser Smoke | Firefox | Sign-in -> `/dashboard` -> `/dashboard/pos` -> `/dashboard/orders` | **4 routes** | 0 | **PASS (`uncaughtErrors: []`)** |
| Cross-Browser Smoke | WebKit (Safari engine) | Sign-in -> `/dashboard` -> `/dashboard/pos` -> `/dashboard/orders` | **4 routes** | 0 | **PASS (`uncaughtErrors: []`)** |

---

## 2. Live Exploratory Browser & Route Sweep on `staging-prod` (MariaDB 13.1, UK `£` GBP)

All 16 primary operator, restaurant, accounting, reporting, and administration routes were exercised in a real authenticated browser session against `http://127.0.0.1:8014` (`APP_ENV=production`, `APP_DEBUG=false`):

| Area | Route | HTTP Status | Observed Behaviour |
| --- | --- | --- | --- |
| Setup Wizard | `/do-setup/` (pre-install) | `200` -> `/sign-in` | Clean 3-step install (`Welcome` -> `Database Configuration` with MariaDB/MySQL/SQLite/PgSQL -> `Application Details`), redirects to `/sign-in` with zero console errors. |
| Authentication & Recovery | `/sign-in`, `/password-lost` | `200` | Admin & Cashier login verified; password-lost queued `ResetPasswordMail` over `database` queue and delivered to Mailpit (`cashier@zashpos.uk`, subject `Reset Password Mail`). |
| Dashboard Home | `/dashboard` | `200` | Displays UK `£774.4` Sales Overview card, weekly comparison chart, ZashDine navigation, notification badge, and onboarding tour modal. |
| Retail & Hospitality POS | `/dashboard/pos` | `200` | Renders UK `£0.00` Product Taxes / Sub Total / Discount / Total, `Till 1 — UK Front Counter` register integration, `British Mains & Bakery` category tiles, and Pay/Hold/Discount/Void actions. |
| Orders & Refunds | `/dashboard/orders` | `200` | Displays paid, partially refunded, refunded, hold, and voided orders with receipt preview and multi-step refund workflow. |
| Cash Registers | `/dashboard/cash-registers` | `200` | Register open (`£100.00`), cash-in (`£25.00`), cash-out (`£10.00`), over-tender change (`£6.00`), 3-step refund (`£6.40`), Z-report close (`£509.00`), and afternoon shift re-open (`£150.00`) verified. |
| Customers | `/dashboard/customers` | `200` | Customer list, creation without username/email, credit limit enforcement (`£50.00`), and wallet history verified on MariaDB strict mode. |
| Accounting | `/dashboard/accounting/accounts`, `/dashboard/accounting/transactions` | `200` | Chart of accounts and 77 double-entry accounting journals verified. |
| Inventory & Taxes | `/dashboard/products`, `/dashboard/taxes` | `200` | UK 20% Standard VAT (`exclusive` and `inclusive`) and 0% Zero-Rated VAT products & dependancy guards verified. |
| Modules | `/dashboard/modules` | `200` | `ZashDine` and `ZashPay` enabled, upload validation hardened, and enable/disable/package lifecycle verified. |
| ZashDine Floor | `/dashboard/zash-dine/floor` | `200` | Renders 3 areas (`Bar Counter` `B1–B3`, `Garden Patio` `P1–P3`, `Main Dining Room` `T1–T6` = 12 tables) with live Reverb + 5s polling fallback indicator. |
| ZashDine Kitchen (KDS) | `/dashboard/zash-dine/kitchen` | `200` | Station filtering (`Hot Kitchen`, `Bar & Drinks`), ticket bump (`pending` -> `preparing` -> `ready` -> `served`), live Reverb WebSocket push, and monotonic sequence guard verified. |
| Financial Reports | `/dashboard/reports/sales` | `200` | Reconciles `£774.40` gross sales, `£128.00` UK 20% VAT, `£0.80` discount, `£257.75` COGS, and `£260.65` profit. |
| Admin Settings | `/dashboard/settings/general`, `/dashboard/settings/zash-pay`, `/dashboard/settings/about` | `200` | Currency (`£` GBP), register toggle, ZashPay standalone/simulator controls, and sanitized About diagnostics verified. |

---

## 3. Responsive Viewport & Theme Matrix

Tested on live POS and Dashboard interfaces via Chromium device emulation + CSS audit:

| Viewport | Target Device Class | Layout Adaptation | Horizontal Overflow | Result |
| --- | --- | --- | --- | --- |
| `1920x1080` | Full HD Counter Terminal | Split dual-pane POS (Cart left, Category/Product grid right) | None (`1905px <= 1920px`) | **PASS** |
| `1366x768` | Standard 15" Touch POS | Split dual-pane POS; action buttons and totals fully visible above fold | None | **PASS** |
| `1280x800` | Compact Countertop Touch | Split dual-pane POS; toolbar wraps cleanly | None | **PASS** |
| `1024x768` | Landscape 4:3 iPad / Till | Responsive split grid; table cards wrap 3-per-row on Floor | None | **PASS** |
| `768x1024` | Portrait iPad Waiter Tablet | Collapsible sidebar drawer; tabbed `Cart` / `Products` switch on POS | None | **PASS** |
| `820x1180` | Portrait iPad Air KDS/Floor | 2-column Floor/KDS cards; touch targets >= 40px | None | **PASS** |
| `375x812` | Mobile Waiter Handheld | Single-column mobile layout with `Cart (0)` / `Products` tab bar | None | **PASS** |

**Themes Verified:** `light` (`light-B50ir9YS.css`), `dark` (`dark-xuuULgBC.css`), and `phosphor` (`phosphor-Br27d_7G.css`) compile cleanly in `public/build/manifest.json` and maintain readable foreground/background contrast across POS, Floor, and KDS views.

---

## 4. Browser-Facing Defects Found & Fixed During Phase 7

1. **Setup Wizard Missing `mariadb` Selector (`resources/ts/pages/setup/setup-configuration.vue`):** Added `MariaDB` option alongside `MySQL`, `SQLite`, and `PostgreSQL`, and rebuilt Vite production assets.
2. **Hardcoded `env('BROADCAST_DRIVER')` in Blade Footer (`resources/views/common/dashboard-footer.blade.php`):** Replaced raw `env(...)` reads with `config('broadcasting.*')` so Laravel Echo connects to Reverb when `php artisan config:cache` is active in production, and enabled `['ws', 'wss']` transports for LAN HTTP/WS deployments.
3. **KDS & Floor Stale-Poll Overwrite Race (`modules/ZashDine/Resources/Views/kitchen-script.blade.php` & `floor-script.blade.php`):** Added monotonic `fetchSeq` + `statusMutationEpoch` guards and optimistic item status updates so an in-flight 5-second background poll never reverts a newly bumped kitchen item or newly occupied table.
4. **Playwright Root Tax & Auth Flakes (`playwright/auth.setup.ts`, `playwright/shared/login.ts`, `playwright/products-tax.spec.ts`, `e2e/helpers/pos.ts`):** Scoped strict locators, awaited `/api/orders` response before post-order navigation, and disabled Telescope/Boost middleware overhead in `playwright.config.ts`.
