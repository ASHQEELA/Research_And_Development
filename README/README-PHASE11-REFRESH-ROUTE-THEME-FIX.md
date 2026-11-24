# Phase 11 — Refresh Route + Theme Flash Fix

This patch fixes two refresh/startup regressions in the member/admin portal.

## Fixed

1. **Portal section is now reflected in the URL**
   - Navigation clicks synchronize to `#admin?tab=<section>` using `history.replaceState`.
   - Refreshing Notifications, Profile, HR, Content, Settings, etc. restores that same section instead of falling back to bare `#admin` / Dashboard.
   - The last selected portal tab is also stored in `sessionStorage` as a fallback for old `#admin` bookmarks.
   - Project/task deep-link parameters are preserved only for their relevant tabs.

2. **No dark admin-shell flash in light mode**
   - The saved theme is mirrored to a non-sensitive `rdi-theme` cookie so PHP can render the correct `data-theme` on the initial HTML element.
   - The early bootstrap still reads `localStorage` first and synchronizes the cookie.
   - During the tiny pre-router window the admin app view is kept `visibility:hidden`; it becomes visible only after the router has applied `body.admin-body`, preventing default dark portal styles from appearing first.
   - Theme transitions are disabled during pre-paint routing.

3. **Login route is explicit**
   - Successful login now reloads to `#admin?tab=dashboard` instead of bare `#admin`.

No database migration is required.
