# Phase 12.3 — Research News Review Queue Database Repair

This patch fixes the admin Research News screen showing:

`Research news operation could not be completed.`

## Root cause

Older RDI databases may have `research_news` created with `utf8mb4_general_ci`, while the Phase 2 collation repair normalized `users` to `utf8mb4_unicode_ci`. Phase 12 added the review-queue join `research_news.reviewed_by -> users.id`. MySQL can raise error 1267 (illegal mix of collations) on that join, including when the queue has no rows.

## Fixes

- Adds migration `012a_phase12_research_news_queue_collation_repair.php`.
- Converts `research_news` to `utf8mb4_unicode_ci` on upgraded installations.
- Makes the queue's `users` join explicitly collation-safe as defense in depth.
- Extends the Phase 12 diagnostic to test the actual review-queue join.
- Returns an actionable admin message if a migration/schema/collation problem remains.
- Leaves arXiv, Crossref, AI enrichment, review actions and scheduling behavior unchanged.

## Apply

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
C:\xampp\php\php.exe tools\phase12-research-news-diagnose.php --no-network
```

Expected migration:

`Applied: 012a_phase12_research_news_queue_collation_repair.php`

Expected diagnostic lines:

`Phase 12 columns: ok`
`Review queue query: ok`

No database reset is required.
