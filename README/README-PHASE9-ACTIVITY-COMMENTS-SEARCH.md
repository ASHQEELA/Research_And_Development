# RDI Phase 9 — Activity Timeline, Mentions, Comments & Global Search

Phase 9 builds on the Phase 8 dashboard package. It adds readable activity timelines, threaded task/project discussions with permission-aware mentions, and one permission-scoped global search API/UI.

## Architecture

### Activity
`/api/v1/activity.php → ActivityController → ActivityService → ActivityRepository → MySQL`

Scopes:
- `global` — requires `view_audit_logs`
- `project` — requires project access or `manage_projects`
- `task` — requires task/project access or `manage_tasks`

The service converts raw audit/history records into readable lines such as task status changes, comments, project updates and administrative actions.

### Comments / mentions
`/api/v1/comments.php → CommentController → CommentService → ProjectRepository / TaskRepository`

Existing project/task APIs continue to work. Their comment actions also call `MentionService` so the old UI and the reusable v1 API produce the same mention notifications.

Supported mention forms:
- `@RDI-RES-2026-0001`
- `@[Full Name]`

A mention is notified only when the referenced active user has server-side permission to access that project/task. The same user mentioned multiple times in one comment receives one notification.

### Global search
`/api/v1/search.php → SearchController → SearchService → SearchRepository`

Search groups:
- Users
- Projects
- Tasks
- Blogs
- Research News
- Documents / uploaded files

Permission rules:
- User directory results require `view_users`.
- Researchers only receive projects they lead/belong to.
- Researchers only receive tasks assigned to them or visible through an accessible project.
- Draft blogs/research items are only returned to users with the corresponding management permission.
- Document search candidates are passed through `FilePolicyService::canView()` before they are returned.

## Migration

Run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Phase 9 migration:

`database/migrations/009_phase9_activity_comments_search.php`

It:
- adds `parent_id` and `updated_at` to `task_comments`;
- creates `comment_mentions`;
- adds audit/search indexes for users, projects, tasks, blogs, research news and uploaded files.

## UI changes

- Header global search with Ctrl/Cmd + K shortcut.
- Search result groups with permission-scoped links.
- Admin Audit Logs becomes a readable Activity Timeline with filters.
- Task History is presented as a Task Timeline.
- Task discussion now supports threaded replies.
- Project and task comment forms show mention syntax help.
- `mention` is available as a notification type.
- Responsive rules cover global search, timelines, comment nesting and mobile filters.

## Files added

- `api/v1/activity.php`
- `api/v1/comments.php`
- `api/v1/search.php`
- `app/Controllers/ActivityController.php`
- `app/Controllers/CommentController.php`
- `app/Controllers/SearchController.php`
- `app/Database/ActivityRepository.php`
- `app/Database/MentionRepository.php`
- `app/Database/SearchRepository.php`
- `app/Services/ActivityService.php`
- `app/Services/CommentService.php`
- `app/Services/MentionService.php`
- `app/Services/SearchService.php`
- `database/migrations/009_phase9_activity_comments_search.php`
- `tests/phase9_services_test.php`
- `tests/phase9_static_checks.py`
- `README-PHASE9-ACTIVITY-COMMENTS-SEARCH.md`

## Files changed

- `app/Controllers/TaskController.php`
- `app/Database/TaskRepository.php`
- `app/Services/NotificationService.php`
- `app/Services/ProjectService.php`
- `app/Services/TaskService.php`
- `database/schema.sql`
- `index.php`
- `js/script.js`
- `css/style.css`

## XAMPP manual test checklist

1. Keep the existing `.env` and run migration `009`.
2. Log in as Super Admin/Admin with `view_audit_logs` and open **Activity Timeline**.
3. Move a task from In Progress to Review; refresh Activity Timeline and verify a readable sentence appears.
4. Open a project → **Activity** and confirm project events are still visible.
5. Open a task and confirm **Task Timeline** shows task changes.
6. In a project comment, enter `@RDI-...` for another member who belongs to the project; post the comment and verify that member receives a **mention** notification.
7. Repeat using `@[Full Name]`.
8. Mention a user who cannot access the project/task and verify no notification is created for them.
9. Reply to an existing task comment and verify the reply is nested.
10. Press **Ctrl+K** (Cmd+K on macOS), search for text appearing in a project/task/blog/research item/document.
11. As an Admin with `view_users`, verify matching users appear.
12. As a Researcher without `view_users`, verify the user directory group does not appear.
13. As a Researcher, search for a project they are not assigned to and verify it is not returned.
14. Search for a private file from another project/HR request and verify it is not returned.
15. Test the search dropdown, timelines and nested comments at ~390px mobile, ~768px tablet and desktop widths.

## Automated checks

Run:

```bat
C:\xampp\php\php.exe tests\phase9_services_test.php
python tests\phase9_static_checks.py
```

Then run the Phase 1–8 regression tests as well.
