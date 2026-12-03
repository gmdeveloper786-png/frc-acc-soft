# Phase 13 UAT Guide — FRC API Integration

**Phase:** 13 — FRC API Integration (HTTP Sync, Branch/Service Mirror, Payment/Enrollment Mirror, Fee Settlement Mapping, Fee Posting, Reversal & Controlled Reposting, Reconciliation)  
**Implementation Status:** Complete  
**Automated QA (SQLite):** PASS (111 tests / 1,099 assertions across 6 focused suites: `FeeRepostEffectiveDateControlTest` 5, `FeePostingTest` 39, `FrcReconciliationTest` 7, `FeeSettlementMappingTest` 12, `FrcFinancialSyncTest` 36, `JournalReversalWorkflowTest` 12; plus `FrcApiClientTest`)  
**Manual Browser UAT:** Core Browser UAT & Financial Reconciliation PASS (Extended Scenarios & Formal Client Signoff PENDING)  
**Client Signoff:** **Pending Decision (Formal Client Signoff PENDING)**

---

## A. Phase Overview

Phase 13 existing Laravel 10 FRC Management Software (`frc-software-vs`) se authenticated HTTP API ke zariye read-only fee data mirror karta hai (zero shared database) aur Accounting GL mein post karta hai:
- **Approved Accounting Basis:** `CASH` (`fees.accounting_basis = cash`, `fees.accounting_policy_approved = 1`).
- **Master & Transaction Mirror:** `6/6` branches, `9/9` services, `6` enrollments (`PKR 18,000`), `7` payments (`FRC-000001`–`FRC-000007`, **PKR 18,000.00**: Cash 11,000 + Online/Bank 7,000), `0` unmapped, `0` exceptions, `6` completed sync runs.
- **Controlled Repost Effective-Date Cutoff (`CR-2026-015`):** Reversed FRC payment ko repost karte waqt controlled effective accounting date (`<= today`, `>= latest reversal journal date`, open period) apply hoti hai, jabke first-time postings original `payment_date` par locked rehti hain (`JE #87` / `FR-2026-00009`, `source_key = frc_payment:1:r1`, `Audit #1016`).

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Integration Dashboard & Connection Check (`READ-ONLY`)
1. `Administrator (#6)` ya `Accountant (#7)` se `/frc-integration` open karein.
2. Verify karein ke FRC integration enabled hai aur **Check Connection** PASS hota hai (API token server-side hidden/redacted rehta hai).
3. `/frc-integration/sync-runs` aur `/frc-integration/exceptions` open karein — `6` completed sync runs aur `0` open exceptions dikhne chahiye.

### Step 2: Mirrored Payments & Fee Settlement Mappings (`READ-ONLY`)
1. `/frc-integration/payments` open karein — `7` mirrored payments (`FRC-000001`–`FRC-000007`) totaling **PKR 18,000.00** (`0` unmapped) verify karein.
2. `/fee-settlement-mappings` open karein aur Shahrah-e-Faisal (`#1`) mappings verify karein:
   - `cash` → `Cash in Hand - Shahrah-e-Faisal` (GL `11102`)
   - `card`, `easypaisa`, `bank_transfer` → shared `MCB Bank Account` (GL `11203`).

### Step 3: Fee Postings, Controlled Repost (`CR-2026-015`) & Reconciliation (`READ-ONLY`)
1. `/fee-posting/postings` open karein:
   - `7` active postings (`PKR 18,000.00`) + `1` historical reversed posting (`FP #1`, `PKR 3,000.00`).
   - Journals `JE #79`–`#87` (`FR-2026-00001`–`FR-2026-00009`) balanced hain; `JE #87` (`frc_payment:1:r1`, effective `19 Nov 2026`) source date `13 Oct 2026` ko immutable preserve karta hai.
2. `/frc-integration/reconciliation` open karein:
   - Status **`RECONCILED`**, `Unposted Eligible = 0`, **Difference = PKR 0.00** verify karein.
3. GL Cutoff verification (`31 Oct` & `19 Nov`): `11102 = PKR 93,800 Dr`, `42102 = PKR 13,000 Cr`, `42105 = PKR 5,000 Cr`, `42108 = PKR 0.00`.

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P13-01 | FRC Dashboard & Check Connection | Administrator | Connection PASS; 0 exceptions | | |
| P13-02 | 7 Mirrored Payments & Mappings | Accountant | PKR `18,000`; `11102` & `11203` mapped | | |
| P13-03 | Postings & Controlled Repost `JE #87` | Auditor | 7 active + 1 reversed; `JE #87` `19 Nov` | | |
| P13-04 | FRC Reconciliation (`RECONCILED`) | Administrator | Difference = **PKR 0.00** | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/modules/frc-integration.php`, `routes/modules/fee-posting.php`):** `/frc-integration`, `/frc-integration/sync`, `/frc-integration/connection-check`, `/frc-integration/payments`, `/frc-integration/payments/unmapped`, `/frc-integration/sync-runs`, `/frc-integration/exceptions`, `/frc-integration/reconciliation`, `/frc-integration/reconciliation/export/{format}`, `/fee-settlement-mappings`, `/fee-posting/payments`, `/fee-posting/enrollments`, `/fee-posting/postings`, `/fee-posting/postings/{posting}/reverse`.
- **Key Controllers & Services:** `FrcIntegrationController`, `FrcPaymentController`, `FrcSyncHistoryController`, `FrcReconciliationController`, `FeeSettlementMappingController`, `FeePaymentPostingController`, `FeePostingController`, `FeePostingService`, `FeePostingEligibility`, `FrcReconciliationService`.
- **Database Tables:** `frc_sync_runs`, `frc_sync_exceptions`, `frc_enrollments`, `frc_payments`, `fee_settlement_mappings`, `frc_fee_postings`.
- **Key Permissions:** `frc_integration.view|sync|post|reverse`, `fee_settlement.manage`, `journals.post|reverse`, `financial_statements.export`.
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
  ```powershell
  php artisan test --compact tests/Feature/FeeRepostEffectiveDateControlTest.php tests/Feature/FeePostingTest.php tests/Feature/FrcReconciliationTest.php tests/Feature/FeeSettlementMappingTest.php tests/Feature/FrcFinancialSyncTest.php tests/Feature/FrcApiClientTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing `/frc-integration/*`, `/fee-settlement-mappings`, `/fee-posting/postings`, `/frc-integration/reconciliation`, Check Connection, aur exports.
- **`MUTATING` (Approved Test Only):** Triggering live `/frc-integration/sync`, changing settlement mappings, posting/reversing fee records.
- **`RESTRICTED`:** Active UAT DB ke reconciled `JE #79`–`#87` ko reverse mat karein; `../frc-software-vs` (Laravel 10) ko kabhi modify na karein; API tokens ko logs/UI/docs mein kabhi expose na karein.

---

## E. Final Phase Summary & Signoff

- **Verified Results:** Core Browser UAT & DB Reconciliation PASS (`PKR 18,000` reconciled with `Diff 0`, `JE #79`–`#87` balanced, `Audit #991`–`#1017` incl. `#1016` repost metadata).
- **Pending / Untested Items (Retained as `PENDING` / `NOT TESTED`):**
  1. **Quran Teaching (`Service #7`) Revenue GL Mapping (`PENDING CLIENT DECISION`):** Currently `NULL`.
  2. **Card / Easypaisa Bank-Clearing Policy (`PENDING CLIENT CONFIRMATION`):** Direct `11203` MCB vs intermediate clearing ledger.
  3. **Live Incremental Sync**, **Negative Browser RBAC Checks**, aur **`changed_after_posting`/`needs_review`/Exception UI** (`NOT TESTED` in live browser; automated PASS).
  4. **Accrual-Basis Enrollment Recognition:** Outside approved FY 2026 cash-basis live UAT scope (automated PASS).
- **Related CRs:** `CR-2026-015` (Open pending formal client signoff).

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
