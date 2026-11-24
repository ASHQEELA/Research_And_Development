# Phase 9 portal horizontal spacing normalization

This UI-only patch removes uneven horizontal spacing across the RDI portal.

## What changed
- One responsive page gutter for the entire portal
- Topbar and page content now share the same left/right edge
- Removed the competing `max-width` centering from individual portal panels
- Standardized grid gaps across dashboards, forms, permissions, projects, and content pages
- Standardized card horizontal padding
- Standardized table cell horizontal padding
- Aligned filter/search strips to surrounding cards
- Aligned project list/detail/tab surfaces
- Aligned notifications, activity rows, and dashboard rows
- Normalized sidebar inner padding
- Added tablet/mobile spacing tokens

## Database
No database migration is required.

## Apply
Replace the current application files, keep `.env`, `vendor/`, `composer.lock`, database, and protected upload storage. Use Ctrl+F5 once after replacement.
