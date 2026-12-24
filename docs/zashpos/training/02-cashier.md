# 2. Cashier — Registers, Selling, Payments and Refunds

**For:** cashiers, waiters and managers. **Time:** about 1.5 hours.

**After this guide you can:** open and close the till, make a sale, take cash and card, use discounts, hold an order, cancel a sale, and help with a refund.

Read [1. Basics](01-basics.md) first.

---

## 2.1 Start of shift: open the register

If your shop uses cash registers, you must open one before you can sell.

1. Open the **POS**.
2. A window called **Open The Cash Register** appears. It shows all tills, for example "Till 1 — Main Counter".
   - **Closed** = free to open.
   - **Opened** / **In Use** = someone is already using it. The tile shows who.
   - **Disabled** = switched off by a manager.
3. Click a **Closed** till.
4. Count the cash in the drawer (your float, for example £100.00).
5. Type that amount on the number pad and press **Enter**.
6. You can add a note in **Description** (optional).
7. A box asks you to confirm. Press **Yes**.
8. You see "The register has been successfully opened".

The top of the POS now shows **Cash Register : Till 1 …**.

**Important:** only the person who opened a till can put cash in, take cash out, or close it. Use your own login.

> **Try it:** Open a training till with a £100.00 float.

---

## 2.2 The till screen

The till screen has two parts:

- **Products** (one side): pictures or names of items, sorted by category. Click **Home** to go back to the top category.
- **Cart** (other side): the items in the current sale, with the totals underneath.

Buttons along the top:

| Button | What it does |
| --- | --- |
| **Dashboard** | Back to the back office |
| **Orders** | Find held, unpaid and part-paid orders |
| **Order Type** | Choose Take Away, Delivery (or Dine-in for restaurants) |
| **Customers** | Choose or create a customer |
| **Reset** | Clear the current cart and start again |
| **Cash Register : …** | Your till menu (cash in, cash out, close) |

On small screens, use the **Cart** and **Products** tabs to switch between the two parts.

---

## 2.3 Make a sale

**Add items. There are three ways:**

1. **Click** the product picture. Open a category first if needed.
2. **Scan** the barcode with the scanner. The item is added with quantity 1. Scan again to add one more.
3. **Search:** click the search button, type part of the name, and pick the item.

If a scan says "No product matches barcode …", the barcode is not in the system. Find the item by name, and tell your manager.

**Change the quantity:** in the cart, click the **Quantity** of the line. The **Define Quantity** box opens. Type the number and confirm.

**Remove a line:** click the remove (bin) icon on the line.

**Check the totals** under the cart:
- **Sub Total** — items before discount
- **Discount**
- **Tax** — the VAT
- **Total** — what the customer pays

> **Try it:** Add 3 different items. Change one quantity to 2. Remove one item.

---

## 2.4 Take payment

1. Press **Pay**.
2. If no customer is chosen, ZashPOS uses the shop's default (walk-in) customer, or asks you to choose one.
3. If asked, choose the **Order Type** (for example **Take Away**).
4. The payment window opens. On the left you see the payment types:
   - **Cash**
   - **Bank Payment**
   - **Customer Account** (money the customer already has on their account)
   - **Card – standalone PDQ** (the card machine)

The boxes at the top show **Total**, **Discount**, **Paid** and **Change**.

### Cash

1. Click **Cash**.
2. Type the amount the customer gave you, for example `20` for a £20 note. Use the shortcut buttons for common notes if you have them.
3. Add the amount to the payment list (the add key on the number pad).
4. **Change** shows how much to give back.
5. Press **Submit Payment**.
6. Give the change. The receipt prints or opens (see 2.9).

**Exact cash:** press **Full Payment**. It pays exactly what is still due with the payment type you picked.

### Card (standalone card machine)

The card machine is separate from the till. ZashPOS does **not** talk to it. You must check the card machine yourself.

1. Click **Card – standalone PDQ**.
2. Look at **Amount due (exact)**.
3. Type **exactly that amount** into the card machine. Let the customer pay.
4. Wait for the card machine to say **APPROVED**.
5. In ZashPOS, you can type the slip number in **Terminal reference (optional)**.
6. Tick **I confirm the card terminal approved this exact amount.**
7. Press **Record approved card payment**.
8. Press **Submit Payment** if it is still showing.

**If the card is declined:** press **Decline / cancel (no payment)**. Nothing is recorded. Ask for another card or cash.

**Never tick the box before the card machine says approved.** If you record a card payment that did not go through, the till and the bank will not match.

### Paying with two methods (split payment)

Example: total £30, customer pays £10 cash and the rest by card.

1. Click **Cash**, type `10`, and add it. The **Payment List** shows 1 payment.
2. Click **Card – standalone PDQ**. The amount due is now £20. Do the card steps above.
3. When **Paid** equals **Total**, press **Submit Payment**.

**Card always pays the whole amount still due.** The card screen has no box to type a smaller amount. So in a split sale, take the cash (or other) part **first** and the card **last**. Two different cards on one sale is not possible from the POS screen. Ask a manager (see [Manager 4.9](04-manager.md#49-orders-voids-and-extra-payments)).

### Part payment (pay later)

Only if your shop allows it:
- **Update** saves the order as **Partially Paid**.
- **Save As Unpaid** saves the order with no payment.

Find these orders later from the **Orders** button at the top of the POS.

> **Try it:** Do one cash sale with change. Do one card sale. Do one split sale (part cash, part card).

---

## 2.5 Discounts

Only if your role allows it. Ask your manager about the shop's discount rules.

**Discount on the whole sale:**
1. Press **Discount** (near Pay).
2. The **Cart Discount** box opens. Choose **Flat** (an amount in £) or **Percentage** (%).
3. Type the number and confirm.

**Discount on one item:** click **Discount** on that cart line. The **Product Discount** box opens. Do the same steps.

A discount cannot be more than the item's price. If you see "You're not allowed to add a discount on the cart.", your role cannot give discounts. Ask a manager.

Some shops use **Action Permission**. A **Permission Required** box appears, and a manager approves the discount with their login.

---

## 2.6 Choose a customer

You need a customer for **Delivery** orders, customer accounts, coupons and rewards.

1. Press **Customers** at the top. Or click **Customer:** in the cart totals.
2. Search by name or phone and pick the customer.
3. If they are new, use **New Customer**, fill in the details and press **Save Customer**.

The **Customer Account** tab shows what they bought, what they **Owe**, their **Wallet Amount** and their **Credit Limit**.

---

## 2.7 Hold an order (finish it later)

Use **Hold** when a customer needs to step away, or for a tab.

1. Press **Hold**.
2. Type an **Order Reference**, for example the customer's name.
3. Press **Confirm**. The cart is cleared and you can serve the next person.

**To open it again:**
1. Press **Orders** at the top of the POS.
2. Open the **On Hold** tab.
3. Find the order and press **Open**.
4. Carry on and take payment as normal.

> **Try it:** Hold an order called "Test hold". Serve another sale. Then reopen "Test hold" and pay it.

---

## 2.8 Cancel a sale

**Not paid yet and not saved:** press **Reset** at the top and confirm. The cart is cleared.

(Do **not** use **Void** for a new unsaved cart. It shows "Unable to void an unpaid order.")

**A held order with no payment:** open it, press **Void**, and confirm **Order Deletion**. The held order is deleted.

**A paid order:** this is a **void**. Press **Void**, type the reason, and confirm. The order stays in the history as **Voided**. Usually only a manager should do this. Give back the money in the same way it was paid. Card money is given back on the card machine.

---

## 2.9 Receipts

After payment, the receipt opens in a new window so you can print it. Your shop chooses when this happens (for example, only for fully paid orders).

**If the receipt does not appear:** the browser may be blocking pop-ups. You will see "The receipt is ready. Allow pop-ups to preview it, or open it from Orders." Ask your manager to allow pop-ups for the ZashPOS site. You can always print it again: **Orders** → find the order → **Receipt**.

---

## 2.10 Refunds

Refunds give money back for items the customer returns. Follow your shop's refund rules. Many shops ask a manager to approve every refund.

1. Go to **Dashboard → Orders → Orders List**.
2. Find the order. Use the filters or search for the order code on the receipt.
3. On the order's row, choose **Refund**.
4. Pick the **Product** and press **Add Product**.
5. Set the quantity being returned, the **Condition** (**Damaged** or **Unspoiled**) and a note if needed.
6. Under **Summary**, check the refund amount, then choose the **Payment Gateway** (how the money is given back). It starts with the original payment type.
7. Confirm. A refund receipt prints.

**Cash refund:** take the money from your open till. ZashPOS takes it off the till's cash balance.

**Card refund:** ZashPOS only **records** the refund. You must also do the refund **on the card machine**.

The order now shows **Partially Refunded** or **Refunded**.

> **Try it:** On the training system, refund 1 item from an earlier sale, as cash.

---

## 2.11 Cash in and cash out during the shift

Click the **Cash Register : …** button at the top. The **Register Options** window shows **Sales**, **Refunds** and **Balance**.

- **Cash In:** you put money into the drawer, for example extra change. Type the amount and a description.
- **Cash Out:** you take money out, for example a paid-out to a supplier or a safe drop. Type the amount and a description. You cannot take out more than is in the till.
- **History:** every movement in this shift.

Always write a clear description. Managers check these.

---

## 2.12 End of shift: close the register

1. Count all the cash in the drawer.
2. Click **Cash Register : …** → **Close**.
3. Type the counted amount and press **Enter**. Confirm with **Yes**.
4. The **Register closed** window shows **Expected**, **counted** and **difference**.
5. Press **Open Z-Report** and print it. Give it to your manager with the cash.

**If there is a difference:** do not change the number to make it match. Tell your manager. A small difference is often a counting mistake, a missed cash in/out, or wrong change.

> **Try it:** Close your training till. Read the Z-report. Find Total Gross Sales, Refunds and the cash difference.

---

## Common problems

| Problem | What to do |
| --- | --- |
| "Only the cashier who opened this register can perform this action." | The till was opened by someone else. Ask them, or a manager. |
| Product will not scan | Search by name. Tell the manager the barcode is missing. |
| Customer says the price is wrong | Do not guess. Ask a manager to check the product price. |
| "Not enough fund to cash out." | The till does not have that much cash. Check the amount. |
| The POS looks frozen or dim | Wait 5 seconds. Then press **Reset**. If it is still stuck, refresh the browser (F5). Held and saved orders are not lost. |
| Card machine approved but the sale was lost in ZashPOS (browser closed, cart reset) | Do **not** charge the card again. Keep the card slip. Ask a manager. They will check **Orders** and either add the card payment to the saved order or ring the sale up again and record the card payment with the slip number. |

---

## Check yourself

1. What do you do with the cash count at the start of the shift?
2. When is it safe to tick "I confirm the card terminal approved this exact amount."?
3. How do you open a held order again?
4. What is the difference between **Reset** and **Void**?
5. How is a card refund given back to the customer?
6. What do you do if the till is £5 short at closing?

## Sign-off tasks (a trainer watches you)

- [ ] Open a till with a counted float.
- [ ] Cash sale with change.
- [ ] Card sale with the card machine.
- [ ] Split cash + card sale.
- [ ] Hold an order and finish it later.
- [ ] Clear a cart with Reset.
- [ ] Reprint a receipt from Orders.
- [ ] Close the till and print the Z-report.

Next: [3. Restaurant guide](03-restaurant.md) (restaurants only) or [4. Manager guide](04-manager.md).
