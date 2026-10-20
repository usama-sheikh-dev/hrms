# Baseline migration + seeder test report

**Date:** 2026-10-19  
**Test DB:** `nvqf_hrms_baseline_test` (throwaway)  
**Reference schema:** `nvqf_main_db_19_oct_2026`  
**Main app DB:** `nvqf_main_db` — **not modified** (`.env` left as `DB_DATABASE=nvqf_main_db`)

## Result: PASS

| Step | Result |
|------|--------|
| Create test DB + import `login` / `sys_*` | PASS |
| `php artisan migrate` (73 files, env override) | PASS |
| Column/table diff vs reference | PASS — 67 `hrms_*` tables, 675 columns, no missing/extra/type mismatches |
| `php artisan db:seed` | PASS (all seeders DONE) |
| Main DB baseline migrations applied | No (`0` rows) |

## Seed spot checks (test DB)

| Catalog | Count |
|---------|------:|
| employee_types | 6 |
| offices | 3 |
| org_types | 5 |
| designations | 88 |
| pay_scales | 54 |
| leave_types | 13 |
| org_heads / org_wings | 1 / 4 |
| SS posts | 332 |
| districts | 142 |
| HRMS roles (systemId 8) | 5 |
| migrations ran | 73 |

## How it was run (safe pattern)

```powershell
$env:DB_DATABASE = 'nvqf_hrms_baseline_test'
php artisan migrate --force
php artisan db:seed --force
Remove-Item Env:DB_DATABASE
```

`.env` was never edited.
