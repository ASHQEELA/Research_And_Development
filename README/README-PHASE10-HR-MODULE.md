# RDI Phase 10 — HR Module

Phase 10 upgrades the existing HR document-request feature into a structured HR module while preserving Phases 1–9.

## Architecture

```text
/api/v1/hr.php
        ↓
HrController
        ↓
HrService
        ↓
HrRepository
        ↓
MySQL
```

The existing `api/hr.php` remains as a backward-compatible adapter. New frontend code uses `/api/v1/hr.php`.

## Migration

Run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Phase 10 adds:

```text
database/migrations/010_phase10_hr_module.php
```

The migration creates/extends:

- `hr_employees` — employee information, position, joining date, employment status
- `hr_salary_records` — dated salary history
- `hr_attendance` — daily attendance records
- `hr_leave_requests` — leave request and approval workflow
- `hr_certificate_history` — generated/approved document history
- `hr_nda_records` — NDA signing/history records
- `hr_requests.pay_period` — salary document period
- `hr_documents.source_snapshot` — immutable source values used when a document was approved/generated

It also adds HR permissions:

- `view_hr_records`
- `manage_hr_records`
- `manage_attendance`
- `request_leave`
- `manage_leave_requests`
- `view_salary_data`
- `manage_salary_data`

Normal Admin receives operational HR permissions but **does not receive salary permissions by default**. Super Admin can explicitly grant salary permissions through the Phase 7 RBAC screen.

## Salary-data security

Salary data is intentionally separate from general HR administration.

- `view_salary_data` is required to read salary history or approve/view another employee's salary-backed document.
- `manage_salary_data` is required to create/delete salary records.
- Employee/attendance/leave management alone does not expose salary data.
- Salary Certificate and Payslip generation uses stored salary records. It does not accept a manually typed salary amount.
- If no salary record covers the requested pay period, approval fails safely.
- Approved salary documents store a source snapshot so historical documents remain traceable even if salary changes later.
- Protected-file authorization also checks salary permission for HR viewers of another employee's salary documents.

## HR workflows

### Employee records

HR-authorized admins can maintain:

- position
- department/team
- joining date
- employment status
- employment notes

### Attendance

HR-authorized admins can record attendance. Members can see their own recent attendance in **My HR Workspace**.

### Leave

```text
Member requests leave
        ↓
HR permission holders are notified
        ↓
HR approves/rejects
        ↓
Member receives notification
        ↓
Approved dates are recorded as Leave attendance
```

### HR documents

Supported existing document types remain available, including Salary Certificate, Payslip, Employment Certificate, Certificate, NOC, NDA and Joining Letter.

Workflow:

```text
Requested → Accepted → Under Review → Approved
                         ↘ Rejected
```

Salary Certificate/Payslip requests include a `YYYY-MM` pay period and use the salary record effective for that period.

### Certificate/NDA history

Approved documents are written to certificate history. Approved/signed NDA activity is kept in NDA history.

## Installation

1. Back up your current database and project.
2. Replace Phase 9 application files with the Phase 10 build.
3. Keep your existing `.env`; Phase 10 introduces no new environment secrets.
4. Run migration 010:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Expected output includes:

```text
Applied: 010_phase10_hr_module.php
```

5. Log out and log back in so refreshed RBAC permissions are loaded.
6. Keep the Phase 5 mail worker and existing cron jobs running for email/notification delivery.

## Manual test checklist

### Employee and attendance

1. Login as Admin/Super Admin.
2. Open **Member Portal → HR Management → Employees**.
3. Edit an employee position, joining date and employment status.
4. Open **Attendance** and create an attendance record.
5. Login as the employee and verify it appears under **My HR Workspace**.

### Leave workflow

1. As a Researcher/Intern, request leave.
2. Confirm HR permission holders receive a notification.
3. As Admin, approve the request.
4. Confirm the requester receives the decision notification.
5. Confirm approved dates appear as `Leave` in attendance.

### Salary isolation

1. Login as a normal Admin with no salary permission.
2. Open HR Management and confirm salary data/actions are unavailable/denied server-side.
3. As Super Admin, grant `view_salary_data` and `manage_salary_data` to the intended HR role/user.
4. Login again and add a salary record with effective dates, basic salary, allowances and deductions.

### Salary Certificate / Payslip

1. Request a Salary Certificate or Payslip for a specific month.
2. Try approving it before a salary record covers that month — approval should fail safely.
3. Add the applicable salary record.
4. Run the document through Accepted → Under Review → Approved.
5. Verify the generated document uses stored salary figures and Payslip calculates gross/net pay.
6. Confirm the approved item appears in certificate history.
7. Confirm an unrelated/non-salary-authorized admin cannot access another employee's salary document.

### NDA

1. Request/approve an NDA.
2. Complete the existing typed-name signature flow.
3. Verify NDA history records the activity.

### Responsive checks

Test the HR pages at approximately:

- 390px mobile
- 768px tablet
- desktop

Check HR tabs, tables/cards, forms and action buttons for horizontal overflow and usability.

## Files added

```text
api/v1/hr.php
app/Controllers/HrController.php
app/Database/HrRepository.php
app/Services/HrService.php
database/migrations/010_phase10_hr_module.php
tests/phase10_hr_service_test.php
tests/phase10_static_checks.py
README-PHASE10-HR-MODULE.md
```

## Files changed

```text
api/hr-document.php
api/hr.php
app/Database/DashboardRepository.php
app/Database/FileAccessRepository.php
app/Database/NotificationRepository.php
app/Services/ActivityService.php
app/Services/FilePolicyService.php
app/Services/NotificationService.php
css/style.css
database/install.php
database/schema.sql
includes/state.php
index.php
js/script.js
```

## Automated validation

Phase 10 tests cover:

- own HR overview without exposing raw salary
- HR employee updates
- salary permission denial for ordinary Admin
- salary-authorized salary creation
- leave request/approval + notifications
- approved-leave attendance records
- salary-document permission checks
- salary-backed Payslip generation
- certificate history
- protected salary-document file access
- versioned authenticated HR API
- prepared-statement audit
- duplicate HTML ID check
- responsive HR UI hooks

A real browser/MySQL integration test still needs to be performed on the target XAMPP/server instance after migration 010.
