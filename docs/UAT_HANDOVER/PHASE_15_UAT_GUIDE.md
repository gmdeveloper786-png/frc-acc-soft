# Phase 15 UAT Guide — Audit, Security & Year-End Closing

**Phase:** 15 — Audit, Security & Year-End Closing  
**Implementation Status:** Complete  
**Automated QA (SQLite):** PASS — 8-suite security/closing run (**92 tests passed, 814 assertions, 0 failed**) + post-UI-fix 6-suite regression run (**86 tests passed, 696 assertions, 0 failed**, covering `FiscalYearService::reopen()` & closed-year posting rejection)  
**Manual Browser UAT:** **Technical UAT PASS** (Strictly Non-Mutating: Audit Log 7/7 Checks PASS, FY 2026 Closing Preview PASS, `/fiscal-years/1` Close Year UI Retest PASS; **Actual Year-End Closing NOT Performed**)  
**Client Signoff:** **Pending Decision (Formal Client Signoff PENDING)**

---

## A. Phase Overview

Phase 15 system ki audit immutability, multi-branch security, aur year-end closing safeguards ko verify karta hai:
- **Immutable Audit Trail (`/audit-logs`):** Strictly read-only (zero create/update/delete routes; model throws `LogicException` on update/delete), sensitive fields & payroll masked, restricted to `Administrator` aur `Auditor` (`audit_logs.view`), with strict branch isolation for `Auditor`.
- **Year-End Closing Preview & Complete-Day Cutoff Guard (`CR-2026-019`):**
  - FY 2026 ends on `2026-12-31`. Complete-day cutoff (`today <= end_date` blocked in `config('app.timezone')`) enforces earliest eligible closing date **`2027-01-01`**.
  - Both `YearEndClosingService::blockers()` (preview & POST) aur `FiscalYearService::close()` + `/fiscal-years/1` UI enforce cutoff date, all 12 periods closed, year-end I&E closing posted, aur `fiscal_years.close` + `branches.view_all` authorization.
- **Preserved Active UAT State:** **FY 2026 `Open`**, tamam **12 accounting periods `Open`**, aur **0 year-end closing journals** posted.

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Audit Log Access & Cash Flow Audit Filter (`READ-ONLY` — Checks 1–4)
1. `Administrator (#6)` se `/audit-logs` open karein (`1,050` logs, `max_id = 1051`).
2. Event filter mein `cash_flow.classification_set` (`Audit #1036–#1048`) aur `report.exported` (`Audit #1049–#1051`) filter karein aur kisi entry ka detail view (`/audit-logs/1051`) khol kar verify karein ke koi Edit/Delete button maujood nahi aur koi password/token/secret exposed nahi.
3. `TEST Auditor (#10)` (authorized: `#1 Shahrah-e-Faisal`, `#2 Malir Town`) se `/audit-logs` open karein — sirf `#1` aur `#2` ke logs visible hone chahiye.

### Step 2: Audit Log Negative Security Checks (`READ-ONLY` — Checks 5–7)
1. `TEST Accountant (#7)` se `/audit-logs` open karne ki koshish karein — **HTTP 403 Forbidden** aana chahiye.
2. `TEST Auditor (#10)` se unauthorized branch URL `/audit-logs?branch_id=4` (Faisalabad) open karne ki koshish karein — **HTTP 403 Forbidden** aana chahiye.
3. Confirm karein ke `TEST Approver (#9)`, `TEST Director (#13)`, `TEST Management (#11)`, aur `TEST Cashier (#8)` ko bhi `/audit-logs` par **403** milta hai.

### Step 3: FY 2026 Year-End Closing Preview Check (`READ-ONLY` — `CR-2026-019`)
1. `Administrator (#6)` se `/fiscal-years/1/closing` open karein.
2. Verified read-only figures confirm karein:
   - Total Income: **PKR 33,000.00** | Total Expenses: **PKR 39,300.00** | Net Deficit: **PKR 6,300.00**
   - Target Equity Account: **GL `31102` — Accumulated Surplus / (Deficit)**
   - Premature closing blocker (`01 Jan 2027` se pehle closing mana hai) clearly displayed ho aur **`Post closing entries` button hidden** ho.

### Step 4: Fiscal Year Show (`/fiscal-years/1`) Close Year UI Check (`READ-ONLY` — `CR-2026-019`)
1. `Administrator (#6)` se `/fiscal-years/1` open karein.
2. Verify karein:
   - FY 2026 status **`Open`** hai.
   - **`Close year` button hidden** hai.
   - Clear prerequisite warnings (`01 Jan 2027` cutoff, unclosed I&E, open periods) show ho rahi hain.
   - **`Year-end closing` preview link** abhi bhi accessible hai.

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P15-01 | Admin & Auditor Audit Log View + Filter | Admin / Auditor | Logs load; Cash Flow audits visible; read-only | | |
| P15-02 | Accountant `/audit-logs` 403 Guard | Accountant | Returns HTTP 403 | | |
| P15-03 | Auditor Unauthorized Branch `?branch_id=4` | Auditor | Returns HTTP 403 | | |
| P15-04 | FY 2026 Closing Preview (`/fiscal-years/1/closing`) | Administrator | Deficit `6,300` → `31102`; `01 Jan 2027` blocker; button hidden | | |
| P15-05 | FY 2026 Show (`/fiscal-years/1`) Close UI | Administrator | `Close year` hidden; warnings shown; preview link active | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/web.php`, `routes/modules/ledger-exports.php`):** `/audit-logs`, `/audit-logs/{auditLog}`, `/fiscal-years/{fiscalYear}`, `/fiscal-years/{fiscalYear}/closing` (GET & POST), `/fiscal-years/{fiscalYear}/close`, `/fiscal-years/{fiscalYear}/reopen`.
- **Key Controllers & Services:** `AuditLogController`, `AuditLogViewer`, `AuditLogger`, `FiscalYearController`, `YearEndClosingController`, `YearEndClosingService`, `FiscalYearService`.
- **Database Tables:** `audit_logs`, `fiscal_years`, `accounting_periods`, `journal_entries`, `journal_lines`.
- **Key Permissions:** `audit_logs.view` (Admin & Auditor), `fiscal_years.close`, `fiscal_years.reopen`, `journals.post`, `branches.view_all` (Admin-only).
- **Safe Isolated Pest Commands (`phpunit.xml` forces SQLite `:memory:`; never touches `frc_accounting_software`):**
  ```powershell
  php artisan test --compact tests/Feature/YearEndClosingTest.php tests/Feature/FiscalYearManagementTest.php tests/Feature/FinancialAuthorizationTest.php tests/Feature/AuditLogViewerTest.php tests/Feature/DirectorSeparationTest.php tests/Feature/ApprovalControlSecurityTest.php tests/Feature/AccessManagementTest.php tests/Feature/RoleEditVisibilityTest.php tests/Feature/JournalEngineTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing `/audit-logs`, `/audit-logs/{id}`, `/fiscal-years/1`, `/fiscal-years/1/closing`, aur negative 403 checks.
- **`MUTATING` (Not Applicable on Active UAT DB):** Year-end closing, period closing, aur fiscal year reopening sirf isolated SQLite automated tests mein verify kiye jate hain.
- **`RESTRICTED` (STRICTLY PROHIBITED on Active FY 2026 UAT DB):**
  - FY 2026 ko close na karein aur koi year-end closing journal post na karein (`01 Jan 2027` se pehle backend se bhi blocked hai).
  - Tamam 12 accounting periods ko `Open` preserve rakhein jab tak actual FY 2026 transactions aur formal client signoff complete na hon.

---

## E. Final Phase Summary & Signoff

- **Verified Results:** Audit Log 7/7 browser checks PASS; FY 2026 Closing Preview & `/fiscal-years/1` Close Year UI retest PASS; all 10 automated security & closing controls verified PASS (incl. `reopen()` & closed-year posting rejection); FY 2026 & all 12 periods preserved `Open` with `0` closing journals.
- **Resolved Defects:** `CR-2026-019` (Premature Year-End Closing & Fiscal-Year Close Complete-Day Cutoff & UI Guard).
- **Pending Client Matters:**
  1. Actual FY 2026 year-end closing execution (after `01 Jan 2027` & December completion, incl. Payroll Run #2).
  2. Resolution of Phase 14 accounting policy decisions & Malir Town opening balances.
  3. Formal Client UAT Acceptance & Signoff.
- **Related CRs:** `CR-2026-019` (Open pending formal client signoff).

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
