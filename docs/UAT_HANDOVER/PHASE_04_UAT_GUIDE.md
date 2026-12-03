# Phase 04 UAT Guide — Journals, Approvals, GL & Trial Balance

**Phase:** 04 — Journals, Approvals, GL & Trial Balance  
**Implementation Status:** Complete  
**Automated QA (SQLite):** PASS (`JournalEngineTest`, `JournalReversalWorkflowTest`, `DraftEditorApprovalTest`, `JournalBypassProtectionTest`, `JournalPostingSeparationTest`, `JournalLabelTest`)  
**Manual Browser UAT:** PASS (Documented — `UAT_EXECUTION_REPORT.md`: UAT-04, UAT-06)  
**Client Signoff:** Approved (Core Engine; Final Full-System Signoff PENDING)

---

## A. Phase Overview

Phase 4 software ka central double-entry accounting engine hai:
- **Journal Engine (JV / CV / Module Vouchers):** Strict Debit = Credit balancing, fixed-precision decimal math, draft → submit → approve → post workflow.
- **Maker-Checker Segregation:** Jo user draft banaye, edit kare, ya submit kare woh khud approve nahi kar sakta (`DraftEditorApprovalTest`).
- **Immutability & Reversal Workflow:** Posted journals kabhi silently edit ya delete nahi hotay; correction sirf formal Reversal entry se hoti hai.
- **General Ledger (`/reports/general-ledger`) & Trial Balance (`/reports/trial-balance`):** Real-time posted + reversed netting aur zero-variance balancing.

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Journals Register & Posted Immutability Check (`READ-ONLY`)
1. `Administrator (#6)` ya `Accountant (#7)` se `/journals` open karein.
2. Voucher type, branch, aur status (`posted`, `reversed`, `draft`) filters test karein.
3. Kisi posted journal (maslan `JV-2026-00001` ya `JV-2026-00010`) par click karein:
   - Total Debit == Total Credit verify karein.
   - Confirm karein ke koi "Edit" ya "Delete" button maujood **nahi** hai.

### Step 2: General Ledger & Trial Balance Check (`READ-ONLY`)
1. `/reports/trial-balance` open karein aur date range `2026-01-01` se `2026-12-31` select karein.
2. Verify karein ke Trial Balance **100% balanced** hai (`Total Debit = Total Credit = PKR 1,017,100.00`, Difference `0.00`).
3. `/reports/general-ledger` open karein, kisi account (maslan `11203` MCB Bank ya `53209` Office Stationery) ko select karein aur running balance verify karein.

### Step 3: Maker-Checker & Unbalanced Draft Guard (`MUTATING` — Approved Isolated / Disposable Test Only)
1. **Safety Rule:** Yeh step sirf tab chalayein jab naya test draft banana approved ho (active financial records par `MUTATING` action na karein).
2. `TEST Accountant (#7)` se `/journals/create` kholein aur unbalanced entry (Dr 500 / Cr 400) save/submit karne ki koshish karein — system reject karega.
3. Balanced draft submit karein aur confirm karein ke `TEST Accountant (#7)` ko "Approve" button nazar nahi aata; sirf independent `TEST Approver (#9)` approve kar sakta hai.
4. Agar sirf `READ-ONLY` retest karna ho to Step 3 skip karein aur existing posted/reversed journals (`JE #39` & `JE #42`) inspect karein.

### Step 4: Role Guard Check (`READ-ONLY`)
1. `TEST Approver (#9)` se `/reports/general-ledger` ya `/reports/trial-balance` open karein — **HTTP 403** aana chahiye (`ledgers.view` aur `trial_balance.view` Approver ke paas nahi hain).

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P04-01 | Posted Journal Immutability | Accountant | Balanced Dr=Cr; no Edit/Delete | | |
| P04-02 | Trial Balance Zero Variance | Administrator | Dr = Cr (Diff 0.00) | | |
| P04-03 | General Ledger Running Balance | Auditor | Accurate ledger lines & total | | |
| P04-04 | Approver GL/TB 403 Guard | Approver | Returns HTTP 403 | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/web.php`, `routes/modules/ledger-exports.php`):** `/voucher-types`, `/journals`, `/journals/create`, `/journals/{journal}`, `/journals/{journal}/edit`, `/journals/{journal}/submit|approve|reject|post|reverse`, `/journals/{journal}/reversal/approve|post|return|cancel`, `/reports/general-ledger`, `/reports/trial-balance`, plus `/export/{format}` routes.
- **Key Controllers & Services:** `JournalController`, `VoucherTypeController`, `GeneralLedgerController`, `TrialBalanceController`, `JournalWorkflowService`, `GeneralLedgerService`, `TrialBalanceService`.
- **Database Tables:** `voucher_types`, `journal_entries`, `journal_lines`, `audit_logs`.
- **Key Permissions:** `journals.*`, `voucher_types.*`, `ledgers.view`, `trial_balance.view`, `reports.export`.
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
  ```powershell
  php artisan test --compact tests/Feature/JournalEngineTest.php tests/Feature/JournalReversalWorkflowTest.php tests/Feature/DraftEditorApprovalTest.php tests/Feature/JournalBypassProtectionTest.php tests/Feature/JournalPostingSeparationTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing `/journals`, `/reports/general-ledger`, `/reports/trial-balance`, aur exports.
- **`MUTATING` (Approved Test Only):** Creating/submitting/approving/posting/reversing a test journal.
- **`RESTRICTED`:** Existing reconciled ya phase-evidence journals (e.g., `JV-2026-00001`, `CV-2026-00001`, `JE #79–#87`) ko reverse na karein.

---

## E. Final Phase Summary & Signoff

- **Verified Results:** Double-entry balancing, Maker-Checker (including draft-editor exclusion), reversal workflow, GL, aur Trial Balance (`Diff = 0.00`) verified PASS.
- **Resolved Defects:** Draft editor self-approval hardened (`DraftEditorApprovalTest`); `GeneralLedgerService::report()` end-date `whereDate` boundary fixed (`CR-2026-014`); manual journal expense debit default `GEN` fund added (`CR-2026-008`).
- **Open Observations:** None on core engine.

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
