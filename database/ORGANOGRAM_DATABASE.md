# NAVTTC organogram in the database

The NAVTTC organogram is stored as **tier tables** (Head → Regional Office → Sub Office → Wing → Section → DD → AD) plus a unified `hrms_org_units` tree for Filament admin. Employee records reference tier table rows directly.

## Hierarchy

**Head Office path (unchanged):** Head → Wing → Section → DD → AD (`officeScope = head_office`)

**Regional path:** Head → Regional Office → Sub Office → Wing → Section → DD → AD

Wings, sections, deputy directors, and assistant directors carry an `officeScope` enum: `head_office`, `regional_office`, or `sub_office`. The scope determines which parent a wing attaches to (Head, Regional Office, or Sub Office).

## Tier tables

| Table | Model | Parent FK | UI tier |
|-------|--------|-----------|---------|
| `hrms_org_heads` | `HrmsOrgHead` | — | Head |
| `hrms_org_regional_offices` | `HrmsOrgRegionalOffice` | `headId` → `hrms_org_heads` | Regional Office |
| `hrms_org_sub_offices` | `HrmsOrgSubOffice` | `regionalOfficeId` → `hrms_org_regional_offices` | Sub Office |
| `hrms_org_wings` | `HrmsOrgWing` | `headId` **or** `regionalOfficeId` **or** `subOfficeId` (via `officeScope`) | Wing |
| `hrms_org_sections` | `HrmsOrgSection` | `wingId` → `hrms_org_wings` | Section |
| `hrms_org_section_1` | `HrmsOrgSection1` | `sectionId` → `hrms_org_sections` | Deputy Director |
| `hrms_org_section_2` | `HrmsOrgSection2` | `section1Id` → `hrms_org_section_1` | Assistant Director |

Wing parent FKs are mutually exclusive: exactly one of `headId`, `regionalOfficeId`, `subOfficeId` is set per wing row.

Section / DD / AD tier rows denormalize `officeScope` from their parent wing for list filtering.

## Employee & designation placement

`hrms_employees` and `hrms_designations` columns point at tier rows:

| Column | References |
|--------|------------|
| `orgHeadId` | `hrms_org_heads.id` |
| `orgRegionalOfficeId` | `hrms_org_regional_offices.id` |
| `orgSubOfficeId` | `hrms_org_sub_offices.id` |
| `orgWingId` | `hrms_org_wings.id` |
| `orgSectionId` | `hrms_org_sections.id` |
| `orgSubSection1Id` | `hrms_org_section_1.id` |
| `orgSubSection2Id` | `hrms_org_section_2.id` |

Employee/designation forms use an **Office type** selector first, then cascade RO → SO (when sub-office scope) → Wing → Section → DD → AD.

## Office types (`hrms_offices`)

`hrms_offices` holds **exactly 3 rows** — office types, not physical locations:

| code | name | type |
|------|------|------|
| `HEAD_OFFICE` | Head Office | `head_office` |
| `REGIONAL_OFFICE` | Regional Office | `regional_office` |
| `SUB_OFFICE` | Sub Office | `sub_office` |

- **`centreId`** on `hrms_posts` / `hrms_employee_postings` points at one of these 3 type IDs.
- **Physical location** is stored on organogram FKs: `orgHeadId` / `orgRegionalOfficeId` / `orgSubOfficeId` (on employees, designations, postings, and posts).

## Unified view (Filament admin)

`hrms_org_units` is a flattened tree with extended `level` enum (`regional_office`, `sub_office`, …) and optional `officeScope` on wing-and-below rows.

`hrms_org_unit_tier_map` links each unified `hrms_org_units.id` to the corresponding tier row (`level` + `tierId`).

Sync services:

- `php artisan hrms:sync-organogram` — upserts HQ tree + 5 RO/SO pairs, rebuilds unified units
- `App\Services\Hrms\HrmsOrganogramTierSync::syncOrgUnit()` — called on Filament create/edit for wings through AD, RO, and SO

## Regional / sub office seed data

`database/seeders/data/navttc_regional_offices.php` defines five RO/SO pairs (ICT/GB & AJK, Karachi/Larkana, Lahore/Multan, Peshawar/FATA, Quetta/Gawadar).

`database/seeders/data/navttc_regional_hierarchy.php` defines wing → section → DD → AD trees per RO/SO from the April 2024 organogram PDF. HQ seed in `navttc_hq_org_tree.php` is unchanged (`officeScope = head_office`).

Run `php artisan hrms:sync-organogram` to upsert HQ, RO/SO masters, and regional branch trees without altering existing HQ wing IDs (`org-wing-pd`, `org-wing-af`, `org-wing-ac`, `org-wing-sc`).

## Migrations & sync

```bash
php artisan migrate
php artisan hrms:sync-organogram
```

Use `--fresh` only in development to wipe and re-seed tier tables from the HQ org tree.

## ER diagram

```mermaid
erDiagram
    hrms_org_heads ||--o{ hrms_org_regional_offices : headId
    hrms_org_regional_offices ||--o{ hrms_org_sub_offices : regionalOfficeId
    hrms_org_heads ||--o{ hrms_org_wings : headId
    hrms_org_regional_offices ||--o{ hrms_org_wings : regionalOfficeId
    hrms_org_sub_offices ||--o{ hrms_org_wings : subOfficeId
    hrms_org_wings ||--o{ hrms_org_sections : wingId
    hrms_org_sections ||--o{ hrms_org_section_1 : sectionId
    hrms_org_section_1 ||--o{ hrms_org_section_2 : section1Id
    hrms_employees }o--|| hrms_org_heads : orgHeadId
    hrms_employees }o--o| hrms_org_regional_offices : orgRegionalOfficeId
    hrms_employees }o--o| hrms_org_sub_offices : orgSubOfficeId
    hrms_employees }o--|| hrms_org_wings : orgWingId
    hrms_offices ||--o{ hrms_posts : centreId
    hrms_posts }o--o| hrms_org_heads : orgHeadId
    hrms_posts }o--o| hrms_org_regional_offices : orgRegionalOfficeId
    hrms_posts }o--o| hrms_org_sub_offices : orgSubOfficeId
```

## Admin URLs

| Level | URL slug |
|-------|----------|
| Head | `/admin/head` |
| Regional Offices | `/admin/regional-offices` |
| Sub Offices | `/admin/sub-offices` |
| Wings | `/admin/wings` |
| Sections | `/admin/sections` |
| Deputy Directors | `/admin/deputy-directors` |
| Assistant Directors | `/admin/assistant-directors` |
