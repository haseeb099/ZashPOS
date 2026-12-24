# 6. UK Compliance Checklist for Each New Client

**For:** support staff and business owners. Go through it with the client **before go-live**.

> **This is not legal or tax advice.** ZashPOS is a till system. It helps a business keep records, but the **business owner is responsible** for following the law. Rules and limits change. Check GOV.UK, and ask the client's accountant (for tax) and a solicitor (for contracts and data protection). Write down who confirmed each item and when.

How to read the table:
- **ZashPOS helps** = what the software does.
- **Client must** = what the client has to do or confirm themselves.

---

## 6.1 VAT

| Item | ZashPOS helps | Client must | Done |
| --- | --- | --- | --- |
| Is the business VAT-registered? | — | Confirm with their accountant. Check the current registration threshold on GOV.UK. | [ ] |
| Correct VAT rate on each product (20%, 5% or 0%) | Tax groups per product, inclusive or exclusive pricing, VAT on receipts and reports | **Accountant confirms the rate for each type of item.** Food and drink rules are complex: hot takeaway food, eating in, cold food, soft drinks, alcohol and confectionery can all differ. | [ ] |
| VAT receipts | Receipts can show the business name, address, VAT number, date and time, items, VAT rate and VAT amount (**Settings → Invoices**, **Show Tax Breakdown**) | Put the legal name, address and **VAT registration number** on receipts. Give a full VAT invoice to VAT-registered customers who ask for one. | [ ] |
| Service charge | Can be added as an item | Accountant confirms the VAT treatment (it can depend on whether the charge is optional or compulsory). | [ ] |
| VAT returns (Making Tax Digital) | Sales, tax and payment-type reports | **ZashPOS does not submit VAT returns to HMRC.** The client uses MTD-compatible accounting software or their accountant. Agree how ZashPOS figures get into that software. | [ ] |
| Keep records | Orders, payments, refunds and Z-reports are stored, plus backups | Keep VAT and business records for at least **6 years** (check the current HMRC rule). Make sure backups are kept long enough and are tested. | [ ] |

## 6.2 Data protection (UK GDPR and the Data Protection Act 2018)

ZashPOS stores personal data: staff logins, and customer names, phone numbers, emails and addresses if entered.

| Item | ZashPOS helps | Client must | Done |
| --- | --- | --- | --- |
| ICO registration / data protection fee | — | Check if they must pay the ICO data protection fee (most businesses that handle personal data do). | [ ] |
| Privacy notice | — | Have a privacy notice that tells customers and staff what data is kept, why and for how long. | [ ] |
| Collect only what is needed | Customer email and phone are optional fields | Do not collect data "just in case". Only add customers who agree. | [ ] |
| Marketing emails and texts | — | Only send marketing to people who opted in (PECR rules). | [ ] |
| Security | Individual logins, roles, password rules (10+ characters with mixed characters), HTTPS | One login per person. Remove leavers on the same day. Lock the till screen. Use HTTPS (support sets this up). | [ ] |
| Data processing agreement | — | If ZashPOS support hosts or accesses the client's data, put a written data processing agreement in place between the client and ZashPOS. | [ ] |
| Subject access and deletion requests | Customer records can be viewed and edited | Have a process to answer requests within the legal time limit. Note that some sales records must be kept for tax. | [ ] |
| Data breach | — | Know how to report a serious breach to the ICO (within 72 hours where required). | [ ] |

## 6.3 Card payments

| Item | ZashPOS helps | Client must | Done |
| --- | --- | --- | --- |
| Card security (PCI DSS) | The standalone card machine keeps card numbers **out of ZashPOS**. Only the amount and an optional slip reference are recorded. | Complete the card provider's PCI checks. Never write card numbers in ZashPOS notes. | [ ] |
| Card surcharges | — | Do not add a surcharge for paying by consumer card (banned in the UK). | [ ] |
| Card refunds | Records the refund | Do the actual refund **on the card machine**. | [ ] |
| End-of-day check | **Sales By Payments** report | Match the card total with the card machine's banking report every day. | [ ] |

## 6.4 Restaurants, cafés and food

| Item | ZashPOS helps | Client must | Done |
| --- | --- | --- | --- |
| Allergen information (the 14 allergens; Natasha's Law for food prepacked for direct sale) | Dish descriptions and modifier names can hold notes, but ZashPOS has **no allergen system** | Give allergen information by the legal route (menu, chart or staff). Full ingredient labels on prepacked-for-direct-sale food. | [ ] |
| Tips and service charges (Employment (Allocation of Tips) Act 2023) | ZashPOS has **no dedicated tips feature** | Pass all tips to workers fairly, have a written tips policy, and keep tip records (check the current rules). | [ ] |
| Alcohol sales | — | Hold the right premises licence. Follow age-check rules (for example Challenge 25). ZashPOS does **not** prompt for age checks. | [ ] |
| Food hygiene | — | Register with the local council as a food business. | [ ] |

## 6.5 Shops and consumers

| Item | ZashPOS helps | Client must | Done |
| --- | --- | --- | --- |
| Clear prices (Price Marking Order) | Shelf labels (**Inventory → Print Labels**), prices on receipts | Show selling prices clearly, including VAT, for consumers. | [ ] |
| Refunds and returns (Consumer Rights Act 2015) | Refund screen, refund receipts | Have a refund policy that meets the law. Train staff on it. | [ ] |
| Age-restricted items (alcohol, tobacco, knives and so on) | — | Train staff on age checks. ZashPOS does not prompt for these. | [ ] |

## 6.6 Business continuity

| Item | ZashPOS helps | Client must | Done |
| --- | --- | --- | --- |
| Backups | Backups (see [Support 5.6](05-support-staff.md#56-backups)) | Agree who checks backups. Keep copies off site. | [ ] |
| What to do if the internet or server is down | — | Have a written fallback: paper notes for sales, card machine offline mode if available, and entering the sales later. | [ ] |
| Who to call | — | Keep the ZashPOS support contact next to the till. | [ ] |

---

## Sign-off

| | Name | Signature | Date |
| --- | --- | --- | --- |
| Client (owner) | | | |
| Client's accountant (VAT rates confirmed) | | | |
| ZashPOS support | | | |

Keep a copy of this signed checklist with the client's records.
