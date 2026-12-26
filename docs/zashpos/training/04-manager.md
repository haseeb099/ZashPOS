# 4. Manager — Products, Stock, VAT, Customers, Staff and Reports

**For:** shop and restaurant managers and business owners. **Time:** about half a day.

**After this guide you can:** add and change products, manage stock, set VAT, look after customers and coupons, fix orders, check tills, read reports, and set up restaurant tables.

Read [1. Basics](01-basics.md) and [2. Cashier](02-cashier.md) first.

> **Two manager roles.** **Store Administrator** runs the shop: products, stock, orders, customers, reports and registers. They cannot open **Settings**, **Users**, **Roles** or **Modules**. Only an **Administrator** (usually the owner or ZashPOS support) can do those.

---

## 4.1 Categories

Products live in categories (for example "Hot Drinks", "Bakery").

1. **Inventory → Create Category**.
2. Type the **Name**.
3. **Displays On POS:** Yes, if cashiers should see it on the till.
4. **Parent:** choose a parent category to make a sub-category (optional).
5. Save.

---

## 4.2 Units

Units are how you sell and count things, for example "Each", "Portion", "Pint" or "Box of 12".

- **Unit Groups** hold related units (for example "Drinks": Half pint, Pint).
- Each **Unit** has a **Value** compared to the base unit. Example: base unit "Each" = 1, "Box of 12" = 12.

Set up units once. Usually support does this when the shop starts.

---

## 4.3 Add a product

1. **Inventory → Create Product**. (A built-in **Product Creation Guide** tour can walk you through it the first time.)
2. Type the product name.
3. **Identification** tab:
   - **Category**
   - **Barcode** and **SKU** (your own product code)
   - **Product Type**: usually **Materialized** (a physical item with stock). Use **Dematerialized** for services.
   - **Status**: **On Sale** (or **Hidden** to take it off the till)
   - **Stock Management Enabled**: Yes, if you want ZashPOS to count stock
4. **Units** tab: choose the **Unit Group**. Under **Selling Unit**, for each unit set:
   - **Sale Price**
   - **Barcode** (if this unit has its own)
   - **Stock Alert** and **Low Quantity**, to get low-stock warnings
5. **Taxes** tab:
   - **Tax Group**, for example "UK Standard VAT 20%"
   - **Tax Type**: **Inclusive** if the price already includes VAT (normal for UK shops and restaurants), or **Exclusive** if VAT is added on top
6. **Images** tab: add a picture (optional; it helps cashiers).
7. **ZashDine** tab (restaurants): choose the **Modifier groups** for this dish.
8. Save.

**Check VAT on your first product:** sell it on the training till. With Inclusive VAT at 20%, a £12.00 item shows £12.00 total, of which £2.00 is VAT. With Exclusive VAT, a £10.00 item becomes £12.00 total.

**Print shelf labels:** **Inventory → Print Labels**.

> **Try it:** Create "Training Coffee", £2.50, Inclusive VAT 20%, in Hot Drinks. Sell it on the training till. Check the receipt shows VAT.

---

## 4.4 Stock

### Stock adjustment (count, damage, loss)

1. **Inventory → Stock Adjustment**.
2. Type an **Adjustment title** (optional), for example "Monday stock count".
3. Search for the product. On its line choose the **unit**, the **quantity** and the **action**:
   - **Add**: stock came in (not from a supplier order)
   - **Delete**: remove stock
   - **Defective**: broken or damaged
   - **Lost**: missing or stolen
   - **Set**: set the exact amount after a count
4. Add a **Reason**.
5. Press **Proceed**. Or use **Save as Draft** to finish later.

See past changes: **Inventory → Adjustment History** and **Stock Flow Records**.

### Buying stock from suppliers (procurements)

1. Add the supplier once: **Providers → Create A Provider**.
2. **Procurements → New Procurement**.
3. Type a **Procurement Name** and the **Invoice Number**.
4. Choose the **Provider**, the **Delivery Status** (**Pending** or **Delivered**) and the **Payment Status** (**Unpaid** or **Paid**).
5. In the products part, search for each product and enter the quantity and purchase price.
6. Save.

Stock goes up when the procurement is **Delivered**. Use the **Procurement Guide** tour the first time.

### Low stock

**Reports → Stock Report** lists items below their **Low Quantity** level, and items that have run out.

---

## 4.5 VAT (taxes)

Usually support sets this up. Check it before you open.

1. **Taxes → Create Tax Groups**. Make, for example:
   - "UK Standard VAT 20%"
   - "UK Reduced VAT 5%"
   - "UK Zero Rated 0%"
2. **Taxes → Create Tax**. For each group, add a tax with the **Rate** (20, 5 or 0) and choose the group as **Parent**.
3. Give each product the right **Tax Group** (4.3).

**Which rate is right for which item is a legal question.** Food, drink, takeaway and hot food have special VAT rules in the UK. Ask your accountant. Do not guess.

---

## 4.6 Customers, credit, coupons and rewards

**Add a customer:** **Customers → Create Customer**. The name and **Group** are required. Add email and phone if the customer agrees.

**Customer groups:** **Customers → Customers Groups**. Use these for trade customers, staff and so on.

**Credit limit:** on the customer's form, set **Credit Limit**. ZashPOS stops a sale if it would take the customer over the limit ("…the customer will exceed the maximum credit allowed…").

**Wallet (account money):** on the customers list, open the customer's **Wallet History** and add a **New Transaction** (**Add** or **Deduct**). The customer can then pay with **Customer Account** at the till.

**Coupons:** **Customers → Create Coupon**. Set the **Coupon Code**, the **Type** (**Percentage Discount** or **Flat Discount**), the **Discount Value**, **Valid Until** and usage limits. Cashiers apply it with **Coupons** in the cart.

**Rewards:** **Customers → Reward Systems** gives points that turn into coupons. Use the **Reward System Guide** tour the first time.

**Customer data is personal data.** Only collect what you need. See [UK checklist](06-uk-compliance-checklist.md).

---

## 4.7 Staff logins and roles (Administrator only)

1. **Users → Create User**.
2. Fill in the username, email and a strong password.
3. Choose the role:
   - **Store Cashier**: till work
   - **Store Administrator**: shop manager
   - **Administrator**: owner or support only
4. Save. Give the person their login privately.

**Restaurant permissions.** ZashDine adds permissions, not roles:
- **ZashDine Waiter**: Floor screen, notes, cancelling meals
- **ZashDine Chef**: Kitchen screen
- **Manage ZashDine**: everything in ZashDine

To make waiter and kitchen logins, ask support to set up roles with these permissions (**Roles → Permissions Manager**).

**When someone leaves:** disable or delete their login the same day.

---

## 4.8 Check tills and Z-reports

- **POS → Registers List**: every till and its status. Use **Register History** and **Z-Report** on each row.
- **POS → Create Register**: add a new till (Name, Status, Description).

**Every day:**
1. Get each cashier's Z-report and cash.
2. Check **Expected** against **counted**. Look at the **difference**.
3. If there is a difference, look at **Register History** for missing cash in/out or refunds.

The Z-report shows **Opening Balance**, **Closing Balance**, **Total Gross Sales**, **Total Discounts**, **Total Taxes**, **Total**, **Refunds**, **Net Total**, plus sales by category and product.

---

## 4.9 Orders, voids and extra payments

**Orders → Orders List** shows every order. Use the filters (date, **Payment Status**, cashier, customer, register).

Payment statuses: **Paid**, **Partially Paid**, **Unpaid**, **Hold**, **Voided**, **Refunded**, **Partially Refunded**, **Due**.

On each order's row:
- **Pay**: reopens an unpaid or part-paid order in the POS
- **Refund**: see [Cashier 2.10](02-cashier.md#210-refunds)
- **Options**: details, payments, refunds
- **Receipt**, **Invoice**, **Refund Receipt**: print again

**Add a part payment (for example two cards on one bill):**
1. On the order's row, choose **Options** → **Payments** tab.
2. Under **Payment**, choose the payment type, for example **Card – standalone PDQ**. If asked, choose the register.
3. **First charge that exact amount on the card machine** and wait for APPROVED.
4. Type the amount and confirm. "A payment can't be canceled", so check the amount carefully.
5. Repeat for the next card.

Practise this on the training system before you do it for real.

**Void a paid order:** **Options** → **Void**, then type the reason. Give the money back in the same way it was paid (card on the card machine). Voided orders stay in the history.

---

## 4.10 Reports

All under **Reports**:

| Report | Use it for |
| --- | --- |
| **Sale Report** | Sales for a date range |
| **Sales Progress** | How sales are trending |
| **Customers Statement** | One customer's purchases and balance |
| **Stock Report** | Low and out-of-stock items |
| **Stock History** | Stock movements |
| **Sold Stock** | What was sold, by product |
| **Incomes & Losses** | Profit (needs correct cost prices) |
| **Transactions** | Money in and out (expenses) |
| **Annual Report** | Month by month for the year |
| **Sales By Payments** | Cash vs card vs other totals; use it to match the card machine's end-of-day total |

**Daily check:** compare **Sales By Payments** card total with the card machine's end-of-day (banking) report. They should match.

**For your accountant:** ZashPOS does **not** send VAT returns to HMRC. Give your accountant the reports, or use Making Tax Digital software. See the [UK checklist](06-uk-compliance-checklist.md).

---

## 4.11 Expenses (accounting)

**Accounting → Create Expense** records money spent (for example a cleaner or a repair). Set up accounts under **Accounting → Accounts** first, or ask support. See them in **Transaction History** and the **Transactions** report.

---

## 4.12 Restaurant set-up (ZashDine)

Do these in this order (**ZashDine** menu):

1. **Areas**: for example "Main Dining", "Patio", "Bar".
2. **Tables**: Name (for example T1), **Area** and **Seats**. Table names must be different within one area.
3. **Kitchens**: for example "Hot Kitchen", "Bar". Choose the **Product categories** each kitchen cooks. A category can belong to only one kitchen.
4. **Modifier Groups**: for example "Steak temperature" (**Single**, minimum 1) or "Extras" (**Multiple**, minimum 0).
5. **Modifiers**: the options in each group, with a **Price** (0 if free).
6. On each dish, open the **ZashDine** tab and choose its **Modifier groups**.
7. Ask an Administrator to set **Settings → Orders → Allow Unpaid Orders** to Yes. **Send to kitchen** needs this.
8. Ask an Administrator to tick **Dine-in** under **Settings → POS → Features → Order Types**.

You cannot delete a table or area that has an open order. You cannot delete a kitchen that still has meals cooking.

---

## Check yourself

1. Which VAT **Tax Type** is normal for a UK café menu price?
2. How do you record 3 broken glasses?
3. Where do you check that the card total matches the card machine?
4. A cashier's till is £10 short. Where do you look first?
5. Who can create staff logins?
6. Why must you charge the card machine **before** adding a card payment in Options → Payments?

## Sign-off tasks (a trainer watches you)

- [ ] Create a category and a product with the right VAT. Sell it and check the receipt.
- [ ] Do a stock adjustment and a procurement.
- [ ] Create a customer with a credit limit, and a coupon.
- [ ] Read a Z-report and explain any difference.
- [ ] Run the Sale Report and Sales By Payments report for today.
- [ ] (Restaurants) Add an area, a table, a kitchen and a modifier group.

Next: [5. Support staff guide](05-support-staff.md) or [6. UK checklist](06-uk-compliance-checklist.md).
