# Phase 08 UAT Guide — Bank Reconciliation & Imprest Floats

**Phase:** 08 — Bank Reconciliation & Imprest Floats  
**Implementation Status:** Complete  
**Automated QA (SQLite):** PASS (49 tests across 3 suites: `BankReconciliationTest` 28, `SharedBankAccountTest` 15, `PettyCashImprestTest` 6; plus `PettyCashReversalSafetyTest`, `ReconciledJournalReversalTest`)  
**Manual Browser UAT:** PASS (Synthetic — Steps 78AR & 79P Documented)  
**Client Signoff:** Internally Approved Design (**Formal Client Signoff PENDING**)

---

## A. Phase Overview

Phase 8 treasury controls ko verify karta hai:
- **Bank Reconciliation (`/bank-reconciliation`):** CSV bank statement import, statement date/balance auto-fill, auto/manual matching (excluding reversed/reversal journals), mandatory written ignore reason (`Audit #759`), shared-bank custodian approval (`CR-2026-005`, `Audit #763`), aur post-reconciliation reversal lock.
- **Petty Cash Imprest Floats (`/imprest`):** Fixed branch float (`PKR 15,000`, GL `11104`), Unified Payment petty cash expense (`CP-2026-00010` / J#49), replenishment CV (`CV-2026-00001` / J#50, `Audit #677`), aur Imprest Statement restoring closing balance to `PKR 15,000.00`.

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Approved Shared Bank Reconciliation #3 Verification (`READ-ONLY`)
1. `Administrator (#6)` ya `TEST Approver (#9)` se `/bank-reconciliation` open karein.
2. **Reconciliation #3 (`MCB Bank Account — All Branches Shared`, Statement `27 Oct 2026`)** open karein (`/bank-reconciliation/3`):
   - Verify karein: Bank Statement Closing Balance = **PKR 649,400.00**, Book Balance = **PKR 649,400.00**, Difference = **PKR 0.00**.
   - Status **`Approved`** aur locked hona chahiye (approved by `TEST Approver`, `29 Oct 2026 15:29:28`, `Audit #763`).
   - Cleared entries check karein: `JV-2026-00001` (PKR 650,000 brought forward), `CV-2026-00001` (PKR 500), `BP-2026-00019` (PKR 100), aur ignored obsolete line `P5-UAT-MCB-SHARED-001` (PKR 100, mandatory written reason, `Audit #759`).

### Step 2: Cross-Branch Isolation on Shared Bank Reconciliation (`READ-ONLY`)
1. `TEST Branch B Accountant (#12)` (Malir Town only) se `/bank-reconciliation/3` open karne ki koshish karein — **HTTP 403** aana chahiye (custodian branch Shahrah-e-Faisal hai).

### Step 3: Petty Cash Imprest Float #1 & Statement (`READ-ONLY`)
1. `Administrator (#6)` ya `Accountant (#7)` se `/imprest` open karein aur **Float #1 (`Shahrah-e-Faisal`, PKR 15,000, GL `11104`)** open karein (`/imprest/1`).
2. `/imprest/1/statement` open karein aur verify karein:
   - Expense `CP-2026-00010` (PKR 500, J#49) aur Replenishment `CV-2026-00001` (PKR 500, J#50, `Audit #677`) dikh rahe hain.
   - Closing balance **PKR 15,000.00** par restore hai.
3. Journal `#50` (`/journals/50`) check karein: kyunki yeh approved Bank Rec `#3` mein cleared hai, is par direct reversal blocked hona chahiye.

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P08-01 | Bank Rec #3 Balances & Lock | Approver / Admin | Stmt = Book = `649,400`, Diff `0.00`, Locked | | |
| P08-02 | Cross-Branch Shared Bank 403 | Branch B Accountant | `/bank-reconciliation/3` returns 403 | | |
| P08-03 | Imprest Float #1 Statement | Accountant | Closing balance restored to `15,000.00` | | |
| P08-04 | Reconciled J#50 Reversal Lock | Administrator | Reversal blocked by bank rec clearance | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/modules/bank-reconciliation.php`, `routes/modules/imprest.php`):** `/bank-reconciliation/statements`, `/bank-reconciliation`, `/bank-reconciliation/{bankReconciliation}`, `/bank-reconciliation/{bankReconciliation}/statement`, `/bank-reconciliation/{bankReconciliation}/export/{format}`, `/bank-reconciliation/{bankReconciliation}/submit|approve|reject|cancel`, `/bank-reconciliation/{bankReconciliation}/matches`, `/bank-reconciliation/{bankReconciliation}/auto-match`, `/bank-reconciliation/{bankReconciliation}/brought-forward`, `/bank-reconciliation/{bankReconciliation}/statement-lines/{bankStatementLine}/ignore|restore`; `/imprest`, `/imprest/{float}`, `/imprest/{float}/replenishments`, `/imprest/{float}/statement`, `/imprest/{float}/statement/export/{format}`.
- **Key Controllers & Services:** `BankStatementController`, `BankReconciliationController`, `BankReconciliationMatchController`, `ReconciliationService`, `ImprestFloatController`, `ImprestReplenishmentController`, `ImprestStatementController`.
- **Database Tables:** `bank_statements`, `bank_statement_lines`, `bank_reconciliations`, `bank_reconciliation_matches`, `imprest_floats`, `imprest_replenishments`.
- **Key Permissions:** `bank_reconciliation.view|prepare|approve`, `imprest.view|manage|replenish`, `finance_reports.export`.
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
  ```powershell
  php artisan test --compact tests/Feature/BankReconciliationTest.php tests/Feature/SharedBankAccountTest.php tests/Feature/PettyCashImprestTest.php tests/Feature/PettyCashReversalSafetyTest.php tests/Feature/ReconciledJournalReversalTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing `/bank-reconciliation`, `/bank-reconciliation/3`, `/imprest/1`, `/imprest/1/statement`, aur exports.
- **`MUTATING` (Approved Test Only):** Importing test CSV bank statements, preparing new reconciliations, requesting imprest replenishment.
- **`RESTRICTED`:** Approved Bank Reconciliation `#3` aur cleared Journal `#50` (`CV-2026-00001`) ko unmatch ya reverse na karein.

---

## E. Final Phase Summary & Signoff

- **Verified Results:** Bank Reconciliation `#3` (Diff `0.00`, Audit `#759` & `#763`) aur Petty Cash Imprest Float `#1` (`PKR 15,000`, `CV-2026-00001`, Audit `#677`) synthetic browser UAT PASS.
- **Resolved Defects (`CR-2026-005`):** Reversed journals excluded from matching candidates; statement end date & closing balance auto-fill fixed; mandatory ignore reason audit added; shared-bank custodian branch `TEST Approver` 403 fixed while keeping cross-branch 403 intact.
- **Pending Client Decisions:** Live commercial bank CSV/MT940 validation, GL `11104` ("Petty Cash - Rehab Centre") naming confirmation, aur formal signoff.
- **Related CRs:** `CR-2026-005` (Closed — UAT Verified).

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
