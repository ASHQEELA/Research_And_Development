# RDI Phase 2 UI Consistency Fix

This build fixes the visual inconsistencies visible in the Phase 2 Project Management screenshots without changing project data, permissions, or database schema.

## What was wrong

1. The public website uses `--color-*` variables that change with the public light/dark theme. Phase 2 project cards also used those variables while the member portal itself used the separate dark `--adm-*` system. If the public site was left in light mode, project panels became white inside the dark portal and inherited text could become unreadable.
2. The admin sidebar had `height: 100vh` but no independent vertical scrolling. A long navigation list could extend beyond the viewport and make the whole page scroll through blank main-content space just to reach lower menu items.
3. Several Project controls used raw/default browser input styling instead of the portal control styles.

## Fixes

- Projects now use only the admin design tokens inside the member portal.
- Project list, header, tabs, cards, forms, member cards, comments and empty states share one dark surface system.
- Inputs/selects/textareas have consistent borders, focus states, height and contrast.
- Active project and active navigation states use the RDI orange accent consistently.
- Sidebar is independently scrollable on desktop and no longer stretches the page.
- Top bar remains visible while scrolling the portal.
- Project list remains sticky beneath the top bar on desktop.
- Responsive behavior is preserved for tablet/mobile.
- Keyboard focus states and `prefers-reduced-motion` support are included.
- CSS URL is cache-busted so the browser loads the new stylesheet immediately.

## Database

No migration is required for this fix.

## Test

1. Replace the previous Phase 2 files with this build while keeping your `.env`.
2. Open `http://localhost/rdi/#admin` and log in.
3. Open `Projects`.
4. Verify that the project list, project header, tabs, member form and member cards all use the same dark theme.
5. Scroll the left navigation: it should scroll independently without creating a large blank area in the main pane.
6. Test at desktop, tablet and mobile widths.
7. If an old stylesheet still appears, reload once; this build already includes a cache-busting query string on `style.css`.
