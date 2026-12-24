# CI Failure Analysis & Credit-Limit Enforcement Fix

## 1. Failed Master Workflow Inspected
- **Run**: GitHub Actions `Laravel` (`49782280852`) on `master` (`5ad77e086d4ce532fbe6b54bf8a2a2e65d8e9c6c`, push after PR #41 merge)
- **Failing Test**: `Tests\Feature\CreateOrderPaidWithCustomerCredit > make order on credit` (`tests/Feature/CreateOrderPaidWithCustomerCredit.php:182`)
- **Failure Output**:
  ```text
  Expected credit-limit 403, got 200 with body: {"status":"success","message":"The order has been placed.","data":{"order":{"customer_id":82,"subtotal":128,"shipping":40,"total":168,"payment_status":"unpaid"...}}}
  ```
- **Earlier Historical Master Failures Checked**:
  - `48757058986` (`2026-12-08`): `composer install` platform requirement mismatch (`8.2.30 < >=8.4.1`), resolved in PR #38/#40 by updating `laravel.yml` to PHP `8.4`.
  - `49772776553` (`2026-12-16`): `AccountingExpenseTest` recurring transaction history ID reuse across truncated tables, resolved in PR #41 (`TransactionHistory::truncate()`).
  - `49781509257` (`2026-12-16`): `CreateOrderTest` subtotal precision before PR #39/#41 currency precision pinning.

---

## 2. Exact Root Cause(s) Identified

### Primary Root Cause — `UncountDeletedOrderForCustomerJob` Drove `customer->owed_amount` Negative
In `app/Jobs/UncountDeletedOrderForCustomerJob.php` (lines 31–48 prior to fix):
```php
switch ( $this->order->payment_status ) {
    case 'paid':
        $customer->purchases_amount -= $this->order->total;
        break;
    case 'partially_paid':
        $customer->purchases_amount -= $this->order->tendered;
        break;
    default:
        $customer->owed_amount -= $this->order->total;
        break;
}
```
1. Whenever an order with `payment_status` = `order_void`, `hold`, `refunded`, or `partially_refunded` was deleted (`OrdersService::deleteOrder` deletes the `Order` row and dispatches `OrderAfterDeletedEvent`), `UncountDeletedOrderForCustomerJob` fell into `default:` and **subtracted `$this->order->total` from `$customer->owed_amount`** — even though voided, held, and refunded orders are **never** counted in `owed_amount`.
2. Immediately before `CreateOrderPaidWithCustomerCredit` in `phpunit.xml` (`Parallel-2`), `CreateOrderTest` runs `test_deleted_voided_order` (`attemptDeleteVoidedOrder`, which creates a paid order on `Customer::get()->random()`, voids it to `order_void`, and deletes it) and `test_delete_order_and_check_product_history` (which creates a `hold` order and deletes it).
3. Confirmed directly on unpatched SQLite (`tests/database.sqlite` after `CreateOrderTest`):
   `30|hills.margot@jones.com|Edward|-92.31667|235.9|0.0` (`owed_amount = -92.31667`).
   Whenever the random customer selection picked `Customer::first()` (customer `82` in CI run `49782280852`), `Customer::first()->owed_amount` became e.g. `-250.00`.
4. `CreateOrderPaidWithCustomerCredit` then set `credit_limit_amount = 5` on `Customer::first()` without resetting the corrupted negative `owed_amount`, and posted an unpaid order of `168`.
5. `OrdersService::__checkOrderPayments` evaluated `5 < -250 + 168` (`5 < -82` -> `false`) and **accepted the unpaid order with HTTP 200** instead of rejecting with HTTP 403!
6. Additional defects in the same customer-stats lifecycle:
   - `UncountDeletedOrderForCustomerJob` did not guard against a missing/deleted `Customer`.
   - Deleting a `partially_paid` order subtracted `tendered` from `purchases_amount` (even though `CustomerService::increaseCustomerPurchase` only adds `Order::PAYMENT_PAID` orders to `purchases_amount`) and **never updated `owed_amount`**, leaving stale unpaid debt on the customer.
   - Voiding a `paid` or `partially_refunded` order (`OrderAfterPaymentStatusChangedEventListener`) did not reverse its unrefunded `purchases_amount`.

### Secondary Production Credit-Limit Defects in `OrdersService` (`app/Services/OrdersService.php`)
1. **Partial payments & `0.0` float bypassed credit limits**:
   Line 1226 checked `&& $totalPayments === 0`. Paying £1 cash on a £200 order (`$totalPayments = 1.0`) left £199 unpaid credit debt (`partially_paid`) while bypassing a £50 `credit_limit_amount` completely; submitting a `0` payment entry made `$totalPayments = 0.0` (`float`), causing strict `0.0 === 0` (`false`) to bypass both unpaid-order and credit-limit checks.
2. **Product-level exclusive VAT omitted from pre-persist payment & credit-limit check**:
   `__estimateExclusiveOrderTax` only estimated `flat_vat` / `variable_vat`, returning `0.0` under ZashPOS's default `ns_pos_vat = products_vat` (`ns_pos_tax_type = exclusive`). Thus a £20.00 net + 20% VAT (`£24.00` gross payable) order was checked against `£20.00` instead of `£24.00`, bypassing a `£22.00` credit limit.
3. **Self-double-counting when editing an existing unpaid/partially-paid order**:
   Updating an unpaid £19.99 order to £45.00 on a £50.00 credit limit previously compared `19.99 + 45.00 = 64.99 > 50.00` instead of excluding the order's own prior unpaid balance.
4. **Concurrency & IEEE-754 float boundary**:
   Locking the `Customer` row (`lockForUpdate()`) inside `persistOrder` when `credit_limit_amount > 0` prevents concurrent credit requests from racing past the limit, and rounding both sides via `CurrencyService::rounded()` prevents IEEE-754 `19.99 + 30.01 = 50.00000000000001` false rejections on exact credit limits.
5. **Quick-product removal on unpaid order update (`__deleteUntrackedProducts`)**:
   Removing/replacing a non-catalog Quick Product (`product_id = 0`) while editing an unpaid order called `ProductService::stockAdjustment` with `product_id = 0` and threw 404 `"The product doesn't exists."`.

---

## 3. Files Modified & Regression Proof
- `app/Jobs/UncountDeletedOrderForCustomerJob.php` — null-safe customer lookup, accurate `purchases_amount` reversal for `paid` and `partially_refunded` orders only, and authoritative `CustomerService::updateCustomerOwedAmount($customer)` recomputation so `owed_amount` never turns negative.
- `app/Listeners/OrderAfterPaymentStatusChangedEventListener.php` — reverses unrefunded `purchases_amount` and refreshes `owed_amount` when an order transitions to `Order::PAYMENT_VOID`.
- `app/Services/OrdersService.php` — `lockForUpdate()` on credit-limited customer in `persistOrder`; authoritative `__resolveCustomerOwedExcludingOrder()`; net unpaid balance credit-limit enforcement for both unpaid and partially-paid orders (`hold` excluded); `<= 0` float-safe zero-payment check; exclusive product-VAT estimation in `__estimateExclusiveOrderTax()`; catalog-only guard (`product_id > 0`) in `__deleteUntrackedProducts()`.
- `tests/Feature/CreateOrderPaidWithCustomerCredit.php` — preserves original CI probe (with clean `credit_limit_amount` / `owed_amount` teardown) plus 3 comprehensive regression methods covering void/hold/delete negative-debt prevention, exact/penny-over/partial/hold/edit boundaries, zero side-effects on 403, and 20% exclusive product VAT credit-limit enforcement.

### Verification Results
- **Before fix (Red)**: `3 failed, 1 passed` (`owed_amount = -250.0`, partial-payment bypass returned `200`, exclusive product VAT bypass returned `200`).
- **After fix (Green)**:
  - `CreateOrderTest.php` -> `0` customers with `owed_amount < 0` (`11 passed, 48 assertions`)
  - `CreateOrderPaidWithCustomerCredit.php` -> `4 passed (51 assertions)`
  - `CreateOrderTest.php` (re-run after credit test) -> `11 passed (48 assertions)`
  - `MoneyPathReadinessTest.php` -> `8 passed (205 assertions)`
  - `ZashDineReceiptVatTest.php` -> `7 passed (112 assertions)`
