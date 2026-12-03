# FRC Accounting Software — Master 15-Phase UAT Handover Report

**Document ID:** `UAT-HANDOVER-00`  
**Project:** FRC Accounting Software (Faizan Rehabilitation Centre)  
**Repository:** `E:\wamp64\www\frc-accounting-software`  
**Stack:** Laravel 13, PHP 8.3, MySQL (`frc_accounting_software`), Pest (SQLite `:memory:`)  
**Dedicated UAT URL:** `http://127.0.0.1:8000`  
**Git Baseline Reference:** `afa9f19` (`origin/main`) + verified uncommitted Phase 6–15 UAT fixes (`CR-2026-004` through `CR-2026-019`)  
**Technical UAT Status:** Phases 1–15 Core / Technical UAT Completed  
**Formal Client Signoff Status:** **PENDING**

---

## 1. Executive Summary

FRC Accounting Software ki tamam **15 phases** (Foundation se lekar Audit, Security & Year-End Closing tak) par functional implementation, isolated automated QA, aur core/synthetic browser UAT complete ho chuki hai.

- **Single Organisation, Multi-Branch Architecture:** Yeh software aik hi idaray (**Faizan Rehabilitation Centre**) ke 6 branches (`Shahrah-e-Faisal`, `Malir Town`, `FB Area Block 6`, `Faisalabad`, `Lahore`, `Sialkot`) ke liye design kiya gaya hai. **School Readiness** aik FRC service hai, koi alag company ya school entity nahi.
- **Financial Year Baseline:** Financial years **1 January se 31 December** tak chalte hain; initial opening date **1 January 2026** hai.
- **Key Distinction (Technical PASS vs Client Signoff):**
  - Tamam core accounting engines, maker-checker controls, branch scoping, FRC API fee posting, Financial Statements, Cash Flow reconciliation (`GL Diff = PKR 0.00`), Audit Logs, aur premature Year-End Closing guards **Technical UAT PASS** hain.
  - **Formal Client Signoff PENDING hai**, kyunki kuch business accounting policy decisions (COA rows, provisional Cash Flow ledgers, Zakat/Project/Grant policies, Quran Teaching GL mapping, Malir Town actual opening balances, aur actual FY 2026 year-end closing) client ke faislay ke muntazir hain.
- **FY 2026 Preserved State:** Active UAT database mein **FY 2026** aur is ke tamam **12 accounting periods `Open`** hain, aur **0 year-end closing journals** post kiye gaye hain. `31 December 2026` cutoff sirf Phase 14 reporting UAT simulation ke liye istemal hua tha — actual year-end closing perform nahi hui.

---

## 2. Environment & Architecture Snapshot

| Parameter | Verified Value |
| :--- | :--- |
| **Application Path** | `E:\wamp64\www\frc-accounting-software` |
| **Framework & Runtime** | Laravel 13, PHP 8.3.14 |
| **UAT Web URL** | `http://127.0.0.1:8000` |
| **Active UAT Database** | MySQL `frc_accounting_software` (Strictly SELECT-only during handover) |
| **Automated Test DB** | Isolated SQLite `:memory:` (enforced via `phpunit.xml`) |
| **External Integration** | `frc-software-vs` (Laravel 10, read-only mirror over authenticated HTTP API; zero shared DB) |
| **Money Precision** | Fixed-precision decimal storage & calculations (never floating point) |
| **RBAC Engine** | `spatie/laravel-permission` — **7 final client-approved roles**, **198 permissions** |
| **Branch Scoping** | Server-side `App\Services\BranchAccess` (`branches.view_all` Administrator-only) |
| **Audit Logging** | Immutable `audit_logs` via `App\Services\AuditLogger` (`1,050` active rows, `max_id = 1051`) |

---

## 3. 15-Phase Master Reconciliation Table

*(Authoritative phase titles aligned 1:1 with [`docs/MASTER_UAT_PROGRESS.md`](../MASTER_UAT_PROGRESS.md).)*

| Phase | Phase Name | Implementation | Automated QA (SQLite) | Manual Browser UAT | Client Signoff | Phase Guide |
| :---: | :--- | :---: | :---: | :---: | :---: | :--- |
| **1** | Foundation | Complete | PASS (3 suites) | PASS (Documented) | Approved (Core) | [Phase 01](./PHASE_01_UAT_GUIDE.md) |
| **2** | Accounting Setup | Complete | PASS (5 suites) | PASS (Synthetic) | **Pending Decision** | [Phase 02](./PHASE_02_UAT_GUIDE.md) |
| **3** | GL Mapping, Cash/Bank & Opening Balances | Complete | PASS (7 suites) | PASS (Documented) | **Pending Decision** | [Phase 03](./PHASE_03_UAT_GUIDE.md) |
| **4** | Journals, Approvals, GL & Trial Balance | Complete | PASS (5 suites) | PASS (Documented) | Approved (Core) | [Phase 04](./PHASE_04_UAT_GUIDE.md) |
| **5** | Receipts, Payments, Expenses & Petty Cash | Complete | PASS (8 suites) | Progressed (Step 385) | **Pending Decision** | [Phase 05](./PHASE_05_UAT_GUIDE.md) |
| **6** | Purchasing | Complete | PASS (10 suites) | PASS (Synthetic) | **Signoff Pending** | [Phase 06](./PHASE_06_UAT_GUIDE.md) |
| **7** | Donations & Funds | Complete (Guards Active) | PASS (2+ suites) | In Progress (Gen PASS; Restr. Drafts PASS) | **Signoff Pending** | [Phase 07](./PHASE_07_UAT_GUIDE.md) |
| **8** | Bank Reconciliation & Imprest Floats | Complete | PASS (3 suites) | PASS (Synthetic) | **Signoff Pending** | [Phase 08](./PHASE_08_UAT_GUIDE.md) |
| **9** | Fixed Assets & Depreciation | Complete (Policy Guard) | PASS (3 suites) | PASS (Synthetic) | **Pending Decision** | [Phase 09](./PHASE_09_UAT_GUIDE.md) |
| **10** | Inventory | Complete | PASS (3 suites) | PASS (Synthetic) | **Pending Decision** | [Phase 10](./PHASE_10_UAT_GUIDE.md) |
| **11** | Budgeting | Complete | PASS (2 suites) | PASS (Synthetic) | **Signoff Pending** | [Phase 11](./PHASE_11_UAT_GUIDE.md) |
| **12** | Payroll | Complete | PASS (5 focused suites + 2) | Substantially Completed | **Signoff Pending** | [Phase 12](./PHASE_12_UAT_GUIDE.md) |
| **13** | FRC API Integration | Complete | PASS (6 focused suites + 1) | Core & Recon PASS | **Signoff Pending** | [Phase 13](./PHASE_13_UAT_GUIDE.md) |
| **14** | Reporting | Complete | PASS (5 focused suites + 1) | Core, Recon & Exports PASS | **Signoff Pending** | [Phase 14](./PHASE_14_UAT_GUIDE.md) |
| **15** | Audit, Security & Year-End Closing | Complete | PASS (8-suite & 6-suite runs) | Technical UAT PASS (Non-Mutating) | **Signoff Pending** | [Phase 15](./PHASE_15_UAT_GUIDE.md) |

---

## 4. Automated QA Evidence (Reported Individually — No Double-Counting)

Automated regression runs execute on isolated SQLite `:memory:` and are strictly separated from live MySQL browser UAT. Because later phase runs overlap with shared security/journal suites, each verified run is reported separately rather than summed as unique tests:

- **Full Baseline Regression (Step 59, Commit `afa9f19`):** `1,042` passed, `0` failed, `1` skipped, `17,134` assertions (`1,043` total tests).
- **Phase 6 Focused Procurement Run:** `71` passed across 8 procurement suites (plus 10 total procurement suites covering `CR-2026-002`, `CR-2026-003`, dynamic lines, cancelled PO controls).
- **Phase 7 Focused Donations & Funds Runs:** `46` tests (`OperationalFinanceTest` + `FundAccountingTest` + `TransactionPostButtonVisibilityTest`); `13` tests (`OperationalTransactionCancelDraftTest`, `CR-2026-007`); `133` regression tests (`OptionBRemainingGapsTest` + `DefaultGenOperatingExpenseFundTest`, `CR-2026-008`); `17` regression tests (`GrantExpenseLiabilityFundAttributionTest`, `CR-2026-009`).
- **Phase 8 Focused Bank Rec & Imprest Run:** `49` tests (`BankReconciliationTest` 28, `SharedBankAccountTest` 15, `PettyCashImprestTest` 6).
- **Phase 9 Focused Fixed Assets & PDF Run:** `50` tests / `580` assertions (`FixedAssetTest`, `AssetReportTest`, `ReportExporterTest` + `PurchaseBillLineManagementTest`).
- **Phase 10 Focused Inventory Run:** `44` tests / `612` assertions (`StrictInventoryReturnTest` 13, `InventoryTest` 27, `InventoryReportTest` 4).
- **Phase 11 Focused Budgeting Run:** `40` tests / `718` assertions (`BudgetTest` 38, `BudgetScalabilityTest` 2).
- **Phase 12 Focused Payroll Run:** `79` tests / `1,714` assertions across 5 suites (`PayrollCutoffControlTest` 8, `PayrollTest` 34, `StaffAdvanceTest` 16, `PayrollReportTest` 15, `UnifiedPaymentTest` 6; plus `PayrollImportTest`, `PayslipTest`).
- **Phase 13 Focused FRC Integration Run:** `111` tests / `1,099` assertions across 6 suites (`FeeRepostEffectiveDateControlTest` 5, `FeePostingTest` 39, `FrcReconciliationTest` 7, `FeeSettlementMappingTest` 12, `FrcFinancialSyncTest` 36, `JournalReversalWorkflowTest` 12; plus `FrcApiClientTest`).
- **Phase 14 Focused Reporting & Cash Flow Run:** `66` tests / `1,335` assertions across 5 suites (`CashFlowReportTest` 18, `FinancialStatementTest`, `LedgerExportTest`, `AccessManagementTest`, `RoleEditVisibilityTest`; plus `ReportExporterTest`).
- **Phase 15 Focused Security & Year-End Closing Runs:**
  - 8-suite security/closing run: `92` tests / `814` assertions, `0` failures (`YearEndClosingTest`, `FiscalYearManagementTest`, `FinancialAuthorizationTest`, `AuditLogViewerTest`, `DirectorSeparationTest`, `ApprovalControlSecurityTest`, `AccessManagementTest`, `RoleEditVisibilityTest`).
  - Post-UI-fix 6-suite regression run: `86` tests / `696` assertions, `0` failures (adds `FiscalYearService::reopen()` and closed-year posting rejection coverage alongside `JournalEngineTest`).

---

## 5. Change Request (CR) Cross-Reference (`CR-2026-001` to `CR-2026-019`)

| CR ID | Phase | Summary | Dev / QA Status | Browser Retest | Closure |
| :---: | :---: | :--- | :---: | :---: | :---: |
| **CR-2026-001** | 5 | Consolidated One-Window Unified Outgoing Payments & Director > PKR 150k threshold | Completed / PASS | Verified PASS | Closed (UAT Verified) |
| **CR-2026-002** | 6 | Posted Purchase Bill Reversal UI & PKR 0 (Reversed) outstanding display | Completed / PASS | Verified PASS | Closed (UAT Verified) |
| **CR-2026-003** | 6 | Cancel Draft Purchase Bill with mandatory reason, audit & PO reservation release | Completed / PASS | Verified PASS | Closed (UAT Verified) |
| **CR-2026-004** | 12 | Salary Payment Bank/Cash account filtering & Petty Cash exclusion | Completed / PASS | Verified PASS | Closed (UAT Verified) |
| **CR-2026-005** | 8 | Bank Rec candidate filtering, statement auto-fill, ignore reason audit & shared-bank custodian approval | Completed / PASS | Verified PASS | Closed (UAT Verified) |
| **CR-2026-006** | 7 | Client-confirmed Donation Policies (Mandatory ZKT, DNR child fund, fund compatibility) | Completed / PASS | Required (Retest) | Open |
| **CR-2026-007** | 7 / 5 | Operational Transaction Cancel Draft workflow with mandatory reason & audit | Completed / PASS | Required (Retest) | Open |
| **CR-2026-008** | 7 | Option B Default `GEN` Fund for future unrestricted operating expenses (incl. PB, Payroll, JV) | Completed / PASS | Required (Retest) | Open |
| **CR-2026-009** | 7 | Accrued Expense Liability Fund Attribution Consistency (`21101` unfunded) | Completed / PASS | Required (Retest) | Open |
| **CR-2026-010** | 9 | Purchase Bill edit `null` fund preservation for Capital Assets (`12201`) | Completed / PASS | Required (Retest) | Open |
| **CR-2026-011** | 9 | Fixed Asset Register `as_of` date filter & accounting cutoff alignment | Completed / PASS | Required (Retest) | Open |
| **CR-2026-012** | 10 | Strict Original-Issue Linked Stock Returns with concurrency locking | Completed / PASS | Verified PASS | Open (Signoff Pending) |
| **CR-2026-013** | 10 | Stock Return Duplicate-Reference Guard & Return Reversal Workflow | **Deferred** | N/A | Closed (Deferred) |
| **CR-2026-014** | 12 | Payroll Period-End Cutoff Controls, Approved-Unposted Reopen, As-Of Reports & UX fix | Completed / PASS | Verified PASS | Open (Signoff Pending) |
| **CR-2026-015** | 13 | Controlled FRC Fee Reposting Effective-Date Cutoff (`frc_payment:1:r1`) | Completed / PASS | Verified PASS | Open (Signoff Pending) |
| **CR-2026-016** | 14 | Cash Flow & Receipts/Payments Jan 1 Opening-Balance Boundary Fix (`CashMovementReader`) | Completed / PASS | Verified PASS | Open (Signoff Pending) |
| **CR-2026-017** | 14 | Global Cash Flow Classification Governance (`Administrator`-only, Migration Batch 27) | Completed / PASS | Verified PASS | Open (Signoff Pending) |
| **CR-2026-018** | 14 | Separate Capital Creditors Ledger & Transaction-Level Cash Flow Engine | **Deferred** | N/A | Closed (Deferred) |
| **CR-2026-019** | 15 | Premature Year-End Closing & Fiscal-Year Close Complete-Day Cutoff & UI Guard (`01 Jan 2027`) | Completed / PASS | Verified PASS | Open (Signoff Pending) |

---

## 6. Verified Financial Reconciliation Baseline (Active UAT DB)

*(Read-only reconciliation verified through Phases 13–15 on `frc_accounting_software`. `31 Dec 2026` cutoff is a reporting UAT simulation only — FY 2026 is NOT closed.)*

### A. Accrual Financial Statements & Trial Balance (UAT Simulation Cutoffs)

| Statement / Metric | 31 Oct 2026 | 19 Nov 2026 | 30 Nov 2026 | 31 Dec 2026 (Sim.) | Variance |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Total Income (I&E)** | PKR 23,000.00 | PKR 33,000.00 | PKR 33,000.00 | PKR 33,000.00 | 0.00 |
| **Total Expenses (I&E)** | PKR 15,000.00 | PKR 16,300.00 | PKR 18,300.00 | PKR 39,300.00 | 0.00 |
| **Net Surplus / (Deficit)** | PKR 8,000.00 | PKR 16,700.00 | PKR 14,700.00 | (PKR 6,300.00) | 0.00 |
| **Balance Sheet Total (A = L+E)** | PKR 909,300.00 | PKR 979,300.00 | PKR 977,300.00 | PKR 976,800.00 | **0.00** |
| **Trial Balance Totals (Dr = Cr)** | PKR 924,300.00 | PKR 995,600.00 | PKR 996,600.00 | PKR 1,017,100.00 | **0.00** |

### B. Cash Flow & Receipts/Payments Reconciliation (`2026-01-01` to `2026-12-31` Simulation)

- **Opening Cash & Bank:** **PKR 750,000.00** (`11102` Cash in Hand 85,000 + `11104` Petty Cash 15,000 + `11203` Shared MCB 650,000)
- **Operating Inflows / Receipts:** **PKR 33,000.00** (`13` active counter-ledgers classified Operating; `127` zero-movement ledgers unclassified; `Audit #1036–#1048`)
- **Operating Outflows / Payments:** **PKR 5,200.00**
- **Investing / Financing Cash Flows:** **PKR 0.00**
- **Net Cash Movement:** **+PKR 27,800.00** (`3` internal cash/bank transfers totaling PKR 700.00 properly excluded)
- **Closing Cash & Bank:** **PKR 777,800.00**
- **GL Reconciliation Difference:** **PKR 0.00** (`Final` / `Reconciled` status; live CSV/XLSX/PDF exports verified via `Audit #1049–#1051`)

### C. Key Subledger Reconciliations

- **FRC Fee Integration (Phase 13):** `6` mirrored enrollments, `7` mirrored payments (**PKR 18,000.00**: Cash 11,000 + Online/Bank 7,000), `7` active postings + `1` historical reversed (`FP #1`), controlled repost `JE #87` (`frc_payment:1:r1`), Reconciliation status **`RECONCILED` (Diff PKR 0.00)**.
- **Fixed Assets (Phase 9):** Asset `FA-000001` (Cost PKR 60,000, Bill #9 unpaid), Nov 2026 Depreciation Run #1 (`JV-2026-00010`, PKR 1,000), NBV PKR 59,000 as of 30 Nov 2026; GL `12201`/`21101`/`55102`/`12502` matched with 0 cash impact.
- **Inventory (Phase 10):** Non-GL quantity-only; Item `ITM-UAT-MAT-001` = **19.0000 pcs** (Shahrah-e-Faisal 16 + Faisalabad 3), variance `0.0000`, `0` GL journals.
- **Budgeting (Phase 11):** FY 2026 Shahrah-e-Faisal v2 Approved Budget PKR 18,000 (`53209`), Actual PKR 1,100, Remaining PKR 16,900, Utilisation `6.11%`, `0` GL journals.
- **Payroll (Phase 12):** Run #1 Paid (Net PKR 900), Run #2 Posted/Unpaid (Net PKR 20,500, cutoff `31 Dec 2026`), Run #3 Reopened to Draft (`0` journals), Staff Advances GL `11401` reconciled as-of (`18 Nov`: 600, `30 Nov`: 500, `31 Dec`: 0).
- **Year-End Closing Preview (Phase 15):** Income PKR 33,000, Expenses PKR 39,300, Net Deficit PKR 6,300 → GL `31102`; blocked before `01 Jan 2027`; FY 2026 & all 12 periods remain **Open**.

---

## 7. Role & Branch Security Summary

- **Seven Final Approved Software Roles (`App\Enums\SystemRole`):** `Administrator`, `Accountant`, `Cashier / Fee Clerk`, `Approver / Manager`, `Director`, `Management / Board`, and `Auditor`.
- **No Eighth Role Required:** Client has confirmed that the existing **7 roles are FINAL and unchanged**. No "Head-Office Finance Approver" software role is required; accounting policy approval by a finance officer is a business governance process.
- **Governance Separation:**
  - Global Cash Flow Classification management is **`Administrator`-only** (`cash_flow.manage_classification` + `branches.view_all`, `CR-2026-017`).
  - High-value approvals (`> PKR 150,000`), PO exception approvals, and approval authority/delegation settings are **`Director`-only** (7 permissions withheld even from `Administrator`).
  - Immutable Audit Log viewer (`/audit-logs`) is restricted to `Administrator` and `Auditor` (`audit_logs.view`), with strict branch scoping for `Auditor` (unauthorized branch returns HTTP 403).
- Full 198-permission matrix and UAT test account map: [`ROLES_AND_PERMISSIONS_MATRIX.md`](./ROLES_AND_PERMISSIONS_MATRIX.md).

---

## 8. Outstanding Client Policy Decisions (Before Production Cutover)

1. **COA Flagged Rows (Phase 2):** Client approval on 62 flagged COA rows (27 former School rows + 11 signal accounts in `docs/COA_APPROVAL_SUMMARY.md`).
2. **Real Branch Opening Balances (Phases 3 & 14):** Actual FY 2026 opening balances for all branches, including **Malir Town** (currently showing Balance Sheet disclosure notice).
3. **Cash Overdraft & Split Payment Thresholds (Phase 5):** Policy on hard stop for negative cash and cumulative split payments `> PKR 150,000`, plus receipt reversal authority `> PKR 150,000`.
4. **Formal Director Appointment (Phase 5):** Assign real production Director account via CLI/governance protocol.
5. **Restricted Donations & Fund Policies (Phase 7):** Final signoff on mandatory ZKT/DNR child-fund rules (`CR-2026-006`), Option B `GEN` default (`CR-2026-008`), permitted restricted charge ledgers, and GL `43102` (Zakat vs Charity) naming.
6. **GL `11104` Naming & Commercial Bank Statements (Phase 8):** Confirm GL `11104` ("Petty Cash - Rehab Centre") naming for Shahrah-e-Faisal and validate live bank CSV formats.
7. **Fixed Asset Depreciation Rates & Threshold (Phase 9):** Formal approval of depreciation rates by category and minimum capitalization threshold.
8. **Inventory Valuation Scope (Phase 10):** Confirm non-GL quantity-only tracking vs future balance-sheet valuation.
9. **Budget Overrun & Fund-Wise Scope (Phase 11):** Confirm informational (non-blocking) overrun policy, 80% warning threshold, and whether fund/grant-wise budgets are needed later.
10. **Payroll Policies & Opening Balance (Phase 12):** Reconcile existing Salaries Payable (`21201`) PKR 55,000 opening credit balance, finalize `Management / Board` salary visibility, and review payment reversal date guards.
11. **FRC Integration Policies (Phase 13):** Select revenue GL for **Quran Teaching (`Service #7`)**, confirm `card`/`easypaisa` direct settlement to MCB `11203` vs clearing ledger, and confirm FY 2026 `cash` basis.
12. **Cash Flow Classification Policies (Phase 14):** Shariah/accountant review of Zakat (`43102`), policy review of Project Donations (`43105`) and NGO Grants (`43202`), interim Operating risk on Trade Creditors (`21101`), and accountant review of unpaid PKR 60,000 Furniture bill (`PB #9`) prior to settlement.

---

## 9. Deferred Future Enhancements (Backlog Only — Not Implemented)

- **`CR-2026-013` (Phase 10):** Stock Return Duplicate-Reference Guard & Return Reversal Workflow — deferred by user decision.
- **`CR-2026-018` (Phase 14):** Separate Capital Creditors Ledger (`211xx`) & Transaction-Level Cash Flow Classification Engine — deferred by client decision.

---

## 10. Production Cutover Prerequisites Checklist

- [ ] All 12 client accounting policy decisions formally documented and signed off.
- [ ] Uncommitted Phase 6–15 code changes (`CR-2026-004` through `CR-2026-019`) reviewed, full Pest suite run, Pint & `npm run build` verified, and committed cleanly to Git.
- [ ] Pending manual browser retests completed (`CR-2026-006`–`011`, Payroll Excel import, FRC live incremental sync, negative RBAC browser checks).
- [ ] Production environment provisioned with clean database, verified `.env` (APP_KEY, production FRC API token, timezone), and zero synthetic/DEMO UAT records.
- [ ] Approved COA, real opening balances for all 6 branches, production users (7 approved roles), and branch assignments configured.
- [ ] Formal Client UAT Signoff completed below.

---

## 11. Formal Client UAT Signoff (Currently: PENDING)

| Stakeholder Role | Name | Decision (`APPROVED` / `CONDITIONAL` / `REJECTED`) | Signature | Date |
| :--- | :--- | :--- | :--- | :--- |
| **Client / Finance Lead** | | `PENDING` | | |
| **Director / Management** | | `PENDING` | | |
| **Auditor (Review)** | | `PENDING` | | |
| **Technical Lead** | | `PENDING` | | |
