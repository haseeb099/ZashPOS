# 5. Support Staff — Setting Up Clients, Help Desk, Backups and Known Issues

**For:** ZashPOS support and installation staff. **Time:** about 1 day, plus a practice install.

**After this guide you can:** set up a new client, train their staff, answer common help calls, take and check backups, and know the current limits of the product.

Read guides 1–4 first. You must be able to do every cashier, restaurant and manager task yourself.

---

## 5.1 Your documents

| Document | Use it for |
| --- | --- |
| `docs/zashpos/qa/CUSTOMER-ONBOARDING.md` | Step-by-step server install and first set-up for a new client |
| `docs/zashpos/qa/DEPLOYMENT-QUALIFICATION.md` | Production server settings (`.env`, Supervisor, Reverb) |
| `docs/zashpos/qa/HARDWARE-ACCEPTANCE.md` | On-site hardware tests (printer, drawer, scanner, card machine, kitchen screen) |
| `docs/zashpos/BACKUP-RESTORE.md` | Backups and restores |
| `docs/zashpos/RELEASE-ROLLBACK.md` | Updating and rolling back |
| [6. UK compliance checklist](06-uk-compliance-checklist.md) | What the client must arrange themselves |

---

## 5.2 New client: the order of work

1. **Before the visit:** agree the go-live date, the number of tills, and whether it is a shop, a restaurant or both. Collect the product list (a spreadsheet), VAT number, legal name, address and staff names.
2. **Server:** follow `CUSTOMER-ONBOARDING.md` sections 1–2. Enable **ZashDine** only for restaurants and cafés with table service.
3. **Shop settings** (as Administrator):
   - **Settings → General**: Store Name, address, phone, currency **£** / **GBP**, 2 decimal places.
   - **Settings → POS → Cash Registers**: **Enable Cash Registers** = Yes. It is **off by default**, and without it there is no float, Cash In/Out or Z-report.
   - **Settings → POS → VAT Settings**: **Products Vat** (each product has its own VAT group).
   - **Settings → POS → Printing**: **Printing Enabled For** (usually **Only Paid Orders**).
   - **Settings → Orders**: **Allow Unpaid Orders** = Yes for restaurants (needed for **Send to kitchen**).
   - **Settings → POS → Features → Order Types**: tick **Dine-in** for restaurants.
   - **Settings → Invoices**: receipt **Column A / Column B** and **Receipt Footer** with legal name, address and **VAT registration number** (if VAT-registered). Set **Show Tax Breakdown** to Yes.
   - **Settings → ZashPay**: leave **Enable integrated PDQ add-on** = **No** (see 5.7).
4. **Taxes:** create the VAT groups the client's accountant confirms (see [Manager 4.5](04-manager.md#45-vat-taxes)).
5. **Registers:** **POS → Create Register** for each till.
6. **Products:** load the categories, units and products. Check 5 products by selling them on a test till and reading the receipt.
7. **Restaurant:** areas, tables, kitchens, modifiers ([Manager 4.12](04-manager.md#412-restaurant-set-up-zashdine)).
8. **Users and roles** (5.3).
9. **Hardware:** do every row of `HARDWARE-ACCEPTANCE.md` on site.
10. **Backups:** set up and **test a restore** (5.6).
11. **Test day:** each cashier does the [Cashier sign-off tasks](02-cashier.md#sign-off-tasks-a-trainer-watches-you). Do one £1.00 test sale, refund it, and close the till.
12. **Clean up test data** before opening. Void or refund test sales so reports start clean. Note the test order codes in the hand-over notes.
13. **Go live**, and stay on site or on call for the first trading day.
14. **First week:** check backups, Z-reports and the card total vs card machine every day.

---

## 5.3 Users and roles

Built-in roles:

| Role | Use for |
| --- | --- |
| **Administrator** | Owner and support only. Can do everything, including Settings and Users. |
| **Store Administrator** | Shop manager. No Settings, Users, Roles or Modules. |
| **Store Cashier** | Till staff. |
| **Store Customer**, **User** | Not for staff. |

**Waiter and kitchen roles.** ZashDine adds permissions, not roles. Create them in **Roles → Create Roles**, then use **Roles → Permissions Manager**:
- **Waiter**: copy the Store Cashier permissions and add **ZashDine Waiter**.
- **Kitchen**: add **ZashDine Chef** (plus dashboard access).

Check every new role by signing in as a test user of that role before giving it to staff. The cashier's menu can look slightly different on a fresh install and on an upgraded one.

Rules:
- One login per person. No shared logins.
- The client's owner gets an **Administrator** login. Keep a separate support Administrator login.
- Remove leavers' logins the same day.

---

## 5.4 Training the client's staff

1. Use a **training system** (a copy or staging install), not the live database.
2. Give each person the guide for their role ([README](README.md) table).
3. Show, then let them do it. Use the "Try it" boxes.
4. Use the "Sign-off tasks" lists. Keep a signed copy per person.
5. Built-in tours: the Dashboard **Welcome** tour (Administrators), plus the **Product Creation**, **Procurement** and **Reward System** guides. There is **no built-in POS tour**, so use [the Cashier guide](02-cashier.md). Tours can be restarted from **Profile → Guides → Reset**.

---

## 5.5 Help desk: common calls

| The client says | Likely cause | What to do |
| --- | --- | --- |
| "There is no float / Cash In / Z-report" | Cash registers are off | **Settings → POS → Cash Registers → Enable Cash Registers** = Yes |
| "Send to kitchen gives an error" | Unpaid orders are off | **Settings → Orders → Allow Unpaid Orders** = Yes |
| "Dine-in is missing" | Order type not ticked | **Settings → POS → Features → Order Types** → Dine-in |
| "Receipt does not print" | Browser blocks pop-ups, or the printing setting is off | Allow pop-ups for the site. Check **Settings → POS → Printing**. Test with the browser print dialog. Then check the printer driver. |
| "Only the cashier who opened this register…" | Another user opened that till | The same person must close it. Otherwise an Administrator checks **Registers List**. |
| "Till is short / over" | Counting, missed Cash In/Out, wrong change, or a card sale rung as cash | **Register History** for the session. Compare **Sales By Payments** with the card machine total. |
| "Customer cannot pay on account" | Credit limit reached or wallet empty | Check the customer's **Credit Limit** and **Wallet History** |
| "Floor says Polling" | Live updates (Reverb) are down | It still works every 5 seconds. Check the Reverb process under Supervisor (`DEPLOYMENT-QUALIFICATION.md`). |
| "Kitchen tickets say Unassigned" | Category not linked to a kitchen | **ZashDine → Kitchens** → add the category |
| "Waiter cannot press Served" | Known issue (5.7) | The chef or manager presses **Served** on the Kitchen screen |
| "Two people want to pay by card on one bill" | The POS card screen pays the full balance | Manager uses **Orders → Options → Payments** ([Manager 4.9](04-manager.md#49-orders-voids-and-extra-payments)) |
| "I can't see Settings" | They are a Store Administrator | Only an Administrator can change settings |
| "Screen is stuck / dim" | Browser issue | **Reset**, then refresh (F5). Saved and held orders stay. Collect the time, user and screen for the bug report. |

**When you must escalate to development:** wrong money (totals, VAT, refunds, change), data missing after a refresh, errors that say "An unexpected error occurred", or anything after a server update. Write down: client, user, time, order code, what they pressed, and a screenshot.

---

## 5.6 Backups

**Which command depends on the database:**

| Database | How to back up |
| --- | --- |
| **MariaDB / MySQL** (normal for clients) | `mysqldump --single-transaction --routines --triggers …` plus a separate archive of `storage/app`. Exact commands: `docs/zashpos/BACKUP-RESTORE.md` § MySQL / MariaDB. |
| **SQLite** (small single-till installs) | `php artisan zashpos:backup` (creates a ZIP and a `.sha256` file in `storage/app/zashpos-backups`) |

**`php artisan zashpos:backup` does not work on MariaDB or MySQL.** It refuses with "supports SQLite only". Do not schedule it on a MariaDB client.

Rules:
- Back up **twice a day** and **before every update**.
- Copy backups **off the server** (UK storage).
- Backups never include `.env`. Keep a sealed, secure copy of each client's `.env` (it holds the `APP_KEY` and passwords). Without `APP_KEY` some data cannot be read.
- **Test a restore** at set-up, then every month. Always restore into a **new, empty database**, never over the live one.
- SQLite restore: `php artisan zashpos:restore <zip> --force --database=<new file>`. `--force` is required. Read `BACKUP-RESTORE.md` first.

---

## 5.7 Known issues and limits (release `zashpos-v1.0.0`)

Tell clients about these before go-live.

| # | Issue or limit | Workaround |
| --- | --- | --- |
| 1 | A login with only **ZashDine Waiter** may be refused when pressing **Served** on the Floor. | Kitchen or manager presses **Served** on the Kitchen screen. A fix is planned. |
| 2 | **ZashDine Settings** ("Enable ZashDine Features", "Default Kitchen Ticket Note") currently have no effect. | Do not rely on them. To turn the restaurant module off, disable the module. |
| 3 | **Card – integrated PDQ** (ZashPay add-on) only works with a **simulator**. No real card machine is connected yet. It is blocked on live (production) installs. | Use **Card – standalone PDQ**. Keep the add-on **off**. |
| 4 | Integrated PDQ attempts that get stuck can only be fixed through the API (no screen). | Not relevant while the add-on is off. |
| 5 | The POS card screen always pays the **whole remaining balance**. | Take other payments first. For two cards use **Orders → Options → Payments**. |
| 6 | No kitchen printer: the kitchen uses the on-screen Kitchen display only. Receipts print through the browser print dialog, and each physical printer must be tested on site. | Tablet or screen in the kitchen. Hardware test on site. |
| 7 | Card refunds are **recorded** in ZashPOS but must be **done on the card machine**. | Train staff on this. |
| 8 | The **Cash Out** button shows even when "Cash Disbursement" is off. | Train staff to use Cash Out only when the manager allows. |
| 9 | No built-in POS tour. | Use the training guides. |
| 10 | No split-bill-by-item, move table, merge tables, guest count or table reservations. | Manual workarounds (see [Restaurant 3.10](03-restaurant.md#310-things-zashdine-does-not-do-yet)). |
| 11 | ZashPOS does not file VAT returns with HMRC (no Making Tax Digital link). | Client uses their accountant or MTD software. |

---

## 5.8 Updates

Before any update: back up (5.6). Follow `docs/zashpos/RELEASE-ROLLBACK.md`. Update outside opening hours. After the update, do a test sale, a refund and a till close on a test register.

---

## Check yourself

1. Which setting must be on before a client can open a till with a float?
2. Which backup command do you use on a MariaDB client?
3. Why must the client's `.env` be stored separately and safely?
4. A waiter says they cannot mark food Served. What do you tell them?
5. A client wants to use the integrated card machine. What do you say?

## Sign-off tasks (a senior support person watches you)

- [ ] Do a full practice install from `CUSTOMER-ONBOARDING.md` on a test server.
- [ ] Set up registers, VAT groups, 10 products, 2 users and 1 waiter role.
- [ ] Take a MariaDB backup and restore it into a new empty database.
- [ ] Solve 3 help-desk problems from 5.5 set up by your trainer.
- [ ] Explain every known issue in 5.7 in simple words.
