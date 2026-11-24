# Phase 12.6 — Portal styling aligned with the public/main RDI website

This update keeps all portal behavior and information architecture, but replaces the portal's visual skin with the same design language used by the public RDI site.

## Visual changes

- Public-site black/white + orange semantic palette reused directly in the portal
- Same radial orange page background in dark and light mode
- Glass / translucent sidebar and topbar with blur and saturation
- Public-site orange gradient used for active sidebar navigation and primary CTAs
- Portal buttons changed to the public site's pill geometry and glass/gradient styling
- Cards, tables, modals, Kanban columns and overlays use the public site's translucent glass surfaces
- Inputs and textareas use the public contact-form glass treatment
- Select controls use the same rounded/pill language as the public Research News filters
- Project and HR tabs use pill navigation styling matching the main header
- Theme toggle, notification bell and mobile menu use circular glass controls
- Status badges and pills use the same orange-soft accent language
- Existing single-column portal content layout is preserved
- Existing dark/light mode, refresh-route, pre-paint, HR, researcher-profile, Research News and scheduler behavior is preserved

## Scope

This is a styling-only change. No database schema, API contract, permission, routing, cron, research-news workflow, or business logic is changed.

## Upgrade

Replace the application source files with this build and use `Ctrl + F5` once so the new stylesheet cache key is loaded.

No database migration is required.
