# Phase 01 UAT Guide — Foundation

**Phase:** 01 — Foundation (Auth, RBAC, Branch Scoping, User Management)  
**Implementation Status:** Complete  
**Automated QA (SQLite):** PASS (`AuthenticationTest`, `AccessManagementTest`, `RoleEditVisibilityTest`, `PasswordResetTest`, `ProfileTest`, `DashboardTest`, `DirectorAccountProtectionTest`, `DirectorBranchManagementTest`)  
**Manual Browser UAT:** PASS (Documented — `UAT_EXECUTION_REPORT.md`: A1–A6, UAT-01, UAT-13; 670-page smoke)  
**Client Signoff:** Approved (Core Functional Baseline; Final Full-System Signoff PENDING)

---

## A. Phase Overview

Phase 1 software ki bunyadi security aur access layer ko cover karta hai:
- Secure login, logout, password reset, login rate-limiting (`throttle:login`), inactive-user rejection (`active` middleware), aur public registration ka band hona.
- Database-driven **7 final approved roles** (`spatie/laravel-permission`, `App\Enums\SystemRole`).
- User management, role assignment, aur server-side branch scoping (`App\Services\BranchAccess`).
- Read-only mirrored FRC Branches (`/branches`) aur Services (`/services`).

**Prerequisites:** Active UAT app `http://127.0.0.1:8000` running ho; test users `#6`–`#13` active hon.

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Login, Inactive User & Public Registration Guard (`READ-ONLY` / Auth)
1. Browser mein `http://127.0.0.1:8000/login` kholein.
2. Confirm karein ke koi "Register / Sign up" link maujood **nahi** hai (public registration disabled hai).
3. Galat password bar-bar enter karein (rate-limit check): system login attempts throttle karega.
4. `Administrator (#6)` se valid login karein — `/dashboard` par redirect hona chahiye.

### Step 2: Users & Roles Verification (`READ-ONLY`)
1. `Administrator (#6)` ke taur par `/users` aur `/roles` open karein.
2. Verify karein ke exactly **7 approved roles** maujood hain (`Administrator`, `Accountant`, `Cashier / Fee Clerk`, `Approver / Manager`, `Director`, `Management / Board`, `Auditor`) — koi eighth role maujood nahi.
3. Kisi user (maslan `TEST Accountant #7`) ka detail view `/users/7` kholein aur us ki role aur assigned branches (`Shahrah-e-Faisal`, `Faisalabad`) verify karein.

### Step 3: Branch Isolation & Unauthorized Access Check (`READ-ONLY`)
1. Logout karein aur `TEST Branch B Accountant (#12)` (sirf Malir Town assigned) se login karein.
2. `/branches` open karein — sirf `Malir Town` nazar aana chahiye.
3. Address bar mein manually `/branches/1` (Shahrah-e-Faisal) ya `/users` open karein — system **HTTP 403 Forbidden** dikhaye.
4. `TEST Cashier (#8)` se login karke `/roles` ya `/settings` open karne ki koshish karein — **HTTP 403** aana chahiye.

### Step 4: Profile & Password Screen (`READ-ONLY`)
1. Login shuda user se `/profile` open karein aur confirm karein ke profile screen safely load hoti hai (password change mat karein jab tak approved test na ho).

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P01-01 | Login & No Public Register | Guest / Admin | Login succeeds; no register route | | |
| P01-02 | 7 Roles & User Assignments | Administrator | Exactly 7 roles; branches visible | | |
| P01-03 | Cross-Branch 403 Guard | Branch B Accountant | `/branches/1` returns 403 | | |
| P01-04 | Unauthorized Admin Screen | Cashier / Accountant | `/users` & `/roles` return 403 | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/web.php`):** `/login`, `/logout`, `/forgot-password`, `/reset-password/{token}`, `/dashboard`, `/users`, `/users/create`, `/users/{user}`, `/users/{user}/edit`, `/roles`, `/roles/{role}`, `/branches`, `/branches/{branch}`, `/services`, `/settings`, `/settings/approval-controls`, `/profile`.
- **Key Controllers & Services:** `AuthenticatedSessionController`, `UserController`, `RoleController`, `BranchController`, `FrcServiceController`, `SettingsController`, `ApprovalSettingsController`, `App\Services\BranchAccess`, `App\Services\AuditLogger`, `App\Enums\SystemRole`.
- **Database Tables:** `users`, `roles`, `permissions`, `model_has_roles`, `role_has_permissions`, `branches`, `branch_user`, `frc_services`, `app_settings`, `audit_logs`.
- **Key Permissions:** `dashboard.view`, `users.*`, `roles.*`, `branches.view`, `branches.view_all` (Admin-only), `branches.assign_users`, `settings.*`, `approval_settings.manage` (Director-only).
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
  ```powershell
  php artisan test --compact tests/Feature/AuthenticationTest.php tests/Feature/AccessManagementTest.php tests/Feature/RoleEditVisibilityTest.php tests/Feature/DirectorAccountProtectionTest.php tests/Feature/DirectorBranchManagementTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Login/logout, viewing `/dashboard`, `/users`, `/roles`, `/branches`, `/services`, `/settings`, aur 403 negative URL tests.
- **`MUTATING` (Approved Test Only):** Creating/editing users, changing passwords, editing roles/permissions, ya updating system settings.
- **`RESTRICTED`:** Existing 7 roles ko delete/rename na karein aur active UAT TEST users (`#6`–`#13`) ki branch assignments tabdeel na karein.

---

## E. Final Phase Summary & Signoff

- **Verified Results:** Authentication, login throttling, inactive-user block, 7-role RBAC, aur server-side `BranchAccess` verified PASS (browser + automated).
- **Resolved Defects:** Director account protection & role-edit visibility hardened; `is_administrator` reconciled to `Administrator` role without global Gate bypass.
- **Open Observations / Pending Decisions:** Production users aur real Director appointment cutover ke waqt kiye jayenge.
- **Related CRs:** Governance reinforced later under `CR-2026-017` (7 final roles confirmed).

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
