# RDI Phase 8 — User & Admin Dashboards

## Architecture
Dashboard data is read through a dedicated versioned endpoint and layered backend:

`/api/v1/dashboard.php -> DashboardController -> DashboardService -> DashboardRepository -> MySQL`

The service decides which dataset is available from server-side permissions. Researchers never receive global Admin KPI/chart queries. Admin/Super Admin metrics are also permission-gated per module.

No chart library is required. The frontend renders responsive HTML progress/bar charts and an SVG activity chart, keeping the build dependency-free and compatible with the Phase 6 CSP.

## Migration
Run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

New migration:

- `008_phase8_dashboards.php` — adds read-performance indexes only. Dashboard KPI values are calculated from existing source tables instead of being duplicated/stored.

Indexes added:

- `tasks(assignee_user_id,status,due_date)`
- `projects(status,updated_at)`
- `hr_requests(user_id,status,requested_at)`
- `research_news(approved,published_at)`
- `users(status,deleted_at)`

## User dashboard
For Researcher/Intern or another non-admin account, Dashboard shows:

- My Projects
- My Active Tasks
- Upcoming Deadlines
- Completed Tasks
- HR Requests
- Recent Notifications
- Research Workspace link
- Summary cards for projects, active/completed/overdue tasks, pending HR and unread notifications

Project/task data is scoped to the logged-in account on the server.

## Admin dashboard
For a permission-authorized administrator, Dashboard shows the requested KPI cards:

- Active Members
- Active Projects
- Open Tasks
- Overdue Tasks
- Pending HR Requests
- Pending Members
- Research News Today

Charts:

- Task Completion — counts by six Kanban statuses
- Project Progress — average task completion per project
- User Activity — audit-log volume across the last 14 days

It also shows recent platform activity and the administrator's latest notifications.

## Added files

- `api/v1/dashboard.php`
- `app/Controllers/DashboardController.php`
- `app/Services/DashboardService.php`
- `app/Database/DashboardRepository.php`
- `database/migrations/008_phase8_dashboards.php`
- `tests/phase8_dashboard_service_test.php`
- `tests/phase8_static_checks.py`
- `README-PHASE8-DASHBOARDS.md`

## Changed files

- `index.php`
- `js/script.js`
- `css/style.css`

## Local XAMPP test checklist

1. Keep the existing `.env` from Phase 7.
2. Start Apache and MySQL.
3. Run `database/migrate.php` and confirm migration `008` is applied.
4. Log in as a Researcher/Intern:
   - Dashboard must show only their projects.
   - Active/completed tasks must be tasks assigned to that account.
   - Deadline list must show the account's unfinished dated tasks.
   - HR requests must belong to that user.
   - Recent notifications must belong to that user.
   - Research Workspace opens Projects.
5. Log in as Admin/Super Admin:
   - Confirm all seven KPI cards appear.
   - Verify KPI values against the relevant tables/admin pages.
   - Confirm Task Completion chart changes after a task status move.
   - Confirm Project Progress responds to task completion percentages.
   - Confirm User Activity displays 14 days of audit activity.
6. Test the Refresh button.
7. Test desktop plus approximately 768px tablet and 390px mobile widths.
8. Try `/api/v1/dashboard.php` while logged out; it must return HTTP 401 JSON.
9. Verify a Researcher cannot receive global Admin KPI/chart data from the endpoint.

## Automated validation
Run:

```bat
C:\xampp\php\php.exe tests\phase8_dashboard_service_test.php
python tests\phase8_static_checks.py
```

The complete Phase 1–8 regression suite should also be run after installation.
