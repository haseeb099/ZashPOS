# Financial, UK VAT & Cash Register Reconciliation — ZashPOS Phase 7

**Date:** 2026-12-23
**Environment:** Production-like MariaDB 13.1.2 (`staging-prod`, `APP_ENV=production`, `QUEUE_CONNECTION=database`, Currency `£` GBP, Precision `2`, Timezone `Europe/London`)

---

## 1. Executive Summary

Every monetary calculation path required for a UK retail + hospitality deployment—**20% Standard Rate VAT (exclusive and inclusive)**, **0% Zero-Rated items**, **flat order discounts**, **over-tender cash change via asynchronous `Bus::chain` (`RecordOrderChangeJob`)**, **split cash + standalone PDQ card tender**, **3-step penny-exact proportional refund (`£6.40` -> `£1.42 + £1.42 + £3.56`)**, **33 consecutive order endurance**, **customer credit limits & void reversal**, and **end-of-day Z-report close**—reconciled to **`£0.00` variance**.

---

## 2. UK VAT Calculation Proofs (20% HMRC Standard Rate & 0% Zero Rate)

| Scenario | Tax Mode | Unit Input Price | Net (`sale_price_net`) | VAT (`20%`) | Gross (`sale_price_gross`) | Order Subtotal | Order Tax | Order Total | Tendered | Change | Result |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `UK Roast Beef Meal` (`UK-EXCL-2000`) | **Exclusive 20%** | `£20.00` | `£20.00` | `£4.00` | `£24.00` | `£20.00` | `£4.00` | `£24.00` | `£30.00` (Cash) | `£6.00` | **EXACT** |
| `UK Fish & Chips` (`UK-INCL-2400`) | **Inclusive 20%** | `£24.00` | `£20.00` | `£4.00` | `£24.00` | `£24.00` | `£4.00` | `£24.00` | `£10.00` Cash + `£14.00` Card (`PDQ-UK-SPLIT-01`) | `£0.00` | **EXACT** |
| `UK Mini Biscuit` × 9 (`UK-BISC-0080`, `£0.80` flat discount) | **Zero-Rated 0%** | `£0.80` × 9 = `£7.20` | `£0.80` | `£0.00` | `£0.80` | `£7.20` | `£0.00` | `£6.40` (`£7.20 - £0.80`) | `£6.40` (Cash) | `£0.00` | **EXACT** |

---

## 3. Multi-Step Penny-Exact Refund Reconciliation (`D-025` Clarification)

### Test Case
9 units @ `£0.80` = `£7.20` subtotal minus `£0.80` flat order discount = **`£6.40` net paid** (`£0.7111...` effective per unit—a classic repeating-decimal rounding trap).

| Step | Qty Refunded | Cumulative Qty | Proportional Math | Refund Record (`nexopos_orders_refunds.total`) | Order `total` Preserved | Order `payment_status` |
| --- | --- | --- | --- | --- | --- | --- |
| Step 1 | 2 units | 2 / 9 | `round(6.40 * 2 / 9, 2)` | **`£1.42`** | `£6.40` | `partially_refunded` |
| Step 2 | 2 units | 4 / 9 | `round(6.40 * 4 / 9, 2) - 1.42` | **`£1.42`** | `£6.40` | `partially_refunded` |
| Step 3 (Final) | 5 units | 9 / 9 | Remaining refundable cap `6.40 - 2.84` | **`£3.56`** | `£6.40` | `refunded` |
| **Total** | **9 units** | **9 / 9** | `1.42 + 1.42 + 3.56` | **`£6.40`** | **`£6.40`** | **`refunded` (`change = £0.00`)** |

### Architectural Clarification Recorded for `D-025`
Prior to PR #41, NexoPOS mutated `nexopos_orders.total` downward during partial refunds (`D-025`). PR #41 (`04b2ef0`) intentionally transitioned ZashPOS to **gross-order-total preservation**:
- `nexopos_orders.total` remains the immutable original gross sale (`£6.40`), preventing negative `order.change` corruption and keeping gross sales audit trails intact.
- Refunds are tracked exclusively in `nexopos_orders_refunds` (`£6.40`) and `RegisterHistory::ACTION_REFUND`.
- During Phase 7, we hardened `OrdersService::resolveLegacyReducedRefundTotal()` so pre-PR-#41 upgraded rows whose `order.total` had already been reduced in-place cannot be over-refunded on final partial refund, and made the refund `description` payload optional so standard POS UI refunds never throw an undefined array key error.

---

## 4. Cash Register (`Till 1 — UK Front Counter`) & 33-Order Endurance Ledger

| Event | Cash Delta | Card (Standalone PDQ) | Expected Drawer Cash | Actual `register->balance` | Variance |
| --- | --- | --- | --- | --- | --- |
| Open Register Float | `+£100.00` | `£0.00` | `£100.00` | `£100.00` | `£0.00` |
| Petty Cash Top-Up (`cashIng`) | `+£25.00` | `£0.00` | `£125.00` | `£125.00` | `£0.00` |
| Milk Run Expense (`cashOut`) | `-£10.00` | `£0.00` | `£115.00` | `£115.00` | `£0.00` |
| Sale 1 (`£20 + 20% VAT = £24`, `£30` cash tendered, `£6` change via `RecordOrderChangeJob`) | `+£30.00 - £6.00 = +£24.00` | `£0.00` | `£139.00` | `£139.00` | `£0.00` |
| Sale 2 (`£24` incl. VAT, split `£10` cash + `£14` card PDQ) | `+£10.00` | `+£14.00` | `£149.00` | `£149.00` | `£0.00` |
| Sale 3 (`£6.40` discounted biscuits) | `+£6.40` | `£0.00` | `£155.40` | `£155.40` | `£0.00` |
| 3-Step Cash Refund on Sale 3 (`£1.42 + £1.42 + £3.56`) | `-£6.40` | `£0.00` | `£149.00` | `£149.00` | `£0.00` |
| 30 Consecutive Endurance Orders (15 Cash × `£24.00`, 15 Card PDQ × `£24.00`) | `+£360.00` | `+£360.00` | **`£509.00`** | **`£509.00`** | **`£0.00`** |
| Shift Close & Z-Report Exact Count (`£509.00`) | `-£509.00` | — | **`£0.00` (`closed`)** | **`£0.00` (`closed`)** | **`£0.00`** |

---

## 5. Sale Report, VAT Summary & Accounting Journal Reconciliation

| Metric | Expected | Actual (`ReportService::getSaleReport` / DB) | Status |
| --- | --- | --- | --- |
| Gross Sales Total (`paid` + `refunded` orders) | `£774.40` (`£24 + £24 + £6.40 + £720`) | **`£774.40`** | **PASS** |
| Refunds Total (`nexopos_orders_refunds`) | `£6.40` | **`£6.40`** | **PASS** |
| Net Sales After Refunds | `£768.00` | **`£768.00`** | **PASS** |
| UK 20% VAT Collected (32 active VAT orders × `£4.00`) | `£128.00` | **`£128.00`** (`product_taxes = 128`, `sales_taxes = 128`) | **PASS** |
| Order Discounts | `£0.80` | **`£0.80`** | **PASS** |
| Total Purchase Cost (COGS) | `£257.75` | **`£257.75`** | **PASS** |
| Gross Profit | `£260.65` | **`£260.65`** | **PASS** |
| Accounting Journals Posted | `> 0` (`failed_jobs = 0`) | **`77` journals, `0` failed jobs, `debit - credit = 0.00`** | **PASS** |

---

## 6. Financial Bugs Discovered & Fixed in Phase 7

1. **Customer Credit Limit Race, Partial-Payment Bypass & Void Leak (`OrdersService.php`, `OrderAfterPaymentStatusChangedEventListener.php`, `UncountDeletedOrderForCustomerJob.php`):** Enforced `SELECT ... FOR UPDATE` customer lock, checked unpaid remainder `(order.total - order.tendered)` on partially paid credit orders, subtracted `creditCustomerOwedAmount` when voiding unpaid orders, and excluded `PAYMENT_VOID` on deleted order cleanup.
2. **Product-Level Exclusive VAT Estimation (`OrdersService.php`):** Included product-level exclusive `tax_value` when `products_vat` is active without an order-level `tax_group_id`.
3. **Flat Discount Operator Precedence & Negative Discount Exploit (`OrdersService.php:1084`):** Fixed missing parentheses in `( $order['discount_type'] ?? null ) === 'percentage'` (which previously threw `Undefined array key "discount_percentage"` on API flat-discount orders) and explicitly rejected negative flat discounts (`discount < 0`) with `NotAllowedException`.
4. **Upgraded Legacy Partial-Refund Cap (`OrdersService.php`):** Added `resolveLegacyReducedRefundTotal()` so orders partially refunded before PR #41 remain penny-safe.
5. **Sold Stock Report Historical Product Rename Grouping (`OrdersService.php`, `ReportsController.php`):** Fixed `created_at` table qualification and grouped by `(product_id, unit_id)` using the latest line-item name.
