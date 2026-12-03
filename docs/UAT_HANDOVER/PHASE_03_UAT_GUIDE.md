# Phase 03 UAT Guide — GL Mapping, Cash/Bank & Opening Balances

**Phase:** 03 — GL Mapping, Cash/Bank & Opening Balances  
**Implementation Status:** Complete  
**Automated QA (SQLite):** PASS (`AccountMappingTest`, `SharedBankAccountTest`, `BranchCashLedgerTest`, `FinancialAccountValidationTest`, `OpeningBalanceTest`, `OpeningBalanceReturnTest`, `OpeningBalanceSeparationTest`)  
**Manual Browser UAT:** PASS (Documented — `PHASE4_BROWSER_UAT_EVIDENCE.md`: `JV-2026-00001` & `JV-2026-00002`)  
**Client Signoff:** **PENDING CLIENT DECISION** (Real opening balance figures per branch, incl. Malir Town)

---

## A. Phase Overview

Phase 3 system ke default GL mappings, branch cash/petty-cash accounts, organization-shared bank accounts, aur opening balance batches ko manage karta hai:
- **GL Account Mappings:** Core system accounts (Receivables, Payables, Accumulated Surplus `31102`, Salaries Payable `21201`, etc.) aur FRC service revenue mappings.
- **Financial Accounts:** Branch Cash (`11102`), Petty Cash (`11104`), aur Organization-Shared Bank (`MCB Bank Account` → GL `11203`, Custodian Branch: Shahrah-e-Faisal).
- **Opening Balance Batches:** Maker-checker approval & posting (`JV-2026-00001` dated `2026-01-01` with PKR 750,000 opening cash/bank).

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: GL Account Mappings Review (`READ-ONLY`)
1. `Administrator (#6)` ya `Accountant (#7)` se `/account-mappings` open karein.
2. Verify karein ke core mappings aur FRC services ki revenue GL mappings (maslan Therapy → `42102`, School Readiness → `42105`) dikhayi de rahi hain.
3. Note karein ke `Quran Teaching (#7)` ki revenue mapping abhi `NULL` hai (client policy decision pending).

### Step 2: Financial Accounts & Shared Bank Verification (`READ-ONLY`)
1. `/financial-accounts` open karein.
2. Confirm karein ke `Cash in Hand - Shahrah-e-Faisal` (`11102`), `Petty Cash` (`11104`), aur shared `MCB Bank Account` (`11203`, scope: `organization`, custodian: Shahrah-e-Faisal) properly listed hain.
3. Verify karein ke `TEST Cashier (#8)` sirf list view kar sakta hai, manage/toggle nahi kar sakta.

### Step 3: Opening Balance Batch Verification (`READ-ONLY`)
1. `/opening-balances` open karein.
2. Posted opening balance batch open karein aur verify karein ke `JV-2026-00001` (`2026-01-01`) balanced hai aur Opening Cash/Bank **PKR 750,000.00** (`11102` 85k + `11104` 15k + `11203` 650k) reflect karta hai.
3. Confirm karein ke posted opening balance batch editable ya deletable **nahi** hai.

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P03-01 | GL Account Mappings List | Administrator | Core & service mappings visible | | |
| P03-02 | Financial Accounts & Shared MCB | Accountant | Cash, Petty Cash & Shared MCB listed | | |
| P03-03 | Posted Opening Balance Batch | Administrator | `JV-2026-00001` balanced & locked | | |
| P03-04 | Unauthorized Mapping Edit | Auditor | Manage/edit controls hidden / 403 | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/web.php`):** `/account-mappings`, `/account-mappings/{mappingKey}`, `/account-mappings/services/{service}`, `/financial-accounts`, `/financial-accounts/{financialAccount}/toggle`, `/opening-balances`, `/opening-balances/create`, `/opening-balances/{openingBalance}`, `/opening-balances/{openingBalance}/approve|return|post`, `/opening-balances/import`, `/payment-purposes`, `/payee-types`, `/payees`.
- **Key Controllers:** `AccountMappingController`, `FinancialAccountController`, `OpeningBalanceController`, `OpeningBalanceImportController`.
- **Database Tables:** `account_mappings`, `financial_accounts`, `opening_balance_batches`, `opening_balance_lines`, `journal_entries`.
- **Key Permissions:** `account_mappings.*`, `financial_accounts.*`, `opening_balances.*`.
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
  ```powershell
  php artisan test --compact tests/Feature/AccountMappingTest.php tests/Feature/SharedBankAccountTest.php tests/Feature/BranchCashLedgerTest.php tests/Feature/FinancialAccountValidationTest.php tests/Feature/OpeningBalanceTest.php tests/Feature/OpeningBalanceReturnTest.php tests/Feature/OpeningBalanceSeparationTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing `/account-mappings`, `/financial-accounts`, `/opening-balances`.
- **`MUTATING` (Approved Test Only):** Updating GL mappings, adding financial accounts, preparing/posting a new branch opening balance batch.
- **`RESTRICTED`:** Active UAT DB mein existing posted opening balances (`JV-2026-00001`) ya shared MCB (`11203`) mappings ko bina approval ke change na karein.

---

## E. Final Phase Summary & Signoff

- **Verified Results:** GL mappings, shared bank account scope, aur balanced opening balance workflow verified PASS (`JV-2026-00001` PKR 750,000 Cash/Bank).
- **Pending Client Decisions:**
  1. Real branch opening balance figures (specifically **Malir Town** aur baqi branches).
  2. Salaries Payable (`21201`) PKR 55,000 opening credit balance ki source reconciliation.
  3. GL `11104` ("Petty Cash - Rehab Centre") naming confirmation.
  4. Quran Teaching (`Service #7`) revenue GL mapping.
- **Related CRs:** `CR-2026-016` (Cash Flow Jan 1 opening-balance boundary fix for `JV-2026-00001`).

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
