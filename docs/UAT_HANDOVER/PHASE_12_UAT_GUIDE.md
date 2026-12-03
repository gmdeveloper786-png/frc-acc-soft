# Phase 12 UAT Guide — Payroll

**Phase:** 12 — Payroll (Employee Directory, Salary Structures, Advances & Recovery, Runs, Period-End Cutoff Controls, Approved-Unposted Reopen, Payslips, Salary Payments, As-Of Reports)  
**Implementation Status:** Complete  
**Automated QA (SQLite):** PASS (79 tests / 1,714 assertions across 5 focused suites: `PayrollCutoffControlTest` 8, `PayrollTest` 34, `StaffAdvanceTest` 16, `PayrollReportTest` 15, `UnifiedPaymentTest` 6; plus `PayrollImportTest`, `PayslipTest`)  
**Manual Browser UAT:** Substantially Completed (Steps 77Z, 12A-01–12A-61 Documented; Run #2 Disbursement, Excel Import Browser UAT & Untested Negative Browser Checks Pending)  
**Client Signoff:** **Formal Client Signoff PENDING**

---

## A. Phase Overview

Phase 12 FRC ka complete monthly payroll aur staff advance module hai:
- **Employee Directory & Salary Components (`/payroll/employees`, `/payroll/components`):** Sensitive salary data protected by `payroll.view_sensitive`.
- **Staff Advances (`/payroll/advances`):** Maker-Checker approval, Bank disbursement (`BP-2026-00019`, `BP-2026-00022`), aur automatic payroll recovery against GL `11401`.
- **Period-End Accrual Cutoff & Reopen (`CR-2026-014`):** Payroll GL posting `accounting_period.end_date` par enforced hai; approved-unposted runs mandatory reason ke sath `Draft` mein reopen ho sakte hain (maker-checker reset ke sath); pre-accrual salary payment buttons & Unified Payment options automatically hidden/blocked rehte hain.
- **Salary Payment Account Filtering (`CR-2026-004`):** Bank vs Cash in Hand enforced; Petty Cash imprest accounts strictly excluded.
- **As-Of Payroll & Advance Reporting (`/payroll-reports`):** Journal-date-based `as_of` reconciliation matching GL `11401` (`600` / `500` / `0`).

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Payroll Runs #1, #2 & #3 Verification (`READ-ONLY`)
1. `Administrator (#6)` ya `Accountant (#7)` se `/payroll/runs` open karein:
   - **Run #1 (Nov 2026, Shahrah-e-Faisal, Status: `Paid`):** Gross `1,000`, Deduction `100` (`ADV-000001`), Net `900`, Accrual `SV-2026-00001` (J#56), Payment `BP-2026-00020` (J#57), Outstanding `PKR 0.00`. Payslip (`/payroll/runs/1/payslips`) check karein.
   - **Run #2 (Dec 2026, Shahrah-e-Faisal, Status: `Posted`):** 3 employees, Gross `21,000`, Deduction `500` (`ADV-000002`), Net `20,500`, Accrual `SV-2026-00002` (J#78, effective `2026-12-31`), Paid `0.00`, Outstanding **`PKR 20,500.00`**.
   - **Run #2 Pre-Accrual Notice Check (`/payroll/runs/2`):** Confirm karein ke `31 Dec 2026` se pehle `Create salary payment` button hidden hai aur clear notice dikh raha hai (*"Salary payment is not available yet. This payroll's accrual date is 31 Dec 2026..."*).
   - **Run #3 (Dec 2026, Faisalabad, Status: `Draft`):** Reopened from Approved to Draft (`Audit #990`), `0` accrual journals, maker-checker reset verified.

### Step 2: Unified Payments Pre-Accrual Exclusion Check (`READ-ONLY`)
1. `/finance/payments/create` open karein.
2. Branch `Shahrah-e-Faisal` aur Purpose `Salary payment (payroll run)` select karein.
3. Confirm karein ke December Run `#2` dropdown mein show **nahi** hota (future accrual cutoff `31 Dec 2026` ki wajah se excluded — Step 12A-61).

### Step 3: Staff Advances & As-Of GL `11401` Reconciliation (`READ-ONLY`)
1. `/payroll-reports/advances-outstanding` open karein aur `as_of` dates test karein:
   - `2026-11-18`: **PKR 600.00** (`ADV-000001` 100 + `ADV-000002` 500)
   - `2026-11-30`: **PKR 500.00** (`ADV-000002` 500)
   - `2026-12-31`: **PKR 0.00** (`0` open rows)
   - Confirm karein ke yeh teeno figures GL `11401` se **0.00 variance** ke sath match karte hain.

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P12-01 | Run #1 Paid, Run #2 Posted, Run #3 Draft | Accountant | Exact totals & statuses verified | | |
| P12-02 | Run #2 Pre-Accrual Payment Lock & Notice | Accountant | Pay button hidden; clear notice shown | | |
| P12-03 | Unified Payments Run #2 Exclusion | Accountant | Run #2 excluded before 31 Dec 2026 | | |
| P12-04 | Advances As-Of (`600` / `500` / `0`) | Auditor | Matches GL `11401` with 0.00 variance | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/modules/payroll.php`, `routes/modules/payroll-reports.php`):** `/payroll/employees`, `/payroll/components`, `/payroll/runs`, `/payroll/runs/{payrollRun}/register|payslips|validate|revert|reopen|discard|submit|approve|reject|post|pay|reverse`, `/payroll/advances`, `/payroll/imports`, `/payroll-reports/{report}`, `/payroll-reports/{report}/export/{format}`.
- **Key Controllers & Services:** `EmployeeController`, `PayrollRunController`, `PayslipController`, `StaffAdvanceController`, `PayrollImportController`, `PayrollReportController`, `PayrollRunService`, `PayrollReportService`.
- **Database Tables:** `employees`, `employee_salary_items`, `payroll_components`, `payroll_runs`, `payroll_run_lines`, `payroll_run_history`, `staff_advances`, `staff_advance_history`.
- **Key Permissions:** `employees.view|manage`, `payroll.*`, `payroll.view_sensitive`, `payroll_components.manage`, `payroll_reports.export`, `staff_advances.view|manage|approve`.
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
  ```powershell
  php artisan test --compact tests/Feature/PayrollCutoffControlTest.php tests/Feature/PayrollTest.php tests/Feature/StaffAdvanceTest.php tests/Feature/PayrollReportTest.php tests/Feature/UnifiedPaymentTest.php tests/Feature/PayrollImportTest.php tests/Feature/PayslipTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing employees, runs, payslips, advances, `/payroll-reports/*`, aur Unified Payments dropdown check without submitting.
- **`MUTATING` (Approved Test Only):** Payroll Excel import UAT, creating draft runs/advances.
- **`RESTRICTED`:** Run `#2` (`SV-2026-00002`, PKR 20,500) ki disbursement `31 Dec 2026` cutoff se pehle backend se blocked hai; Run `#1` aur Run `#2` ke posted journals (`J#56`, `J#57`, `J#77`, `J#78`) ko reverse na karein.

---

## E. Final Phase Summary & Signoff

- **Verified Results:** Runs `#1`, `#2`, `#3`, `ADV-000001`/`000002`, `CR-2026-004` & `CR-2026-014` cutoff/UX controls, GL `11401` as-of reconciliation (`600`/`500`/`0`), aur 41 audit logs (`#592`–`#990`) verified PASS.
- **Pending / Untested Items (NOT Marked PASS):**
  1. Actual salary disbursement for Run `#2` (PKR 20,500 — blocked until `31 Dec 2026`).
  2. Payroll Excel Import live browser UAT (`PayrollImportTest` automated PASS).
  3. Untested live negative browser scenarios (forged pre-accrual POST, closed-period payroll posting, cross-branch payroll access — automated PASS).
  4. Salaries Payable (`21201`) PKR 55,000 opening credit balance reconciliation & `Management / Board` salary visibility policy decision.
- **Related CRs:** `CR-2026-004` (Closed), `CR-2026-008` (`payroll_runs.fund_id`), `CR-2026-014` (Open pending formal signoff).

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
