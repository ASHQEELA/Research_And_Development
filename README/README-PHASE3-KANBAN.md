# RDI Phase 3 — Kanban Upgrade (rebuilt on corrected Phase 2)

This Phase 3 build is based on the latest corrected Phase 2 package and preserves all Phase 2 repairs:

- Projects visibility repair (`002a`)
- Super Admin role/project repair (`002b`)
- Project schema repair (`002c`)
- MySQL collation repair (`002d`)
- Phase 2 admin/project UI consistency patch

Phase 3 adds the task/Kanban upgrade without replacing those fixes.

## Architecture

```text
/api/v1/tasks.php
        ↓
TaskController
        ↓
TaskService
        ↓
TaskRepository
        ↓
PDO / MySQL
```

All task mutations now go through `/api/v1/tasks.php`. The legacy `api/state.php` can still return task state, but it can no longer create/edit/move/rewrite tasks. This prevents bypassing task permissions, history and audit logging.

## Migration

New migration:

- `database/migrations/003_phase3_kanban.php`

Run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

If the Phase 2 repairs were not applied yet, the migration runner applies pending files in order:

```text
002a_phase2_project_visibility_repair.php
002b_phase2_superadmin_role_repair.php
002c_phase2_project_schema_repair.php
002d_phase2_collation_repair.php
003_phase3_kanban.php
```

Migration 003:

- converts `To Do` → `Backlog`
- converts `Done` → `Completed`
- adds `Backlog`, `In Progress`, `On Hold`, `Review`, `Completed`, `Cancelled`
- adds task description
- adds assigned-by user ID
- adds completion percentage
- adds task updated timestamp
- creates `task_comments`
- creates `task_attachments`
- creates `task_history`
- adds `comment_tasks` permission

## Phase 3 features

- Six-column Kanban board
- Desktop HTML drag/drop
- Touch/pointer drag using the `⋮⋮` handle
- Status select fallback for accessibility
- Priority, deadline and completion progress
- Assigned-by tracking
- Full task create/edit for task managers
- Authorized assignee status/progress updates
- Task comments
- Attachment references
- Task history for task creation, field changes, moves, progress, comments and attachments
- Project Activity entries for project-linked task changes
- Audit log entries for important task actions
- Task-assignment notifications
- Deadline notification deep links into task detail
- Server-side authorization for every task API action
- Collation-safe cross-table task/project/user joins
- Kanban styling aligned with the corrected Phase 2 dark admin portal

### Attachment note

Phase 3 stores attachment references (name + HTTP(S) URL or application path). Phase 4 replaces these with real protected MIME-checked uploads outside the public web root.

## Main files added

- `api/v1/tasks.php`
- `app/Controllers/TaskController.php`
- `app/Services/TaskService.php`
- `app/Database/TaskRepository.php`
- `database/migrations/003_phase3_kanban.php`
- `tests/phase3_task_service_test.php`
- `tests/phase3_static_checks.py`

## Main files changed

- `api/state.php`
- `app/Database/ProjectRepository.php`
- `app/Services/NotificationService.php`
- `cron/deadline-reminders.php`
- `css/style.css`
- `database/install.php`
- `database/schema.sql`
- `includes/state.php`
- `index.php`
- `js/script.js`

## XAMPP test checklist

1. Keep your working `.env` from Phase 2.
2. Replace the project files with this Phase 3 build.
3. Start Apache and MySQL.
4. Run `database/migrate.php` and confirm `003_phase3_kanban.php` is applied.
5. Log out and log in again.
6. Open **Member Portal → Task Management**.
7. Confirm six columns: Backlog, In Progress, On Hold, Review, Completed, Cancelled.
8. As Super Admin/Admin, create a task with title, description, project, assignee, deadline, priority, status and completion percentage.
9. Assign the task to a user who belongs to the selected project.
10. Confirm the assignee receives the Phase 1 task notification.
11. Drag the task between columns on desktop and reload; the status must persist.
12. Test the `⋮⋮` touch handle at ~390 px mobile and ~768 px tablet widths.
13. Set a task to Completed and confirm completion becomes 100%.
14. Open task detail and add a comment.
15. Add an attachment reference and confirm it appears.
16. Check Task History for moves/progress/comments/attachments.
17. Open the related Project → Activity tab and confirm task activity appears.
18. Confirm a project member can view/comment when permitted, but cannot move another member's task unless authorized.
19. Confirm an unrelated researcher cannot fetch the task directly from `/api/v1/tasks.php?id=...`.
20. Confirm Projects still load correctly as Super Admin after the Phase 2 collation fixes.

## Automated validation

- Phase 1 NotificationService tests: PASS
- Phase 1 static/security checks: PASS (26)
- Phase 2 ProjectService tests: PASS
- Phase 2 static/security checks: PASS (22)
- Phase 3 TaskService tests: PASS
- Phase 3 static/security checks: PASS (20)
- PHP syntax lint: PASS
- JavaScript syntax: PASS
- Direct PDO query()/exec() scan: none
- Duplicate HTML IDs: none

A live browser + your XAMPP/MySQL database still needs the manual integration checklist above after migration 003.
