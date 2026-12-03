# FRC Accounting Software — 15-Phase UAT Handover Package

**Project:** FRC Accounting Software (Faizan Rehabilitation Centre)  
**Technology Stack:** Laravel 13, PHP 8.3  
**Dedicated UAT URL:** `http://127.0.0.1:8000`  
**Active UAT Database:** `frc_accounting_software`  
**Package Type:** Standalone Client & Developer UAT Handover Documentation  
**Overall Technical UAT Status:** Phases 1–15 Core/Technical UAT Completed  
**Formal Client UAT Signoff:** **PENDING**

---

## 1. Is Handover Package Ka Maqsad (Purpose)

Yeh documentation package **FRC Accounting Software** ke mukammal 15-phase User Acceptance Testing (UAT) aur Technical Quality Assurance (QA) ko aik organized, reusable aur self-contained jagah par jama karta hai.

- **Client / Finance Team ke liye:** Har phase ki browser testing simple **Roman Urdu** mein step-by-step di gayi hai, taa-ke client kisi bhi phase ko independently repeat kar sake, results note kar sake, aur formal signoff de sake.
- **Developer / Technical QA ke liye:** Har phase mein verified routes, controllers, services, database tables, RBAC permissions, branch scoping rules, aur safe isolated SQLite (`:memory:`) Pest test commands maujood hain.
- **Purani chats padhne ki zaroorat nahi:** Tamam verified figures, resolved defects, Change Requests (`CR-2026-001` se `CR-2026-019`), limitations, aur pending client decisions yahan preserve kiye gaye hain.

> **Important Note:** Existing project trackers [`docs/MASTER_UAT_PROGRESS.md`](../MASTER_UAT_PROGRESS.md) aur [`docs/CLIENT_CHANGE_REGISTER.md`](../CLIENT_CHANGE_REGISTER.md) apne historical record ke taur par intact rakhe gaye hain.

---

## 2. Quick Start Guides

### A. Client Quick Start (Browser UAT Kaise Karein)

1. Browser mein `http://127.0.0.1:8000` open karein.
2. Jis role ka test karna ho (maslan `Administrator`, `Accountant`, `Approver / Manager`, `Auditor`, `Director`, `Cashier / Fee Clerk`, ya `Management / Board`), us ke authorized test account se login karein. *(Credentials is package mein security ki wajah se shamil nahi hain — apne internal secure UAT sheet se use karein.)*
3. Neeche diye gaye Navigation Index se matlooba Phase Guide open karein.
4. Har guide ke **Section B (Client Browser UAT)** mein diye gaye steps follow karein aur **Section D (Safety Rules)** zaroor padhein:
   - `READ-ONLY` steps safe hain aur koi data change nahi karte.
   - `MUTATING` steps naya data ya journal banate hain — sirf tab chalayein jab testing approved ho.
   - `RESTRICTED` actions (maslan Year-End Closing ya Fiscal Year Close) active FY 2026 UAT database par **mat chalayein**.
5. Apna result har guide ke blank execution table mein `PASS / FAIL / BLOCKED` ke sath record karein.

### B. Developer Quick Start (Technical QA & Verification)

1. Automated tests hamesha isolated SQLite `:memory:` environment par chalayein (`phpunit.xml` automatically SQLite `:memory:` force karta hai):
   ```powershell
   php artisan test --compact tests/Feature/<TestFile>.php
   ```
2. Active UAT MySQL database (`frc_accounting_software`) par **kabhi bhi** `migrate:fresh`, `db:wipe`, destructive seeders, ya unapproved write queries na chalayein.
3. Code changes ke baad standard verification checklist:
   - `vendor/bin/pint --dirty --format agent`
   - Relevant Pest test suites (`php artisan test --compact ...`)
   - `php artisan route:list`
   - `npm run build`
4. Complete role/permission rules ke liye [`ROLES_AND_PERMISSIONS_MATRIX.md`](./ROLES_AND_PERMISSIONS_MATRIX.md) aur system-wide baseline ke liye [`00_MASTER_UAT_HANDOVER.md`](./00_MASTER_UAT_HANDOVER.md) dekhein.

---

## 3. Complete Navigation Index (18 Files)

### Master & Security Reference Documents

| File | Description | Audience |
| :--- | :--- | :--- |
| [`README.md`](./README.md) | Navigation hub, quick starts, status legend & safety rules | Client & Developer |
| [`00_MASTER_UAT_HANDOVER.md`](./00_MASTER_UAT_HANDOVER.md) | 15-Phase executive handover, CR register cross-ref, reconciled figures, pending decisions & production checklist | Client, Management & Developer |
| [`ROLES_AND_PERMISSIONS_MATRIX.md`](./ROLES_AND_PERMISSIONS_MATRIX.md) | Complete 7-role model (final), all 198 permissions matrix, branch scoping, UAT users & negative test guide | Client, Auditor & Developer |

### Individual 15-Phase UAT Guides

| Phase | Official Phase Title | Guide File | Primary Focus |
| :---: | :--- | :--- | :--- |
| **01** | Foundation | [`PHASE_01_UAT_GUIDE.md`](./PHASE_01_UAT_GUIDE.md) | Auth, Throttling, Users, 7-Role RBAC, Branch Scoping |
| **02** | Accounting Setup | [`PHASE_02_UAT_GUIDE.md`](./PHASE_02_UAT_GUIDE.md) | Fiscal Years, Monthly Periods, Chart of Accounts, COA Importer |
| **03** | GL Mapping, Cash/Bank & Opening Balances | [`PHASE_03_UAT_GUIDE.md`](./PHASE_03_UAT_GUIDE.md) | GL Mappings, Financial Accounts, Shared Bank, Opening Balances |
| **04** | Journals, Approvals, GL & Trial Balance | [`PHASE_04_UAT_GUIDE.md`](./PHASE_04_UAT_GUIDE.md) | Journal Engine (JV/CV), Maker-Checker, Reversals, GL & Trial Balance |
| **05** | Receipts, Payments, Expenses & Petty Cash | [`PHASE_05_UAT_GUIDE.md`](./PHASE_05_UAT_GUIDE.md) | Unified Receipts, Unified Payments, Director > PKR 150k, Accrued Obligations |
| **06** | Purchasing | [`PHASE_06_UAT_GUIDE.md`](./PHASE_06_UAT_GUIDE.md) | Vendors, Purchase Orders, Purchase Bills, Payables, Vendor Payments, Cancelled PO Locks |
| **07** | Donations & Funds | [`PHASE_07_UAT_GUIDE.md`](./PHASE_07_UAT_GUIDE.md) | Donations, Printable Acknowledgment, Restricted Funds (ZKT/DNR/GRT), Option B GEN |
| **08** | Bank Reconciliation & Imprest Floats | [`PHASE_08_UAT_GUIDE.md`](./PHASE_08_UAT_GUIDE.md) | CSV Bank Statements, Auto/Manual Matching, Reversal Locks, Petty Cash Imprest |
| **09** | Fixed Assets & Depreciation | [`PHASE_09_UAT_GUIDE.md`](./PHASE_09_UAT_GUIDE.md) | Asset Register, As-Of Cutoff, Straight-Line Depreciation, Policy Guards, PDF Export |
| **10** | Inventory | [`PHASE_10_UAT_GUIDE.md`](./PHASE_10_UAT_GUIDE.md) | Non-GL Stock Master, Receive/Issue, Strict Linked Returns, Transfers, Dual-Approval Adjustments |
| **11** | Budgeting | [`PHASE_11_UAT_GUIDE.md`](./PHASE_11_UAT_GUIDE.md) | Multi-Version Budgets, Revisions, Maker-Checker, Budget vs Actual, Utilisation |
| **12** | Payroll | [`PHASE_12_UAT_GUIDE.md`](./PHASE_12_UAT_GUIDE.md) | Employees, Salary Structures, Advances, Period-End Cutoff, Reopen, Payslips, As-Of Reports |
| **13** | FRC API Integration | [`PHASE_13_UAT_GUIDE.md`](./PHASE_13_UAT_GUIDE.md) | HTTP Sync, Branch/Service/Payment Mirror, Fee Posting, Controlled Repost (`CR-2026-015`), Reconciliation |
| **14** | Reporting | [`PHASE_14_UAT_GUIDE.md`](./PHASE_14_UAT_GUIDE.md) | I&E, Balance Sheet, Branch I&E, Service Analysis, Cash Flow, CF Classification, Exports |
| **15** | Audit, Security & Year-End Closing | [`PHASE_15_UAT_GUIDE.md`](./PHASE_15_UAT_GUIDE.md) | Immutable Audit Logs, Branch Isolation, FY Closing Preview, Complete-Day Cutoff Guard (`CR-2026-019`) |

---

## 4. Status Legend (Istemaal Hone Wale Statuses)

| Status | Meaning |
| :--- | :--- |
| **PASS (Documented)** | Browser UAT aur/ya database reconciliation formally execute aur document ho chuki hai. |
| **PASS (Synthetic)** | Synthetic/DEMO UAT data par end-to-end verification pass hui; real commercial/production data pending hai. |
| **Technical UAT PASS** | Software ke technical controls, calculations, aur security rules verify ho chuke hain; formal client business signoff alag se pending hai. |
| **PENDING** | Client policy decision, master data (e.g., Malir Town opening balances), ya formal signoff baqi hai. |
| **NOT VERIFIED / NOT TESTED** | Automated test pass ho sakta hai, lekin live browser mein is specific scenario ka documented record maujood nahi hai. |
| **BLOCKED** | Real-world execution intentionally locked hai (e.g., FY 2026 closing `01 Jan 2027` se pehle blocked, ya depreciation policy approval required). |
| **DEFERRED** | Client/user ke faisle ke mutabiq current phase mein implement nahi kiya gaya (future backlog). |

---

## 5. Safe Testing vs Mutating vs Restricted Rules

Har phase guide ke **Section D** mein har test step ko teen categories mein baanta gaya hai:

- **`READ-ONLY` (Mehfooz):** Viewing screens, filters, previews, reports, audit logs, aur read-only exports (`report.exported` audit log ke ilawa koi financial data change nahi hota). Client kisi bhi waqt repeat kar sakta hai.
- **`MUTATING` (Data Change):** Draft creation, submit, approve, post, reverse, cancel, sync, ya classification change. Inhein chalane se pehle confirm karein ke yeh UAT test cycle mein allowed hai aur test data clearly `UAT` / `DEMO` prefix ke sath ho.
- **`RESTRICTED` (Sakht Mana / Locked):**
  - FY 2026 Year-End Closing posting aur Fiscal Year Close (`01 Jan 2027` se pehle backend aur UI dono se blocked; FY 2026 aur tamam 12 periods ko `Open` rakhna zaroori hai).
  - Active `frc_accounting_software` database par koi bhi destructive reset (`migrate:fresh`, `db:wipe`) ya direct SQL edit sakht mana hai.
  - Existing 7 roles aur `frc_accounting_software` branch assignments ko bina client approval ke tabdeel na karein.

---

## 6. Evidence Recording, PASS/FAIL Criteria & Formal Client Approval Protocol

Har Phase Guide ke **Section B** mein diye gaye har `Test ID` (maslan `P01-01` se `P15-05`) ke liye:
- **Prerequisites:** Valid active test account (`#6`–`#13`), active UAT server (`http://127.0.0.1:8000`), aur matlooba branch assignment.
- **PASS Criteria:** Actual browser output, numbers, aur HTTP status (200 ya expected 403) Expected Result se 100% match karein aur koi unexpected error/exception na aaye.
- **FAIL Criteria:** Galat calculation/balance, missing permission/branch guard (200 jahan 403 chahiye), ya HTTP 500 error.
- **Evidence Required:** Fresh retesting ke dauran har test item ke liye yeh 5 cheezein note karein:
1. **Test Date & Time**
2. **Tester Name & Role** (e.g., `Accountant`, `Approver / Manager`, `Auditor`)
3. **Record / Voucher Reference** (e.g., `JV-2026-00010`, `PB-2026-00008`, `Audit #1051`)
4. **Result (`PASS` / `FAIL` / `BLOCKED`) & Screenshot Reference**
5. **Observation / Discrepancy** (agar koi issue ya policy sawal ho)

> **Automated Test Isolation Guarantee:** `phpunit.xml` mein `<env name="DB_CONNECTION" value="sqlite" force="true"/>` aur `DB_DATABASE=:memory:` configured hai, is liye `php artisan test` commands kabhi bhi silently `frc_accounting_software` (MySQL) par run nahi hotay.

**Formal Signoff Roles (Business Governance):**
- **Finance / Accounts Lead:** Accounting balances, COA, Cash Flow classifications, aur operational workflows ki tasdeeq.
- **Director / Management Representative:** Approval thresholds (`> PKR 150,000`), role governance, aur financial statements ki manzoori.
- **Internal / External Auditor (Optional Review):** Audit trail immutability, branch isolation, aur year-end closing controls ki tasdeeq.
- **Technical / Implementation Lead:** Automated QA, deployment readiness, aur production cutover checklist.
