# FRC Accounting Software — Roles, Permissions & Branch Security Matrix

**Document ID:** `UAT-HANDOVER-RBAC`  
**Authorization Engine:** `spatie/laravel-permission` (Database-Driven, Default-Deny)  
**Canonical Role Enum:** `App\Enums\SystemRole`  
**Branch Scoping Service:** `App\Services\BranchAccess`  
**Verified Source:** `database/seeders/RolePermissionSeeder.php` + SELECT-only audit of active UAT DB `frc_accounting_software` (**0 discrepancies**; 198 total permissions across 21 groups)

---

## 1. Final Seven-Role Governance Model

Client ne formally confirm kiya hai ke system ke **existing 7 software roles FINAL aur unchanged hain**:

> **Governance Clarification:** Koi **eighth role** (maslan "Head-Office Finance Approver") software mein maujood nahi hai aur na hi required hai. Finance officer ya accountant ki taraf se accounting policy approval aik **business approval process** hai, software role-creation requirement nahi. Global Cash Flow Classification management **`Administrator`-only** hai (`CR-2026-017`).

| Role ID | Official Role Name (`SystemRole`) | Perm Count | `branches.view_all` | Primary Purpose & Boundaries |
| :---: | :--- | :---: | :---: | :--- |
| **1** | **Administrator** | **191** | **YES** | System admin, user/role/settings management, master data sync, routine finance, audit viewer, global Cash Flow classification, year-end closing. **Never holds the 7 Director-only permissions.** |
| **2** | **Accountant** | **151** | NO | Maker/poster for journals, receipts, payments, procurement, donations, bank rec prep, imprest, fixed assets, inventory, budgets, payroll, FRC fee posting. **No approval authority, no audit logs, no Cash Flow classification write.** |
| **3** | **Cashier / Fee Clerk** | **21** | NO | Single-branch operational receipts and payment/expense/petty-cash request creation & submission. **No posting, no approvals, no reports/statements, no audit logs.** |
| **4** | **Approver / Manager** | **57** | NO | Standard-tier Checker (approvals for journals, expenses, payments, POs, bills, bank rec, depreciation, inventory adjustments, budgets, payroll, advances) + view-only statements/books. **No exports, no GL/TB, no audit logs.** |
| **5** | **Director** | **81** | NO | Exclusive holder of all **7 Director-only governance/high-value permissions** (`> PKR 150,000` approvals, PO exceptions, approval authority/delegations/settings) + standard approvals, report exports, fiscal year close/reopen. **No user/role/system settings admin, no `branches.view_all`, no `audit_logs.view`, no Cash Flow classification write.** |
| **6** | **Management / Board** | **47** | NO | Read-only executive oversight across financial statements, ledgers, trial balance, budgets, procurement, donations, payroll, and report exports. **No create/approve/post, no audit logs, no imprest/staff advances view.** |
| **7** | **Auditor** | **51** | NO | Read-only assurance across all financial modules, statements, ledgers, trial balance, exports, and **branch-scoped Audit Logs (`audit_logs.view`)**. **Zero write, approval, posting, or classification permissions.** |

### The 7 Director-Only Permissions (Withheld Even from `Administrator`)
1. `approval_authority.assign`
2. `approval_delegations.manage`
3. `approval_settings.manage`
4. `payments.approve_high_value`
5. `purchase_bills.approve_po_exception`
6. `purchase_orders.approve_high_value`
7. `vendor_payments.approve_high_value`

*(Note: `users.is_administrator` is a bootstrap marker only reconciled by `RolePermissionSeeder` to the protected `Administrator` role — it is NOT a global Gate bypass.)*

---

## 1A. Three-Layer Authorization Model (Role vs Effective vs Controller/Service)

Software mein sirf role permission hona kaafi nahi hota; har sensitive action par 3 layers check hoti hain:

1. **Layer 1 — Role Permission (`spatie/laravel-permission`):** Route middleware (`permission:...`) check karta hai ke user ke role ke paas matlooba permission key maujood hai ya nahi.
2. **Layer 2 — Effective User Permission (`active` + `BranchAccess`):**
   - Inactive users (`users.is_active = false`) har protected route par `active` middleware se reject hotay hain.
   - Branch-owned records par `App\Services\BranchAccess` check karta hai ke user ke paas `branches.view_all` (sirf `Administrator`) hai ya woh specific branch `branch_user` mein assigned hai.
   - `Auditor` ke paas `audit_logs.view` hai, lekin effective access `AuditLogViewer` ke zariye sirf assigned branches tak scoped rehta hai (unauthorized `?branch_id` par **HTTP 403**).
3. **Layer 3 — Controller & Service-Level Additional Guards:**
   - **Director Authority (`ApprovalAuthorityService`):** High-value (`> PKR 150,000`) aur PO exception approvals ke liye permission ke sath `roles.approval_authority = 'director'` aur `!is_protected` hona laazmi hai (is liye `Administrator` ko kabhi Director authority nahi milti).
   - **Global Cash Flow Classification (`CashFlowClassificationService::set`):** `cash_flow.manage_classification` ke sath `branches.view_all` aur `users.is_active` enforce hota hai (`Administrator`-only, `CR-2026-017`).
   - **Fiscal Year Close & Year-End Closing (`FiscalYearService::close` / `YearEndClosingController::store`):** `fiscal_years.close` ke sath `branches.view_all`, `journals.post`, complete-day cutoff (`today > end_date`, i.e., `2027-01-01` for FY 2026), aur all-periods-closed prerequisite enforce hota hai (`Director` `branches.view_all` na hone ki wajah se closing POST nahi kar sakta).
   - **Maker-Checker Segregation (`JournalWorkflowService`, `BudgetService::assertNotMaker`, `OperationalTransactionService`, `PurchaseBillService`, `PayrollRunService`, `ReconciliationService`):** Creator, draft editor, ya submitter khud approve nahi kar sakta, chahe role ke paas `.approve` permission ho.

---

## 2. Complete 198-Permission Matrix (All 7 Roles)

**Legend:** `Adm` = Administrator | `Acc` = Accountant | `Csh` = Cashier / Fee Clerk | `App` = Approver / Manager | `Dir` = Director | `Mgt` = Management / Board | `Aud` = Auditor  
`Y` = Granted | `-` = Denied

| Permission Key | Adm | Acc | Csh | App | Dir | Mgt | Aud |
| :--- | :-: | :-: | :-: | :-: | :-: | :-: | :-: |
| **Account Mappings (2)** | | | | | | | |
| `account_mappings.manage` | Y | Y | - | - | - | - | - |
| `account_mappings.view` | Y | Y | - | Y | Y | Y | Y |
| **Accounting Periods (4)** | | | | | | | |
| `accounting_periods.close` | Y | - | - | Y | Y | - | - |
| `accounting_periods.manage` | Y | Y | - | - | - | - | - |
| `accounting_periods.reopen` | Y | - | - | - | Y | - | - |
| `accounting_periods.view` | Y | Y | - | Y | Y | Y | Y |
| **Accounting Setup (1)** | | | | | | | |
| `accounting_setup.readiness` | Y | - | - | - | - | - | - |
| **Chart of Accounts (6)** | | | | | | | |
| `accounts.create` | Y | Y | - | - | - | - | - |
| `accounts.deactivate` | Y | Y | - | - | - | - | - |
| `accounts.import` | Y | Y | - | - | - | - | - |
| `accounts.manage` | Y | Y | - | - | - | - | - |
| `accounts.update` | Y | Y | - | - | - | - | - |
| `accounts.view` | Y | Y | - | Y | Y | Y | Y |
| **Approval Governance — Director-Only (3)** | | | | | | | |
| `approval_authority.assign` | - | - | - | - | Y | - | - |
| `approval_delegations.manage` | - | - | - | - | Y | - | - |
| `approval_settings.manage` | - | - | - | - | Y | - | - |
| **Asset Categories & Reports (3)** | | | | | | | |
| `asset_categories.manage` | Y | Y | - | - | - | - | - |
| `asset_categories.view` | Y | Y | - | Y | Y | Y | Y |
| `asset_reports.export` | Y | Y | - | - | Y | Y | Y |
| **Audit Logs (1)** | | | | | | | |
| `audit_logs.view` | Y | - | - | - | - | - | Y |
| **Cash & Bank Books (2)** | | | | | | | |
| `bank_books.view` | Y | Y | - | Y | Y | Y | Y |
| `cash_books.view` | Y | Y | - | Y | Y | Y | Y |
| **Bank Reconciliation (3)** | | | | | | | |
| `bank_reconciliation.approve` | Y | - | - | Y | Y | - | - |
| `bank_reconciliation.prepare` | Y | Y | - | - | - | - | - |
| `bank_reconciliation.view` | Y | Y | - | Y | Y | Y | Y |
| **Branches (4)** | | | | | | | |
| `branches.assign_users` | Y | - | - | - | - | - | - |
| `branches.sync` | Y | - | - | - | - | - | - |
| `branches.view` | Y | Y | Y | Y | Y | Y | Y |
| `branches.view_all` | Y | - | - | - | - | - | - |
| **Budgets & Budget Reports (8)** | | | | | | | |
| `budget_reports.export` | Y | Y | - | - | Y | Y | Y |
| `budget_reports.view` | Y | Y | - | Y | Y | Y | Y |
| `budgets.approve` | Y | - | - | Y | Y | - | - |
| `budgets.create` | Y | Y | - | - | - | - | - |
| `budgets.revise` | Y | Y | - | - | - | - | - |
| `budgets.submit` | Y | Y | - | - | - | - | - |
| `budgets.update` | Y | Y | - | - | - | - | - |
| `budgets.view` | Y | Y | - | Y | Y | Y | Y |
| **Cash Flow Classification (1)** | | | | | | | |
| `cash_flow.manage_classification` *(CR-2026-017)* | Y | - | - | - | - | - | - |
| **Dashboard (1)** | | | | | | | |
| `dashboard.view` | Y | Y | Y | Y | Y | Y | Y |
| **Depreciation (5)** | | | | | | | |
| `depreciation.approve` | Y | - | - | Y | Y | - | - |
| `depreciation.post` | Y | Y | - | - | - | - | - |
| `depreciation.prepare` | Y | Y | - | - | - | - | - |
| `depreciation.reverse` | Y | Y | - | - | - | - | - |
| `depreciation.view` | Y | Y | - | Y | Y | Y | Y |
| **Donations (6)** | | | | | | | |
| `donations.cancel` | Y | Y | - | - | - | - | - |
| `donations.create` | Y | Y | Y | - | - | - | - |
| `donations.manage_categories` | Y | Y | - | - | - | - | - |
| `donations.post` | Y | Y | - | - | - | - | - |
| `donations.reverse` | Y | Y | - | - | - | - | - |
| `donations.view` | Y | Y | Y | Y | Y | Y | Y |
| **Employees (2)** | | | | | | | |
| `employees.manage` | Y | Y | - | - | - | - | - |
| `employees.view` | Y | Y | - | Y | Y | Y | Y |
| **Expenses (9)** | | | | | | | |
| `expenses.approve` | Y | - | - | Y | Y | - | - |
| `expenses.cancel` | Y | Y | - | - | - | - | - |
| `expenses.create` | Y | Y | Y | - | - | - | - |
| `expenses.disburse` | Y | Y | - | - | - | - | - |
| `expenses.post` | Y | Y | - | - | - | - | - |
| `expenses.reverse` | Y | Y | - | - | - | - | - |
| `expenses.submit` | Y | Y | Y | - | - | - | - |
| `expenses.update` | Y | Y | - | - | - | - | - |
| `expenses.view` | Y | Y | Y | Y | Y | Y | Y |
| **FRC Integration & Fee Settlement (5)** | | | | | | | |
| `fee_settlement.manage` | Y | Y | - | - | - | - | - |
| `frc_integration.post` | Y | Y | - | - | - | - | - |
| `frc_integration.reverse` | Y | Y | - | - | - | - | - |
| `frc_integration.sync` | Y | Y | - | - | - | - | - |
| `frc_integration.view` | Y | Y | - | Y | Y | Y | Y |
| **Finance Reports & Financial Accounts (4)** | | | | | | | |
| `finance_reports.export` | Y | Y | - | - | Y | Y | Y |
| `finance_reports.view` | Y | Y | - | Y | Y | Y | Y |
| `financial_accounts.manage` | Y | Y | - | - | - | - | - |
| `financial_accounts.view` | Y | Y | Y | Y | Y | Y | Y |
| **Financial Statements (2)** | | | | | | | |
| `financial_statements.export` | Y | Y | - | - | Y | Y | Y |
| `financial_statements.view` | Y | Y | - | Y | Y | Y | Y |
| **Fiscal Years (4)** | | | | | | | |
| `fiscal_years.close` | Y | - | - | - | Y | - | - |
| `fiscal_years.manage` | Y | Y | - | - | - | - | - |
| `fiscal_years.reopen` | Y | - | - | - | Y | - | - |
| `fiscal_years.view` | Y | Y | - | Y | Y | Y | Y |
| **Fixed Assets (4)** | | | | | | | |
| `fixed_assets.create` | Y | Y | - | - | - | - | - |
| `fixed_assets.retire` | Y | Y | - | - | - | - | - |
| `fixed_assets.update` | Y | Y | - | - | - | - | - |
| `fixed_assets.view` | Y | Y | - | Y | Y | Y | Y |
| **Funds & Grants (4)** | | | | | | | |
| `fund_reports.view` | Y | Y | - | Y | Y | Y | Y |
| `funds.manage` | Y | Y | - | - | - | - | - |
| `funds.view` | Y | Y | - | Y | Y | Y | Y |
| `grants.manage` | Y | Y | - | - | - | - | - |
| **Petty Cash Imprest (3)** | | | | | | | |
| `imprest.manage` | Y | Y | - | - | - | - | - |
| `imprest.replenish` | Y | Y | - | - | - | - | - |
| `imprest.view` | Y | Y | Y | Y | Y | - | Y |
| **Inventory & Inventory Reports (9)** | | | | | | | |
| `inventory.adjust` | Y | Y | - | - | - | - | - |
| `inventory.approve_adjustment` | Y | - | - | Y | Y | - | - |
| `inventory.issue` | Y | Y | - | - | - | - | - |
| `inventory.receive` | Y | Y | - | - | - | - | - |
| `inventory.return` | Y | Y | - | - | - | - | - |
| `inventory.transfer` | Y | Y | - | - | - | - | - |
| `inventory.view` | Y | Y | - | Y | Y | Y | Y |
| `inventory_items.manage` | Y | Y | - | - | - | - | - |
| `inventory_reports.export` | Y | Y | - | - | Y | Y | Y |
| **Journals, Ledgers & Trial Balance (10)** | | | | | | | |
| `journals.approve` | Y | - | - | Y | Y | - | - |
| `journals.create` | Y | Y | - | - | - | - | - |
| `journals.post` | Y | Y | - | - | Y | - | - |
| `journals.reject` | Y | - | - | Y | Y | - | - |
| `journals.reverse` | Y | Y | - | - | Y | - | - |
| `journals.submit` | Y | Y | - | - | - | - | - |
| `journals.update` | Y | Y | - | - | - | - | - |
| `journals.view` | Y | Y | - | Y | Y | Y | Y |
| `ledgers.view` | Y | Y | - | - | Y | Y | Y |
| `trial_balance.view` | Y | Y | - | - | Y | Y | Y |
| **Opening Balances (5)** | | | | | | | |
| `opening_balances.approve` | Y | - | - | Y | Y | - | - |
| `opening_balances.import` | Y | Y | - | - | - | - | - |
| `opening_balances.post` | Y | Y | - | - | - | - | - |
| `opening_balances.prepare` | Y | Y | - | - | - | - | - |
| `opening_balances.view` | Y | Y | - | Y | Y | Y | Y |
| **Payments (10)** | | | | | | | |
| `payments.approve` | Y | - | - | Y | Y | - | - |
| `payments.approve_high_value` | - | - | - | - | Y | - | - |
| `payments.cancel` | Y | Y | - | - | - | - | - |
| `payments.create` | Y | Y | Y | - | - | - | - |
| `payments.disburse` | Y | Y | - | - | - | - | - |
| `payments.post` | Y | Y | - | - | - | - | - |
| `payments.reverse` | Y | Y | - | - | - | - | - |
| `payments.submit` | Y | Y | Y | - | - | - | - |
| `payments.update` | Y | Y | - | - | - | - | - |
| `payments.view` | Y | Y | Y | Y | Y | Y | Y |
| **Payroll & Payroll Reports (10)** | | | | | | | |
| `payroll.approve` | Y | - | - | Y | Y | - | - |
| `payroll.import` | Y | Y | - | - | - | - | - |
| `payroll.manage` | Y | Y | - | - | - | - | - |
| `payroll.pay` | Y | Y | - | - | - | - | - |
| `payroll.post` | Y | Y | - | - | - | - | - |
| `payroll.submit` | Y | Y | - | - | - | - | - |
| `payroll.view` | Y | Y | - | Y | Y | Y | Y |
| `payroll.view_sensitive` | Y | Y | - | Y | Y | Y | Y |
| `payroll_components.manage` | Y | Y | - | - | - | - | - |
| `payroll_reports.export` | Y | Y | - | - | Y | - | Y |
| **Petty Cash (9)** | | | | | | | |
| `petty_cash.approve` | Y | - | - | Y | Y | - | - |
| `petty_cash.cancel` | Y | Y | - | - | - | - | - |
| `petty_cash.create` | Y | Y | Y | - | - | - | - |
| `petty_cash.disburse` | Y | Y | - | - | - | - | - |
| `petty_cash.post` | Y | Y | - | - | - | - | - |
| `petty_cash.reverse` | Y | Y | - | - | - | - | - |
| `petty_cash.submit` | Y | Y | Y | - | - | - | - |
| `petty_cash.update` | Y | Y | - | - | - | - | - |
| `petty_cash.view` | Y | Y | Y | Y | Y | Y | Y |
| **Purchase Bills (9)** | | | | | | | |
| `purchase_bills.approve` | Y | - | - | Y | Y | - | - |
| `purchase_bills.approve_po_exception` | - | - | - | - | Y | - | - |
| `purchase_bills.cancel` | Y | Y | - | - | - | - | - |
| `purchase_bills.create` | Y | Y | - | - | - | - | - |
| `purchase_bills.post` | Y | Y | - | - | - | - | - |
| `purchase_bills.reverse` | Y | Y | - | - | - | - | - |
| `purchase_bills.submit` | Y | Y | - | - | - | - | - |
| `purchase_bills.update` | Y | Y | - | - | - | - | - |
| `purchase_bills.view` | Y | Y | - | Y | Y | Y | Y |
| **Purchase Orders (11)** | | | | | | | |
| `purchase_orders.approve` | Y | - | - | Y | Y | - | - |
| `purchase_orders.approve_high_value` | - | - | - | - | Y | - | - |
| `purchase_orders.cancel` | Y | - | - | - | Y | - | - |
| `purchase_orders.close` | Y | Y | - | - | Y | - | - |
| `purchase_orders.create` | Y | Y | - | - | - | - | - |
| `purchase_orders.issue` | Y | Y | - | - | - | - | - |
| `purchase_orders.reject` | Y | - | - | Y | Y | - | - |
| `purchase_orders.submit` | Y | Y | - | - | - | - | - |
| `purchase_orders.update` | Y | Y | - | - | - | - | - |
| `purchase_orders.view` | Y | Y | - | Y | Y | Y | Y |
| `purchase_orders.view_history` | Y | Y | - | Y | Y | Y | Y |
| **Receipts (5)** | | | | | | | |
| `receipts.cancel` | Y | Y | - | - | - | - | - |
| `receipts.create` | Y | Y | Y | - | - | - | - |
| `receipts.post` | Y | Y | - | - | - | - | - |
| `receipts.reverse` | Y | Y | - | - | - | - | - |
| `receipts.view` | Y | Y | Y | Y | Y | Y | Y |
| **Reports (2)** | | | | | | | |
| `reports.export` | Y | Y | - | - | Y | Y | Y |
| `reports.view` | Y | Y | - | Y | Y | Y | Y |
| **Roles, Services, Settings & Users (13)** | | | | | | | |
| `roles.assign_permissions` | Y | - | - | - | - | - | - |
| `roles.create` | Y | - | - | - | - | - | - |
| `roles.update` | Y | - | - | - | - | - | - |
| `roles.view` | Y | - | - | - | - | - | - |
| `services.sync` | Y | - | - | - | - | - | - |
| `services.view` | Y | Y | Y | Y | Y | Y | Y |
| `settings.update` | Y | - | - | - | - | - | - |
| `settings.view` | Y | - | - | - | - | - | - |
| `users.assign_roles` | Y | - | - | - | - | - | - |
| `users.create` | Y | - | - | - | - | - | - |
| `users.deactivate` | Y | - | - | - | - | - | - |
| `users.update` | Y | - | - | - | - | - | - |
| `users.view` | Y | - | - | - | - | - | - |
| **Staff Advances (3)** | | | | | | | |
| `staff_advances.approve` | Y | - | - | Y | Y | - | - |
| `staff_advances.manage` | Y | Y | - | - | - | - | - |
| `staff_advances.view` | Y | Y | - | Y | Y | - | Y |
| **Vendor Payments & Vendors (13)** | | | | | | | |
| `vendor_payments.approve` | Y | - | - | Y | Y | - | - |
| `vendor_payments.approve_high_value` | - | - | - | - | Y | - | - |
| `vendor_payments.cancel` | Y | Y | - | - | - | - | - |
| `vendor_payments.create` | Y | Y | Y | - | - | - | - |
| `vendor_payments.disburse` | Y | Y | - | - | - | - | - |
| `vendor_payments.post` | Y | Y | - | - | - | - | - |
| `vendor_payments.reverse` | Y | Y | - | - | - | - | - |
| `vendor_payments.submit` | Y | Y | Y | - | - | - | - |
| `vendor_payments.view` | Y | Y | Y | Y | Y | Y | Y |
| `vendors.create` | Y | Y | - | - | - | - | - |
| `vendors.deactivate` | Y | Y | - | - | - | - | - |
| `vendors.update` | Y | Y | - | - | - | - | - |
| `vendors.view` | Y | Y | - | Y | Y | Y | Y |
| **Voucher Types (2)** | | | | | | | |
| `voucher_types.manage` | Y | - | - | - | - | - | - |
| `voucher_types.view` | Y | Y | - | - | Y | Y | Y |

---

## 3. Branch Access & Scoping Architecture

1. **Six Mirrored FRC Branches (Read-Only Master from FRC):**
   - `#1` Shahrah-e-Faisal (`frc_branch_id = 1`)
   - `#2` Malir Town (`frc_branch_id = 2`)
   - `#3` FB Area Block 6 (`frc_branch_id = 3`)
   - `#4` Faisalabad (`frc_branch_id = 4`)
   - `#5` Lahore (`frc_branch_id = 5`)
   - `#6` Sialkot (`frc_branch_id = 6`)
2. **Server-Side Enforcement (`App\Services\BranchAccess`):**
   - UI dropdown filtering sirf convenience hai; har controller aur service backend par `BranchAccess` check karti hai.
   - `branches.view_all` sirf `Administrator` ke paas hai.
   - Baqi tamam roles sirf apni assigned branches (via `branch_user`) ka data dekh aur process kar sakte hain. Forged `?branch_id=<unauthorized>` requests par backend **HTTP 403 Forbidden** return karta hai.
3. **Shared Bank Account Custodian Rule (`CR-2026-005`):**
   - Organization-scoped shared bank (`MCB Bank Account`, Custodian Branch: `#1 Shahrah-e-Faisal`) ki reconciliation preparation `branches.view_all` (`Administrator`) ke paas hai, jabke custodian branch ka `Approver / Manager` (`TEST Approver`) use list, view aur approve kar sakta hai (unauthorized branches ko 403 milta hai).

---

## 4. UAT Test Accounts Reference (No Credentials)

*(Passwords, emails, aur tokens security rules ke mutabiq intentionally omit kiye gaye hain.)*

| User ID | Display Name | Role | Active | Assigned Branches |
| :---: | :--- | :--- | :---: | :--- |
| **#6** | `Admin` | `Administrator` | Yes | All branches via `branches.view_all` |
| **#7** | `TEST Accountant` | `Accountant` | Yes | Shahrah-e-Faisal (`#1`), Faisalabad (`#4`) |
| **#8** | `TEST Cashier` | `Cashier / Fee Clerk` | Yes | Shahrah-e-Faisal (`#1`) |
| **#9** | `TEST Approver` | `Approver / Manager` | Yes | Shahrah-e-Faisal (`#1`), Faisalabad (`#4`) |
| **#10** | `TEST Auditor` | `Auditor` | Yes | Shahrah-e-Faisal (`#1`), Malir Town (`#2`) |
| **#11** | `TEST Management` | `Management / Board` | Yes | All 6 branches assigned (`branches.view_all = NO`) |
| **#12** | `TEST Branch B Accountant` | `Accountant` | Yes | Malir Town (`#2`) only |
| **#13** | `TEST Director` | `Director` | Yes | All 6 branches assigned (`branches.view_all = NO`) |

---

## 5. Sensitive Access & Role-Based Retesting Guide (Client Roman Urdu)

| Role | Positive Checks (Allow Hona Chahiye) | Negative Checks (Block / 403 Hona Chahiye) |
| :--- | :--- | :--- |
| **Administrator (`#6`)** | Tamam modules, `/users`, `/roles`, `/audit-logs`, `/reports/cash-flow/classification` (`Set activity` visible), exports. | Director-only routes (`/settings/approval-controls`) aur high-value (`> PKR 150,000`) approvals **403 / blocked**. |
| **Accountant (`#7`, `#12`)** | Assigned branch ke journals, receipts, payments, purchase bills, payroll, reports aur exports. | `/audit-logs` (**403**); `/reports/cash-flow/classification` mein `Set activity` hidden aur PUT **403**; unauthorized branch (`#12` ke liye `#1`) **403**; self-approval blocked. |
| **Cashier (`#8`)** | Sirf Shahrah-e-Faisal ki receipts aur payment/expense requests banana aur submit karna. | Statements (`/statements/income-expenditure`), `/reports/cash-flow`, `/audit-logs`, `/journals`, aur posting actions **403**. |
| **Approver (`#9`)** | Assigned branches (`#1`, `#4`) ki approvals (journals, payments, POs, bills, budgets, payroll, shared bank rec) + view statements. | Report exports (`/statements/.../export/csv`), `/reports/general-ledger`, `/reports/trial-balance`, `/audit-logs` **403**; khud banaye gaye draft ki self-approval blocked. |
| **Director (`#13`)** | `/settings/approval-controls`, high-value `> PKR 150,000` approvals, PO exceptions, statements & exports. | `/users`, `/roles`, `/audit-logs` (**403**); `/reports/cash-flow/classification` write (**403**); `/fiscal-years/1/closing` POST (`branches.view_all` missing → **403**). |
| **Management (`#11`)** | Financial statements, GL, TB, budgets, payroll view, aur report exports. | Koi bhi create/approve/post action, `/audit-logs` (**403**), `/imprest` (**403**), `/payroll/advances` (**403**). |
| **Auditor (`#10`)** | `/audit-logs` (Sirf `#1` aur `#2` ka data), statements, GL, TB, aur report exports. | `/audit-logs?branch_id=4` (**403**); koi bhi create/edit/post/approve/delete ya Cash Flow classification edit **403**. |
