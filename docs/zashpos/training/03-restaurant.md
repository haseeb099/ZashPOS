# 3. Restaurant — Floor, Tables and Kitchen Screen (ZashDine)

**For:** waiters, kitchen staff and restaurant managers. **Time:** about 1 hour.

**After this guide you can:** start a table order, send food to the kitchen, add options like "medium rare", follow meals on the Floor, cook from the Kitchen screen, and take payment for a table.

Read [1. Basics](01-basics.md) and [2. Cashier](02-cashier.md) first. Kitchen staff only need 3.1 and 3.6.

---

## 3.1 How a table order flows

```
Waiter: Floor → "Start order" → POS (Dine-in, table chosen)
      → add food → "Send to kitchen"
Kitchen: Kitchen screen → "Start preparing" → "Mark ready"
Waiter: gets a "Meal ready" message → takes food out → "Served"
Waiter: Floor → "Pay" → POS payment → table becomes Available
```

A table has only two states:
- **Available** (green): free.
- **Occupied** (amber): it has an open order.

The table becomes **Available** by itself when the order is **fully paid**, voided, refunded or deleted. You cannot free a table by hand. A part-paid table stays **Occupied**.

---

## 3.2 The Floor screen

Go to **ZashDine → Floor**.

- Tables are grouped by area, for example "Main Dining" and "Patio".
- Each table card shows its name, seats, status and, if occupied, the order code, total and meals.
- Each meal shows its status: **Pending**, **Preparing**, **Ready**, **Served**, **Rejected** or **Cancelled**.

At the top:
- **Live** = updates arrive instantly.
- **Polling** = the live connection is down, but the screen still updates every 5 seconds. You can keep working.
- **Refresh now** = update straight away.

---

## 3.3 Start a table order

1. On the **Floor**, find a table that says **Available**.
2. Press **Start order**.
3. The POS opens with **Dine-in** chosen and the table set. The cart header shows "Table: T1".
4. Add the food and drinks (see [Cashier 2.3](02-cashier.md#23-make-a-sale)).

**Starting from the POS instead:** choose **Order Type → Dine-in**. The box **Select a table for this dine-in order** opens. Pick a table and press **Use this table**. If it says "That table is no longer available", someone else just took it. Choose another.

---

## 3.4 Options on meals (modifiers)

Some dishes have options, for example "Steak temperature" or "Milk choice".

1. Add the dish.
2. The **Choose modifiers** box opens.
3. Pick the options. Some groups need at least one choice. Some allow more than one. Some let you choose a quantity with − and +.
4. Press **Add to cart**.

Extra costs are added to the dish price. The options show under the dish in the cart and on the kitchen ticket.

If you see "Select the required options before adding this product.", a required choice is missing.

---

## 3.5 Send to the kitchen

1. Check the order.
2. Press **Send to kitchen** (the amber button with the knife-and-fork icon).
3. The order is saved as **unpaid**, and the food appears on the Kitchen screen.

**Adding more later** (dessert, another drink):
1. On the **Floor**, press **Pay** on the table. This opens the order in the POS.
2. Add the new items.
3. Press **Send to kitchen** again. Only the new items go to the kitchen as **Pending**.
4. Do not take payment yet if the guests are still eating.

If you see "Enable Allow Unpaid Orders in Settings > Orders to send to kitchen.", a manager must turn on that setting first.

**Notes on a meal:** on the **Floor**, press **Add note** under the meal, type the note (for example "no onions") and press **Save note**.

---

## 3.6 Kitchen screen (for kitchen staff)

Go to **ZashDine → Kitchen**. Use the **Kitchen filter** to see **All kitchens**, one station (for example "Grill" or "Bar"), or **Unassigned**.

Each ticket shows the quantity and dish, the options, the table, the order code and any note.

| Ticket status | Buttons | What to do |
| --- | --- | --- |
| **Pending** | **Start preparing**, **Reject** | Press **Start preparing** when you begin cooking. |
| **Preparing** | **Mark ready**, **Reject** | Press **Mark ready** when the food is on the pass. |
| **Ready** | **Served** | Press when the food has left the kitchen (or the waiter does it). |
| **Rejected** | none | Stays on screen. The waiter or manager must sort the bill. |

When you press **Mark ready**, the waiter who took the order gets a **Meal ready** message.

**Reject** means you cannot make the dish (for example, you ran out). Rejecting does **not** take it off the bill. Tell the waiter so they can cancel it (3.7).

**"Unassigned"** tickets are dishes whose category is not linked to a kitchen station. They still show, so no food is lost. Tell your manager so they can link the category.

**There is no kitchen printer.** The Kitchen screen is on-screen only. Use a tablet or screen in the kitchen.

---

## 3.7 Cancel a meal

On the **Floor**, press **Cancel meal** under the meal. Then press **Cancel meal** again to confirm, or **Keep meal** to go back.

The meal is removed from the unpaid bill. Rules:
- If the kitchen has already started it (Preparing, Ready or Rejected), **only a manager** can cancel it.
- If the order already has a payment, you cannot cancel. You must do a refund instead ([Cashier 2.10](02-cashier.md#210-refunds)).

---

## 3.8 Mark food as served

When food reaches the table, press **Served** on the meal. This can be done on the **Floor** (waiter) or on the **Kitchen** screen. Only **Ready** meals can be marked served.

> **Known issue (release zashpos-v1.0.0):** a login that only has the **ZashDine Waiter** permission may be refused when pressing **Served** on the Floor ("You are not allowed…"). Until this is fixed, the kitchen presses **Served** on the Kitchen screen, or a manager does it. Do **not** give waiters the Chef permission to work around it without asking support.

---

## 3.9 Take payment for a table

1. On the **Floor**, press **Pay** on the table.
2. The POS opens the order.
3. Press **Pay** and take payment as normal ([Cashier 2.4](02-cashier.md#24-take-payment)), with cash, card or both.
4. When the order is **fully paid**, the table goes back to **Available** on the Floor.

**Splitting the bill:** ZashPOS has no "split bill by person" button. In the POS, **Card – standalone PDQ** always pays the **whole amount still due**. So:
- **Cash + one card:** take the cash share first, then the card for the rest.
- **Two or more cards:** the POS card screen cannot do this. Ask a manager. They can add part payments from **Orders → Options → Payments** (see [Manager 4.9](04-manager.md#49-orders-voids-and-extra-payments)). Each card amount must be charged on the card machine first.

**Moving guests to another table:** there is no "move table" button. Ask a manager.

---

## 3.10 Things ZashDine does not do (yet)

- No kitchen ticket printer (screen only).
- No "move table" or "merge tables".
- No guest count on the table.
- No "split bill by item" screen, and the POS card screen cannot take two cards on one bill (see 3.9).
- No reserved or "needs cleaning" table status.

---

## Check yourself

1. What makes a table go back to **Available**?
2. What do **Live** and **Polling** mean? Can you keep working in Polling?
3. How do you add a dessert to a table that already sent its mains?
4. A chef rejects a dish. Is it still on the bill? Who fixes it?
5. A table pays £20 in cash and the rest by card. In which order do you take the payments, and why?

## Sign-off tasks (a trainer watches you)

**Waiter:**
- [ ] Start an order from the Floor.
- [ ] Add a dish with options.
- [ ] Send to kitchen, then add and send one more item.
- [ ] Add a note and cancel a pending meal.
- [ ] Take a cash + card payment (cash first) and see the table become Available.

**Kitchen:**
- [ ] Filter to your kitchen station.
- [ ] Start preparing, mark ready and serve a ticket.
- [ ] Explain when to use Reject.

Next: [4. Manager guide](04-manager.md)
