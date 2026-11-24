# Phase 11 — Screenshot UI Regression Fixes

Built on the Phase 11 Researcher Profiles + centralized portal design system + login prepaint fix.

## Fixed from the supplied screenshots

### Notifications
- Removed the hidden unread counter from the top-bar page title (`Notifications 0` -> `Notifications`).
- Added contextual top-bar subtitles per portal tab.
- Fixed the light-mode `Mark all read` button so it cannot become white text on a white background.
- Changed the two desktop notification filters from full-width stacked rows to a compact two-column control group.
- Softened notification cards and uses a left accent for unread rows instead of another strong border.

### My Profile
- Added a proper page toolbar/title and contextual pill.
- Reorganized the account/security area using CSS grid placement:
  - My RDI Profile stays in the left column.
  - Change Password and Two-Factor Authentication form a security stack in the right column.
- Shorter cards no longer stretch into large empty white rectangles.
- Mobile/tablet falls back to one natural column.

### RDI Member IDs
- Added a proper page toolbar/title and contextual pill.
- Stopped the Registration Rule card from stretching to match the taller invitation form.
- Made the rule card a quieter informational surface.

### Gallery / Automatic Blog / Homepage Customize
- Removed the hard-coded plus SVGs from the three primary action buttons.
- The centralized icon decorator now provides exactly one plus icon.
- The decorator also refuses to inject a second icon when a button already owns a direct SVG.
- Added a contextual subtitle to Gallery.
- Improved table column widths and primary/secondary text hierarchy.
- Added proper ellipsis to clipped gallery/blog/homepage descriptions instead of cutting text mid-word.
- Homepage legacy media text is constrained to its column.

## Cache keys
- `css/style.css?v=phase11-visual-regression-1`
- `js/script.js?v=phase11-visual-regression-1`

Use Ctrl+F5 once after replacing the project.

## Database
No new database migration is required.

## Validation
- Phase 1–11 static/security suites: PASS
- Phase 1–11 service tests: PASS
- Phase 10 UI/spacing regressions: PASS
- Phase 11 design-system checks: PASS
- Phase 11 login prepaint checks: PASS
- New Phase 11 screenshot visual regression checks: PASS (12 checks)
- `node --check` for both frontend JS files: PASS
- PHP syntax validation: PASS for 139 PHP files
