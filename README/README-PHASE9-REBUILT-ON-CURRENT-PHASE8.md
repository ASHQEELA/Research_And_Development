# RDI Phase 9 — Rebuilt on the current corrected Phase 8

This build adds Phase 9 on top of the current Phase 8 baseline, preserving the Phase 2 database/collation repairs, project UI fixes, Kanban, protected uploads, SMTP queue, Phase 6 security, Phase 7 RBAC, Phase 8 dashboards, portal light/dark mode, icon system, duplicate-plus cleanup, and Project Description light-mode contrast repair.

## Phase 9 features
- Readable global/admin activity timeline
- Project and task activity timelines
- Threaded task replies
- Existing project discussion/replies preserved
- `@RDI-RES-YYYY-NNNN` and `@[Full Name]` mentions
- Mention notifications only for recipients who already have access
- Permission-aware global search across users, projects, tasks, blogs, research news and protected documents
- `Ctrl+K` / `Cmd+K` global search shortcut
- Versioned `/api/v1/activity.php`, `/api/v1/comments.php`, `/api/v1/search.php`

## Migration
Run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Expected new migration:

`009_phase9_activity_comments_search.php`

Then log out and back in once.

## Preserved data/files
Keep your existing `.env`, `composer.lock`, `vendor/`, MySQL database and `C:\xampp\rdi-private\uploads` directory.

## Quick tests
1. Press Ctrl+K and search for a project/task.
2. Verify an ordinary Researcher cannot discover an unrelated project/task/private document.
3. Add a task comment with `@RDI-RES-2026-0001` or `@[Full Name]` and verify the permitted recipient receives one mention notification.
4. Reply to an existing task comment.
5. As Super Admin/Admin with `view_audit_logs`, open Activity Timeline and verify readable lines appear.
6. Switch portal light/dark mode and verify search/timeline/comment surfaces remain readable.
