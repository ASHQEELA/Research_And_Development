# RDI Phase 2 Project Database Fetch Fix

This Phase-2-only repair targets the error where the Projects workspace is visible but the API reports a database/project-fetch failure.

## Root cause
Older RDI databases can already contain a `projects` table but not the Phase 2 columns used by `ProjectRepository`, especially:

- `leader_user_id`
- `start_date`
- `end_date`
- `updated_at`

The list query also expects `tasks.project_id` and the Phase 2 project support tables.

## Migration added
`database/migrations/002c_phase2_project_schema_repair.php`

The migration is idempotent: it checks `information_schema` and only creates missing tables/columns/indexes. It does not delete project data.

## Apply
Keep your existing `.env`, replace the Phase 2 files, then run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Expected:

```text
Applied: 002c_phase2_project_schema_repair.php
```

Then log out, log back in, and open Member Portal -> Projects.

## Exact diagnostic
If Projects still cannot load:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\phase2-projects-db-diagnose.php
```

The final line `Exact Phase 2 project list query` shows the actual SQL error instead of the generic API database message.
