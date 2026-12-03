# Phase 09 UAT Guide — Fixed Assets & Depreciation

**Phase:** 09 — Fixed Assets & Depreciation  
**Implementation Status:** Complete (Policy Guard Active)  
**Automated QA (SQLite):** PASS (`FixedAssetTest`, `AssetReportTest`, `ReportExporterTest`, `PurchaseBillLineManagementTest` — 50 tests / 580 assertions verified in Step 9A-22B; 45 tests / 536 assertions in Step 9A-21G)  
**Manual Browser UAT:** PASS (Synthetic — Steps 9A-04A–9A-26 Documented)  
**Client Signoff:** **PENDING CLIENT DECISION** (Formal depreciation rates by category & minimum capitalization threshold)

---

## A. Phase Overview

Phase 9 fixed assets lifecycle, purchase-bill linkage, aur straight-line monthly depreciation ko cover karta hai:
- **Asset Categories & Fixed Asset Register (`/asset-categories`, `/fixed-assets`, `/fixed-assets/register`):** Asset master (`FA-000001`), document attachments, retirement, aur `as_of` date cutoff register (`CR-2026-011`).
- **Capital Asset Purchase Bill Fund Integrity (`CR-2026-010`):** Capital asset purchase bills (`12201`) par explicit `None / Unassigned` fund preserve rehta hai (unintentionally `GEN` select nahi hota).
- **Monthly Depreciation Runs (`/depreciation-runs`):** Straight-line schedule, Maker-Checker approval, GL posting (`Dr 55102 / Cr 12502`), missed-period exception report, aur wrapped multi-line PDF exports (`ReportExporter::pdfRow` fix).

---

## B. Client Browser UAT — Step-by-Step (Roman Urdu)

### Step 1: Asset `FA-000001` & Purchase Bill Linkage Verification (`READ-ONLY`)
1. `Administrator (#6)` ya `Accountant (#7)` se `/fixed-assets` open karein aur **Asset #1 (`FA-000001` — `DEMO UAT Office Furniture Set`)** open karein (`/fixed-assets/1`).
2. Verify karein:
   - Category: `FUR-UAT-01`, Branch: `Shahrah-e-Faisal`, Status: `Active`, In-service date: `2026-11-05`, Useful life: `60 months`, Cost: **PKR 60,000.00**, Residual: `0.00`.
   - Linked Purchase Bill: **Bill #9 (`UAT-BILL-FA-001-CORRECTED`, Fund: `None / Unassigned`, Journal `#75` `PB-2026-00008`, Unpaid PKR 60,000)**; purana Bill #8 (`PB-2026-00006`/`00007`) reversed aur PKR 0 outstanding hai.

### Step 2: Asset Register As-Of Cutoff Check (`READ-ONLY` — `CR-2026-011`)
1. `/fixed-assets/register` open karein:
   - `as_of = 2026-11-06` filter lagayein → Cost **PKR 60,000**, Acc. Dep **PKR 0.00**, NBV **PKR 60,000.00** (future Nov 30 depreciation leak nahi honi chahiye).
   - `as_of = 2026-11-30` filter lagayein → Cost **PKR 60,000**, Acc. Dep **PKR 1,000.00**, NBV **PKR 59,000.00**.

### Step 3: Depreciation Run #1 & GL Reconciliation (`READ-ONLY`)
1. `/depreciation-runs/1` open karein:
   - Period: `Nov 2026`, Status: `Posted`, Amount: **PKR 1,000.00**, Journal: **`JV-2026-00010` (`#76`, dated `2026-11-30`)**, Approved by `TEST Approver (#9)`, Audit `#901`.
2. `/reports/assets` open karein aur Asset Reports + PDF export check karein — header separator line text ko cut na kare aur long category names cleanly wrap hon.

### Client Execution Record (Fresh Retesting)

| Test ID | Step / Scenario | Role Used | Expected Result | Actual Result (`PASS`/`FAIL`/`BLOCKED`) | Date / Notes |
| :---: | :--- | :--- | :--- | :---: | :--- |
| P09-01 | Asset `FA-000001` Master & Bill #9 | Accountant | Cost `60,000`, Active, Bill #9 linked | | |
| P09-02 | Register As-Of Cutoff (`06 Nov` vs `30 Nov`) | Auditor | Acc Dep `0.00` on 06 Nov; `1,000` on 30 Nov | | |
| P09-03 | Depreciation Run #1 (`JV-2026-00010`) | Administrator | Posted `1,000`, 4-eye trail verified | | |
| P09-04 | Fixed Asset PDF Export Formatting | Administrator | Clean borders, wrapped text, no overlap | | |

---

## C. Developer Technical QA

- **Verified Routes (`routes/modules/assets.php`, `routes/modules/operational-reports.php`):** `/asset-categories`, `/fixed-assets`, `/fixed-assets/register`, `/fixed-assets/{fixedAsset}/activate|retire|documents`, `/depreciation-runs`, `/depreciation-runs/{depreciationRun}/submit|approve|reject|post|reverse|discard`, `/reports/assets/*` + `/export/{format}`.
- **Key Controllers & Services:** `AssetCategoryController`, `FixedAssetController`, `DepreciationRunController`, `AssetReportController`, `AssetReportService`, `ReportExporter`.
- **Database Tables:** `asset_categories`, `fixed_assets`, `fixed_asset_documents`, `depreciation_runs`, `depreciation_run_lines`.
- **Key Permissions:** `asset_categories.*`, `fixed_assets.*`, `depreciation.*`, `asset_reports.export`.
- **Safe Isolated Pest Commands (SQLite `:memory:`):**
  ```powershell
  php artisan test --compact tests/Feature/FixedAssetTest.php tests/Feature/AssetReportTest.php tests/Feature/ReportExporterTest.php tests/Feature/PurchaseBillLineManagementTest.php
  ```

---

## D. Safety Rules

- **`READ-ONLY` (Safe):** Viewing `/fixed-assets`, `/fixed-assets/register`, `/depreciation-runs`, `/reports/assets/*`, aur PDF/CSV/XLSX exports.
- **`MUTATING` (Approved Test Only):** Creating test draft assets ya previewing depreciation runs (without posting on active DB).
- **`RESTRICTED`:** Active UAT DB mein Asset `FA-000001`, Depreciation Run `#1` (`JV-2026-00010`), ya unpaid Purchase Bill `#9` ko modify/reverse/pay na karein.

---

## E. Final Phase Summary & Signoff

- **Verified Results:** Step 9A-26 complete reconciliation PASS — GL `12201` (Dr 60k), `21101` (Cr 60k), `55102` (Dr 1k), `12502` (Cr 1k) 100% matched with PKR 0 cash impact; Audits `#879`, `#895`, `#896`, `#901` verified.
- **Resolved Defects:** `CR-2026-010` (PB edit `null` fund preservation), `CR-2026-011` (Register `as_of` date cutoff), `ReportExporter::pdfRow` header line overlap & text wrapping fix.
- **Pending Client Decisions:**
  1. Formal depreciation rates by asset category & minimum capitalization threshold.
  2. Accountant review of unpaid PKR 60,000 Furniture bill (`PB #9`) before settlement (linked to Phase 14 `21101` interim Operating note).
  3. Manual browser retest of `CR-2026-010` & `CR-2026-011` and formal client signoff.
- **Related CRs:** `CR-2026-010`, `CR-2026-011` (Open pending browser retest / client signoff).

| Reviewer | Role | Status | Signature | Date |
| :--- | :--- | :---: | :--- | :--- |
| | Client / Finance Lead | `PENDING` | | |
| | Technical Lead | `PASS (Tech)` | | |
