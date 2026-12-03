# Master UAT & Module Progress Tracker

**Document Version:** 1.1<br>
**Current Git Baseline:** `afa9f19` (`origin/main`)<br>
**Latest Full Regression Result:** 1,042 passed, 0 failed, 1 skipped, 17,134 assertions (1,043 total tests) (Step 59)<br>
**Target Environment:** `E:\wamp64\www\frc-accounting-software` (Laravel 13, PHP 8.3)<br>
**Dedicated UAT Testing URL:** `http://127.0.0.1:8000` (Database: `frc_accounting_software`)

---

## 1. Status Definitions & Rules

To prevent confusion between code existence, automated tests, manual testing, and business acceptance, the following statuses are strictly separated:

- **Implementation Status:**
    - `Complete`: All defined application features, models, views, and routes are built.
    - `Complete (Blocked)`: Feature is fully built, but real-world execution is locked pending policy or data approval.
    - `Partial`: Core workflow exists, but specific features remain unbuilt.
- **Automated Regression:**
    - `PASS`: Verified by passing automated feature tests under SQLite `:memory:` isolation.
- **Manual Browser UAT:**
    - `PASS (Documented)`: Formally executed in browser with written test evidence in project records.
    - `Progressed (User-Reported)`: Tested in browser during previous sessions, but formal signoff document is pending.
    - `NOT VERIFIED`: Automated tests pass, but formal browser UAT execution record is not yet documented.
- **Client Approval:**
    - `Approved`: Functional specification accepted by stakeholder.
    - `Pending Decision`: Awaiting formal client policy, COA row approval, or data provision.

---

## 2. 15-Phase Master Reconciliation Table

| Phase  | Phase Name                                    | Primary Module Scope                                                                                                                                             |       Impl. Status       |                                                                                         Auto QA Status                                                                                         |                                                           Manual Browser UAT                                                            |                            Client Approval                             | Key Evidence / References                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          |
| :----: | :-------------------------------------------- | :--------------------------------------------------------------------------------------------------------------------------------------------------------------- | :----------------------: | :--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------: | :-------------------------------------------------------------------------------------------------------------------------------------: | :--------------------------------------------------------------------: | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **1**  | **Foundation**                                | Auth, RBAC, Branch Scoping, User Management                                                                                                                      |         Complete         |                                                                                        PASS (3 suites)                                                                                         |                                                          **PASS (Documented)**                                                          |                                Approved                                | `UAT_EXECUTION_REPORT.md` (UAT-01, UAT-13), 670-page smoke                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                         |
| **2**  | **Accounting Setup**                          | Fiscal Years, Monthly Periods, COA, Importer                                                                                                                     |         Complete         |                                                                                        PASS (5 suites)                                                                                         |                                                          **PASS (Synthetic)**                                                           |                          **Pending Decision**                          | S1–S6 automated, `COA_APPROVAL_SUMMARY.md` (62 rows pending)                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                       |
| **3**  | **GL Mapping, Cash/Bank & Opening Balances**  | GL Mappings, Financial Accounts, Shared Banks, Opening Balances                                                                                                  |         Complete         |                                                                                        PASS (7 suites)                                                                                         |                                                          **PASS (Documented)**                                                          |                          **Pending Decision**                          | `PHASE4_BROWSER_UAT_EVIDENCE.md` (JV-2026-00001/2), Real balances pending                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          |
| **4**  | **Journals, Approvals, GL & Trial Balance**   | Journal Engine (JV/CV), Maker-Checker, Reversals, GL, Trial Balance                                                                                              |         Complete         |                                                                                        PASS (5 suites)                                                                                         |                                                          **PASS (Documented)**                                                          |                                Approved                                | `UAT_EXECUTION_REPORT.md` (UAT-04, UAT-06), Draft editor exclusions                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| **5**  | **Receipts, Payments, Expenses & Petty Cash** | Receipts, Unified Payments, Director Threshold, Accrued Obligations, Legacy Expenses                                                                             |         Complete         |                                                                                        PASS (8 suites)                                                                                         |                                                        **Progressed (Step 385)**                                                        |                          **Pending Decision**                          | `UAT-07`, Unified Payments UAT passed through Step 385; Director user appointment pending                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                          |
| **6**  | **Purchasing**                                | Vendors, Purchase Orders, Purchase Bills, Payables & Aging, Bill Reversal & Cancellation, Dynamic Line Editing, Vendor Payments, Cancelled PO Controls           |         Complete         |                                                                                        PASS (10 suites)                                                                                        |                                      **PASS (Synthetic Steps 44–58, 6A-19A & 6A-28A Documented)**                                       |     **Internally Approved Design (Formal Client Signoff Pending)**     | Historical `UAT-08` + Steps 44–58 + 31 Oct 2026 Synthetic Browser UAT: PO-2026-00001 (PKR 1k) approved, excess bill UAT-BILL-PO-001 rejected with PO balance restored, normal bill UAT-BILL-PO-002 (PB-2026-00004 / J#58) posted Dr 53209 / Cr 21101, Vendor Payment #28 (BP-2026-00021 / J#61) posted Dr 21101 / Cr 11203 MCB, Bill #6 outstanding PKR 0, MCB balance PKR 647,500, PO #1 closed (Audit #812); PO-2026-00002 (PKR 400) cancelled (Audit #817), Available for Billing PKR 0.00, Unbilled at Cancellation PKR 400.00 (2 pcs), empty bills notice, HTTP 403 on direct bill create. Real procurement & formal client signoff pending.                                                                                                                                                  |
| **7**  | **Donations & Funds**                         | Donation Categories, Receipts, Printable Acknowledgment, Restricted Funds & Allocations                                                                          | Complete (Guards Active) |                                                                                  PASS (46 tests in 2 suites)                                                                                   | **IN PROGRESS (General Donation PASS — Step 7A-17; Restricted Drafts & Validation PASS — Step 7B-08; Posting Pending Policy Approval)** |     **Internally Approved Design (Formal Client Signoff Pending)**     | Historical `UAT-09` + Steps 7A-17 & 7B-08 Synthetic Browser UAT: Donation #29 (PKR 5k, `UAT-DON-GEN-001`) posted as DR-2026-00001 (J#62, Dr 11203 / Cr 43101, tagged GEN), MCB balance PKR 652,500, Fund-wise I&E & single-page print PASS; Restricted drafts Donation #30 (Zakat, GL 43102, ZKT Fund, PKR 2k, Draft) & Donation #31 (New FRC Project, GL 43105, DNR Fund, PKR 3k, Draft) verified; Negative validation tests PASS (ZKT/GRT rejected for General); Fund-wise I&E correctly excludes drafts; Default fund UI messaging corrected. Restricted posting, mandatory ZKT attribution, DNR sub-projects & expense ledgers pending client policy approval.                                                                                                                                 |
| **8**  | **Bank Reconciliation & Imprest Floats**      | Statement CSV Parser, Auto/Manual Matching, Reversal Locks, Imprest Floats                                                                                       |         Complete         |                                                        PASS (28 Bank Rec tests, 15 Shared Bank tests, 6 Imprest tests across 3 suites)                                                         |                                            **PASS (Steps 78AR & 79P Synthetic Documented)**                                             |          Internally Approved Design (Client Signoff Pending)           | Step 78AR & 79P: Synthetic Browser UAT PASS — (1) Bank Rec: MCB Shared (Custodian Shahrah-e-Faisal) Rec #3, Stmt 27 Oct 2026, Stmt PKR 649,400 = Book PKR 649,400 (Diff 0.00), CV-2026-00001 (PKR 500) & BP-2026-00019 (PKR 100) matched, JV-2026-00001 (PKR 650,000) brought forward, obsolete line ignored with reason (Audit #759), approved by TEST Approver 29 Oct 2026 15:29:28 (Audit #763), UI locked. (2) Petty Cash Imprest: Float #1 (Shahrah-e-Faisal, PKR 15k, GL 11104), expense CP-2026-00010 (PKR 500 / J#49), replenishment CV-2026-00001 (PKR 500 / J#50), closing PKR 15,000, Audit #677, J#50 reversal locked by cleared bank line in Rec #3. Commercial statements & client signoff pending.                                                                                  |
| **9**  | **Fixed Assets & Depreciation**               | Asset Register, Straight-Line Schedule, Policy Block, Reversals, Run #1 Depreciation & GL Reconciliation                                                         |    Complete (Blocked)    |                                                                                        PASS (2 suites)                                                                                         |                                           **PASS (Synthetic Steps 9A-04A–9A-26 Documented)**                                            |                          **Pending Decision**                          | Step 9A-26 Reconciliation: Asset FA-000001 (PKR 60k), PB #8 reversed (PB-2026-00006/7), PB #9 posted (PB-2026-00008, No Fund), Nov 2026 Run #1 (JV-2026-00010, PKR 1k), GL 12201/21101/55102/12502 reconciled, 0 cash/bank impact, Audits #879, #895, #896, #901 verified; client policy on rates/threshold pending                                                                                                                                                                                                                                                                                                                                                                                                                                                                                |
| **10** | **Inventory**                                 | Item Master, Stock In/Out, Strict Linked Returns, Inter-Branch Transfers, Dual-Approval Adjustments (Non-GL quantity only)                                       |         Complete         |                                                         PASS (3 suites: StrictInventoryReturnTest, InventoryTest, InventoryReportTest)                                                         |                                           **PASS (Synthetic Steps 10A-01–10A-16 Documented)**                                           |                          **Pending Decision**                          | Step 10A-16 Reconciliation & Browser UAT: ITM-UAT-MAT-001 (19 pcs total: Shahrah-e-Faisal 16 pcs, Faisalabad 3 pcs, variance 0.0000). Movements #1–#8 reconciled; strict linked returns (CR-2026-012) verified live; CR-2026-013 deferred by user decision (Movements #3 & #4 retained); 0 journals, 0 GL lines, 0 cash/bank impact; Audits #914–#919 & #922–#925 verified. Live valuation & client signoff pending.                                                                                                                                                                                                                                                                                                                                                                               |
| **11** | **Budgeting**                                 | Multi-version Budgets, Revisions, Budget vs Actual Reporting, Maker-Checker Dual Approvals, Non-Blocking Overrun Controls                                        |         Complete         |                                                      PASS (2 suites: BudgetTest 38 tests, BudgetScalabilityTest 2 tests, 718 assertions)                                                       |                                           **PASS (Synthetic Steps 11A-01–11A-20 Documented)**                                           | **Technical Reconciliation Completed (Formal Client Signoff Pending)** | Step 11A-20 Reconciliation & Browser UAT: FY 2026, Shahrah-e-Faisal. Budget v1 ID #1 (PKR 12k, superseded), Budget v2 ID #2 (PKR 18k, approved). Ledger 53209 (PKR 1,500/mo allocation). Actual posted GL expense PKR 1,100 (J#58 PKR 1k + J#67 PKR 100; J#39/42 net 0), Remaining PKR 16,900, Utilisation 6.11%, PO commitments PKR 0. 0 GL journals/lines, Approvals #1–#9, Audits #944–#952 verified. Warning/overrun live tests & client signoff pending.                                                                                                                                                                                                                                                                                                                                      |
| **12** | **Payroll**                                   | Employee Directory, Salary Structures, Advances & Recovery, Runs, Period-End Cutoff Controls, Approved-Unposted Reopen, Payslips, Salary Payments, As-Of Reports |         Complete         | PASS (79 tests across 5 focused suites: PayrollCutoffControlTest 8, PayrollTest 34, StaffAdvanceTest 16, PayrollReportTest 15, UnifiedPaymentTest 6; 1,714 assertions; plus PayrollImportTest) |              **Browser UAT substantially completed (Steps 77Z, 12A-01–12A-61 Documented; Formal Client Signoff PENDING)**               |                   **Formal Client Signoff PENDING**                    | Steps 77Z & 12A-01–12A-61 Reconciliation & Browser UAT: Run #1 (Nov 2026, Shahrah-e-Faisal, Paid, Gross 1k, Ded 100, Net 900, SV-2026-00001 / J#56, BP-2026-00020 / J#57), Run #2 (Dec 2026, Shahrah-e-Faisal, Posted, Gross 21k, Ded 500, Net 20,500, SV-2026-00002 / J#78, Paid 0, Outstanding PKR 20,500), Run #3 (Dec 2026, Faisalabad, Approved -> Reopened to Draft, Gross/Net 1k, 0 journals, Audit #990). ADV-000001 (PKR 100) & ADV-000002 (PKR 500, Tx#49 / BP-2026-00022 / J#77) reconciled via as-of GL 11401 (18 Nov: 600 Dr, 30 Nov: 500 Dr, 31 Dec: 0; variance 0.00). CR-2026-014 cutoff/UX verified; Step 12A-61 Unified Payments exclusion verified; 41 audits (#592–#990). Pending: Run #2 disbursement, Excel import browser UAT, untested negative scenarios, client signoff. |
| **13** | **FRC API Integration**                       | HTTP Sync, Branch/Service Mirror, Payment/Enrollment Mirror, Fee Settlement Mapping, Fee Posting, Reversal & Controlled Reposting, Reconciliation                |         Complete         | PASS (111 tests across 6 focused suites: FeeRepostEffectiveDateControlTest 5, FeePostingTest 39, FrcReconciliationTest 7, FeeSettlementMappingTest 12, FrcFinancialSyncTest 36, JournalReversalWorkflowTest 12; 1,099 assertions; plus FrcApiClientTest) | **Core Browser UAT & Financial Reconciliation PASS (Extended Scenarios & Formal Client Signoff PENDING)** | **Pending Decision (Formal Client Signoff PENDING)** | Core Browser UAT & Read-Only DB Reconciliation PASS: Check Connection PASS; 6 enrollments & 7 payments mirrored (PKR 18,000: cash 11k, online/bank 7k; 0 unmapped, 0 exceptions, 6 completed historical sync runs); Cash basis approved; Shahrah-e-Faisal mappings (`cash -> 11102`, `card/easypaisa/bank_transfer -> 11203` shared MCB, therapy -> `42102`, School Readiness -> `42105`); 7 active postings (PKR 18,000) + 1 historical reversed posting (PKR 3,000), 0 eligible unposted, Reconciliation `RECONCILED` (diff PKR 0); Balanced journals J#79–J#87 (`FR-2026-00001`–`FR-2026-00009`, controlled repost J#87 on `19 Nov 2026` with key `frc_payment:1:r1` via CR-2026-015); GL cutoff (`31 Oct` & `19 Nov`: `11102 = 93,800 Dr`, `42102 = 13,000 Cr`, `42105 = 5,000 Cr`, `42108 = 0`; Nov reversal/repost net 0); Audits #991–#1017 (#1016 repost audit). Pending: Quran Teaching (#7) GL mapping, live incremental sync after Oct runs, negative browser RBAC, `changed_after_posting`/`needs_review`/exception UI, accrual basis, Card/Easypaisa clearing policy, formal signoff. |
| **14** | **Reporting**                                 | I&E, Balance Sheet, Branch I&E, Service Analysis, Cash Flow, Receipts & Payments, CF Classification, GL, TB, CSV/XLSX/PDF Exports                               |         Complete         | PASS (66 tests across 5 focused suites: CashFlowReportTest 18, FinancialStatementTest, LedgerExportTest, AccessManagementTest, RoleEditVisibilityTest; 1,335 assertions; plus ReportExporterTest) | **Core Browser UAT & Financial Reconciliation PASS (Provisional Policies, Malir OB & Formal Client Signoff PENDING)** | **Pending Decision (Formal Client Signoff PENDING)** | Core Browser UAT & Final Reconciliation PASS: I&E, BS (Diff 0), Branch I&E, Service Analysis, TB, GL & Receipts/Payments verified across 4 UAT simulation cutoffs (`31 Oct`, `19 Nov`, `30 Nov`, `31 Dec` — not actual year-end closing); January OB boundary fix (`JV-2026-00001` PKR 750k folded into opening, Receipts 33k, Payments 5.2k, Net +27.8k, Closing 777.8k, Diff 0); Governance migration Batch 27 (`Accountant` revoked, existing 7 approved roles final & unchanged; global CF classification is `Administrator`-only); 13/140 active counter-ledgers classified Operating (127 remaining unclassified), Audits #1036–#1048; Cash Flow **`Final` / `Reconciled`**; Live Admin CSV/XLSX/PDF exports PASS (Audits #1049–#1051). Pending: Zakat Shariah/accountant review, Project Donation/NGO Grant policies, `21101` interim risk, PKR 60k furniture bill review, Malir Town opening balances, formal signoff. Deferred: Capital Creditors ledger & tx-level CF engine. |
| **15** | **Audit, Security & Year-End Closing**        | Immutable Audit Log, Role/Branch Security, Fiscal-Year Closing Preview, Complete-Day Cutoff & Close UI Guard (`CR-2026-019`), Reopen & Closed-Year Controls          |         Complete         | PASS (92 tests across 8 security/closing suites [814 assertions] + 86 tests across 6 closing/journal suites [696 assertions]; 0 failures; reopen & closed-year gaps resolved) | **Technical UAT PASS (Audit, Security & Closing Simulation PASS; Real Closing & Formal Client Signoff PENDING)** | **Pending Decision (Formal Client Signoff PENDING)** | Browser UAT PASS: Audit Log 7/7 checks (Admin & Auditor view PASS, Accountant 403 PASS, Auditor unauthorized branch 403 PASS, Cash Flow audit filter PASS); FY 2026 Closing Preview PASS (Income 33k, Expenses 39.3k, Deficit 6.3k, GL 31102, `01 Jan 2027` blocker displayed, `Post closing entries` hidden); `/fiscal-years/1` Close Year UI retest PASS (`Close year` button hidden before `01 Jan 2027`, prerequisite warnings shown, `Year-end closing` link available, `CR-2026-019`). FY 2026 & all 12 periods remain **Open** (0 closing journals posted). Pending: Actual year-end closing after FY 2026 completion, Phase 14 accounting policy approvals, Malir Town opening balances, formal client signoff. |

---

## 3. Detailed Phase Tracking & Verification Status

### Phase 1: Foundation

- **Scope:** Authentication, Throttling, User Management, Spatie RBAC, Branch Scoping (`BranchAccess`).
- **Automated Evidence:** 100% PASS (`AuthenticationTest`, `AccessManagementTest`, `RoleEditVisibilityTest`).
- **Manual Browser UAT:** PASS (`UAT_EXECUTION_REPORT.md`: Cases A1–A6, UAT-01, UAT-13). 8 roles tested across 670 page visits.
- **Client Approval:** Approved.
- **Outstanding Dependencies:** None.
- **Post-UAT Changes:** None.

### Phase 2: Accounting Setup

- **Scope:** Fiscal Years, Accounting Periods, Chart of Accounts, COA Import Review Engine.
- **Automated Evidence:** 100% PASS (`FiscalYearManagementTest`, `ChartOfAccountsTest`, `AccountImportTest`).
- **Manual Browser UAT:** PASS on synthetic data (`UAT_TEST_PLAN.md` S1–S6).
- **Client Approval:** **PENDING CLIENT DECISION**.
- **Outstanding Dependencies:** Client approval of the 62 flagged rows (27 former School rows + 11 specific questions in `docs/COA_APPROVAL_SUMMARY.md`).

### Phase 3: GL Mapping, Cash & Bank, Opening Balances

- **Scope:** GL Account Mapping, Financial Accounts, Shared Bank Accounts, Opening Balance Batches.
- **Automated Evidence:** 100% PASS (`AccountMappingTest`, `SharedBankAccountTest`, `BranchCashLedgerTest`, `OpeningBalanceTest`).
- **Manual Browser UAT:** PASS (`PHASE4_BROWSER_UAT_EVIDENCE.md`: Scenarios A & B passed on QA server `127.0.0.1:8020` with JV-2026-00001 and JV-2026-00002).
- **Client Approval:** **PENDING CLIENT DECISION** (Real opening balance figures per branch).
- **Post-UAT Changes:** Shared Bank Account scope (`organization`) added. Requires verification under multi-branch UAT.

### Phase 4: Journals, Approvals, General Ledger, Trial Balance

- **Scope:** Journal Engine (JV/CV), Reversal Workflow, Draft Discarding, Maker-Checker, General Ledger, Trial Balance Carry-Forward.
- **Automated Evidence:** 100% PASS (`JournalEngineTest`, `JournalReversalWorkflowTest`, `DraftEditorApprovalTest`).
- **Manual Browser UAT:** PASS (`UAT_EXECUTION_REPORT.md`: UAT-04, UAT-06).
- **Client Approval:** Approved.
- **Post-UAT Changes:** Maker-checker hardened to disallow users who edited drafts from approving (`DraftEditorApprovalTest`).

### Phase 5: Receipts, Payments, Expenses, Petty Cash

- **Scope:** Cash/Bank Receipts, Printable Receipts, Unified Payments, Director Threshold (> PKR 150,000), Legacy Paid Expenses, Accrued Payable Obligations.
- **Automated Evidence:** 100% PASS (`OperationalFinanceTest`, `FinancialAuthorizationTest`, `UnifiedPaymentTest`, `UnifiedPaymentSourcesTest`, `PaymentsHistoryTest`, `PaymentsRegisterAuditTest`).
- **Manual Browser UAT:** **Progressed through Step 385**. Historical `UAT-07` passed; Unified Payments manual UAT verified in browser.
- **Client Approval:** **PENDING CLIENT DECISION** (Formal Director appointment via CLI).
- **Post-UAT Changes:** Complete unification of outgoing payments into Unified Payments; legacy Paid Expenses added to history and register; accrued expenses isolated to `PayableObligation`.

### Phase 6: Purchasing

- **Scope:** Encrypted Vendor Directory, Purchase Orders, Purchase Bills, Overbilling Guards, Payables Aging, Posted Purchase Bill Reversal UI, Reversed Bill Outstanding Correction, Cancel Draft Purchase Bill with Mandatory Reason & Audit Trail, PO Reservation Release on Cancelled Draft, Dynamic Purchase Bill Line Management (Add/Remove), Rejected Bill Balance & Exception Status Integrity, Fully Billed PO Controls, Vendor Payment Posting with Long Narration Column Boundary Safety, Cancelled Purchase Order Billing Authority Lock & UI Display Integrity.
- **Automated Evidence:** 100% PASS (Focused suites passing: `VendorPaymentPostingTest`, `PurchaseBillCancelDraftTest`, `PurchaseBillReversalTest`, `PurchaseBillDebitAccountEligibilityTest`, `PurchaseBillMakerCheckerTest`, `PurchaseBillLineManagementTest`, `PurchaseBillRejectedIntegrityTest`, `PurchaseOrderBillingControlsTest`, `PurchaseOrderCancelledDisplayTest`, `VendorPaymentBillSelectionTest`; 71 passed across 8 related procurement suites, 1,042/1,043 full regression baseline).
- **Manual Browser UAT:** **PASS (Synthetic Browser UAT — Steps 44–58, 6A-19A & 6A-28A Documented)**. Comprehensive synthetic browser UAT verified live across the complete Procurement / Purchase Order / Purchase Bill / Vendor Payment lifecycle:
    - **Historical Bill Reversal & Draft Cancellation (Steps 44–58):**
        - `DEMO-BILL-001` (PKR 12,000, Shahrah-e-Faisal branch): Posted bill partially paid, payment reversed, bill successfully reversed (`PB-2026-00002` and `PB-2026-00003` cross-linked; active outstanding PKR 0 "(Reversed)").
        - `DEMO-CANCEL-001` (PKR 1,000, Shahrah-e-Faisal branch): Successfully cancelled at Draft stage with mandatory reason and audit entry (`purchase_bills.cancelled`); active outstanding PKR 0, zero GL effect, linked PO reservation released.
    - **End-to-End Procurement Lifecycle (31 October 2026, Shahrah-e-Faisal):**
        - **Purchase Order Workflow:** `PO-2026-00001` for `DEMO ABC Stationery Supplier`, PKR 1,000.00 (5 units @ PKR 200.00). Created and submitted by Admin, independently approved by `TEST Approver`, issued by Admin.
        - **Excess Bill Rejection & PO Balance Restoration:** Bill `UAT-BILL-PO-001` (Purchase Bill #5, PKR 1,200.00 against PKR 1,000.00 PO with overbilling exception) returned/rejected; correctly excluded from billed totals, preserving historical exception display while restoring PO remaining value to PKR 1,000.00 (5 units).
        - **Dynamic Line Editing & Purchase Bill Posting:** Bill `UAT-BILL-PO-002` (Purchase Bill #6, PKR 1,000.00). Browser UAT verified dynamic Add/Remove (×) bill lines and row re-indexing; bill approved and posted as `PB-2026-00004` (Journal #58):
            - Debit `53209 — Office Stationery Expense`: PKR 1,000.00
            - Credit `21101 — Trade Creditors / Suppliers`: PKR 1,000.00
        - **Vendor Payment Disbursement & Journal Engine Posting:** Vendor Payment #28 (`UAT-VPAY-PO002-001`, PKR 1,000.00) created and submitted by Admin, approved by `TEST Approver`, marked as disbursed by Admin, and posted to Journal Engine as `BP-2026-00021` (Journal #61):
            - Debit `21101 — Trade Creditors / Suppliers`: PKR 1,000.00
            - Credit `11203 — Bank - Rehab Centre Account` (MCB Bank Account): PKR 1,000.00
            - Source narration (311 characters) 100% preserved on payment source record and journal header; concise line descriptions generated within 255-character database limit with audit traceability (`[Ref: UAT-VPAY-PO002-001]`).
        - **Financial Balances & General Ledger Verification:**
            - Purchase Bill #6 active outstanding balance reduced to PKR 0.00.
            - MCB Bank posted balance reflected disbursement, decreasing from PKR 648,500.00 to PKR 647,500.00.
            - Trade Creditors GL (`21101`) verified: opening balance PKR 76,300.00 Credit, PKR 1,000.00 credit (Bill #6), PKR 1,000.00 debit (Payment #28), closing balance restored to PKR 76,300.00 Credit.
        - **PO Fully Billed State, Closure & Audit Trail:**
            - `PO-2026-00001` automatically transitioned to "Fully Billed" with PKR 0.00 / 0 quantity remaining; bill creation disabled; closed by Admin with Closure Audit Entry #812 (`purchase_orders.closed`, Admin, 31 Oct 2026 13:53:41, billed PKR 1,000.00; approval history records `Issued -> Closed`). UI locked against further workflow actions.
    - **Purchase Order Cancellation & Non-Billable UI Integrity (`PO-2026-00002` — 31 October 2026):**
        - **Order Details & Commercial Terms:** `PO-2026-00002` (ID #2) for `DEMO ABC Stationery Supplier`, Shahrah-e-Faisal branch, original order total PKR 400.00 (2 units @ PKR 200.00).
        - **Workflow Lifecycle:** Draft → Submitted (Admin) → Approved (`TEST Approver`) → Issued (Admin) → Cancelled (Admin with recorded cancellation reason).
        - **Cancellation State & Audit Trail:** Final status permanently marked `Cancelled`. Audit Entry #817 logged (`purchase_orders.cancelled`, 31 October 2026, 14:06:51, Admin); full approval history and cancellation reason preserved.
        - **KPI Cards & Non-Billable Balances:**
            - Order Total: PKR 400.00
            - Billed Amount: PKR 0.00
            - Available for Billing: PKR 0.00 (historical unbilled amounts no longer misleadingly presented as active billing authority)
            - Historical Unbilled at Cancellation: PKR 400.00
        - **Order Lines Table Display:** Column header dynamically labeled `Unbilled Qty at Cancellation`; line 1 clearly displays `2 pcs` with status subtext `Not currently billable`.
        - **Linked Bills & Billing Authority Guard:** Zero purchase bills linked. Empty linked bills section displays: _"No purchase bills were created before cancellation. Billing is unavailable for cancelled purchase orders."_
        - **UI & Controller Enforcement:** "Create bill from PO" button hidden on show page; direct create route URL (`/purchase-bills/create?purchase_order=2`) returns HTTP 403 Forbidden; backend validation rejects unauthorized bill creation.
        - **Data & Model Integrity:** Stored calculations, PO total, billed amount, and remaining amount preserved in database without mutation.
- **Pending Observations & Client Prerequisites:**
    1. **Synthetic vs Live Procurement:** UAT executed successfully on synthetic DEMO data and test vendor; live procurement with commercial supplier terms, actual delivery receipts, and genuine vendor tax invoices remains an operational phase.
    2. **External Bank Transfer Execution:** Vendor Payment #28 posted within the accounting software; actual commercial banking transfer execution (cheque / online portal) remains an external treasury task.
    3. **Formal Client Signoff:** Formal stakeholder acceptance of the procurement authorization matrix and closure rules.
- **Client Approval:** **Internally Approved Design (Formal Client Signoff Pending)**. Synthetic browser UAT complete; live commercial procurement rollout and formal client signoff remain pending.
- **Post-UAT Changes:**
    - Added secure Posted Purchase Bill Reversal UI with period selection, date validation, and payment dependency checks.
    - Fixed reversed purchase bill outstanding calculation and display.
    - Added Cancel Draft Purchase Bill workflow with mandatory reason (5–2000 chars), audit logging, and `purchase_bills.cancel` permission.
    - Updated Purchase Order `activeBills()` and `billedQuantity()` to exclude cancelled and rejected bills.
    - Added dynamic Remove (×) button on Purchase Bill create form with row re-indexing and 1-line minimum constraint.
    - Fixed Rejected Purchase Bill exception badge and PO remaining balance restoration.
    - Implemented Fully Billed badge and action guard on Purchase Orders to prevent duplicate billing.
    - Resolved `journal_lines.description` column boundary bug (HTTP 500) by safely generating 255-char line descriptions with reference traceability while preserving full 311+ char source narration.
    - Corrected Cancelled Purchase Order display to prevent misleading billing authority: added `availableForBillingAmount()` model method returning PKR 0.00 for cancelled status; updated KPI cards to show Available for Billing PKR 0.00 and Historical Unbilled at Cancellation PKR 400.00; updated lines table to display "Unbilled Qty at Cancellation" (Not currently billable); updated empty bills section with cancellation notice; and preserved stored database totals without mutation.

### Phase 7: Donations & Funds

- **Scope:** Donation Categories, Donation Receipts (DR), Printable Acknowledgment Receipts, Fund Accounting & Restricted Fund Enforcement.
- **Automated Evidence:** 100% PASS (14 tests in `OperationalFinanceTest`, 32 tests across `FundAccountingTest` and `TransactionPostButtonVisibilityTest`).
- **Manual Browser UAT:** **IN PROGRESS (General Donation PASS — Step 7A-17; Restricted Drafts & Validation PASS — Step 7B-08; Restricted Posting Pending Policy Approval)**.
    - **Verified General Donation Evidence (Step 7A-17 — 31 October 2026):**
        - **Record & Entity:** Operational Transaction #29, Reference `UAT-DON-GEN-001`, Branch: Shahrah-e-Faisal.
        - **Donor & Category:** Donor: DEMO UAT Donor, Category: General Donation, Income GL: 43101 General Donations.
        - **Fund & Financial Account:** Fund: `GEN — General Fund` (ID 1), Bank: MCB Bank Account (GL 11203).
        - **Amount & Status Progression:** Amount PKR 5,000.00. Created at Draft (zero GL balance impact, `journal_entry_id: null`). Posted directly by Admin as authorized by `donations.post` permission. Final Status: `Posted`.
        - **Journal Entry:** `DR-2026-00001` (Journal #62) generated:
            - Debit: 11203 MCB Bank Account — PKR 5,000.00 (Fund: GEN)
            - Credit: 43101 General Donations — PKR 5,000.00 (Fund: GEN)
            - Total Debit = Total Credit = PKR 5,000.00 (Balanced entry, zero variance).
        - **Bank & Register Verification:** MCB Bank Account posted balance updated to PKR 652,500.00. Entry verified in Bank Book and Donation Register.
        - **Fund-Wise Reporting:** Fund-wise Income & Expenditure report verified for selected date and Shahrah-e-Faisal branch: GEN donation income PKR 5,000.00, expenses PKR 0.00.
        - **Audit Trail:** Immutable Audit Entry #821 recorded for event `donations.posted` with actor, timestamp, branch, and metadata.
        - **Printable Acknowledgment:** `/finance/transaction/29/acknowledgment` verified in Chrome Print Preview — generates a single portrait page with FRC logo, organisation name, receipt title, donor, date, amount, category, branch, mode, reference; internal UI headings ("ACCOUNTING WORKSPACE" and duplicate title) suppressed via `@media print` (`d-print-none`).
    - **Verified Restricted Donation Evidence (Step 7B-08 — 31 October 2026):**
        - **Donation #30 (Zakat Restricted Draft):**
            - Category: Zakat, Income GL: 43102 (Zakat / Charity Donations), Fund: `ZKT — Zakat / Charity Fund` (ID 3), Amount: PKR 2,000.00.
            - Status: `Draft`, Reference: `UAT-DON-ZKT-001`, Bank: MCB Bank Account (GL 11203).
            - No posted journal entry created (`journal_entry_id: null`), zero financial statement impact.
        - **Donation #31 (Project-Specific Restricted Draft):**
            - Category: New FRC Project Donation, Income GL: 43105 (New FRC Project Donations), Fund: `DNR — Donor-Restricted Fund` (ID 2), Amount: PKR 3,000.00.
            - Status: `Draft`, Reference: `UAT-DON-PROJECT-001`, Bank: MCB Bank Account (GL 11203).
            - No posted journal entry created (`journal_entry_id: null`), zero financial statement impact.
        - **Negative Validation Tests (Browser Verified):**
            - Incompatible Fund/Category: General Donation with `ZKT` restricted fund rejected by backend validator with: _"Restricted fund ZKT (Zakat / Charity Fund) can only receive Zakat donations. It cannot be selected for General Donation."_
            - Grant Fund Protection: General Donation with `GRT` contractual grant fund rejected with: _"Grant project fund GRT is reserved for contractual grants. Donations cannot be allocated to grant funds."_
        - **Default Fund UI Messaging (Browser Verified):**
            - Form `/finance/donation/create` displays `Use category default (GEN — General Fund)` when General Donation is selected.
            - Selecting Zakat or New FRC Project Donation dynamically updates option 0 to display `No default fund (select a fund or leave unallocated)`, eliminating misleading messaging and prompting explicit fund selection.
        - **Fund-Wise I&E Verification (Shahrah-e-Faisal, 31 October 2026):**
            - Both `ZKT` and `DNR` display zero posted income and zero expenditure; draft donations #30 and #31 are correctly excluded from posted fund totals.
        - **Restricted Fund Attribution Investigation:**
            - Confirmed that missing fund attribution currently posts under "No fund" on fund-wise statements without increasing restricted fund balances.
            - Confirmed that `Fund` model architecture natively supports hierarchical project sub-funds via `parent_id` (e.g. `DNR-PROJECT-1` under parent `DNR`).
            - Confirmed that no database fund mappings or category defaults were mutated during UAT investigation.
    - **Defects Investigated & Resolved (8 Defect Fixes Verified):**
        1. **Restricted Funds List Display:** Corrected misleading "Any" display under permitted charge ledgers on `/funds` table when no ledgers were configured.
        2. **Restricted Fund Form Guidance:** Reconciled contradictory helper text on `/funds/{id}/edit` with backend deny-by-default enforcement for restricted funds.
        3. **Permitted Charge Ledger Selector Scope:** Filtered UI selector and enforced backend validation on fund update/create requests so that cash, petty cash, bank, receivables, and other non-charge accounts cannot be selected as permitted charge ledgers (only expense and eligible capital asset accounts allowed).
        4. **Category Default Fund Auto-Selection:** Fixed `/finance/donation/create` so category's configured default fund (GEN for General Donation) is visually auto-selected on form load and category selection without overriding manual user adjustments.
        5. **Category / Fund Incompatibility Guards:** Added validation checks to reject inappropriate category/fund combinations (e.g., General Donation with ZKT restricted fund, donations to contractual grant funds).
        6. **Donation Detail Screen Information:** Eager-loaded `donationCategory.incomeAccount` and displayed Donation Category and mapped Income GL (43101) alongside Fund and Bank on `/finance/transaction/{id}` detail view.
        7. **Print Layout Heading Suppression:** Suppressed duplicate internal workspace header and title in print media on `/finance/transaction/{id}/acknowledgment` using layout `@yield('page-header-class')` and `d-print-none`.
        8. **Donation Create Form Default Fund Option Clarification:** Replaced misleading static "Use the donation category default fund" option with dynamic label showing category's configured default fund or `No default fund (select a fund or leave unallocated)`.
    - **Client-Confirmed Policy Decisions (CR-2026-006 Implemented — 31 October 2026):**
        - **Policy 1 — Mandatory ZKT:** Zakat donations must use the ZKT — Zakat / Charity Fund. Enforced server-side at create and post boundaries. Category Zakat preselects ZKT automatically.
        - **Policy 2 — Project-Specific Funds:** Every New FRC Project Donation must use an active child fund under parent DNR. Generic parent DNR alone is rejected server-side at create and post. Finance Manager / users holding `funds.manage` authorized to create project child funds. Historical draft #31 with parent DNR safely preserved and prevented from posting until corrected.
        - **Policy 3 — Restricted Expense Ledger:** GL 52201 (Therapy Materials & Consumables) approved as a temporary synthetic UAT allow-case on dedicated UAT restricted funds; deny-by-default strictly preserved for all other unconfigured restricted charges.
        - **Policy 4 — Donation Workflow:** Retained current Draft → Authorized Posting workflow with `donations.post` permission and branch authorization. No Maker-Checker required for receipts.
        - **Policy 5 — Fund Compatibility:** General Donation → ZKT rejected; General Donation → GRT rejected; General Donation → DNR/project child fund requires attached donor-written restriction; General Donation → GEN unrestricted.
        - **Policy 6 — Default Funds:** General Donation (GL 43101) → GEN; Zakat (GL 43102) → ZKT; New FRC Project Donation (GL 43105) → explicitly selected DNR child fund (no generic parent DNR default).
    - **Historical No Fund PKR 16,000 Investigation (Step 7B-29 — 2 November 2026):**
        - Traced exact source lines contributing to the PKR 16,000 "No fund" expenditure on `/fund-reports/balance-summary`.
        - Confirmed composition: 6 historical UAT general expenses from Phases 2–6 (Journals #2, #14, #19, #49, #56, #58) totaling PKR 16,000, plus 15 netting reversal pairs (PKR 0 net impact).
        - Verified that zero restricted donations or restricted project expenses were lost into No Fund.
        - Verified that report engine calculation is mathematically accurate; No Fund expenditure represents historical transactions recorded prior to fund allocation enforcement.
    - **Option B Implementation & Full Gap Closure (Steps 7B-30 & 7B-30B / CR-2026-008 — 2 November 2026):**
        - **Approved Rule:** Future ordinary unrestricted operating expenses default to `GEN — General Fund` to prevent unintentional accumulation under `No Fund`.
        - **UI Preselection:** Preselected `GEN` on operational expense and petty cash creation form (`/finance/transactions/create?type=expense|petty_cash`), direct payments (`/finance/payments/create`), purchase bills (`/purchase-bills/create`), and clear labeling on manual journals (`/journals/_form`).
        - **Backend Fallback:** Enforced in `OperationalTransactionService::applyFund()` and `post()`, `PurchaseBillService::create()`, `update()`, and `post()`, `PayrollRunService::createDraft()` and `post()`, and `JournalWorkflowService::replaceLines()`.
        - **Remaining Gap Closures (Step 7B-30B):**
            1. _Purchase Bills:_ Additive migration `2026_11_02_000001_add_fund_id_to_purchase_bills_and_payroll_runs_tables` added nullable `fund_id` to `purchase_bills` and `purchase_bill_lines`. Form preselects GEN, backend defaults omitted fund to GEN, validates restricted funds, attributes expense debits to GEN, and keeps AP liability unfunded.
            2. _Payroll Runs:_ Additive migration added nullable `fund_id` to `payroll_runs`. Newly created runs default to GEN, salary expense debits are attributed to GEN while net salary payable and deduction liabilities retain null fund. Historical Payroll Run #1 (`SV-2026-00001`) preserved completely untouched.
            3. _Manual Journals:_ Eligible expense debits without fund auto-default to GEN; balance-sheet lines (assets, liabilities, equity, clearing) and credit lines retain null fund; explicit restricted fund validation enforced.
        - **Restricted Funds Preserved:** Explicit restricted fund selection (e.g. `DNR-UAT1`) is preserved without replacement; permitted GL restrictions are strictly enforced across all modules.
        - **Donation Policy Preserved:** General Donation defaults to GEN; Zakat requires mandatory explicit ZKT; Project Donation requires active DNR child fund; restricted general donation requires written document attachment.
        - **Zero Historical Backfill:** Historical posted journals, historical transactions, and the historical `No Fund` PKR 16,000 balance remain completely untouched.
        - **Automated QA:** 100% PASS (6 tests in `OptionBRemainingGapsTest`, 7 tests in `DefaultGenOperatingExpenseFundTest`, 47 tests in `PurchaseBillTest`, 34 tests in `PayrollTest`, 23 tests in `JournalEngineTest`, 29 tests in `FundAccountingTest`).
- **Client Approval:** **Internally Approved Design for UAT (Formal Client Signoff Pending)**.
- **Outstanding Dependencies:** Manual browser retest of Option B full expense workflows, and formal client signoff on Option B policy. Separate tracking review of Zakat vs General Charity (GL 43102 naming) submitted for client decision.

### Phase 8: Bank Reconciliation & Petty Cash Imprest

- **Scope:** Bank Statement CSV Parser, Automated/Manual Reconciliation, Reversal Lock on Reconciled Journals, Branch Imprest Floats, Replenishment.
- **Automated Evidence:** 100% PASS (28 tests in `BankReconciliationTest`, 15 tests in `SharedBankAccountTest`, 6 tests in `PettyCashImprestTest`).
- **Manual Browser UAT:** **PASS (Synthetic Browser UAT — Steps 78AR & 79P Documented)**. Comprehensive synthetic browser UAT verified live for both Bank Reconciliation and Petty Cash Imprest workflows:
    - **Bank Reconciliation (PASS — Step 78AR Documented):** Comprehensive end-to-end synthetic browser UAT verified live:
        - **Reconciliation Target:** Reconciliation #3 for `MCB Bank Account — All Branches Shared` (Custodian Branch: Shahrah-e-Faisal), imported statement dated 27 October 2026.
        - **Financial Balances & Zero Difference:**
            - Bank Statement Closing Balance: PKR 649,400.00
            - Bank Book Balance: PKR 649,400.00
            - Reconciliation Difference: PKR 0.00 (Zero variance preserved).
        - **Cleared & Matched Entries:**
            - Opening balance journal `JV-2026-00001` (PKR 650,000.00) verified as cleared brought forward with audit justification.
            - Statement withdrawal PKR 500.00 matched to contra voucher `CV-2026-00001`.
            - Statement withdrawal PKR 100.00 matched to bank payment `BP-2026-00019` (advance disbursement).
        - **Statement Ignore Workflow & Audit Trail:**
            - Obsolete synthetic statement line PKR 100 (`P5-UAT-MCB-SHARED-001`, legacy unreversed book match attempt) ignored with mandatory written reason.
            - Audit Entry #759 logged: `bank_reconciliation.line_ignored` with actor (Admin), timestamp, reconciliation ID (#3), statement line ID (1), bank account (MCB Bank Account), reference (`P5-UAT-MCB-SHARED-001`), amount (100.00), description, and verified written justification.
        - **Defects Resolved & Browser Retested:**
            1. _Reversed Journal Matching Candidate Bug:_ Excluded reversed journals (e.g. `BR-2026-00003`) and reversal vouchers (`BR-2026-00004`) from auto-match and manual dropdown candidate queries; only currently posted, unreversed book entries appear.
            2. _Statement Date/Balance Auto-Fill Bug:_ Selecting an imported statement on `/bank-reconciliation/create` reliably auto-populates the statement period end date and exact closing balance; resets appropriately if bank account changes.
            3. _Shared-Bank TEST Approver 403 Authorization Blocker:_ Resolved authorization logic in `ReconciliationService::authorizeAccount()` and `BankReconciliationController::bankAccounts()` so custodian branch approvers (`TEST Approver`) can view, list, and approve shared bank reconciliations while strictly retaining centralized preparation (`branches.view_all`), cross-branch isolation (unauthorized branches receive 403), and maker-checker segregation.
        - **Maker-Checker & Approval Execution:**
            - Prepared and submitted by Admin (Maker).
            - Maker-checker strictly prevented Admin from approving the submitted reconciliation.
            - Independently reviewed, approved, and locked by `TEST Approver` (Checker) on 29 October 2026 at 15:29:28.
            - UI status transitioned to `Approved` and locked against post-approval modifications.
        - **Approval Audit Trail:**
            - Audit Entry #763 logged: `bank_reconciliation.approved` with actor (`TEST Approver`), timestamp, reconciliation ID (#3), and zero-difference financial figures (`statement_balance: 649400.00`, `book_balance: 649400.00`, `difference: 0.00`).
    - **Petty Cash Imprest Floats & Replenishment (PASS — Step 79P Documented):** Comprehensive synthetic browser UAT verified live:
        - **Branch & Float Configuration:** Branch Shahrah-e-Faisal; Imprest Float #1 of PKR 15,000.00 assigned to custodian `P6 UAT Petty Cash Custodian`.
        - **Ledger Mapping:** Linked to GL `11104 — Petty Cash - Rehab Centre` (pending client master-data naming/ownership confirmation for Shahrah-e-Faisal vs Rehab Centre).
        - **Expense Disbursement:** Verified via Unified Payments with Petty Cash source, branch account, and expense GL selection; Expense `CP-2026-00010` posted as Journal #49 (Debit Electricity `53102` PKR 500 / Credit Petty Cash `11104` PKR 500).
        - **Replenishment Workflow & Audit:**
            - Replenishment #1 initiated for PKR 500 covering one voucher; Audit Entry #677 logged: `imprest.replenishment_requested` by Admin for PKR 500, linking Journal ID 50.
            - Generated Contra Voucher `CV-2026-00001` (Journal #50): Debit Petty Cash `11104` PKR 500 / Credit MCB Bank Account `11203` PKR 500.
            - Journal #50 4-eye lifecycle audit verified: Created by Admin (27 Oct 2026 17:00:56), Submitted by Admin (17:04:16), Approved by `TEST Approver` (17:05:01), Posted by `TEST Accountant` (17:08:16).
        - **Imprest Statement & Balance Integrity:** Statement reflects initial float, expenses, historical replenishments and reversal records, with closing balance restored to full float amount of PKR 15,000.00.
        - **Reconciliation & Reversal Protection:** Replenishment Journal #50 bank credit line was matched and cleared in approved Bank Reconciliation #3, establishing end-to-end integration and protecting Journal #50 from direct post-reconciliation reversal.
- **Pending Observations & Client Prerequisites:**
    1. **Commercial Bank Statement Rollout:** Current UAT verified via synthetic CSV statement; real-world live commercial bank statement imports and formats (e.g. MT940 / commercial CSV) require production validation.
    2. **External Bank Settlement Reconciliation:** Verification of live bank clearing timing vs book timing remains an operational client responsibility.
    3. **Master Data Ledger Naming Confirmation:** Shahrah-e-Faisal / Rehab Centre GL account naming and branch ownership confirmation for GL `11104 — Petty Cash - Rehab Centre`.
    4. **Client Signoff:** Formal stakeholder signoff on shared account custodian branch ownership rules and imprest policies.
- **Client Approval:** **Internally Approved Design (Formal Client Signoff Pending)**. Synthetic browser UAT complete; live commercial bank rollout, external settlement verification, and formal client signoff remain pending.
- **Post-UAT Changes:** Resolved reversed journal candidate filtering, create-form statement auto-fill, mandatory ignore reason audit trail, and shared-bank custodian branch approval authorization.

### Phase 9: Fixed Assets & Depreciation

- **Scope:** Asset Register, Straight-Line Depreciation Schedule Preview, Monthly Posting, Policy Guards, Capital Asset Procurement Linkage.
- **Automated Evidence:** 100% PASS (`FixedAssetTest`, `AssetReportTest`, `PurchaseBillLineManagementTest`).
- **Manual Browser UAT:** PASS (`UAT_EXECUTION_REPORT.md`: UAT-11 confirmed posting is blocked without approved policy).
- **Step 9A-04A Enhancement (Purchase Bill Fund Preservation):** Resolved defect where editing a draft purchase bill with `fund_id = null` (e.g. capital asset acquisition under GL `12201 Furniture & Fixtures`) silently auto-selected and persisted `GEN — General Fund`. Corrected blade view fallback in `purchase-bills/create.blade.php`; verified explicit `None / Unassigned` fund preservation for capital assets, Option B GEN defaulting for operating expenses, and explicit restricted fund preservation. Automated regression tests passing. Documented safe Maker-Checker reversal & replacement protocol for Bill #8 (`UAT-BILL-FA-001`, Journal #73).
- **Step 9A-18 Enhancement (Asset Register As-Of Date Filter & Accounting Cutoff):** Resolved accounting cutoff defect in print-friendly Asset Register (`/fixed-assets/register`). Previously, the report displayed "As of [date]" based on `now()` while calculating lifetime accumulated depreciation without an as-of cutoff, causing November 30 depreciation (PKR 1,000, Journal #76) to appear when viewed on 06 November (disagreeing with General Ledger account `55102`). Added `as_of` date filter to `FixedAssetController::register` and UI form, updated `FixedAsset::accumulatedDepreciation($asOf)` and `netBookValue($asOf)` to respect cutoff dates, aligned journal entry transaction date query (`COALESCE(je.transaction_date, period.end_date) <= asOf`), excluded future-acquired assets, and preserved opening accumulated depreciation and reversal exclusions. Automated tests 100% PASS (44 tests in `FixedAssetTest` and `AssetReportTest`).
- **Step 9A-21G Verification (Missed-Period Exception Positive-Case Verification):** Verified controlled synthetic scenario in isolated automated test database. Verified that when an active eligible asset has a skipped month (January 2026) while a later period (February 2026) is posted for its branch, the report accurately flags the missed period with the exact straight-line monthly depreciation amount (`1,000.00`). Verified that ineligible assets (Draft, Retired, Fully Depreciated, and Future in-service dates) do NOT generate false exceptions. Verified that normal cases with all periods covered return zero exceptions. Confirmed pure read-only behavior with zero journal entries, runs, or database mutations. All UAT and production database records (`frc_accounting_software`, Asset `FA-000001`, Purchase Bill #9, Journal #76, Run #1) remain untouched. Automated tests 100% PASS (45 tests, 536 assertions).
- **Step 9A-22B Enhancement (Fixed Asset PDF Export Layout Correction):** Resolved visual defects in Fixed Asset PDF exports (`/reports/assets/*`). Identified that the horizontal header rule was drawn at `cursor + offset` without vertical padding, causing the separator line to slice through the numbers and text of the first data row. Fixed table row geometry in `ReportExporter::pdfRow` by adding explicit padding above text ascenders and below descenders (`moveDown($cellPadding + 6.0)` before text, `moveDown(...)` after text, and drawing rules at the bottom edge between rows). Replaced single-line truncation of explanatory notes with multi-line text wrapping (`wrap()` at 7.5 pt font size), improved header and metadata hierarchy/spacing (title at 13 pt bold, 16 pt moveDown), enabled `wrap_rows` for operational reports so long category names (`FUR-UAT-01 / DEMO UAT Furniture & Fixtures`) wrap cleanly, and formatted total rows with accounting double underlines. Automated tests 100% PASS (50 tests, 580 assertions).
- **Step 9A-26 Reconciliation (Fixed Assets & Depreciation End-to-End Reconciliation & Evidence Consolidation):**
    - **Asset Master (Asset #1 — `FA-000001`):** `DEMO UAT Office Furniture Set`, Category `FUR-UAT-01` (DEMO UAT Furniture & Fixtures), Branch `Shahrah-e-Faisal` (ID 1), Status `active`, In-service date `2026-11-05`, Useful life 60 months, Cost PKR 60,000.00, Residual value PKR 0.00, Opening Acc. Dep PKR 0.00. Vendor ID 2 (`DEMO ABC Stationery Supplier`), linked Purchase Bill ID 9 (`UAT-BILL-FA-001-CORRECTED`). GL Mappings: Asset `12201`, Acc. Dep `12502`, Dep Expense `55102`. Direct manual asset journals = 0.
    - **Purchase Bills & Payable Obligations:**
        - Bill #8 (`UAT-BILL-FA-001`, PKR 60,000, Fund GEN): Reversed via 4-eye workflow. Linked to original Journal #73 (`PB-2026-00006`, status `reversed`) and Reversal Journal #74 (`PB-2026-00007`, status `posted`). Outstanding amount = PKR 0.00.
        - Bill #9 (`UAT-BILL-FA-001-CORRECTED`, PKR 60,000, Fund `NULL` / No Fund): Linked to Journal #75 (`PB-2026-00008`, status `posted`). Outstanding payable = PKR 60,000.00. Zero duplicate liability; net trade creditors payable = PKR 60,000.00.
        - Linked operational payments = 0; Cash & Bank GL impact = PKR 0.00 (accounts 111xx/112xx untouched).
    - **General Ledger Reconciliation (as of 30 November 2026):**
        - GL `12201 — Furniture & Fixtures`: J#73 Dr 60,000 + J#74 Cr 60,000 + J#75 Dr 60,000 -> Net Debit PKR 60,000.00 (100% matched to Asset #1 Cost).
        - GL `21101 — Trade Creditors / Suppliers`: J#73 Cr 60,000 + J#74 Dr 60,000 + J#75 Cr 60,000 -> Net Credit PKR 60,000.00 (100% matched to Bill #9 outstanding).
        - GL `55102 — Depreciation - Furniture & Fixtures`: J#76 Dr 1,000 -> Net Debit PKR 1,000.00 (100% matched to November 2026 depreciation).
        - GL `12502 — Acc. Depreciation - Furniture & Fixtures`: J#76 Cr 1,000 -> Net Credit PKR 1,000.00 (100% matched to Asset #1 accumulated depreciation).
    - **Depreciation Run #1 (November 2026):**
        - Branch: Shahrah-e-Faisal (ID 1), Period: November 2026 (ID 11), Status `posted`, Amount PKR 1,000.00, Convention `full_month`.
        - Four-Eyes Audit Trail: Prepared/Created by Admin (ID 6) at 2026-11-06 17:36:30, Submitted by Admin (ID 6) at 2026-11-06 17:38:22, Approved by `TEST Approver` (ID 9) at 2026-11-06 17:38:38, Posted by Admin (ID 6) at 2026-11-06 17:40:44.
        - Journal #76 (`JV-2026-00010`, dated 2026-11-30, status `posted`).
        - Asset Line: Asset `FA-000001`, Amount PKR 1,000.00, `active_key = 1`, Accumulated Before PKR 0.00, Accumulated After PKR 1,000.00, Net Book Value After PKR 59,000.00.
    - **Date Cutoff & Reporting Integrity:**
        - As of 06 Nov 2026: Cost = PKR 60,000.00, Acc. Dep = PKR 0.00, NBV = PKR 60,000.00 (matches GL 55102 zero balance as of 06 Nov).
        - As of 30 Nov 2026: Cost = PKR 60,000.00, Acc. Dep = PKR 1,000.00, NBV = PKR 59,000.00 (matches GL 55102 and GL 12502 balances as of 30 Nov).
    - **Immutable Audit Trail:**
        - Audit #879: `fixed_assets.registered` (Asset #1, Cost 60k).
        - Audit #895: `fixed_assets.updated` (Linked vendor #2 and Bill #9).
        - Audit #896: `fixed_assets.activated` (Asset activated with policy approval).
        - Audit #901: `depreciation.posted` (Run #1, Journal #76, Voucher `JV-2026-00010`, PKR 1,000.00).
    - **Client Policy Prerequisites (Remaining Open):**
        - Formal approval of depreciation rates by asset category.
        - Formal policy decision on minimum capitalization threshold.
        - Formal client signoff on Phase 9 remains **PENDING**.
- **Client Approval:** **PENDING CLIENT DECISION** (Depreciation rates and capitalization minimum).

### Phase 10: Inventory

- **Scope:** Item Master, Stock In (Receive), Stock Out (Issue), Strict Original Issue Linked Stock Returns, Inter-Branch Transfers, Dual-Approval Adjustments (Non-GL quantity only).
- **Automated Evidence:** 100% PASS (44 tests across 3 suites: `StrictInventoryReturnTest`, `InventoryTest`, `InventoryReportTest`, 612 assertions).
- **Manual Browser UAT:** **PASS (Synthetic Steps 10A-01–10A-16 Documented)**. Comprehensive end-to-end synthetic browser UAT verified live on active database `frc_accounting_software`.
- **Step 10A-02 Enhancement (Strict Original Issue Linked Stock Return — CR-2026-012):**
    - Resolved internal control gap where stock returns were standalone positive movements allowing artificial stock inflation and bypassing the Maker-Checker Stock Adjustment workflow.
    - Added additive migration `2026_11_16_000001_add_issue_movement_id_to_inventory_movements_table` adding nullable foreign key `issue_movement_id` to `inventory_movements`.
    - Required `issue_movement_id` on new returns in `StoreInventoryMovementRequest` and `InventoryService::returnStock()`.
    - Dynamically loads eligible posted issues for selected item and location with remaining returnable quantity (`remainingReturnableQuantity() = abs(issue.quantity) - sum(returns.quantity)`).
    - Auto-populates read-only recipient from original issue to ensure 100% authenticity, eliminating unverified manual recipient text.
    - Enforces total returns against an issue never exceed issued quantity; supports partial returns and repeat returns with real-time remaining balance recalculation.
    - Concurrency-safe: row-level locking on issue movement (`lockForUpdate()`) prevents concurrent over-returning.
    - Preserves existing unlinked historical return records (`issue_movement_id` nullable).
    - Automated QA: 100% PASS across 13 dedicated scenarios in `StrictInventoryReturnTest`.
- **Step 10A-16 Reconciliation & Browser UAT Results (16 November 2026):**
    - **Item Master:** `ITM-UAT-MAT-001` (ID #1 — DEMO UAT Sensorimotor Therapy Mat). Category: Clinical Supplies. Unit of Measure: `pcs`.
    - **Physical Stock & Balances (`inventory_balances` table):**
        - Shahrah-e-Faisal (Branch ID 1, DEMO Central Therapy Store Location ID 1): **16.0000 pcs**.
        - Faisalabad (Branch ID 4, DEMO Rehab Therapy Store Location ID 9): **3.0000 pcs**.
        - Organization Total Stock: **19.0000 pcs**.
        - Mathematical Stock Variance: **0.0000** (Sum of posted movements = `25 - 8 + 2 + 2 - 5 + 5 - 2 = 19.0000 pcs`).
    - **General Ledger & Financial Isolation:**
        - Inventory-generated journal entries: **0**.
        - Inventory-generated GL debit/credit lines: **0**.
        - Cash / Bank balance impact: **PKR 0.00** (all financial accounts untouched).
        - Accounts Payable / Expense GL impact: **PKR 0.00**.
    - **Inter-Branch Transfer Integrity (Movements #5 & #6):**
        - Shared Transfer Group UUID: `0738f099-5f5b-4f01-8895-93812bfda892`.
        - Outgoing movement #5: `-5.0000 pcs` (Shahrah-e-Faisal, Location #1).
        - Incoming movement #6: `+5.0000 pcs` (Faisalabad, Location #9).
        - Total quantity conservation: **Net 0.0000 pcs** organization impact.
    - **Rejected Adjustment Balance Protection (Movement #8):**
        - Movement #8 (`-1.0000 pcs`, Shahrah-e-Faisal) rejected by Checker (`TEST Approver`). Status: `rejected`. Balance impact = **0.0000 pcs**.
    - **Immutable Audit Trail Verification:**
        - Audit #914: `inventory_movements.created` (Movement #1: Receipt +25 pcs).
        - Audit #915: `inventory_movements.created` (Movement #2: Issue -8 pcs).
        - Audit #916: `inventory_movements.created` (Movement #3: Return +2 pcs).
        - Audit #917: `inventory_movements.created` (Movement #4: Return +2 pcs).
        - Audit #918: `inventory_movements.created` (Movement #5: Transfer Out -5 pcs).
        - Audit #919: `inventory_movements.created` (Movement #6: Transfer In +5 pcs).
        - Audit #922: `inventory_movements.adjustment_requested` (Movement #7: Draft adjustment -2 pcs requested by Admin).
        - Audit #923: `inventory_movements.adjustment_approved` (Movement #7: Adjustment -2 pcs approved by TEST Approver, status posted).
        - Audit #924: `inventory_movements.adjustment_requested` (Movement #8: Draft adjustment -1 pcs requested by Admin).
        - Audit #925: `inventory_movements.adjustment_rejected` (Movement #8: Adjustment -1 pcs rejected by TEST Approver, status rejected).
- **User's Final Decision on Return Transactions & Deferred CR-2026-013:**
    - The user explicitly decided to retain both Return movements #3 (+2 pcs) and #4 (+2 pcs) as valid synthetic DEMO UAT transactions submitted manually by the user (not a software duplicate bug).
    - Accepted position: Original Issue #2 = 8 pcs, Return #3 = 2 pcs, Return #4 = 2 pcs, Total returned = 4 pcs, Remaining returnable = 4 pcs, Final organization stock = 19 pcs (Shahrah-e-Faisal 16 pcs, Faisalabad 3 pcs).
    - Movement #4 is NOT classified as an unresolved stock discrepancy and is NOT recommended for reversal; stock remains at 19 pcs.
    - Existing return reference reuse is accepted under current business design.
    - Proposed CR-2026-013 (Stock Return Duplicate-Reference Guard & Return Reversal Workflow) is recorded as **Deferred / Not Approved for Implementation by User**.
- **Comprehensive 19-Area UAT Evidence Breakdown & Verification Tiers:**
    1. _Item master creation & branch/location mapping:_ Created item `ITM-UAT-MAT-001` mapped to Clinical Supplies category and multiple branch locations. _(User-reported browser testing + Database verified)_
    2. _Opening stock verification:_ Initial stock balance verified at 0.0000 pcs prior to receipts. _(Automated test suite + Database verified)_
    3. _Direct receipt (Movement #1: +25 pcs):_ Receipt recorded at Shahrah-e-Faisal Central Therapy Store; balance increased to 25.0000 pcs. _(User-reported browser testing + Database verified, Audit #914)_
    4. _Direct issue (Movement #2: -8 pcs):_ Issued to therapist `DDEMO UAT Therapy Department` with reference `UAT-INV-ISS-001`; balance reduced to 17.0000 pcs. _(User-reported browser testing + Database verified, Audit #915)_
    5. _Stock return with original Issue dropdown selection (Movement #3: +2 pcs):_ Dynamically selected Issue #2 from dropdown showing 8 pcs returnable; balance increased to 19.0000 pcs. _(Screenshot-supported / live browser verified + Database verified, Audit #916)_
    6. _Read-only recipient auto-population from original Issue:_ Recipient field dynamically locked and populated with `DEMO UAT Therapy Department` from Issue #2, eliminating manual spoofing. _(Screenshot-supported / live browser verified)_
    7. _Repeat return against same Issue (Movement #4: +2 pcs):_ Selected Issue #2 again with updated remaining returnable balance (6 pcs); return recorded; balance increased to 21.0000 pcs. _(User-reported browser testing + Database verified, Audit #917)_
    8. _Return balance recalculation:_ Verified issue model calculation: `8.0000 issued - 4.0000 returned = 4.0000 remaining returnable`. _(Automated test suite + Database verified)_
    9. _Inter-branch transfer preparation:_ Source branch Shahrah-e-Faisal (Central Therapy Store) and destination branch Faisalabad (Rehab Therapy Store) configured for 5 pcs. _(User-reported browser testing)_
    10. _Inter-branch transfer execution (Movements #5 & #6):_ Movement #5 (-5 pcs) and Movement #6 (+5 pcs) created synchronously with shared transfer UUID `0738f099-5f5b-4f01-8895-93812bfda892`. _(User-reported browser testing + Database verified, Audits #918 & #919)_
    11. _Organization stock conservation across transfer:_ Organization total stock remained strictly conserved at 21.0000 pcs during transfer. _(Automated test suite + Database verified)_
    12. _Dual-approval stock adjustment request (Maker):_ Admin initiated draft adjustment request for Faisalabad (-2 pcs, Movement #7). _(User-reported browser testing + Database verified, Audit #922)_
    13. _Stock adjustment Checker approval:_ `TEST Approver` reviewed and approved adjustment #7; Movement #7 transitioned to `posted`; Faisalabad balance reduced from 5.0000 to 3.0000 pcs. _(User-reported browser testing + Database verified, Audit #923)_
    14. _Stock adjustment rejection scenario (Maker/Checker):_ Admin initiated draft adjustment (-1 pcs, Movement #8); `TEST Approver` rejected it; status transitioned to `rejected`; zero balance impact. _(User-reported browser testing + Database verified, Audits #924 & #925)_
    15. _Negative stock prevention:_ System rejects issues, transfers out, and adjustments exceeding current location balance. _(Automated test suite verified)_
    16. _Non-GL isolation:_ Confirmed 0 journal entries, 0 GL lines, and PKR 0 financial impact across all inventory activities. _(Automated test suite + Database verified)_
    17. _Maker-checker segregation of duties:_ Adjustments strictly require independent Checker review and approval. _(User-reported browser testing + Role-based UI guards verified)_
    18. _Location-wise stock balance display:_ `/inventory/balances` displays exact branch balances (Shahrah-e-Faisal: 16.0000 pcs, Faisalabad: 3.0000 pcs, Total: 19.0000 pcs). _(Screenshot-supported / live browser verified + Database verified)_
    19. _Inventory movement register and filter verification:_ `/inventory/movements` displays all 8 movements with functional filtering by movement type, branch, location, and date range. _(User-reported browser testing + Database verified)_
- **Minor Observation Recorded:**
    - Approved Faisalabad adjustment #7 reason text accidentally noted "Shahrah-e-Faisal" in the description text, although branch selection (Branch ID: 4, Location ID: 9 — DEMO Rehab Therapy Store) and resulting inventory balance updates were 100% correct.
- **Pending Controls & Security Observations:**
    1. _Backend Self-Approval Authorization Guard:_ Maker-checker segregation for stock adjustments is currently enforced via UI button/route role checks; direct backend enforcement preventing a Maker user holding Approver role from approving their own adjustment should be verified/hardened.
    2. _Cross-Branch Authorization:_ Direct backend API endpoint authorization preventing cross-branch unauthorized transfers or adjustments should be verified against forged branch IDs.
    3. _Client Policy on Inventory Valuation:_ Clarification on whether inventory will remain strictly non-GL quantity-only tracking, or if periodic valuation (FIFO, weighted average cost) and balance sheet integration (GL `12101 / 52101`) will be required in a future phase.
- **Client Approval:** **PENDING CLIENT DECISION** (Formal client signoff on Phase 10 inventory policies, valuation scope, and live physical count).

### Phase 11: Budgeting

- **Scope:** Budget Creation per Branch/Ledger, Multi-versioning, Revision Workflows, Maker-Checker Dual Approvals, Monthly Allocations, Server-Side Spread Helper, Budget vs Actual Reporting, Branch & Service Summaries, Budget Utilisation & Alerts.
- **Automated Evidence:** 100% PASS (40 tests across 2 suites: `BudgetTest` [38 tests], `BudgetScalabilityTest` [2 tests], 718 assertions).
- **Manual Browser UAT:** **PASS (Synthetic Steps 11A-01–11A-20 Documented)**. Comprehensive end-to-end synthetic browser UAT verified live on active database `frc_accounting_software`:
    - **Budget Master & Versions (`DEMO UAT 2026 Operating Budget — Shahrah-e-Faisal`):**
        - **Scope & Entity:** FY 2026 (ID: 1), Branch: Shahrah-e-Faisal (ID: 1), Service Scope: Whole branch (`service_id = null`, `service_scope = 'all'`).
        - **Version 1 (ID #1):** Created by Admin (`2026-11-17 14:11:51`, Audit #944), Submitted by Admin (`14:14:24`, Audit #946), Approved by `TEST Approver` (`14:16:47`, Audit #947). Initial allocation: PKR 12,000.00 (12 lines, PKR 1,000.00/month across Periods 1–12 on Ledger `53209 — Office Stationery Expense`). Status: `superseded` (`active_key = null`) upon Version 2 approval. _(Database & User-reported browser verified)_
        - **Version 2 (ID #2):** Controlled revision created from v1 by Admin (`14:20:35`, Audit #948), lines updated to PKR 1,500.00/month (total PKR 18,000.00, Audit #949), Submitted by Admin (`14:27:01`, Audit #950), Approved by `TEST Approver` (`14:27:48`, Audit #952). Status: `approved` (`active_key = '1'`). Revision reason fully recorded. _(Database & User-reported browser verified)_
    - **Reconciliation of Actual Expense (Ledger `53209 — Office Stationery Expense`):**
        - Code & Query Proof: `BudgetReportService::actuals()` queries `whereIn('journal_entries.status', ['posted', 'reversed'])`, ensuring reversal pairs net to zero exactly as in the General Ledger and Trial Balance.
        - Journal #39 (`PB-2026-00002`, Period 10, Oct 2026, status `reversed`): Debit PKR 12,000.00.
        - Journal #42 (`PB-2026-00003`, Period 10, Oct 2026, status `posted`): Credit PKR 12,000.00 (Reversal of #39). Net reversal impact = **PKR 0.00**.
        - Journal #58 (`PB-2026-00004`, Period 10, Oct 2026, status `posted`): Debit PKR 1,000.00 (Purchase Bill #6, `UAT-BILL-PO-002`).
        - Journal #67 (`PB-2026-00005`, Period 11, Nov 2026, status `posted`): Debit PKR 100.00 (Purchase Bill #7).
        - Total Net Actual Expense: **PKR 1,100.00** (Period 10: PKR 1,000.00 + Period 11: PKR 100.00). Variance vs UAT baseline = **0.0000**. _(Code & Database verified)_
    - **Financial Figures & Comparison (Version 2 as of 31 Dec 2026):**
        - Approved Budget (v2): **PKR 18,000.00**
        - Actual Posted GL Expense: **PKR 1,100.00**
        - Remaining Budget: **PKR 16,900.00** (`18,000.00 - 1,100.00`)
        - Variance (Actual − Budget): **PKR -16,900.00**
        - Utilisation Percentage: **6.11%** (`(1,100 * 100) / 18,000`)
        - PO Commitments Displayed: **PKR 0.00** (PO-2026-00001 status `closed`; PO-2026-00002 status `cancelled`; 0 unbilled quantity). _(Code, Database & Screenshot-verified)_
    - **General Ledger Isolation:**
        - Budget-generated journals: **0**.
        - Budget-generated GL lines: **0**.
        - Balance-sheet and cash/bank impact: **PKR 0.00**.
        - Max journal ID in database remains #76 (`JV-2026-00010` from Fixed Assets). _(Database verified)_
    - **Four-Eyes Maker-Checker Governance & Audit Trail:**
        - Maker: Admin (User ID: 6) created Budget #1 and revised Budget #2.
        - Checker: `TEST Approver` (User ID: 9, Role `Approver / Manager`) independently reviewed and approved both versions.
        - Self-Approval Guard: `BudgetService::assertNotMaker()` strictly blocks creator, submitter, and draft editors from approving or rejecting; UI replaces Approve button with status badge. _(Code & User-reported verified)_
        - Audit trail: 9 records in `budget_approvals` table (#1–#9) and 8 contiguous records in `audit_logs` table (#944, #946–#952) verified. _(Database verified)_
    - **Reporting & Export Verifications:**
        - `/budget-reports/versus-actual`: Displays v2 approved budget, correct figures, hierarchy view aggregates ledgers without double counting (`Total expenses (each ledger once)`), period detail table verified. _(Screenshot-verified / Live browser verified)_
        - `/budget-reports/branch-summary`: Displays Shahrah-e-Faisal approved budget vs empty state for non-budgeted branches. _(User-reported browser testing)_
        - `/budget-reports/service-summary`: Displays empty state for whole-branch budget. _(User-reported browser testing)_
        - `/budget-reports/utilisation`: Displays 0 flagged ledgers and 0 alerts, matching 6.11% clean status. _(User-reported browser testing)_
        - Export engine: CSV, Excel (XLSX), PDF, and Print layouts verified. _(Code & User-reported verified)_
- **Pending UAT Controls & Open Observations (Non-Defect):**
    1. _Live 80% Warning Threshold Scenario:_ Untested in live browser (to avoid generating artificial expenses in UAT DB; automated tests pass).
    2. _Live Over-100% Budget Overrun Scenario:_ Untested in live browser (automated tests pass; non-blocking behavior verified in code).
    3. _Branch Authorization Negative Browser Test:_ Backend `BranchAccess` verified in code and tests (HTTP 403); direct negative browser session with cross-branch user pending.
    4. _Service-Specific Approved Budget:_ Live UAT tested whole-branch budget (`service_scope = 'all'`); service-specific budget (`service_scope = 'service:X'`) pending live creation.
    5. _Fund/Grant-Wise Budgeting Scope:_ Not supported in schema (documented architectural limitation; see Client Change Register Section 4).
- **Client Approval:** **Technical Reconciliation Completed (Formal Client Signoff PENDING)**.

### Phase 12: Payroll

- **Scope:** Employee Profiles, Salary Structures, Staff Advances & Recovery, Payroll Runs, Period-End Accrual Posting Cutoff (`accounting_period.end_date`), Approved-Unposted Reopen Workflow, Individual & Batch Payslips, Salary Payments (Payroll & Unified Payments), As-Of Payroll/Advance Reporting, General Ledger Integration.
- **Automated Evidence:** 100% PASS across 5 focused suites under isolated SQLite `:memory:` (`PayrollCutoffControlTest` [8 tests, 89 assertions], `PayrollTest` [34 tests, 391 assertions], `StaffAdvanceTest` [16 tests, 226 assertions], `PayrollReportTest` [15 tests, 897 assertions], `UnifiedPaymentTest` [6 tests, 111 assertions] — total **79 passed, 0 failed, 1,714 assertions**; plus existing `PayrollImportTest` and `PayslipTest`). Covers period-end posting cutoff (`app.timezone`), closed-period locks, approved-unposted reopen with maker-checker reset, salary payment date guards across Payroll/Unified Payments/OperationalTransactionService, pre-accrual UI notice without `min > max` date picker, and GL `11401` as-of reconciliation.
- **Manual Browser UAT:** **Browser UAT substantially completed (Steps 77Z, 12A-01–12A-61 Documented) — formal client signoff PENDING**:
    - **Historical Baseline — Run #1 & `ADV-000001` (Steps 77Z & 12A-14):**
        - **Staff Advance #1 (`ADV-000001`, PKR 100, `UAT-EMP-001`):** Initial Payment #17 reversed (Journal #33 `reversed` Dr 100 / Journal #34 `posted` Cr 100, net 0); replacement Bank Payment #26 (`BP-2026-00019` / Journal #55, `2026-10-27`) posted Dr `11401` / Cr `11203` (MCB Bank Account).
        - **November 2026 Payroll Run #1 (Shahrah-e-Faisal):** Gross PKR 1,000, Advance Recovery PKR 100, Net PKR 900. Posted as `SV-2026-00001` (Journal #56, effective `2026-11-30`, processed `2026-10-27 22:02:55`, Dr `51103 — Administrative & Support Staff Salaries` PKR 1,000 / Cr `21201 — Salaries Payable` PKR 900 / Cr `11401 — Staff Advances` PKR 100).
        - **Salary Bank Payment #27 (`BP-2026-00020` / Journal #57, `2026-11-30`, PKR 900):** Dr `21201` / Cr `11203`; Run #1 transitioned to `paid` (Paid PKR 900.00, Outstanding PKR 0.00).
        - **Step 12A-14 Reconciliation:** Verified GL `11401` netting across `posted` + `reversed` journal statuses with zero variance.
    - **December 2026 Multi-Employee Run #2 & `ADV-000002` (Steps 12A-02–12A-59):**
        - **Staff Advance #2 (`ADV-000002`, PKR 500, `DEMO-PAY-002` / `DEMO UAT Admin Staff`):** Created/submitted by Admin (#6), approved by `TEST Approver` (#9), disbursed via Bank Payment #49 (`BP-2026-00022` / Journal #77, `2026-11-18`, Dr `11401` / Cr `11203` MCB).
        - **December 2026 Payroll Run #2 (Shahrah-e-Faisal):** 3 employees (`DEMO-PAY-001` Gross 12,000; `DEMO-PAY-002` Gross 8,000 − Advance 500 = Net 7,500; `UAT-EMP-001` Gross 1,000). Totals: Gross **PKR 21,000.00**, Deductions **PKR 500.00**, Net **PKR 20,500.00**. Approved by `TEST Approver` (#9) and posted pre-cutoff policy as `SV-2026-00002` (Journal #78, effective `2026-12-31`, processed `2026-11-18 15:51:24`, Dr `51103` Fund `GEN #1` PKR 21,000 / Cr `21201` PKR 20,500 / Cr `11401` PKR 500).
        - **Preserved State:** Run #2 remains `posted` with **0 linked payments**, **Paid PKR 0.00**, and **Outstanding PKR 20,500.00**. `ADV-000002` preserved intact (`settled` with original processing timestamp preserved; effective settlement derived from Journal #78 date `2026-12-31`).
    - **Future-Period Cutoff & Approved-Unposted Reopen Verification — Run #3 (Steps 12A-45–12A-59):**
        - **December 2026 Payroll Run #3 (Faisalabad, `DEMO-PAY-003`, Gross/Net PKR 1,000):** Prepared, validated, and submitted by Admin (#6), independently approved by `TEST Approver` (#9), posting blocked by future cutoff (`31 Dec 2026`), and reopened from `approved` to `draft` (`2026-11-19 15:27:43`, Audit #990) with mandatory reason.
        - **Verified State:** `status = draft`, `journal_entry_id = NULL` (zero accrual journals generated), and complete maker-checker reset (`validated_by = NULL`, `submitted_by = NULL`, `approved_by = NULL`, `posted_by = NULL`).
    - **Salary Payment Cutoff UX & Unified Payments Verification (Steps 12A-59 & 12A-61):**
        - **Payroll Run #2 Screen (`/payroll/runs/2`):** Confirmed before `31 Dec 2026` that `Create salary payment` and `#payModal`/`#payDate` are hidden (no conflicting `min > max` HTML picker) and the clear dynamic notice is displayed (_"Salary payment is not available yet. This payroll's accrual date is 31 Dec 2026. Salary payments can be created on or after that date."_).
        - **Step 12A-61 (Unified Payments Browser Verification):** On `/payments/create`, selecting `Salary payment (payroll run)` for Shahrah-e-Faisal confirmed no eligible payroll run was available; December Run #2 was excluded due to the future accrual cutoff (`31 Dec 2026`). Zero accidental journals or payments created (`Max Journal ID = 78`, `Max OperationalTransaction ID = 49`).
        - **Modal Account Filtering (Step 77Z / CR-2026-004):** Verified Bank vs Cash in Hand filtering, Petty Cash exclusion, dynamic reset on type switch, and backend validation.
    - **General Ledger & As-Of Subledger Reconciliation (Step 12A-59, `posted` + `reversed`):**
        - **Staff Advances GL `11401` vs `advances-outstanding` (`as_of` filter):**
            - `18 Nov 2026`: GL `PKR 600.00 Dr` = Subledger `PKR 600.00` (`ADV-000001` 100.00 Active + `ADV-000002` 500.00 Active) — Variance **0.00**.
            - `30 Nov 2026`: GL `PKR 500.00 Dr` = Subledger `PKR 500.00` (`ADV-000002` 500.00 Active) — Variance **0.00**.
            - `31 Dec 2026`: GL `PKR 0.00` = Subledger `PKR 0.00` (`0` open rows) — Variance **0.00**.
        - **Salaries Payable GL `21201`:** `PKR 55,000.00 Cr` (`18 Nov` & `30 Nov`), `PKR 75,500.00 Cr` (`31 Dec`, reflecting PKR 55,000 OB + PKR 20,500 unpaid Run #2 net).
        - **Admin & Support Salaries GL `51103`:** `PKR 0.00` (`18 Nov`), `PKR 1,000.00 Dr` (`30 Nov`), `PKR 22,000.00 Dr` (`31 Dec`).
        - **Bank - Rehab Centre Account GL `11203` (MCB):** `PKR 662,900.00 Dr` (`18 Nov`), `PKR 662,000.00 Dr` (`30 Nov` & `31 Dec`).
    - **Immutable Audit Trail Verification:** 41 central `audit_logs` records (`#592`–`#990`) verified across `payroll_run_history`, `staff_advance_history`, and operational payment records (#27, #49) with full Maker-Checker actor segregation (Admin #6, `TEST Approver` #9, `TEST Accountant` #7).
- **Pending / Untested UAT Items (NOT Marked PASS):**
    1. **Actual Salary Disbursement for Run #2 (PKR 20,500):** **PENDING** — intentionally blocked by future accrual cutoff until `31 Dec 2026`; Run #2 preserved unpaid.
    2. **Payroll Excel Import Execution (Browser UAT):** **NOT TESTED** in live browser (automated `PayrollImportTest` passes; manual upload/mapping/confirmation pending).
    3. **Untested Negative Browser Scenarios:** Direct forged POST for pre-accrual/future salary payments, closed-period payroll posting rejection in browser, and cross-branch unauthorized payroll access in browser remain **PENDING / NOT TESTED** in live browser (verified in automated tests).
    4. **Salaries Payable Opening Balance:** Existing `21201` opening credit balance of PKR 55,000 requires client source reconciliation.
    5. **Posted Payment Reversal Date Guards:** Separate review pending.
    6. **Formal Client Signoff:** **PENDING** (production salary structures, attendance/tax rules, external bank settlement).
- **Client Approval:** **Browser UAT substantially completed — formal client signoff PENDING**.
- **Post-UAT Changes:** CR-2026-004 (Bank/Cash account filtering & petty cash exclusion in salary payment modal) and CR-2026-014 (period-end payroll GL posting cutoff at `accounting_period.end_date`, approved-unposted reopen workflow, salary payment date guards & pre-accrual UX fix, Unified Payments pre-accrual exclusion, and journal-date-based as-of reporting).

### Phase 13: FRC API Integration

- **Scope:** Authenticated HTTP Sync with `frc-software-vs`, Branch & Service Master Mirror (`frc_branch_id`, `frc_service_id`), Enrollment & Payment Mirror (`frc_enrollments`, `frc_payments`), Sync History & Exceptions (`frc_sync_runs`, `frc_sync_exceptions`), Fee Settlement Mapping (`fee_settlement_mappings`), Service Revenue GL Mapping (`frc_services.revenue_account_id`), Cash/Accrual Fee Posting (`frc_fee_postings`), Reversal & Controlled Reposting Effective-Date Cutoff (`CR-2026-015`), and FRC Fee Reconciliation (`/frc-integration/reconciliation` & exports).
- **Automated Evidence (Isolated SQLite `:memory:` — Separate from Live Browser Verification):**
    - **100% PASS** across 6 focused suites: `FeeRepostEffectiveDateControlTest` (5 tests, 60 assertions), `FeePostingTest` (39 tests, 273 assertions), `FrcReconciliationTest` (7 tests), `FeeSettlementMappingTest` (12 tests) [combined 63 tests, 511 assertions], `FrcFinancialSyncTest` (36 tests, 343 assertions), and `JournalReversalWorkflowTest` (12 tests, 245 assertions) — total **111 tests passed, 0 failed, 1,099 assertions** (plus `FrcApiClientTest`).
    - Automated suites verify HTTP cursor sync, idempotency, `changed_after_posting` / `needs_review` protection, exception logging/resolution, accrual enrollment recognition, cash payment posting, reversal, controlled reposting effective-date validation (`<= today`, `>= latest reversal journal date`, open period/fiscal year, first-time override rejection, atomic mixed-batch rejection), RBAC permissions, and reconciliation calculations.
- **Manual Browser UAT & Final Database Reconciliation:** **Phase 13 — FRC API Integration: Core Browser UAT & Financial Reconciliation PASS; specified extended scenarios and formal client signoff PENDING**:
    - **Integration & Mirror Verification:**
        - **FRC API Check Connection:** Browser **PASS** (`services.frc.enabled = true`, `127.0.0.1:8001` configured, token server-side redacted).
        - **Master Data Alignment:** `6 / 6` branches mapped with `frc_branch_id` (`1`–`6`, all `publish`); `9 / 9` services mapped with `frc_service_id` (`1`–`9`, all `publish`).
        - **Mirrored Enrollments (`frc_enrollments`):** `6` active, `fully_paid` records on Shahrah-e-Faisal (`final_total = PKR 18,000.00`, `remaining_amount = PKR 0.00`).
        - **Mirrored Payments (`frc_payments`):** `7` paid records (`FRC-000001` through `FRC-000007`) on Shahrah-e-Faisal totaling **PKR 18,000.00** (Cash: 4 payments = **PKR 11,000.00**; Online/Bank: 3 payments [`card` PKR 2,000, `easypaisa` PKR 2,000, `bank_transfer` PKR 3,000] = **PKR 7,000.00**).
        - **Mirror Integrity & Sync History:** **Zero** unmapped payments (`unmapped = 0`), **zero** sync exceptions (`0` total, `0` open), and **6 completed historical sync runs** (`Runs #1–#4` full, `Runs #5–#6` incremental on `14 Oct 2026`, `failed = 0`).
    - **Fee Accounting & FRC Reconciliation:**
        - **Approved Accounting Basis:** `CASH` (`fees.accounting_basis = cash`, `fees.accounting_policy_approved = 1`).
        - **Fee Settlement Mappings (Shahrah-e-Faisal #1):**
            - `cash` → `FinAcc #1` (`Cash in Hand - Shahrah-e-Faisal` → GL `11102 — Cash in Hand - Rehab Centre`).
            - `card`, `easypaisa`, `bank_transfer` → shared `FinAcc #3` (`MCB Bank Account` → GL `11203 — Bank - Rehab Centre Account`).
        - **Service Revenue GL Mappings (`frc_services.revenue_account_id`):**
            - Therapy services (`Speech #1`, `Remedial #2`, `Occupational #3`, `Physiotherapy #4`, `Behavioral #5`, `Group #9`) → GL `42102 — Therapy Session Fees`.
            - `School Readiness Program (#6)` → GL `42105 — Day Programme Fees`.
            - `Parental Counselling (#8)` → GL `42104 — Counselling & Support Fees`.
        - **Posting & Reconciliation Totals (`frc_fee_postings` & `FrcReconciliationService`):**
            - **Active Fee Postings (`status = posted`):** `7` records totaling **PKR 18,000.00**.
            - **Historical Reversed Fee Posting (`status = reversed`):** `1` record (`FP #1`) totaling **PKR 3,000.00**.
            - **Unposted Eligible Payments:** `0` records (**PKR 0.00**).
            - **FRC Reconciliation Status:** **`RECONCILED`** (`difference_total = 0`, **PKR 0.00** difference across all 7 diagnostic categories).
    - **Journal Evidence (`JE #79`–`#87` / `FR-2026-00001`–`FR-2026-00009`):**
        - **`JE #79` / `FR-2026-00001` (`FP #1`, `source_key = frc_payment:1`):** Original `FRC-000001` (Physiotherapy, Cash, PKR 3,000.00) posting, effective date `2026-10-13` (Period #10), Dr `11102` PKR 3,000 / Cr `42102` PKR 3,000, status `reversed`.
        - **`JE #80` / `FR-2026-00002` (`reversal_of_id = 79`):** Reversing journal for `JE #79`, effective date `2026-11-19` (Period #11), Dr `42102` PKR 3,000 / Cr `11102` PKR 3,000, status `posted`.
        - **`JE #81`–`#86` / `FR-2026-00003` through `FR-2026-00008` (`FP #2`–`#7`):** Six remaining FRC payments posted on their original payment dates (`12–13 Oct 2026`, Period #10), totaling **PKR 15,000.00**, all status `posted`.
        - **`JE #87` / `FR-2026-00009` (`FP #8`, `source_key = frc_payment:1:r1`):** Controlled repost of `FRC-000001` (`CR-2026-015`), effective accounting date `2026-11-19` (Period #11) while preserving source `FrcPayment #1` `payment_date = 2026-10-13`, Dr `11102` PKR 3,000 / Cr `42102` PKR 3,000, status `posted`.
        - All **9 journals** are 100% balanced (`total_debit == total_credit == sum(lines)`), and all historical journals (`JE #79`, `JE #80`) and source records remain immutable.
    - **GL Cutoff Reconciliation (`posted` + `reversed` journals by effective `transaction_date`):**
        - **As of `31 Oct 2026` AND as of `19 Nov 2026`:**
            - **`11102 — Cash in Hand - Rehab Centre`:** **PKR 93,800.00 Dr** (`31 Oct`: Dr 100,350 / Cr 6,550; `19 Nov`: Dr 103,350 / Cr 9,550).
            - **`42102 — Therapy Session Fees`:** **PKR 13,000.00 Cr** (`31 Oct`: Dr 0 / Cr 13,000; `19 Nov`: Dr 3,000 / Cr 16,000).
            - **`42105 — Day Programme Fees`:** **PKR 5,000.00 Cr** (`31 Oct` & `19 Nov`: Dr 0 / Cr 5,000).
            - **`42108 — General FRC Service Fee Income`:** **PKR 0.00** (`31 Oct` & `19 Nov`: Dr 3,100 / Cr 3,100 from prior reversed Phase 5 dummy entries).
        - **November Offset Verification:** In Period #11 (`01–19 Nov 2026`), reversal `JE #80` (`-PKR 3,000`) and controlled repost `JE #87` (`+PKR 3,000`) net to **PKR 0.00** on both `11102` and `42102`, preventing any October overstatement or November net distortion while preserving the distinction between historical reversed postings (`PKR 3,000`) and active posted fee receipts (`PKR 18,000`).
    - **Audit Trail Evidence (`audit_logs`):**
        - Historical sync runs (`Audit #24`–`#35`), service revenue mappings (`Audit #326`–`#332`, `#995`), and fee settlement mappings (`Audit #991`–`#994`).
        - Fee posting, reversal, batch posting, and controlled reposting (`Audit #996`–`#1017`, Actor ID `6`):
            - `Audit #996`–`#998`: Initial `FRC-000001` posting (`JE #79` / `FR-2026-00001`).
            - `Audit #999`–`#1001`: Reversal (`JE #80` / `FR-2026-00002`, `fee_posting.reversed` on `FrcFeePosting #1`).
            - `Audit #1002`–`#1014`: Batch posting of 6 payments (`JE #81`–`#86` / `FR-2026-00003`–`FR-2026-00008`).
            - `Audit #1015`–`#1017`: Controlled repost (`JE #87` / `FR-2026-00009`), where **`Audit #1016`** (`fee_posting.payment_posted` on `FrcFeePosting #8`) explicitly records `"source_key":"frc_payment:1:r1"`, `"source_payment_date":"2026-10-13"`, `"effective_accounting_date":"2026-11-19"`, and `"repost_effective_date_applied":true`.
- **Pending / Untested Items (Retained as `PENDING` / `NOT TESTED` — NOT Marked PASS):**
    1. **Quran Teaching (`Service #7`) Revenue GL Mapping (`PENDING CLIENT DECISION`):** `revenue_account_id` is currently `NULL` (unmapped). Requires client policy decision before any Quran Teaching payments are posted.
    2. **Live Incremental Sync Execution (`NOT TESTED` in current browser cycle):** Live incremental sync against `127.0.0.1:8001` after the 6 historical `14 Oct 2026` runs has not been exercised in this browser UAT cycle (verified in automated `FrcFinancialSyncTest`).
    3. **Auditor / Director Negative Browser Permission Checks (`NOT TESTED` in live browser):** Direct browser verification that read-only roles cannot see or trigger Sync, Settlement Mapping, Post, or Reverse actions remains untested in live browser (verified in automated RBAC tests).
    4. **Post-Posting Source Modification & Exception Resolution UI (`NOT TESTED` in live browser):** `changed_after_posting`, `needs_review`, and `/frc-integration/exceptions` resolution workflow remain untested in live browser because zero sync exceptions occurred (verified in automated `FrcFinancialSyncTest` and `FeePostingTest`).
    5. **Accrual-Basis Enrollment Recognition (`OUTSIDE CURRENT CASH-BASIS LIVE UAT`):** Enrollment fee recognition (`frc_enrollments` → `11302`) is outside the approved FY 2026 cash-basis live UAT scope (verified in automated `FeePostingTest`).
    6. **Card / Easypaisa Bank-Clearing Policy (`PENDING CLIENT CONFIRMATION`):** Client confirmation required on whether direct settlement of `card` and `easypaisa` receipts to shared `11203 — MCB Bank Account` matches actual bank-clearing practice or requires an intermediate clearing ledger.
    7. **Formal Client Signoff (`PENDING`):** Formal stakeholder acceptance and production API token cutover remain pending.
- **Client Approval & Phase Status:** **Phase 13 — FRC API Integration: Core Browser UAT & Financial Reconciliation PASS; specified extended scenarios and formal client signoff PENDING.**
- **Post-UAT Changes:** `CR-2026-015` (Controlled FRC Fee Reposting Effective-Date Control).

### Phase 14: Reporting

- **Scope:** Income & Expenditure, Balance Sheet, Branch-wise I&E, Service Analysis, Cash Flow Statement (Direct Method), Receipts & Payments Statement, Cash Flow Classification, General Ledger, Trial Balance, and CSV/XLSX/PDF/Print Exports with Formula-Injection Defense (`ReportExporter` + `SimplePdfDocument`).
- **Automated Evidence (Isolated SQLite `:memory:` — Separate from Live Verification):**
    - **100% PASS** across 5 focused suites: `CashFlowReportTest` (18 tests, 356 assertions), `FinancialStatementTest`, `LedgerExportTest`, `AccessManagementTest`, and `RoleEditVisibilityTest` — total **66 tests passed, 0 failed, 1,335 assertions** (plus `ReportExporterTest`).
    - Automated suites verify accrual statement math, BS accounting equation, branch/service scoping, January 1 opening-balance boundary handling (`CashMovementReader`), `Accountant`/`Approver`/`Auditor`/`Director`/`Cashier` HTTP 403 export & classification guards, forged `branch_id` / `branch_id=all` rejections, and CSV/XLSX/PDF export formatting.
- **Manual Browser UAT & Final Database Reconciliation:** **Core Browser UAT & Financial Reconciliation PASS; specified pending client matters and formal client signoff PENDING** *(Note: `2026-12-31` cutoff is a UAT simulation only, not an actual year-end closing)*:
    - **Accrual Financial Statements, Trial Balance & General Ledger (`31 Oct`, `19 Nov`, `30 Nov`, `31 Dec` Simulation):**
        - **Income & Expenditure:** Total Income `23,000` (`31 Oct`) → `33,000` (`19 Nov`–`31 Dec`); Total Expenses `15,000` → `16,300` → `18,300` → `39,300`; Net Surplus `8,000` → `16,700` → `14,700` → `-6,300`.
        - **Balance Sheet:** Assets = Liabilities + Equity (`909,300`, `979,300`, `977,300`, `976,800`), Accounting Equation Difference = **`0.0000`** across all 4 cutoffs.
        - **Trial Balance:** Balanced (`Diff = 0.0000`) at `924,300` (`31 Oct`), `995,600` (`19 Nov`), `996,600` (`30 Nov`), and `1,017,100` (`31 Dec`).
        - **Branch-wise I&E & Service Analysis:** Branch #1 (Shahrah-e-Faisal) equals Consolidated totals; 6 FRC services total **PKR 18,000.00** allocated income (`Unallocated / shared` matches remaining donations/grants and expenses).
    - **January Opening-Balance Boundary Fix (`CR-2026-016`):**
        - Fixed `CashMovementReader` so `JV-2026-00001` (`source_type = opening_balance`, `2026-01-01`) folds into Opening Cash & Bank (`PKR 750,000.00`) instead of period inflows/outflows when querying `2026-01-01..2026-12-31` (4/4 browser checks PASS).
    - **Cash Flow Governance Fix & Classification Configuration (`CR-2026-017`):**
        - Executed targeted permission migration (`2026_12_02_000001_restrict_cash_flow_classification_permission`, **Batch 27**) revoking `cash_flow.manage_classification` from `Accountant`; existing 7 roles and user-branch assignments unchanged; `CashFlowClassificationService` & Blade UI enforce `cash_flow.manage_classification` + `branches.view_all` (`Administrator` only).
        - Configured **13 / 140** active FY 2026 cash counter-ledgers as `Operating` (`42102`, `42105`, `43101`, `43102` *[provisional]*, `43105` *[provisional]*, `43202` *[provisional]*, `21101` *[interim]*, `21201`, `11401`, `53102`, `42108`, `44105`, `53202`); **127** zero-cash-movement ledgers remain unclassified.
        - Audit trail verified: **`Audit #1036`–`#1048`** (`cash_flow.classification_set`, Actor #6).
    - **Cash Flow & Receipts/Payments Reconciliation (`2026-01-01..2026-12-31`):**
        - **Opening Cash & Bank:** **PKR 750,000.00** (`11102` 85k + `11104` 15k + `11203` shared MCB 650k)
        - **Operating Inflows / Receipts:** **PKR 33,000.00** (`13` rows) | **Operating Outflows / Payments:** **PKR 5,200.00** | **Investing / Financing:** `0.00`
        - **Net Cash Movement:** **+PKR 27,800.00** (`3` internal transfers totaling `PKR 700.00` excluded)
        - **Closing Cash & Bank:** **PKR 777,800.00** | **GL Reconciliation Difference:** **PKR 0.00**
        - **System Status:** **`Final` / `Reconciled`** (`is_final = true`, `Unclassified = 0`). *(Software `Final` status reflects configuration completeness only, not formal client policy signoff).*
    - **Live Cash Flow Export UAT (`2026-01-01..2026-12-31` Consolidated, Admin #6):**
        - Live HTTP downloads verified **PASS** for **CSV** (`1,767` bytes), **XLSX** (`7,496` bytes), and **PDF** (`9,211` bytes), confirming exact report dates, `Opening 750,000`, `Receipts 33,000`, `Payments 5,200`, `Net 27,800`, `Closing 777,800`, `GL Diff 0`, Operating/Investing/Financing sections, and `report.exported` audit logs (**`Audit #1049`–`#1051`**).
    - **Role & Branch Security Verification:**
        - Browser UI checks executed across `Administrator`, `Accountant` (`User #7` & Malir Town-only `User #12`), `Approver`, `Auditor`, `Cashier`, and `Director`; read-only `GET /reports/cash-flow/classification` confirmed `Set activity`/`Save` visible only to `Administrator` and hidden for all other roles. Direct-URL export `403` and forged `branch_id` `403` verified in automated SQLite suites.
- **Pending Client Matters & Deferred Backlog (NOT Implemented):**
    1. **Zakat (`43102`):** Accountant and Shariah advisor review **PENDING** (currently provisional Operating).
    2. **Project Donations (`43105`) & NGO Grants (`43202`):** Capital-restricted donation and grant-agreement policy reviews **PENDING** (currently provisional Operating).
    3. **Trade Creditors (`21101`):** **INTERIM Operating** only; mixed-purpose capital-payment risk documented — future capital settlements must be reviewed prior to payment.
    4. **PKR 60,000 Furniture & Fixtures Bill (`PB #9` / `FA-000001`):** Accountant review **PENDING** (remains unpaid and unchanged).
    5. **Malir Town Actual Opening-Balance Data:** **PENDING** (Balance Sheet disclosure notice expected until real branch opening balances are provided).
    6. **Role & Governance Model (Confirmed Final):** The existing **7 client-approved software roles are FINAL and unchanged** (no eighth role is required); global Cash Flow Classification management is **`Administrator`-only** (accounting policy approval by a finance officer is a business approval process, not a software role-creation requirement).
    7. **Deferred Backlog (`CR-2026-018` — Do Not Implement in Phase 14):** (a) Separate Capital Creditors Ledger, (b) Transaction-Level Cash Flow Classification Engine.
    8. **Formal Client Accounting & Phase 14 UAT Signoff:** **PENDING**.
- **Client Approval:** **Pending Decision (Formal Client Signoff PENDING)**.
- **Post-UAT Changes:** `CR-2026-016` (Cash Flow Opening Balance Boundary Fix), `CR-2026-017` (Global Cash Flow Classification Permission Governance), `CR-2026-018` (Deferred Backlog: Capital Creditors Ledger & Transaction-Level CF Engine).

### Phase 15: Audit, Security & Year-End Closing

- **Scope:** Immutable Audit Logs (`audit_logs`), Sensitive Field Masking & Branch-Scoped Audit Viewer, 7-Role Security & Governance Controls, Fiscal-Year & Period Lifecycle, Year-End Closing to Accumulated Surplus (`31102`), Complete-Day Fiscal-Year End-Date Cutoff Guard (`CR-2026-019`), Reopening & Closed-Year Controls.
- **Automated Evidence (Isolated SQLite `:memory:` — Separate from Live Verification):**
    - **100% PASS** across 8 focused security/closing suites (`YearEndClosingTest`, `FiscalYearManagementTest`, `FinancialAuthorizationTest`, `AuditLogViewerTest`, `DirectorSeparationTest`, `ApprovalControlSecurityTest`, `AccessManagementTest`, `RoleEditVisibilityTest`: **92 tests passed, 814 assertions**) and the post-UI-fix 6-suite regression run (`YearEndClosingTest`, `FiscalYearManagementTest`, `FinancialAuthorizationTest`, `AuditLogViewerTest`, `DirectorSeparationTest`, `JournalEngineTest`: **86 tests passed, 0 failed, 696 assertions**).
    - **Explicitly Covered Scenarios (All 10 Controls Covered):** Authorized year-end closing JV posting (`YearEndClosingTest`), Dr/Cr balancing and deficit/surplus transfer to `31102`, duplicate closing prevention, fiscal-year/period closing prerequisites, closed-period AND closed-fiscal-year (with open period) posting rejection, `FiscalYearService::reopen()` (`POST /fiscal-years/{id}/reopen` + `fiscal_year.reopened` audit + unauthorized `403`), closing journal reversal & re-closing controls, premature closing & early FY close UI/backend rejection (`2026-12-02` & `2026-12-31` blocked; `2027-01-01` allowed with `fiscal_years.close` + `branches.view_all`, `CR-2026-019`), audit logging & branch authorization (`AuditLogViewerTest`), and audit-log update/delete immutability (`LogicException` + no write routes).
- **Manual Browser UAT (Strictly Non-Mutating on `frc_accounting_software`):**
    - **Audit Log Browser UAT (`7 / 7` Planned Checks PASS):**
        - `Administrator (#6)` and `Auditor (#10)` audit log listing and detail access **PASS** (`1,050` logs, `max_id = 1051`, sensitive fields & payroll masking verified).
        - `Accountant (#7)` unauthorized `/audit-logs` access **HTTP 403 PASS**.
        - `Auditor (#10)` unauthorized branch (`?branch_id=4`) access **HTTP 403 PASS** (`#1` Shahrah-e-Faisal & `#2` Malir Town authorized; `#3–#6` blocked).
        - Cash Flow audit filter (`cash_flow.classification_set`, `Audit #1036–#1048`, `report.exported`, `Audit #1049–#1051`) **PASS**.
    - **FY 2026 Year-End Closing Preview & Close Year UI Retest (`GET /fiscal-years/1/closing` & `GET /fiscal-years/1` — Read-Only PASS):**
        - Closing preview verified: Income **PKR 33,000.00**, Expenses **PKR 39,300.00**, Net Deficit **PKR 6,300.00**, target Accumulated Surplus GL **`31102`**, premature closing blocker (`01 Jan 2027`) displayed, and **`Post closing entries` button hidden** (`CR-2026-019`).
        - Fiscal Year Show (`/fiscal-years/1`) browser retest **PASS**: Closing before `01 Jan 2027` blocked, **`Close year` button hidden**, clear prerequisite warnings displayed (`01 Jan 2027` cutoff, unclosed I&E, open periods), and `Year-end closing` preview link remains available.
    - **Preserved Database State:** **FY 2026 remains `Open`**, all **12 accounting periods remain `Open`** (previous full-page & DB verification), and **0 year-end closing journals** were posted (actual year-end closing not performed).
- **Phase 15 Status & Pending Items:** **Phase 15 Technical UAT PASS** for completed audit, security, and closing-simulation checks; actual closing & client signoff remain pending:
    1. **Actual Year-End Closing Execution:** **PENDING** (not performed; FY 2026 & all 12 periods remain Open until `01 Jan 2027` and completion of December transactions/Payroll Run #2 disbursement).
    2. **Phase 14 Outstanding Accounting Policy Approvals & Malir Town Opening Balances:** **PENDING**.
    3. **Formal Client UAT Acceptance & Signoff:** **PENDING**.
- **Client Approval:** **Pending Decision (Formal Client Signoff PENDING)**.
- **Post-UAT Changes:** `CR-2026-019` (Premature Year-End Closing & Fiscal-Year Close Complete-Day Cutoff Guard).

---

## 4. Current Manual UAT Position

Manual browser testing has progressed through **Phase 5 (Receipts, Payments, Expenses)** during Steps 375–385, **Phase 6 (Purchasing & Payables)** during Steps 44–58, **Phase 7 (Donations & Funds)** during Step 7A-17, **Phase 8 (Bank Reconciliation & Petty Cash Imprest)** during Steps 78AR & 79P, **Phase 9 (Fixed Assets & Depreciation)** during Steps 9A-04A–9A-26, **Phase 10 (Inventory)** during Steps 10A-01–10A-16, **Phase 11 (Budgeting)** during Steps 11A-01–11A-20, **Phase 12 (Payroll, Advances, Cutoff Controls & Salary Payments)** during Steps 77Z & 12A-01–12A-61, **Phase 13 (FRC API Integration & Fee Posting)**, and **Phase 14 (Reporting & Cash Flow Reconciliation)**. All ten phases have documented functional synthetic UAT verification, while formal full-phase closure remains pending final stakeholder signoff and prerequisites:

1. **Phase 2 (Setup):** Blocked from live use until the client approves the 62 flagged accounts.
2. **Phase 3 (Opening Balances):** Blocked from live use until real branch opening balances are provided.
3. **Phase 5 (Payments):** Unified Payments browser UAT verified; live high-value approvals (> PKR 150k) await formal Director appointment.
4. **Phase 6 (Purchasing):** End-to-end synthetic browser UAT verified for Purchase Order (`PO-2026-00001`), excess bill rejection with balance restoration (`UAT-BILL-PO-001`), dynamic bill line editing and posting (`UAT-BILL-PO-002` / `PB-2026-00004`), vendor payment disbursement and posting (`BP-2026-00021`), bill settlement to PKR 0, MCB balance reduction to PKR 647,500, PO fully billed state and closure (Audit #812), alongside Purchase Order cancellation and non-billable UI integrity on `PO-2026-00002` (PKR 400.00, Audit #817, Available for Billing PKR 0.00, HTTP 403 billing lock), and previous bill reversal/draft cancellation; live commercial procurement rollout and formal client signoff pending.
5. **Phase 7 (Donations & Funds):** General Donation end-to-end browser UAT verified for Donation #29 (`DR-2026-00001` / Journal #62, PKR 5,000.00, MCB balance PKR 652,500.00, Fund GEN, Bank Book and Donation Register reconciled, Fund-wise I&E, single-page portrait acknowledgment print PASS, Audit #821); restricted donation drafts Donation #30 (ZKT) & Donation #31 (DNR) verified in Draft with zero GL impact and fund-wise I&E draft exclusion; negative category/fund validations PASS; default fund UI messaging corrected (8 defect fixes verified); Step 7B-15A expense form validation preservation verified (GL 52101 preserved on validation error, unpermitted charge on DNR-UAT1 blocked); Step 7B-15C Operational Transaction Cancel Draft workflow implemented (CR-2026-007, 13 automated tests passed; Expense #34 retained in Draft for manual browser UAT cancellation); Step 7C-07A/B Grant Expense Liability Fund Attribution Consistency verified: accrued expense journal posting in `OperationalTransactionService` aligned with Purchase Bills and Payroll (debit expense gets fund, credit liability gets `null`), CR-2026-009 logged, 17 automated tests PASS, Expense #47 / Journal #70 reversal & re-posting protocol prepared under Maker-Checker governance; restricted donation posting, mandatory ZKT fund attribution, DNR project tracking, and formal client signoff pending.
6. **Phase 8 (Bank Reconciliation & Imprest Floats):** Synthetic browser UAT PASS for both Bank Reconciliation (Reconciliation #3 approved & locked with PKR 0.00 difference, maker-checker enforced, Audit #763) and Petty Cash Imprest (Float #1, CP-2026-00010, replenishment CV-2026-00001 / J#50 locked via bank rec clearance, Audit #677); real commercial bank statement rollout, external settlement verification, and GL 11104 naming confirmation pending.
7. **Phase 9 (Fixed Assets & Depreciation):** Comprehensive synthetic UAT and end-to-end reconciliation documented (Asset `FA-000001` acquisition via PB #9 PKR 60,000.00, PB #8 reversed, November 2026 Run #1 depreciation PKR 1,000.00 via `JV-2026-00010`, GL 12201/21101/55102/12502 balanced with zero cash/bank impact, as-of cutoff verified, Audits #879, #895, #896, #901 immutable); formal client policy on depreciation rates and capitalization threshold pending.
8. **Phase 12 (Payroll):** Browser UAT substantially completed (Steps 77Z & 12A-01–12A-61). Verified Run #1 (Paid, `SV-2026-00001` / J#56, `BP-2026-00020` / J#57), Run #2 (Posted, `SV-2026-00002` / J#78, Gross 21k, Ded 500, Net 20,500, Paid 0, Outstanding PKR 20,500), Run #3 (Faisalabad Dec 2026, Approved -> Reopened to Draft, Audit #990, 0 journals), `ADV-000001` (PKR 100) & `ADV-000002` (PKR 500, Tx#49 / `BP-2026-00022` / J#77), GL `11401` as-of reconciliation (`18 Nov`: 600 Dr, `30 Nov`: 500 Dr, `31 Dec`: 0 — variance 0.00), CR-2026-014 cutoff/UX controls, Step 12A-61 Unified Payments pre-accrual Run #2 exclusion, and 41 audit logs (`#592`–`#990`). Pending: Run #2 disbursement (cutoff `31 Dec 2026`), Excel import browser UAT, untested negative browser scenarios, opening balance reconciliation, and formal client signoff.
9. **Phase 10 (Inventory):** Comprehensive synthetic browser UAT and Step 10A-16 read-only reconciliation documented for Item `ITM-UAT-MAT-001` (19.0000 pcs total: Shahrah-e-Faisal 16.0000 pcs, Faisalabad 3.0000 pcs, variance 0.0000). Movements #1–#8 reconciled; strict linked returns (CR-2026-012) verified live; repeat return against same issue verified; inter-branch transfer conserved organization stock; dual-approval adjustment approved (#7) and rejected (#8) verified; 0 journals, 0 GL lines, 0 cash/bank impact; Audits #914–#919 & #922–#925 immutable. CR-2026-013 deferred per user decision; backend self-approval hardening, cross-branch API authorization, valuation scope, and formal client signoff remain pending.
10. **Phase 11 (Budgeting):** Comprehensive synthetic browser UAT and Step 11A-20 read-only reconciliation documented for Budget `DEMO UAT 2026 Operating Budget — Shahrah-e-Faisal` (FY 2026, Shahrah-e-Faisal, whole-branch scope). Version 1 (ID #1, PKR 12,000, superseded) and Version 2 (ID #2, PKR 18,000, approved) verified; Ledger 53209 (Office Stationery Expense, PKR 1,500/mo allocation); Actual posted GL expense PKR 1,100 (reversal journals J#39/42 net to 0, J#58 PKR 1,000, J#67 PKR 100); Remaining PKR 16,900; Utilisation 6.11%; PO commitments PKR 0; zero GL journals/lines generated; Maker-Checker independent approval by TEST Approver (Actor ID 9); 9 approval history records (#1–#9) and 8 audit log events (#944, #946–#952) verified; Budget vs Actual (ledgers & hierarchy), Branch Summary, Service Summary, Utilisation, and CSV/Excel/PDF export verified. Live 80% warning and over-100% overrun scenarios, service-specific approved budget, and formal client signoff remain pending.
11. **Phase 13 (FRC API Integration):** Core Browser UAT & Financial Reconciliation PASS. Verified API Check Connection, 6 mirrored enrollments & 7 mirrored payments (PKR 18,000: cash PKR 11,000, online/bank PKR 7,000; 0 unmapped; 0 exceptions; 6 historical sync runs), approved cash-basis mappings (`11102`, shared `11203` MCB, `42102`, `42105`), 7 active postings (PKR 18,000) + 1 historical reversed posting (PKR 3,000), 0 eligible unposted, FRC Reconciliation `RECONCILED` (difference PKR 0), balanced journals `JE #79`–`#87` (`FR-2026-00001`–`FR-2026-00009`, including controlled repost `JE #87` on `19 Nov 2026` with key `frc_payment:1:r1` via CR-2026-015), GL cutoff reconciliation as of `31 Oct 2026` & `19 Nov 2026` (`11102 = PKR 93,800 Dr`, `42102 = PKR 13,000 Cr`, `42105 = PKR 5,000 Cr`, `42108 = PKR 0`, Nov reversal/repost net 0), and Audits `#991`–`#1017` (`#1016` repost metadata). Pending: Service #7 (`Quran Teaching`) revenue mapping, live incremental sync after Oct runs, negative browser RBAC checks, `changed_after_posting`/`needs_review`/exception UI workflow, accrual-basis scope, Card/Easypaisa bank-clearing policy confirmation, and formal client signoff.
12. **Phase 14 (Reporting & Financial Statements):** Core Browser UAT, Reconciliation & Exports PASS. Verified I&E, Balance Sheet (`Diff 0.00`), Branch-wise I&E, Service Analysis, Trial Balance (`Diff 0.00`), General Ledger, and Receipts & Payments across 4 UAT simulation cutoffs (`31 Oct`, `19 Nov`, `30 Nov`, `31 Dec` — not actual year-end closing); January 1 opening-balance boundary fix (`CR-2026-016`: `Opening 750,000`, `Receipts 33,000`, `Payments 5,200`, `Net +27,800`, `Closing 777,800`, `Diff 0.00`); permission governance fix (`CR-2026-017`, Migration Batch 27, existing 7 approved roles final & unchanged, `Administrator`-only classification management); 13/140 counter-ledgers classified Operating (127 unclassified, Audits `#1036`–`#1048`) achieving Cash Flow `Final` / `Reconciled`; and live Admin CSV/XLSX/PDF exports PASS (Audits `#1049`–`#1051`). Pending: Zakat Shariah/accountant review, Project Donation & NGO Grant policy reviews, `21101` interim Operating risk, PKR 60k furniture bill review, Malir Town opening balances, and formal client signoff. Deferred: Separate Capital Creditors Ledger & Transaction-Level Cash Flow Engine (`CR-2026-018`).
13. **Phase 15 (Audit, Security & Year-End Closing):** **Technical UAT PASS** for completed audit, security, and closing-simulation checks. Verified Audit Trail (7/7 browser checks PASS), FY 2026 Closing Preview PASS (`01 Jan 2027` blocker shown, `Post closing entries` hidden; Income `33,000`, Expenses `39,300`, Deficit `6,300`, GL `31102`), and `/fiscal-years/1` Close Year UI retest PASS (`Close year` hidden before `01 Jan 2027`, prerequisite warnings displayed, `Year-end closing` link available, `CR-2026-019`). Automated regression: **86 tests passed, 696 assertions, 0 failed** (including `FiscalYearService::reopen()` and closed-year posting rejection; plus 92-test security/closing run). FY 2026 & all 12 periods remain **Open** (`0` closing journals posted; actual closing not performed). Pending: Real FY 2026 year-end closing, Phase 14 accounting policy approvals, Malir Town opening-balance data, and formal client signoff.

---

## 5. Next Recommended Testing Activity

All 15 phases of functional synthetic UAT have completed their initial/core browser verification cycles on `http://127.0.0.1:8000` (with **FY 2026** and all **12 accounting periods** preserved `Open`). Next steps: resolve pending client accounting policy decisions (COA rows, Phase 14 provisional Cash Flow ledgers, Malir Town real opening balances, Quran Teaching GL mapping), execute any remaining live negative/export checks if required, and obtain formal client UAT signoff prior to production cutover.
