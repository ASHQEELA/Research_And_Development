# RDI Phase 10 — HR Module + Vertical Spacing Normalization

This build is based on the latest corrected Phase 9 baseline, including visual hierarchy, control/text alignment, project contrast, and normalized horizontal spacing.

## Vertical spacing normalization
The portal now uses one shared top-to-bottom rhythm across modules:
- shared page/topbar vertical gutters
- shared toolbar-to-content spacing
- shared card/form/table section gaps
- consistent `top-gap` behavior
- consistent Projects, Notifications, Activity, Kanban, Dashboard, and HR vertical rhythm
- responsive mobile/tablet vertical spacing

No database change is required for the spacing update itself.

## Phase 10 HR features
- employee records: position, employment type/status, joining date, manager, work location, emergency contact, notes
- salary history with explicit `view_salary_data` / `manage_salary_data` permissions
- attendance records
- leave requests and approve/reject workflow
- certificate history
- NDA history
- salary certificates and payslips generated from stored salary records
- source snapshots for generated salary documents
- HR notifications and audit integration
- protected salary-document access
- versioned `/api/v1/hr.php` controller/service/repository stack

## Migration
Run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Expected new migration:

`010_phase10_hr_module.php`

## Upgrade preservation
Keep your existing `.env`, `composer.lock`, `vendor/`, MySQL data, and protected upload directory.

## Salary permissions
Normal operational HR access does not automatically expose salary data. Super Admin must explicitly grant:
- `view_salary_data`
- `manage_salary_data`

## Validation performed
- Phase 1–10 service tests: PASS
- Phase 1–10 static/security checks: PASS
- Phase 10 static/security checks: 35 PASS
- PHP lint: 132 files PASS
- JavaScript syntax: PASS
- duplicate HTML IDs: none
- prepared-statement audit: PASS
