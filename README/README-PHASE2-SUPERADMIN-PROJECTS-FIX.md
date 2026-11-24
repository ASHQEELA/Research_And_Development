# Phase 2 — Super Admin Projects Visibility Fix

This is a Phase-2-only repair build. It does not include Phase 3+ features.

## Problem fixed
Older RDI databases can store the Super Admin role using variants such as:
- `superadmin`
- `Super Admin`
- `super-admin`
- `super_administrator`

Phase 2 originally expected the exact slug `super_admin`. That could hide the Projects menu or deny project permissions even though the account was conceptually a Super Admin.

## Fix
Migration added:

`database/migrations/002b_phase2_superadmin_role_repair.php`

It:
- normalizes legacy Super Admin role values to `super_admin`
- ensures the canonical Super Admin role exists
- restores `view_projects`, `manage_projects`, `comment_projects`, and `assign_projects`
- removes only project-specific user permission overrides from Super Admin accounts
- leaves project data and researcher memberships untouched

The PHP and JavaScript authorization helpers now normalize legacy role spellings as well.

## Apply
Keep your existing `.env`, replace the Phase 2 files, then run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Expected:

`Applied: 002b_phase2_superadmin_role_repair.php`

Then log out and log back in, or refresh the page completely.

## Diagnostic
Run:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\phase2-projects-diagnose.php
```

Look for:
- `Super Admin role normalization — PASS`
- `Super Admin server project access — PASS`
- `super_admin Phase 2 permissions — PASS`

## Verification
Login as Super Admin and open:

Member Portal → Projects

The Projects item must be visible. Super Admin should be able to see all existing projects and create a new one.

Researchers remain scoped to projects where they are a leader/member.
