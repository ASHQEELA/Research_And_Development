# RDI Phase 8 — Dashboards rebuilt on current Phase 7

This build adds Phase 8 dashboards on top of the current corrected Phase 7 baseline. It preserves the Phase 2 visibility/schema/collation repairs, Phase 3 Kanban, Phase 4 protected uploads and navigation/theme fixes, Phase 5 SMTP/mail queue and icon/password UX, Phase 6 security/light-mode surface fixes, and Phase 7 RBAC/member-ID plus-button cleanup.

## Phase 8 features

### Member dashboard
- My Projects
- My Active Tasks
- Upcoming Deadlines
- Completed Tasks
- HR Requests
- Recent Notifications
- Research Workspace link
- Personal summary KPIs

### Admin / Super Admin dashboard
- Active Members
- Active Projects
- Open Tasks
- Overdue Tasks
- Pending HR Requests
- Pending Members
- Research News Today
- Task completion chart
- Project progress chart
- 14-day user activity chart
- Recent platform activity
- Recent notifications

## API architecture

`/api/v1/dashboard.php` -> `DashboardController` -> `DashboardService` -> `DashboardRepository` -> MySQL

All dashboard data is permission-aware and is calculated from existing business data. No duplicated KPI snapshot table is introduced.

## Migration

Run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Expected new migration:

`008_phase8_dashboards.php`

Migration 008 adds query-performance indexes only. It does not delete or rewrite existing business data.

## Upgrade notes

Keep your existing:
- `.env`
- `composer.lock`
- `vendor/`
- MySQL database
- `C:\xampp\rdi-private\uploads`

After replacing application source files and running migration 008, log out and log back in once.

## Manual test checklist

1. Login as Researcher/Intern and open Dashboard.
2. Confirm only their projects/tasks/deadlines/HR requests/notifications appear.
3. Login as Admin/Super Admin and open Dashboard.
4. Confirm the seven KPI cards show according to permissions.
5. Confirm Task Completion, Project Progress, and User Activity charts render.
6. Use Dashboard Refresh.
7. Click a dashboard project/task row and confirm it opens the appropriate workspace.
8. Test portal light and dark modes; dashboard rows and chart tracks must remain readable.
9. Test around 390px, 768px, and desktop widths.

## Automated validation

- Phase 1–8 service suites: PASS
- Phase 1–8 static/security suites: PASS
- PHP lint: PASS
- JavaScript syntax: PASS
- Duplicate HTML IDs: none
