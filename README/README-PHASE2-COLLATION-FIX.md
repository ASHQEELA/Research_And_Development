# Phase 2 Project Collation Fix

## Problem
MySQL error 1267:

`Illegal mix of collations (utf8mb4_general_ci,IMPLICIT) and (utf8mb4_unicode_ci,IMPLICIT) for operation '='`

Older RDI tables could inherit `utf8mb4_general_ci` while Phase 2 project tables use `utf8mb4_unicode_ci`. The project list compares IDs across `projects`, `users`, `project_memberships`, and `tasks`, so mixed collations can make the list query fail.

## Fix
Migration added:

`database/migrations/002d_phase2_collation_repair.php`

It converts these tables to `utf8mb4_unicode_ci` when they exist:

- users
- projects
- project_memberships
- tasks
- project_files
- project_papers
- project_comments
- project_activity

The Phase 2 ProjectRepository also explicitly collates cross-table ID comparisons as a defensive compatibility fallback.

The Phase 2 diagnostic now prints the relevant ID-column collations before running the exact project query.

## Apply
Keep your existing `.env`, replace the current Phase 2 files, then run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Expected:

`Applied: 002d_phase2_collation_repair.php`

Then run:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\phase2-projects-db-diagnose.php
```

Expected key lines:

- `PASS  projects.id collation — utf8mb4_unicode_ci`
- `PASS  users.id collation — utf8mb4_unicode_ci`
- `PASS  project_memberships.project_id collation — utf8mb4_unicode_ci`
- `PASS  tasks.project_id collation — utf8mb4_unicode_ci`
- `PASS  Exact Phase 2 project list query — ... project(s) returned`

Finally log out, log back in, and open Member Portal -> Projects.

## Validation
- Phase 2 static checks: 22 PASS
- Phase 2 ProjectService tests: PASS
- PHP syntax: 49 files PASS
- JavaScript syntax: PASS
