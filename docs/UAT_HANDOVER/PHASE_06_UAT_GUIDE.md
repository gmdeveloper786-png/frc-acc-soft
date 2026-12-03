# Phase 06 UAT Guide — Purchasing

**Phase:** 06 — Purchasing (Vendors, Purchase Orders, Purchase Bills, Payables & Aging, Vendor Payments, Cancelled PO Controls)  
**Implementation Status:** Complete  
**Automated QA (SQLite):** PASS (10 focused suites: `VendorPaymentPostingTest`, `PurchaseBillCancelDraftTest`, `PurchaseBillReversalTest`, `PurchaseBillDebitAccountEligibilityTest`, `PurchaseBillMakerCheckerTest`, `PurchaseBillLineManagementTest`, `PurchaseBillRejectedIntegrityTest`, `PurchaseOrderBillingControlsTest`, `PurchaseOrderCancelledDisplayTest`, `VendorPaymentBillSelectionTest`; 71 passed across 8 procurement suites)  
**Manual Browser UAT:** PASS (Synthetic — Steps 44–58, 6A-19A & 6A-28A Documented)  
**Client Signoff:** Internally Approved Design (**Formal Client Signoff PENDING**)

---

## A. Phase Overview

Phase 6 complete Procure-to-Pay (P2P) cycle ko manage karta hai:
- **Encrypted Vendor Directory (`/vendors`):** Vendor master aur active/inactive controls.
- **Purchase Orders (`/purchase-orders`):** Draft → Submit → Approve (Maker-Checker / Director > PKR 150k) → Issue → Fully Billed / Close / Cancel.
- **Purchase Bills (`/purchase-bills`):** Dynamic line editing (Add/Remove), PO overbilling exception guard (`purchase_bills.approve_po_exception` Director-only), Draft Cancellation (`CR-2026-003`), Posted Bill Reversal (`CR-2026-002`), aur `GEN` default fund for operating expenses (`CR-2026-008`).
- **Payables, Aging & Vendor Payments:** `/reports/payables`, `/reports/vendor-ledger`, aur Unified Vendor Payment disbursement (`BP-2026-00021`).

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Closed & Cancelled Purchase Orders Verification (`READ-ONLY`)
1. `Administrator (#6)` ya `Accountant (#7)` se `/purchase-orders` open karein.
2. **`PO-2026-00001` (ID #1, PKR 1,000, `DEMO ABC Stationery Supplier`)** open karein:
   - Status `Closed` (Fully Billed, PKR 0 remaining) aur Audit `#812` verify karein.
   - Confirm karein ke koi naya bill create karne ka button enabled nahi hai.
3. **`PO-2026-00002` (ID #2, PKR 400)** open karein:
   - Status `Cancelled` aur Audit `#817` verify karein.
   - KPI cards verify karein: `Available for Billing = PKR 0.00`, `Historical Unbilled at Cancellation = PKR 400.00`, lines table header `Unbilled Qty at Cancellation` (`2 pcs`, `Not currently billable`).
   - Direct URL `/purchase-bills/create?purchase_order=2` open karne ki koshish karein — **HTTP 403 Forbidden** aana chahiye.

### Step 2: Purchase Bills, Reversals & Draft Cancellation Verification (`READ-ONLY`)
1. `/purchase-bills` open karein.
2. **Bill #6 (`UAT-BILL-PO-002` / `PB-2026-00004` / Journal `#58`, PKR 1,000):** Verify karein ke Dr `53209` / Cr `21101` post hua aur Payment `#28` (`BP-2026-00021` / Journal `#61`) ke baad active outstanding **PKR 0.00** hai.
3. **Bill #5 (`UAT-BILL-PO-001`, Rejected Excess Bill):** Verify karein ke rejected status aur historical exception display preserve hai aur PO balance distort nahi hua.
4. **Reversed Bill (`DEMO-BILL-001`, `PB-2026-00002`/`00003`):** Verify karein ke outstanding **PKR 0 (Reversed)** show hota hai (`CR-2026-002`).
5. **Cancelled Draft (`DEMO-CANCEL-001`):** Verify karein ke mandatory reason recorded hai aur zero journal impact hai (`CR-2026-003`).

### Step 3: Vendor Ledger & Payables Aging (`READ-ONLY`)
1. `/reports/payables` aur `/reports/vendor-ledger` open karein.
2. Confirm karein ke sirf unpaid posted bills (maslan Phase 9 ka unpaid Furniture bill `PB #9` PKR 60,000) active payables mein aate hain; reversed aur cancelled bills PKR 0 hain.

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P06-01 | `PO-2026-00001` Closed & Locked | Administrator | Fully billed, closed, bill creation locked | | |
| P06-02 | `PO-2026-00002` Cancelled & 403 Guard | Accountant | Avail `0.00`; direct bill URL returns 403 | | |
| P06-03 | Posted, Reversed & Cancelled Bills | Accountant | Bill #6 `0.00`; reversed/cancelled `0.00` | | |
| P06-04 | Payables & Vendor Ledger | Auditor | Matches GL `21101` active payables | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/web.php`):** `/vendors`, `/vendors/{vendor}/toggle`, `/purchase-orders`, `/purchase-orders/{purchaseOrder}/submit|approve|reject|issue|close|cancel`, `/purchase-bills`, `/purchase-bills/{purchaseBill}/submit|approve|reject|post|reverse|cancel-draft|cancel`, `/reports/vendor-ledger`, `/reports/payables`.
- **Key Controllers & Services:** `VendorController`, `PurchaseOrderController`, `PurchaseBillController`, `PurchaseBillService`, `PurchaseOrderService`.
- **Database Tables:** `vendors`, `purchase_orders`, `purchase_order_lines`, `purchase_bills`, `purchase_bill_lines`, `operational_transactions`, `journal_entries`.
- **Key Permissions:** `vendors.*`, `purchase_orders.*` (`purchase_orders.approve_high_value` Director-only), `purchase_bills.*` (`purchase_bills.approve_po_exception` Director-only), `vendor_payments.*` (`vendor_payments.approve_high_value` Director-only).
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
  ```powershell
  php artisan test --compact tests/Feature/PurchaseOrderTest.php tests/Feature/PurchaseOrderBillingControlsTest.php tests/Feature/PurchaseOrderCancelledDisplayTest.php tests/Feature/PurchaseBillReversalTest.php tests/Feature/PurchaseBillCancelDraftTest.php tests/Feature/PurchaseBillLineManagementTest.php tests/Feature/VendorPaymentPostingTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing `/vendors`, `/purchase-orders`, `/purchase-bills`, `/reports/payables`, `/reports/vendor-ledger`, aur cancelled PO 403 URL check.
- **`MUTATING` (Approved Test Only):** Creating/approving/posting/reversing test POs, bills, ya vendor payments.
- **`RESTRICTED`:** Existing Phase 9 unpaid capital bill `PB #9` (`UAT-BILL-FA-001-CORRECTED`, PKR 60,000) ko **pay ya reverse mat karein** (accountant review pending per Phase 14 `CR-2026-018`).

---

## E. Final Phase Summary & Signoff

- **Verified Results:** End-to-end synthetic procurement cycle PASS (`PO-2026-00001` PKR 1k, `PB-2026-00004` / J#58, `BP-2026-00021` / J#61, MCB 647,500, Audit `#812`; `PO-2026-00002` cancelled Audit `#817`; `DEMO-BILL-001` reversed; `DEMO-CANCEL-001` cancelled).
- **Resolved Defects:** Long narration (>255 chars) `journal_lines.description` HTTP 500 fixed; cancelled PO non-billable KPI/403 lock fixed; reversed bill outstanding fixed; dynamic bill line remove fixed.
- **Pending Client Matters:** Live commercial vendor rollout, external bank settlement, aur formal client signoff.
- **Related CRs:** `CR-2026-002` (Closed), `CR-2026-003` (Closed), `CR-2026-008` (Purchase Bill `fund_id`), `CR-2026-010` (Capital asset `null` fund preservation).

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
