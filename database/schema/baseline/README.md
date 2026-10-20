# HRMS baseline schema (one migration per table)

Generated from `nvqf_main_db_19_oct_2026` via `mysqldump --no-data`.

## Contents

- `mysql-schema-raw.sql` — raw `CREATE TABLE` dump (source of truth)
- `generate_baseline_migrations.php` — splits dump into `database/migrations/2026_10_19_200xxx_create_*_table.php`

## Regenerate (does not run migrate)

```bash
# Refresh dump (mysqldump -r writes UTF-8)
C:\xampp\mysql\bin\mysqldump.exe -u root --no-data --skip-comments --compact -r database/schema/baseline/mysql-schema-raw.sql nvqf_main_db_19_oct_2026 <table list...>

php database/schema/baseline/generate_baseline_migrations.php
```

Previous incremental migrations are moved to `database/migrations_archive_pre_baseline_*` (not deleted).

## Notes

- `login` / `sys_*` are **not** included (shared platform tables).
- Each migration wraps create with `SET FOREIGN_KEY_CHECKS=0`.
- Do not run `migrate` until you are ready to validate on a throwaway DB.
