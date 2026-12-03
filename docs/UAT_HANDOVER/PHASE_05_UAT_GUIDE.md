# Phase 05 UAT Guide — Receipts, Payments, Expenses & Petty Cash

**Phase:** 05 — Receipts, Payments, Expenses & Petty Cash  
**Implementation Status:** Complete  
**Automated QA (SQLite):** PASS (`OperationalFinanceTest`, `FinancialAuthorizationTest`, `UnifiedPaymentTest`, `UnifiedPaymentSourcesTest`, `UnifiedReceiptTest`, `PaymentsHistoryTest`, `PaymentsRegisterAuditTest`, `AccruedExpensePayableSettlementTest`, `OperationalTransactionCancelDraftTest`, `OperationalTransactionAttachmentTest`)  
**Manual Browser UAT:** Progressed (Step 385 — Historical `UAT-07` + Unified Payments browser UAT verified)  
**Client Signoff:** **PENDING CLIENT DECISION** (Formal Director appointment, overdraft & split-payment policies)

---

## A. Phase Overview

Phase 5 rozmarra ki cash/bank operational transactions ko cover karta hai:
- **Unified Receipts (`/receipts`):** Consolidated Cash & Bank receipts entry aur printable receipt.
- **Unified Payments (`/finance/payments` — `CR-2026-001`):** One-window outgoing payment workflow (Direct Expense, Vendor Payment, Salary Payment, Accrued Payable Settlement) with Maker → Checker → Disburse → Post lifecycle.
- **Director High-Value Threshold (`> PKR 150,000`):** PKR 150,000 se zyada ke payments par sirf `Director` (`payments.approve_high_value`) approve kar sakta hai.
- **Cash Book, Bank Book & Registers:** `/reports/books/cash`, `/reports/books/bank`, `/reports/registers/{receipts|payments|expenses}`.
- **Cancel Draft Workflow (`CR-2026-007`):** Draft transactions ko mandatory reason (5–2000 chars) ke sath cancel karna with zero GL effect.

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Unified Payments & Receipts Listing (`READ-ONLY`)
1. `Administrator (#6)` ya `Accountant (#7)` se `/receipts` aur `/finance/payments` open karein.
2. Verify karein ke historical receipts aur payments (maslan Vendor Payment `#28` `BP-2026-00021`, Salary Payment `#27` `BP-2026-00020`, Staff Advance Payment `#49` `BP-2026-00022`) clearly listed hain.

### Step 2: Cash Book, Bank Book & Registers (`READ-ONLY`)
1. `/reports/books/cash` aur `/reports/books/bank` open karein.
2. Shahrah-e-Faisal Cash (`11102`) aur Shared MCB Bank (`11203`) ke posted balances aur running entries verify karein.
3. `/reports/registers/payments` aur `/reports/registers/expenses` open karke date/branch filters verify karein.

### Step 3: Director High-Value Controls Screen (`READ-ONLY`)
1. `TEST Director (#13)` se login karein aur `/settings/approval-controls` open karein — PKR 150,000 threshold screen open honi chahiye.
2. `Administrator (#6)` se `/settings/approval-controls` open karne ki koshish karein — **HTTP 403** aana chahiye (Director-only governance separation).

### Step 4: Cancel Draft Transaction Verification (`MUTATING` — Optional Retest for `CR-2026-007`)
1. Agar `CR-2026-007` ka browser retest karna ho: `Accountant (#7)` se ek draft expense/payment open karein, `Cancel Draft` click karein, 5+ characters reason enter karein, aur confirm karein ke status `Cancelled` ho gaya, zero journal bana, aur audit log record hua.

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P05-01 | Unified Receipts & Payments List | Accountant | All posted records & statuses visible | | |
| P05-02 | Cash Book & Bank Book | Administrator | Balances match GL `11102`/`11203` | | |
| P05-03 | Director Approval Controls (403 for Admin) | Director / Admin | Director allowed; Admin 403 | | |
| P05-04 | Cancel Draft Workflow (`CR-2026-007`) | Accountant | Mandatory reason; 0 GL impact | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/web.php`):** `/receipts`, `/receipts/create`, `/finance/payments`, `/finance/payments/create`, `/finance/{type}`, `/finance/transaction/{transaction}`, `/finance/transaction/{transaction}/submit|approve|reject|disburse|post|reverse|cancel-draft|acknowledgment|attachment`, `/payable-obligations/{payableObligation}/settle`, `/reports/books/{cash|bank}`, `/reports/registers/{receipts|payments|expenses|donations}`.
- **Key Controllers & Services:** `UnifiedReceiptController`, `UnifiedPaymentController`, `OperationalTransactionController`, `PayableObligationController`, `OperationalReportController`, `UnifiedPaymentService`, `OperationalTransactionService`.
- **Database Tables:** `operational_transactions`, `payable_obligations`, `payment_purposes`, `payee_types`, `payees`, `journal_entries`.
- **Key Permissions:** `receipts.*`, `payments.*`, `payments.approve_high_value` (Director-only), `expenses.*`, `petty_cash.*`, `cash_books.view`, `bank_books.view`, `finance_reports.view|export`.
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
  ```powershell
  php artisan test --compact tests/Feature/OperationalFinanceTest.php tests/Feature/FinancialAuthorizationTest.php tests/Feature/UnifiedPaymentTest.php tests/Feature/UnifiedPaymentSourcesTest.php tests/Feature/UnifiedReceiptTest.php tests/Feature/OperationalTransactionCancelDraftTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing `/receipts`, `/finance/payments`, Cash/Bank Books, Registers, aur `/settings/approval-controls`.
- **`MUTATING` (Approved Test Only):** Creating, approving, disbursing, posting, reversing, ya cancelling operational transactions.
- **`RESTRICTED`:** Active UAT DB ke reconciled MCB bank payments (`BP-2026-00019`, `CV-2026-00001`) ko reverse mat karein (bank rec lock active hai).

---

## E. Final Phase Summary & Signoff

- **Verified Results:** Unified Payments (`CR-2026-001`), Maker-Checker, Director > PKR 150k separation, Cash/Bank books, aur Cancel Draft (`CR-2026-007`, 13 automated tests) PASS.
- **Pending Client Decisions:**
  1. Formal production Director appointment.
  2. Cash overdraft / negative cash hard-stop policy.
  3. Cumulative split payments `> PKR 150,000` aur receipt reversal `> PKR 150,000` authority.
  4. Posted payment reversal date guards review.
- **Related CRs:** `CR-2026-001` (Closed), `CR-2026-007` (Open — browser retest required), `CR-2026-008` (Default `GEN` fund for operating expenses), `CR-2026-009` (Accrued expense liability fund attribution).

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
