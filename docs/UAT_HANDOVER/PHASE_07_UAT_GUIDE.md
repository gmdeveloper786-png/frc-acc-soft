# Phase 07 UAT Guide — Donations & Funds

**Phase:** 07 — Donations & Funds (Donation Categories, Receipts, Printable Acknowledgment, Restricted Funds & Allocations)  
**Implementation Status:** Complete (Guards Active)  
**Automated QA (SQLite):** PASS (`OperationalFinanceTest`, `FundAccountingTest`, `TransactionPostButtonVisibilityTest`, `ZakatDonationFundPolicyTest`, `ProjectDonationPostingPolicyTest`, `DonationAcknowledgmentFundTest`, `DefaultGenOperatingExpenseFundTest`, `OptionBRemainingGapsTest`, `GrantExpenseLiabilityFundAttributionTest`)  
**Manual Browser UAT:** IN PROGRESS — General Donation PASS (Step 7A-17), Restricted Drafts & Negative Validation PASS (Step 7B-08); Browser Retest of `CR-2026-006`–`009` & Restricted Posting Policy Pending  
**Client Signoff:** Internally Approved Design (**Formal Client Signoff PENDING**)

---

## A. Phase Overview

Phase 7 FRC ke charity/NGO fund accounting aur donation management ko enforce karta hai:
- **Donations (`/finance/donation`) & Categories (`/donation-categories`):** General (`43101` → `GEN`), Zakat (`43102` → mandatory `ZKT`), New FRC Project Donation (`43105` → mandatory active child fund under `DNR`), single-page printable acknowledgment (`/finance/transaction/{id}/acknowledgment`).
- **Restricted Fund Guards (`CR-2026-006`):** Deny-by-default permitted charge ledgers; General Donation → `ZKT`/`GRT` rejected; General Donation → `DNR` requires written restriction attachment.
- **Option B Default `GEN` Fund (`CR-2026-008`):** Future unrestricted operating expenses default to `GEN` across Operational Expenses, Payments, Purchase Bills, Payroll Runs, aur Manual Journals (preserving historical `No Fund` PKR 16,000 untouched).
- **Accrued Expense Liability Attribution (`CR-2026-009`):** Expense debit carries fund, liability credit (`21101`) stays `null`.

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Verified General Donation & Printable Acknowledgment (`READ-ONLY`)
1. `Administrator (#6)` ya `Accountant (#7)` se `/finance/donation` open karein.
2. **Donation #29 (`UAT-DON-GEN-001`, PKR 5,000, `DR-2026-00001` / Journal `#62`):**
   - Detail view `/finance/transaction/29` kholein; verify karein ke Donor `DEMO UAT Donor`, Category `General Donation`, Income GL `43101`, Fund `GEN`, Bank `MCB 11203`, aur Audit `#821` sahi show ho rahe hain.
   - Printable receipt `/finance/transaction/29/acknowledgment` kholein aur Print Preview (Ctrl+P) check karein — single portrait page, FRC logo, aur internal "ACCOUNTING WORKSPACE" header suppressed hona chahiye.

### Step 2: Restricted Donation Drafts & Fund-Wise Reports (`READ-ONLY`)
1. **Donation #30 (Zakat Draft, PKR 2,000, `ZKT`)** aur **Donation #31 (Project Draft, PKR 3,000, `DNR`):** Confirm karein ke dono `Draft` hain (`journal_entry_id = null`, zero GL impact).
2. `/fund-reports/income-expenditure`, `/fund-reports/balance-summary`, aur `/fund-reports/grant-utilisation` open karein:
   - Confirm karein ke draft donations (`#30`, `#31`) posted fund totals mein shamil **nahi** hain.
   - Historical `No Fund` expenditure (`PKR 16,000`) aur `GEN` totals verify karein.

### Step 3: Negative Category/Fund Validation Check (`READ-ONLY` — Form Validation Only, Do Not Save Valid Entry)
1. `/finance/donation/create` open karein:
   - `General Donation` select karein → default fund `GEN — General Fund` auto-select hona chahiye.
   - `Zakat` select karein → `ZKT — Zakat / Charity Fund` auto-select hona chahiye.
   - `New FRC Project Donation` select karein → generic parent `DNR` reject hona chahiye (sirf active child fund allowed — `CR-2026-006`).
   - `General Donation` ke sath `ZKT` ya `GRT` submit karne par clear backend rejection message aana chahiye.

### Step 4: Option B `GEN` Preselection Check (`READ-ONLY`)
1. `/finance/expense/create`, `/finance/payments/create`, aur `/purchase-bills/create` khol kar confirm karein ke ordinary unrestricted operating expense ke liye `GEN — General Fund` preselected nazar aata hai (`CR-2026-008`).

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P07-01 | Donation #29 Detail & Print Preview | Accountant | Single-page print, no duplicate header | | |
| P07-02 | Drafts #30/#31 Excluded from Fund I&E | Auditor | Drafts show PKR 0 in posted reports | | |
| P07-03 | `CR-2026-006` Negative Fund Guards | Accountant | ZKT/GRT/Parent-DNR rules enforced | | |
| P07-04 | `CR-2026-008` GEN Preselection | Accountant | `GEN` preselected on expense/PB forms | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/web.php`, `routes/modules/funds.php`):** `/donation-categories`, `/finance/donation`, `/finance/donation/create`, `/finance/transaction/{transaction}/acknowledgment`, `/funds`, `/funds/create`, `/funds/{fund}/edit`, `/fund-reports/income-expenditure`, `/fund-reports/balance-summary`, `/fund-reports/grant-utilisation`, `/fund-reports/grants/{fund}/donor-report`, plus `/export/{format}`.
- **Key Controllers & Services:** `DonationCategoryController`, `FundController`, `FundReportController`, `OperationalTransactionController`, `OperationalTransactionService`, `FundService`, `FundRestrictionPolicy`, `FundIncomeExpenditureReport`, `FundBalanceSummary`, `GrantUtilisationReport`.
- **Database Tables:** `donation_categories`, `funds`, `fund_permitted_accounts`, `operational_transactions`, `journal_entries`, `journal_lines`.
- **Key Permissions:** `donations.*`, `funds.*`, `grants.manage`, `fund_reports.view`, `financial_statements.export`.
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
  ```powershell
  php artisan test --compact tests/Feature/FundAccountingTest.php tests/Feature/ZakatDonationFundPolicyTest.php tests/Feature/ProjectDonationPostingPolicyTest.php tests/Feature/DefaultGenOperatingExpenseFundTest.php tests/Feature/OptionBRemainingGapsTest.php tests/Feature/GrantExpenseLiabilityFundAttributionTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing donations, `/funds`, `/fund-reports/*`, printable acknowledgment, aur negative validation attempts (jo reject hon).
- **`MUTATING` (Approved Test Only):** Posting restricted donations, creating child funds under `DNR`, cancelling draft expense `#34`.
- **`RESTRICTED`:** Historical `No Fund` PKR 16,000 records ya posted Donation `#29` (`DR-2026-00001`) ko modify/backfill na karein.

---

## E. Final Phase Summary & Signoff

- **Verified Results:** 8 defect fixes verified; General Donation `#29` (`DR-2026-00001`, Audit `#821`) PASS; Restricted drafts `#30`/`#31` & negative guards PASS; `CR-2026-006`, `CR-2026-007`, `CR-2026-008`, `CR-2026-009` automated suites 100% PASS.
- **Pending Items:** Manual browser retest of `CR-2026-006`–`009`; client policy decisions on permitted restricted charge ledgers, GL `43102` (Zakat vs General Charity) naming, aur formal client signoff.
- **Related CRs:** `CR-2026-006`, `CR-2026-007`, `CR-2026-008`, `CR-2026-009` (all Open pending browser retest / client signoff).

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
