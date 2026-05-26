# HQ organogram in the database



The NAVTTC HQ organogram is stored as **five related tables** (Head → Wing → Section → DD → AD). Employee records reference these tier tables directly.



## Tier tables



| Table | Model | Parent FK | UI tier |

|-------|--------|-----------|---------|

| `hrms_org_heads` | `HrmsOrgHead` | — | Executive Director (Head) |

| `hrms_org_wings` | `HrmsOrgWing` | `headId` → `hrms_org_heads` | Director General (Wing) |

| `hrms_org_sections` | `HrmsOrgSection` | `wingId` → `hrms_org_wings` | Director (section) |

| `hrms_org_section_1` | `HrmsOrgSection1` | `sectionId` → `hrms_org_sections` | Deputy Director (DD) |

| `hrms_org_section_2` | `HrmsOrgSection2` | `section1Id` → `hrms_org_section_1` | Assistant Director (AD) |



## Employee placement



`hrms_employees` columns point at the matching tier row:



| Column | References |

|--------|------------|

| `orgHeadId` | `hrms_org_heads.id` |

| `orgWingId` | `hrms_org_wings.id` |

| `orgSectionId` | `hrms_org_sections.id` |

| `orgSubSection1Id` | `hrms_org_section_1.id` |

| `orgSubSection2Id` | `hrms_org_section_2.id` |



## Unified view (Filament admin)



`hrms_org_units` remains a **flattened tree** (same `level` enum as before) for the Organogram admin UI. It is kept in sync via `App\Services\Hrms\HrmsOrganogramTierSync::rebuildUnifiedOrgUnits()`.



`hrms_org_unit_tier_map` links each unified `hrms_org_units.id` to the corresponding tier row (`level` + `tierId`).



## Database



Laravel `.env` uses **`navttc_hrms_standalone`** (see `DB_DATABASE`).



Example queries:



```sql

SELECT COUNT(*) FROM hrms_org_heads;

SELECT COUNT(*) FROM hrms_org_wings;

SELECT COUNT(*) FROM hrms_org_sections;

SELECT COUNT(*) FROM hrms_org_section_1;

SELECT COUNT(*) FROM hrms_org_section_2;



SELECT w.id, w.code, w.name, h.name AS head

FROM hrms_org_wings w

JOIN hrms_org_heads h ON h.id = w.headId

ORDER BY w.sortOrder;



SELECT s.id, s.name, w.name AS wing

FROM hrms_org_sections s

JOIN hrms_org_wings w ON w.id = s.wingId

ORDER BY s.name;

```



Expected counts after seed/migrate: **1** head, **4** wings, **14** sections, **14** DD, **14** AD (**47** map rows).



## Migrations & seed



```bash

php artisan migrate

php artisan db:seed --class=HrmsNavttcMasterDesignationsSeeder

php artisan db:seed --class=HrmsOrgUnitsSeeder

```



`HrmsOrgUnitsSeeder` seeds tier tables from `database/seeders/data/navttc_hq_org_tree.php` and rebuilds `hrms_org_units`. It skips if `hrms_org_heads` already has rows.



Fresh organogram (development only):



```sql

SET FOREIGN_KEY_CHECKS=0;

TRUNCATE hrms_org_unit_tier_map;

TRUNCATE hrms_org_section_2;

TRUNCATE hrms_org_section_1;

TRUNCATE hrms_org_sections;

TRUNCATE hrms_org_wings;

TRUNCATE hrms_org_heads;

TRUNCATE hrms_org_units;

SET FOREIGN_KEY_CHECKS=1;

```



Then run `php artisan db:seed --class=HrmsOrgUnitsSeeder`.



## ER diagram



```mermaid

erDiagram

    hrms_org_heads ||--o{ hrms_org_wings : headId

    hrms_org_wings ||--o{ hrms_org_sections : wingId

    hrms_org_sections ||--o{ hrms_org_section_1 : sectionId

    hrms_org_section_1 ||--o{ hrms_org_section_2 : section1Id

    hrms_employees }o--|| hrms_org_heads : orgHeadId

    hrms_employees }o--|| hrms_org_wings : orgWingId

    hrms_employees }o--|| hrms_org_sections : orgSectionId

    hrms_employees }o--|| hrms_org_section_1 : orgSubSection1Id

    hrms_employees }o--|| hrms_org_section_2 : orgSubSection2Id

```


