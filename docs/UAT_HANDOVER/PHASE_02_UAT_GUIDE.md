# Phase 02 UAT Guide — Accounting Setup

**Phase:** 02 — Accounting Setup (Fiscal Years, Monthly Periods, COA, Importer)  
**Implementation Status:** Complete  
**Automated QA (SQLite):** PASS (`FiscalYearManagementTest`, `AccountingPeriodManagementTest`, `ChartOfAccountsTest`, `AccountActivationTest`, `AccountImportTest`, `AccountImportReadOnlyTest`)  
**Manual Browser UAT:** PASS (Synthetic — `UAT_TEST_PLAN.md` S1–S6)  
**Client Signoff:** **PENDING CLIENT DECISION** (62 flagged COA rows in `docs/COA_APPROVAL_SUMMARY.md`)

---

## A. Phase Overview

Phase 2 FRC ke accounting structure ki bunyad rakhta hai:

- **Fiscal Years:** 1 January se 31 December (initial opening date `2026-01-01`).
- **Monthly Accounting Periods:** 12 monthly periods (`Jan 2026` – `Dec 2026`), open/close/reopen controls.
- **Chart of Accounts (COA):** Hierarchical account tree (Assets, Liabilities, Equity, Income, Expenses), active/inactive guards.
- **COA Import Review Engine:** Staging import, decision workflow, aur audit-safe confirmation.

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Fiscal Year & 12 Monthly Periods Check (`READ-ONLY`)

1. `Administrator (#6)` ya `Accountant (#7)` se login karein.
2. `/fiscal-years` open karein aur **FY 2026** (`2026-01-01` se `2026-12-31`) par click karein (`/fiscal-years/1`).
3. Confirm karein ke FY 2026 status **`Open`** hai.
4. `/accounting-periods` open karein aur confirm karein ke tamam **12 monthly periods** (`Jan 2026` – `Dec 2026`) `Open` hain.

### Step 2: Chart of Accounts Hierarchy & Filters (`READ-ONLY`)

1. `/accounts` open karein.
2. Account types (`Asset`, `Liability`, `Equity`, `Income`, `Expense`) aur search filter (maslan `11203`, `42102`, `53209`) check karein.
3. Kisi posting account par click karke (`/accounts/{id}`) confirm karein ke parent group, normal balance, aur active status sahi show hota hai.

### Step 3: Accounting Setup Readiness Check (`READ-ONLY`)

1. `Administrator (#6)` se `/accounting-setup/readiness` open karein.
2. Confirm karein ke system setup readiness indicators clearly dikhata hai.

### Step 4: Unauthorized Access Check (`READ-ONLY`)

1. `TEST Cashier (#8)` se `/accounts` ya `/fiscal-years` kholne ki koshish karein — **HTTP 403** aana chahiye.
2. `TEST Auditor (#10)` se `/accounts` view karein (allow hona chahiye), lekin `/accounts/create` par **HTTP 403** aana chahiye.

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario           | Role Used         | Expected Result                | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :-----: | :------------------------ | :---------------- | :----------------------------- | :-------------------------------------: | :----------- |
| P02-01  | FY 2026 & 12 Periods Open | Administrator     | FY 2026 & 12 periods Open      |                                         |              |
| P02-02  | COA Tree & Search Filter  | Accountant        | Accounts filter accurately     |                                         |              |
| P02-03  | Setup Readiness Screen    | Administrator     | Readiness summary loads        |                                         |              |
| P02-04  | Read-Only / 403 Guards    | Auditor / Cashier | Auditor read-only; Cashier 403 |                                         |              |

---

## C. Developer Technical QA

- **Verified Routes (`routes/web.php`):** `/fiscal-years`, `/fiscal-years/{fiscalYear}`, `/fiscal-years/{fiscalYear}/open|close|reopen|current`, `/accounting-periods`, `/accounting-periods/{accountingPeriod}`, `/accounting-periods/{accountingPeriod}/open|close|reopen`, `/accounts`, `/accounts/create`, `/accounts/{account}`, `/accounts/{account}/edit`, `/accounts/{account}/activate|deactivate`, `/accounts/import`, `/accounting-setup/readiness`.
- **Key Controllers:** `FiscalYearController`, `AccountingPeriodController`, `AccountController`, `AccountImportController`, `AccountingReadinessController`.
- **Database Tables:** `fiscal_years`, `accounting_periods`, `accounts`, `account_imports`, `account_import_rows`.
- **Key Permissions:** `fiscal_years.*`, `accounting_periods.*`, `accounts.*`, `accounting_setup.readiness` (Admin-only).
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
    ```powershell
    php artisan test --compact tests/Feature/FiscalYearManagementTest.php tests/Feature/AccountingPeriodManagementTest.php tests/Feature/ChartOfAccountsTest.php tests/Feature/AccountActivationTest.php tests/Feature/AccountImportTest.php tests/Feature/AccountImportReadOnlyTest.php
    ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing `/fiscal-years`, `/accounting-periods`, `/accounts`, `/accounting-setup/readiness`.
- **`MUTATING` (Approved Test Only):** Creating/editing COA accounts, importing COA workbooks, opening/closing a test period.
- **`RESTRICTED`:** Active UAT DB mein FY 2026 ya is ke 12 monthly periods ko **Close mat karein** (FY 2026 close `01 Jan 2027` se pehle backend se bhi blocked hai — `CR-2026-019`).

---

## E. Final Phase Summary & Signoff

- **Verified Results:** Fiscal year lifecycle, 12 monthly periods, COA hierarchy, aur COA import engine automated + synthetic browser UAT PASS.
- **Open Observations / Pending Client Decisions:**
    - **62 Flagged COA Rows** (`27` former School rows + `11` signal accounts in `docs/COA_APPROVAL_SUMMARY.md`) par formal client approval pending hai.
- **Related CRs:** `CR-2026-019` (FY close complete-day cutoff guard).

| Reviewer | Role                  |    Status     | Signature | Date |
| :------- | :-------------------- | :-----------: | :-------- | :--- |
|          | Client / Finance Lead |   `PENDING`   |           |      |
|          | Technical Lead        | `PASS (Tech)` |           |      |
