# Phase 11 — Portal Single-Column Layout

This UI refinement changes portal content grids from side-by-side layouts to a consistent top-to-bottom flow.

## Changed

The following portal layout groups now use one column at all desktop/tablet/mobile widths:

- Dashboard KPI cards and chart cards
- Generic two-column cards (`grid-2`)
- Forms (`form-grid`)
- Permission/project membership options
- Profile/account/security cards
- Researcher Profile and Publications workspace
- RDI Member ID form/information panels
- HR self-service panels
- Notification filters
- Project list + selected project workspace
- Project/task overview grids
- Task detail and task metadata grids
- Activity/filter grids

## Intentionally unchanged

- Left sidebar and topbar
- Data-table columns
- Action button rows
- Kanban status columns (Backlog / In Progress / On Hold / Review / Completed / Cancelled), because these are workflow states rather than page-layout cards
- Public website layouts

## Database

No migration is required.
