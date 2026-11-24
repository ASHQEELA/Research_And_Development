# RDI Phase 7 — Roles & Permissions

## Summary
Phase 7 separates Super Admin authority from operational Admin authority, centralizes authorization on `hasPermission()`, adds versioned RBAC/Member-ID/System/Security APIs, and generates stable sequential RDI Member IDs.

## Role boundaries

### Super Admin
Super Admin retains every permission and is the only role allowed to:
- Edit role permission templates
- Assign roles or direct user permission overrides
- Manage Admin/Super Admin accounts
- Manage platform security policy
- Manage system configuration
- Create administrator Member IDs

### Admin
Admin can manage ordinary members and operational modules:
- User profiles/status for non-admin accounts
- RDI Member IDs for Researcher/Intern accounts
- Projects and project membership
- Tasks/Kanban
- HR requests
- Gallery, blogs, homepage content and research news
- Audit log access

Admin cannot modify an Admin/Super Admin account, RBAC templates, protected permissions, security policy, or system configuration.

### Researcher / Intern
Researcher and Intern receive scoped project/task/comment/HR-request/AI-Buddy access. Project membership still controls project visibility.

## Member ID format
Member IDs are generated on the server and are never entered manually:
- `RDI-RES-2026-0001` — Researcher
- `RDI-INT-2026-0001` — Intern
- `RDI-ADM-2026-0001` — Admin/Super Admin invitation

The sequence is transactionally generated from `member_id_sequences` using a row lock. The user's role is stored separately; changing a user's role does not rewrite their existing Member ID.

## Security policy
The Super Admin page can update non-secret security policy values:
- Minimum password length
- Login attempt limit
- Login attempt window
- Temporary lock duration
- Email verification requirement
- TOTP issuer

Credentials, SMTP secrets, database passwords, AI keys and `APP_KEY` remain in `.env` and are never written into MySQL by this page.

## Migration
Added:

`database/migrations/007_phase7_roles_permissions.php`

It:
1. Adds `roles.member_code`.
2. Adds `member_id_sequences`.
3. Adds the `intern` system role.
4. Adds `manage_admins`, `manage_security_settings`, and `manage_system_config` permissions.
5. Rebuilds the system-role permission templates for the Phase 7 boundary.
6. Removes legacy protected permission overrides from non-Super-Admin users.
7. Seeds non-secret security policy settings.
8. Seeds sequence counters from existing new-format Member IDs without rewriting existing IDs.

## Main files added
- `api/v1/roles.php`
- `api/v1/member-ids.php`
- `api/v1/users.php`
- `api/v1/system-config.php`
- `api/v1/security-policy.php`
- `app/Database/RolePermissionRepository.php`
- `app/Database/MemberIdRepository.php`
- `app/Database/SystemConfigRepository.php`
- `app/Database/SecurityPolicyRepository.php`
- `app/Services/RolePermissionService.php`
- `app/Services/MemberIdService.php`
- `app/Services/SystemConfigService.php`
- `app/Services/SecurityPolicyService.php`
- `app/Controllers/RolePermissionController.php`
- `app/Controllers/MemberIdController.php`
- `app/Controllers/SystemConfigController.php`
- `app/Controllers/SecurityPolicyController.php`
- `tests/phase7_roles_permissions_test.php`
- `tests/phase7_static_checks.py`

## Important files changed
- `includes/db.php`
- `includes/state.php`
- `includes/security.php`
- `api/users.php`
- `api/state.php`
- `api/auth.php`
- `api/register.php`
- `api/rbac.php`
- `api/member-ids.php`
- `database/install.php`
- `database/repair-admin.php`
- `database/schema.sql`
- `index.php`
- `js/script.js`
- `css/style.css`
- Earlier static regression tests where the helper name changed from `has_permission()` to `hasPermission()`.

## Install / upgrade on XAMPP
Keep your existing `.env` and private upload directory.

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Expected migration:

`Applied: 007_phase7_roles_permissions.php`

Then reload the browser with `Ctrl + F5` and sign in again so the session receives the new effective permissions.

## Test checklist
1. Sign in as Super Admin.
2. Open **Super Admin → Role Permissions** and verify Admin/Researcher/Intern templates appear.
3. Verify protected permissions show as Super-Admin-only on non-Super roles.
4. Save an operational Admin permission change and confirm an audit-log entry exists.
5. Open **Security Policy**, change a harmless test value such as login attempts, save, reload, and confirm it persists.
6. Open **RDI Member IDs** and create a Researcher invitation; verify format `RDI-RES-YYYY-####`.
7. Create an Intern invitation; verify format `RDI-INT-YYYY-####`.
8. Create an Admin invitation as Super Admin; verify format `RDI-ADM-YYYY-####`.
9. Change a test Researcher user's role and confirm their existing `rdi_member_id` does not change.
10. Sign in as normal Admin and verify:
   - Role Permissions is unavailable.
   - System Settings is unavailable.
   - Admin/Super Admin rows are marked Super Admin controlled.
   - Admin cannot create an Admin invitation through a direct API request.
   - Admin can still manage Researcher/Intern users, projects, tasks, HR, blogs and gallery.
11. Try POSTing directly to `/api/v1/roles.php`, `/api/v1/security-policy.php`, or `/api/v1/system-config.php` as Admin and verify HTTP 403.
12. Confirm audit logs record role changes, Member ID actions, security-policy updates and system-config changes.
13. Test the RBAC grid at desktop, tablet and mobile widths.

## Automated validation completed
- Phase 1 service/static tests: PASS
- Phase 2 service/static tests: PASS
- Phase 3 service/static tests: PASS
- Phase 4 service/static tests: PASS
- Phase 5 service/static tests: PASS
- Phase 6 service/static tests: PASS
- Phase 7 roles/permissions tests: PASS
- Phase 7 static/security checks: PASS
- JavaScript syntax: PASS
- PHP syntax across the project: PASS
- Runtime direct PDO `query()` / `exec()` audit: clean
- Duplicate HTML ID check: clean

A real browser/MySQL integration test must still be run against your local XAMPP instance after applying migration 007.
