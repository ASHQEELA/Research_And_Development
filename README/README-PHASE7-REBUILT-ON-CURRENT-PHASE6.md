# RDI Phase 7 — Roles & Permissions
## Rebuilt on the current corrected Phase 6 baseline

This release preserves the current Phase 6 fixes, including:
- Phase 2 project visibility / Super Admin / schema / collation repairs
- Phase 2 admin UI consistency
- Phase 3 Kanban
- Phase 4 protected uploads
- public navigation single-click fix
- portal light/dark mode
- auth contrast fixes
- password show/hide controls
- portal SVG icons
- Phase 5 mail queue / PHPMailer
- Phase 6 CSRF, secure sessions, lockouts, email verification and TOTP
- Phase 6 light-mode surface consistency patch

## Phase 7 adds
- Central `hasPermission()` authorization helper
- Super Admin / Admin / Researcher / Intern boundaries
- Super Admin-only administrator management
- Editable role-permission templates
- Protected Super Admin permissions
- Per-user permission overrides
- Super Admin Security Policy panel
- Super Admin System Configuration permission
- Stable automatic Member IDs:
  - `RDI-RES-YYYY-####`
  - `RDI-INT-YYYY-####`
  - `RDI-ADM-YYYY-####`
- Versioned Phase 7 APIs under `/api/v1/`
- Audit logging for RBAC/config actions

## Migration
Run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Expected new migration:

```text
Applied: 007_phase7_roles_permissions.php
```

Then log out and log back in so the session receives the new effective permissions.

## Preserve when upgrading
Keep your existing:
- `.env`
- `composer.lock`
- `vendor/`
- MySQL database
- `C:\xampp\rdi-private\uploads`

## Important permission boundary
- Super Admin: RBAC, security policy, system configuration, Admin/Super Admin accounts
- Admin: operational users/projects/tasks/HR/content/research-news administration
- Researcher / Intern: scoped member access only

Changing a user's role does not change their already-issued Member ID.
