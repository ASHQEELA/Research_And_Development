# Phase 9 portal visual hierarchy refresh

This is a UI/UX-only enhancement built on the current Phase 9 baseline. No database migration is required.

## What changed
- Reduced the visual dominance of the sticky portal top bar so it acts as context chrome.
- Promoted the first section heading on each portal page into a clear page-level working title.
- Added a consistent spacing scale between headings, cards, filters, tables and detail regions.
- Strengthened primary action buttons and visually demoted secondary actions.
- Added a clear card-elevation hierarchy for primary work surfaces vs supporting surfaces.
- Improved dashboard KPI hierarchy: number first, label second, supporting content after.
- Made table headers a distinct information layer while keeping body rows quiet.
- Turned filters/search into secondary tool surfaces instead of competing with content.
- Improved Project workspace hierarchy: project detail is primary, project list is supporting navigation.
- Improved Kanban hierarchy: columns define structure; task cards carry the work emphasis.
- Improved RBAC/Settings, Activity and Notifications hierarchy.
- Applied the same hierarchy in light and dark mode.
- Preserved responsive behavior and reduced-motion accessibility.

## Files changed
- `css/style.css`

## Upgrade
Keep your existing `.env`, `vendor/`, `composer.lock`, database and protected upload directory. Replace application files and press Ctrl+F5 once.
