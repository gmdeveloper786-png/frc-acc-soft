# Phase 11 UAT Guide — Budgeting

**Phase:** 11 — Budgeting (Multi-version Budgets, Revisions, Budget vs Actual Reporting, Maker-Checker Dual Approvals, Non-Blocking Overrun Controls)  
**Implementation Status:** Complete  
**Automated QA (SQLite):** PASS (40 tests / 718 assertions across 2 suites: `BudgetTest` 38, `BudgetScalabilityTest` 2)  
**Manual Browser UAT:** PASS (Synthetic — Steps 11A-01–11A-20 Documented)  
**Client Signoff:** Technical Reconciliation Completed (**Formal Client Signoff PENDING**)

---

## A. Phase Overview

Phase 11 non-GL financial planning aur Budget vs Actual monitoring provide karta hai:
- **Multi-Version Budgets & Revisions (`/budgets`):** Branch/service scoped budgets per fiscal year, monthly spread helper, controlled revisions (v1 superseded upon v2 approval), aur zero GL journal impact (`0` journals).
- **Four-Eyes Maker-Checker:** `BudgetService::assertNotMaker()` strictly blocks creator, submitter, aur draft editor from approving/rejecting; independent `Approver / Manager` (`TEST Approver #9`) approves.
- **Budget vs Actual & Utilisation Reports (`/budget-reports/*`):** Net posted + reversed GL actuals (`53209`), PO commitments, hierarchy rollup without double-counting, 80% warning threshold, non-blocking overrun visibility, aur CSV/XLSX/PDF exports.

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Multi-Version Budget Master & Approval Trail (`READ-ONLY`)
1. `Administrator (#6)` ya `Accountant (#7)` se `/budgets` open karein.
2. **`DEMO UAT 2026 Operating Budget — Shahrah-e-Faisal` (FY 2026, Whole Branch)** check karein:
   - **Version 1 (ID `#1`, PKR 12,000, PKR 1,000/month on `53209`):** Status `Superseded`, approved by `TEST Approver` (`Audit #944`, `#946`, `#947`).
   - **Version 2 (ID `#2`, PKR 18,000, PKR 1,500/month on `53209`):** Status `Approved` (Active), revision reason recorded, independently approved by `TEST Approver` (`Audit #948`–`#952`).

### Step 2: Budget vs Actual Reconciliation (`READ-ONLY`)
1. `/budget-reports/versus-actual` open karein (FY 2026, Shahrah-e-Faisal).
2. Ledger `53209 — Office Stationery Expense` par verified figures check karein:
   - Approved Budget (v2): **PKR 18,000.00**
   - Actual Posted GL Expense: **PKR 1,100.00** (`J#58` PKR 1,000 + `J#67` PKR 100; reversed pair `J#39`/`J#42` nets to `0.00`)
   - Remaining Budget: **PKR 16,900.00** | Variance: **-PKR 16,900.00** | Utilisation: **6.11%**
   - PO Commitments: **PKR 0.00** (PO #1 closed, PO #2 cancelled).

### Step 3: Branch Summary, Service Summary, Utilisation & Exports (`READ-ONLY`)
1. `/budget-reports/branch-summary`, `/budget-reports/service-summary`, aur `/budget-reports/utilisation` open karein:
   - Branch Summary mein Shahrah-e-Faisal approved budget show hona chahiye; Utilisation mein `0` alerts (`6.11%`).
2. CSV, XLSX, aur PDF export download karke layout verify karein.

### Step 4: Branch Isolation Negative Check (`READ-ONLY`)
1. `TEST Branch B Accountant (#12)` (Malir Town only) se `/budgets/2` open karne ki koshish karein — **HTTP 403** aana chahiye.

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P11-01 | Budget v1 Superseded & v2 Approved | Administrator | v1 `12,000` superseded; v2 `18,000` active | | |
| P11-02 | Budget vs Actual (`53209`) Figures | Auditor | Actual `1,100`, Rem `16,900`, Util `6.11%` | | |
| P11-03 | Summary, Utilisation & Exports | Administrator | All 3 reports & CSV/XLSX/PDF PASS | | |
| P11-04 | Cross-Branch Budget 403 Guard | Branch B Accountant | `/budgets/2` returns HTTP 403 | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/modules/budgets.php`):** `/budgets`, `/budgets/create`, `/budgets/spread`, `/budgets/{budget}`, `/budgets/{budget}/edit|submit|approve|reject|revise`, `/budget-reports/versus-actual`, `/budget-reports/branch-summary`, `/budget-reports/service-summary`, `/budget-reports/utilisation`, plus `/export/{format}`.
- **Key Controllers & Services:** `BudgetController`, `BudgetReportController`, `BudgetService`, `BudgetReportService`.
- **Database Tables:** `budgets`, `budget_lines`, `budget_approvals`.
- **Key Permissions:** `budgets.view|create|update|submit|approve|revise`, `budget_reports.view|export`.
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
  ```powershell
  php artisan test --compact tests/Feature/BudgetTest.php tests/Feature/BudgetScalabilityTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing `/budgets/*`, `/budget-reports/*`, exports, aur cross-branch 403 checks.
- **`MUTATING` (Approved Test Only):** Creating new test budgets or revising v2.
- **`RESTRICTED`:** Active UAT DB ke reconciled FY 2026 Budget v2 (`ID #2`) ko modify/supersede na karein.

---

## E. Final Phase Summary & Signoff

- **Verified Results:** Step 11A-20 complete reconciliation PASS (`v1` 12k superseded, `v2` 18k approved, actual 1,100, remaining 16,900, utilisation 6.11%, `0` GL journals, Approvals `#1`–`#9`, Audits `#944`, `#946`–`#952`).
- **Pending Observations & Client Decisions:**
  1. Live browser 80% warning & >100% overrun scenarios untested on active DB (automated tests PASS; non-blocking design verified).
  2. Live service-specific budget (`service_scope = 'service:X'`) pending creation when needed.
  3. Client policy decisions: whether fund/grant-wise budgets are required, confirmation of non-blocking overrun policy, aur 80% warning threshold.

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
