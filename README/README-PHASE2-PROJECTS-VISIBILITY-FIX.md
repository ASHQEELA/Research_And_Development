# Phase 2 Projects Visibility Fix

This is a Phase-2-only repair. It does not add Phase 3+ features.

## Why Projects could disappear
Older RDI databases may still have `user`/`member` roles or may be missing the new Phase 2 role-permission rows. The frontend correctly hides `Projects` when the logged-in account does not have `view_projects`, so the workspace can appear to be missing even though the Phase 2 code is present.

## Repair migration
`database/migrations/002a_phase2_project_visibility_repair.php`

It:
- maps legacy `user` / `member` roles to `researcher`;
- restores `view_projects`, `manage_projects`, `comment_projects`, and `assign_projects` definitions;
- restores Phase 2 default role mappings;
- ensures every project leader is also a project member.

## Apply
From XAMPP CMD:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Expected:

```text
Applied: 002a_phase2_project_visibility_repair.php
```

Then log out and log back in.

## Diagnose
Run:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\phase2-projects-diagnose.php
```

All Phase 2 permission/table checks should show PASS.

## Visibility rules
- Super Admin / Admin: can see all projects.
- Researcher: only projects they lead or are assigned to.
- A researcher with no assignment will see an empty Projects workspace; this is expected.
