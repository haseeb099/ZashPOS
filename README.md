[![License](https://img.shields.io/github/license/Blair2004/NexoPOS)](LICENSE)

<p align="center">
  <img src="public/svg/zashpos-variant-1.svg" alt="ZashPOS" width="200"/>
</p>

# ZashPOS

ZashPOS is a modern, extensible point-of-sale platform for retail stores, restaurants, cafés, warehouses, and other product- or service-based businesses. It brings sales, inventory, customers, purchasing, accounting, reporting, and staff operations together in one application.

**Based on [NexoPOS](https://github.com/Blair2004/NexoPOS).** This repository is a branded fork of NexoPOS v6.3.0 (Laravel 12, Vue 3, Tailwind 4). Upstream project, documentation, and marketplace links below still refer to NexoPOS where that is the external product.

### Deployment
Upstream NexoPOS partners with InstaPods for deployment. Those options remain available for this core:

[![Deploy On Nexo Cloud](https://my.nexopos.com/deploy-on-nexo-cloud-button-light.svg)](https://nexopos.cloud?utm_channel=github.com&utm_campaign=readme)
[![Deploy On InstaPods](https://instapods.com/deploy-button.svg)](https://app.instapods.com/dashboard/pods/create?app=nexopos&ref=nexopos)

## What the core provides

The ZashPOS core (NexoPOS-compatible) includes:

- Product, category, unit, tax, and customer management
- POS sales, orders, payments, receipts, refunds, and registers
- Inventory, procurement, stock history, and low-stock workflows
- Accounting and operational reporting, including configurable stock and cost visibility
- Customer groups, rewards, coupons, and store configuration
- User roles, permissions, activity tracking, and audit-friendly workflows
- Barcode and scale barcode support
- Media management, dashboard widgets, and extensibility APIs
- A module system for adding business-specific features without changing the core

ZashPOS is designed to start as a single-store POS and grow with the business. Multi-store, restaurant, service, workforce, rental, AI, printing, and other workflows are delivered through modules (including our first-party **ZashDine** restaurant module).

## Marketplace modules and ecosystem

Compatible modules can still be obtained from the [NexoPOS Marketplace](https://my.nexopos.com/en/marketplace) when they match this core version. A dedicated **ZashMarket** is planned for first-party ZashPOS add-ons.

See the [official NexoPOS documentation](https://my.nexopos.com/en/documentation) for environment, installation, Windows, cloud, and local-network guides.

## First run

ZashPOS is a Laravel application using Vue, Vite, Tailwind CSS, and a first-class module architecture. The root project targets PHP 8.2+ (8.4 recommended) and Node.js 24.

`APP_URL` must be the host you actually open in the browser. Asset URLs are absolute. `SANCTUM_STATEFUL_DOMAINS` must be a comma-separated list of bare `host` or `host:port` values (no `http://` and no trailing slash), or every session-authenticated `/api` call returns 401. Leave `SESSION_DOMAIN=null` unless you intentionally share the cookie across subdomains. Set `APP_DEBUG=false` on any machine that is not your own.

### SQLite

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
```

In `.env` set:

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=/absolute/path/to/database/database.sqlite
APP_URL=http://127.0.0.1:8000
```

`DB_HOST`, `DB_USERNAME` and `DB_PASSWORD` are not required for SQLite. Then:

```bash
php artisan ns:setup --store_name="ZashPOS Demo Store" --admin_username=admin --admin_email=admin@zashpos.test --admin_password='ChangeMe123!' --no-interaction
php artisan ns:demo
npm install
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

The browser installer is the same setup at `/do-setup/` (or open `/wizard`, which redirects there until the app is installed, then to sign-in). Passwords must satisfy the strong password policy (minimum 8 characters with uppercase, lowercase, and a digit). Sign-in uses the **username** (`admin`), not the email.

`ns:setup` creates a Walk-in Customer and selects that account for sales when a cashier does not pick someone. `ns:demo` adds categories, a piece unit, a 10% exclusive tax group, a few products with stock, Jane Doe as a sample customer, that same walk-in account, a store cashier (`cashier`, given a one-time random strong password printed in console unless `ZASHPOS_DEMO_PASSWORD` is set), and a closed register. Walk-in sales stay on Walk-in Customer. The cashier is active and is not sent through a password-reset screen. When the store address and phone are blank, the demo seeder fills `ns_store_address` and `ns_store_phone` so a receipt can show them. Payment types are created by `ns:setup`. Allow Unpaid Orders and Allow Partial Orders default to yes: dine-in can send an unpaid order to the kitchen, and the POS treats that zero-payment submit as a partial order unless partial orders are allowed. A store that wants payment in full can set both to no.

### MySQL

Keep `DB_CONNECTION=mysql` and set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` (the password may be empty). Create the empty database, then run the same `ns:setup` command. Do not point `DB_DATABASE` at a file path.

### Modules, scheduler, registers

ZashDine and ZashPay ship disabled. After enabling one, run its migrations or `/sign-in` redirects to the database update screen:

```bash
php artisan modules:enable ZashDine
php artisan modules:migrate ZashDine
```

Production needs a scheduler or the first login warns that task scheduling and cron are off:

```cron
* * * * * cd /path/to/zashpos && php artisan schedule:run >> /dev/null 2>&1
```

`php artisan schedule:work` is enough on a local machine. Cash registers stay off until Settings → POS → Registers is enabled; a store cashier can then open a register and sell.

Create a new module with the built-in generator:

```bash
php artisan make:module
```

Custom module source normally lives under `modules/` and contains its own routes, providers, migrations, resources, assets, settings, and tests.

## Demo and resources

- [Try NexoPOS demo](https://demo.nexopos.com) (upstream)
- [My NexoPOS](https://my.nexopos.com/en)
- [Official documentation](https://my.nexopos.com/en/documentation)
- [Marketplace](https://my.nexopos.com/en/marketplace)
- [NexoPOS REST API](https://docs.api.nexopos.com)
- [Upstream GitHub releases](https://github.com/Blair2004/NexoPOS/releases)

## License

ZashPOS is based on NexoPOS and remains open source software licensed under the [GNU General Public License v3.0](LICENSE).
