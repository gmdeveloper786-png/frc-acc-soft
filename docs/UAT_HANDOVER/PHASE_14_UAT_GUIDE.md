# Phase 14 UAT Guide — Reporting

**Phase:** 14 — Reporting (I&E, Balance Sheet, Branch I&E, Service Analysis, Cash Flow, Receipts & Payments, CF Classification, GL, TB, CSV/XLSX/PDF Exports)  
**Implementation Status:** Complete  
**Automated QA (SQLite):** PASS (66 tests / 1,335 assertions across 5 focused suites: `CashFlowReportTest` 18, `FinancialStatementTest`, `LedgerExportTest`, `AccessManagementTest`, `RoleEditVisibilityTest`; plus `ReportExporterTest`)  
**Manual Browser UAT:** Core Browser UAT, Financial Reconciliation & Live Cash Flow Exports PASS (Provisional Policies, Malir Town OB & Formal Client Signoff PENDING)  
**Client Signoff:** **Pending Decision (Formal Client Signoff PENDING)**

---

## A. Phase Overview

Phase 14 complete accrual aur cash-basis financial reporting aur export engine ko verify karta hai:
- **Accrual Financial Statements (`/statements/*`):** Income & Expenditure, Balance Sheet (`Diff = 0.00`), Branch-wise I&E, Service Analysis.
- **Direct-Method Cash Flow & Receipts/Payments (`/reports/cash-flow`, `/reports/receipts-payments`):**
  - January 1 Opening-Balance Boundary Fix (`CR-2026-016`): `JV-2026-00001` (`PKR 750,000`) properly folds into Opening Cash & Bank instead of period inflows.
  - System Status: **`Final` / `Reconciled`** (`13/140` active counter-ledgers classified Operating, `127` zero-movement ledgers unclassified, `Audit #1036–#1048`, **GL Diff = PKR 0.00**).
- **Cash Flow Classification Governance (`CR-2026-017`):** Migration Batch 27 revoked `cash_flow.manage_classification` from `Accountant`. **Existing 7 approved roles are FINAL (no eighth role required)**; global Cash Flow Classification management is **`Administrator`-only** (`cash_flow.manage_classification` + `branches.view_all`).
- **Formula-Safe Exports (`CSV`, `XLSX`, `PDF`):** Live Admin exports verified PASS (`Audit #1049–#1051`).

> **Important Note:** `2026-01-01` through `2026-12-31` cutoff Phase 14 reporting UAT simulation ke liye use hua tha — actual FY 2026 year-end closing perform nahi hui.

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Accrual Financial Statements & Balance Sheet (`READ-ONLY`)
1. `Administrator (#6)` ya `Auditor (#10)` se login karein.
2. `/statements/income-expenditure` (`2026-01-01` to `2026-12-31` simulation):
   - Total Income: **PKR 33,000.00** | Total Expenses: **PKR 39,300.00** | Net Deficit: **(PKR 6,300.00)**.
3. `/statements/balance-sheet` (As of `2026-12-31`):
   - Total Assets = Total Liabilities + Equity = **PKR 976,800.00**, Difference = **PKR 0.00**.
   - Confirm karein ke Malir Town opening-balance disclosure notice show ho raha hai.
4. `/statements/branch-income-expenditure` aur `/statements/service-analysis` verify karein (`6` FRC services = **PKR 18,000.00** allocated income).

### Step 2: Cash Flow Statement & Receipts/Payments Reconciliation (`READ-ONLY`)
1. `/reports/cash-flow` aur `/reports/receipts-payments` (`2026-01-01` to `2026-12-31`, Consolidated) open karein:
   - Opening Cash & Bank: **PKR 750,000.00**
   - Operating Inflows / Receipts: **PKR 33,000.00** | Operating Outflows / Payments: **PKR 5,200.00**
   - Investing / Financing: **PKR 0.00** | Net Cash Movement: **+PKR 27,800.00** (`3` internal transfers totaling PKR 700 excluded)
   - Closing Cash & Bank: **PKR 777,800.00** | GL Difference: **PKR 0.00** | Status: **`Final` / `Reconciled`**.

### Step 3: Live Cash Flow Exports (`READ-ONLY` — Logs `report.exported` Audit Event Only)
1. `Administrator (#6)` se `/reports/cash-flow` par **CSV**, **XLSX**, aur **PDF** export download karein (koi financial record ya ledger balance tabdeel nahi hota).
2. Downloaded files mein exact dates (`2026-01-01` to `2026-12-31`), Opening `750,000`, Receipts `33,000`, Payments `5,200`, Net `27,800`, Closing `777,800`, GL Diff `0`, aur Operating/Investing/Financing sections verify karein.

### Step 4: Cash Flow Classification Governance Check (`READ-ONLY` — `CR-2026-017`)
1. `Administrator (#6)` se `/reports/cash-flow/classification` open karein — `Set activity` / `Save` controls visible hone chahiye (`13` classified Operating).
2. `TEST Accountant (#7)`, `TEST Branch B Accountant (#12)`, `TEST Approver (#9)`, `TEST Auditor (#10)`, aur `TEST Director (#13)` se `/reports/cash-flow/classification` open karein — screen **strictly read-only** honi chahiye (`Set activity` hidden; direct PUT returns **403**).
3. `TEST Cashier (#8)` se `/reports/cash-flow` open karne ki koshish karein — **HTTP 403** aana chahiye.

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P14-01 | I&E & Balance Sheet (`Diff 0.00`) | Auditor | Income `33k`, Exp `39.3k`, BS `976.8k` | | |
| P14-02 | Cash Flow `Final` / `Reconciled` | Administrator | Open `750k`, Net `+27.8k`, Close `777.8k`, Diff `0` | | |
| P14-03 | Cash Flow CSV, XLSX & PDF Exports | Administrator | Exact figures & `report.exported` audits | | |
| P14-04 | Classification Admin-Only Governance | Accountant / Auditor | Read-only for non-Admin; Cashier 403 | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/modules/statements.php`, `routes/modules/cashflow.php`, `routes/modules/ledger-exports.php`):** `/statements/{income-expenditure|balance-sheet|branch-income-expenditure|service-analysis}`, `/statements/{report}/export/{format}`, `/reports/cash-flow`, `/reports/cash-flow/export/{format}`, `/reports/receipts-payments`, `/reports/receipts-payments/export/{format}`, `/reports/cash-flow/classification` (GET/PUT).
- **Key Controllers & Services:** `StatementController`, `CashFlowStatementController`, `ReceiptsPaymentsController`, `CashFlowClassificationController`, `CashMovementReader`, `CashFlowClassificationService`, `ReportExporter`, `SimplePdfDocument`.
- **Database Tables:** `cash_flow_classifications`, `journal_entries`, `journal_lines`, `accounts`, `audit_logs`.
- **Key Permissions:** `financial_statements.view|export`, `cash_flow.manage_classification` + `branches.view_all` (Admin-only), `ledgers.view`, `trial_balance.view`, `reports.view|export`.
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
  ```powershell
  php artisan test --compact tests/Feature/CashFlowReportTest.php tests/Feature/FinancialStatementTest.php tests/Feature/LedgerExportTest.php tests/Feature/ReportExporterTest.php tests/Feature/AccessManagementTest.php tests/Feature/RoleEditVisibilityTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing all statements, Cash Flow, Receipts & Payments, `/reports/cash-flow/classification`, aur downloading CSV/XLSX/PDF exports.
- **`MUTATING` (Approved Test Only):** Changing Cash Flow classifications via `PUT /reports/cash-flow/classification/{account}` (Administrator-only).
- **`RESTRICTED`:** Existing 13 verified Cash Flow classifications (`Audit #1036–#1048`) ko bina client policy approval ke overwrite na karein.

---

## E. Final Phase Summary & Signoff

- **Verified Results:** All accrual statements, Balance Sheet (`Diff 0`), Trial Balance (`Diff 0`), Cash Flow (`Final`/`Reconciled`, Closing `777,800`, `Diff 0`), live CSV/XLSX/PDF exports (`Audit #1049–#1051`), aur Administrator-only classification governance verified PASS.
- **Pending Client Matters:**
  1. Zakat (`43102`): Accountant & Shariah advisor review pending (provisional Operating).
  2. Project Donations (`43105`) & NGO Grants (`43202`): Capital-restricted & grant-agreement policy review pending (provisional Operating).
  3. Trade Creditors (`21101`): Interim Operating only; PKR 60,000 unpaid Furniture bill (`PB #9`) review pending before settlement.
  4. Malir Town real opening-balance figures pending.
  5. Existing **7 approved roles are FINAL** (no eighth role); finance-officer policy signoff is a business governance process.
- **Deferred Backlog (`CR-2026-018`):** Separate Capital Creditors Ledger & Transaction-Level Cash Flow Classification Engine (deferred per client decision).
- **Related CRs:** `CR-2026-016` (Open — signoff pending), `CR-2026-017` (Open — signoff pending), `CR-2026-018` (Closed — Deferred).

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
