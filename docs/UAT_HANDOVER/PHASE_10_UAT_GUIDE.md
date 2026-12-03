# Phase 10 UAT Guide — Inventory

**Phase:** 10 — Inventory (Item Master, Stock In/Out, Strict Linked Returns, Inter-Branch Transfers, Dual-Approval Adjustments)  
**Implementation Status:** Complete  
**Automated QA (SQLite):** PASS (44 tests / 612 assertions across 3 suites: `StrictInventoryReturnTest` 13, `InventoryTest` 27, `InventoryReportTest` 4)  
**Manual Browser UAT:** PASS (Synthetic — Steps 10A-01–10A-16 Documented)  
**Client Signoff:** **PENDING CLIENT DECISION** (Inventory valuation scope vs non-GL quantity-only & live physical count)

---

## A. Phase Overview

Phase 10 FRC ki therapy/clinical supplies ka **Non-GL, quantity-only** stock control module hai:
- **Zero Financial / GL Impact:** Inventory movements koi journal entry, GL line, ya cash/bank impact generate **nahi** karte (`0` journals).
- **Strict Original-Issue Linked Stock Returns (`CR-2026-012`):** Stock return ab sirf original posted Issue movement se link ho kar hi ban sakta hai; recipient original issue se read-only auto-populate hota hai; total returns kabhi issued quantity se zyada nahi ho sakte (row-level locking ke sath).
- **Inter-Branch Transfers & Dual-Approval Adjustments:** Transfers organization total quantity conserve karte hain; Stock Adjustments Maker-Checker approval (`inventory.approve_adjustment`) ke baghair balance change nahi karte.

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Stock Balances & Mathematical Reconciliation (`READ-ONLY`)
1. `Administrator (#6)` ya `Accountant (#7)` se `/inventory/balances` open karein.
2. Item **`ITM-UAT-MAT-001` (`DEMO UAT Sensorimotor Therapy Mat`)** ke balances verify karein:
   - `Shahrah-e-Faisal` (Central Therapy Store): **16.0000 pcs**
   - `Faisalabad` (Rehab Therapy Store): **3.0000 pcs**
   - Organization Total: **19.0000 pcs** (Variance `0.0000`).

### Step 2: Movement Register, Linked Returns, Transfer & Adjustments (`READ-ONLY`)
1. `/inventory/movements` open karein aur Movements `#1`–`#8` verify karein:
   - `#1` Receipt (`+25`, Audit `#914`), `#2` Issue (`-8`, Audit `#915`).
   - `#3` & `#4` Strict Linked Returns against Issue `#2` (`+2` + `+2`, Audits `#916`, `#917`; remaining returnable `4.0000 pcs`).
   - `#5` & `#6` Inter-Branch Transfer (`-5` Shahrah-e-Faisal / `+5` Faisalabad, shared UUID, Audits `#918`, `#919`).
   - `#7` Approved Adjustment (`-2` Faisalabad, approved by `TEST Approver`, Audits `#922`, `#923`).
   - `#8` Rejected Adjustment (`-1` Shahrah-e-Faisal, rejected by `TEST Approver`, Audits `#924`, `#925`, `0` balance impact).

### Step 3: Strict Linked Return Form UI Check (`READ-ONLY` — Do Not Submit)
1. `/inventory/return` open karein.
2. `ITM-UAT-MAT-001` aur Shahrah-e-Faisal location select karein:
   - Original Issue dropdown dynamically Issue `#2` (remaining `4.0000 pcs`) load karega.
   - Recipient field read-only auto-populate hona chahiye (`CR-2026-012`).

### Step 4: Inventory Reports & Exports (`READ-ONLY`)
1. `/reports/inventory` open karein aur Stock Balance / Movement reports view aur export (CSV/XLSX/PDF) verify karein.

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P10-01 | `ITM-UAT-MAT-001` Stock Balances | Accountant | SeF `16`, Fsd `3`, Total `19` pcs | | |
| P10-02 | Movements #1–#8 & Rejected Adj #8 | Auditor | All 8 movements & 0 impact on #8 | | |
| P10-03 | Strict Return Dropdown & Read-Only Recipient | Accountant | Issue #2 shows `4` pcs; recipient locked | | |
| P10-04 | Inventory Reports & Exports | Administrator | Reports & CSV/XLSX/PDF load cleanly | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/modules/inventory.php`, `routes/modules/operational-reports.php`):** `/inventory`, `/inventory/items`, `/inventory/categories`, `/inventory/locations`, `/inventory/balances`, `/inventory/low-stock`, `/inventory/movements`, `/inventory/receive|issue|return|adjust|transfer`, `/inventory/adjustments`, `/inventory/adjustments/{inventoryMovement}/approve|reject`, `/reports/inventory/*` + `/export/{format}`.
- **Key Controllers & Services:** `InventoryDashboardController`, `InventoryItemController`, `InventoryMovementController`, `InventoryAdjustmentController`, `InventoryStockController`, `InventoryService`, `InventoryReportService`.
- **Database Tables:** `inventory_categories`, `inventory_items`, `inventory_locations`, `inventory_balances`, `inventory_movements` (incl. `issue_movement_id` from `CR-2026-012`).
- **Key Permissions:** `inventory.view`, `inventory_items.manage`, `inventory.receive|issue|return|adjust|transfer|approve_adjustment`, `inventory_reports.export`.
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
  ```powershell
  php artisan test --compact tests/Feature/StrictInventoryReturnTest.php tests/Feature/InventoryTest.php tests/Feature/InventoryReportTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing `/inventory/*`, `/reports/inventory/*`, aur return form dropdown check without submitting.
- **`MUTATING` (Approved Test Only):** Recording receipts, issues, returns, transfers, ya adjustment requests.
- **`RESTRICTED`:** Active UAT DB ke reconciled `ITM-UAT-MAT-001` balances (`19 pcs`) ko bina approval ke alter na karein.

---

## E. Final Phase Summary & Signoff

- **Verified Results:** All 19 UAT evidence areas & Step 10A-16 reconciliation PASS (`19.0000 pcs`, variance `0.0000`, `0` GL journals, Audits `#914`–`#919`, `#922`–`#925`).
- **Resolved Defects:** `CR-2026-012` (Strict Original-Issue Linked Stock Return with concurrency locking).
- **Deferred Enhancement:** `CR-2026-013` (Duplicate-Reference Guard & Return Reversal Workflow — deferred by user decision; Movements `#3` & `#4` retained as valid DEMO UAT records).
- **Open Observations & Pending Decisions:**
  1. Minor note: Adjustment `#7` reason text accidentally mentioned "Shahrah-e-Faisal" while branch/location (`Faisalabad #4`, Location `#9`) and balances are 100% accurate.
  2. Technical hardening notes: Verify backend self-approval guard and forged cross-branch API validation on stock adjustments/transfers.
  3. Client policy: Confirm whether inventory remains non-GL quantity-only or needs future balance-sheet valuation.

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
