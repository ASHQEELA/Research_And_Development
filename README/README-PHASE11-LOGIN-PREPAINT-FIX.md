# Phase 11 — Login / Route First-Paint Flash Fix

This patch removes the brief public-homepage flash that could appear when opening Login or after a successful login reload into `#admin`.

## Root cause

`index.php` rendered the public Home `.app-view` as visible by default. The correct hash route was applied only by `js/script.js` at the bottom of the document. On a full reload, the browser could paint Home before the router hid it and showed Login/Admin.

The saved theme was also restored by bottom JavaScript, allowing a brief wrong-theme paint on slower loads.

## Fix

- An inline CSP-nonced bootstrap now runs in `<head>` before the stylesheet/body paint.
- It reads the URL hash and determines the intended initial view.
- Home-section hashes (`#about`, `#services`, etc.) correctly map to Home.
- If `#admin` is requested without an authenticated PHP session, the prepaint target is Login.
- During the parser's first paint, all `.app-view` elements are hidden except the intended route.
- The main router removes the temporary prepaint state after its normal routing logic completes.
- Saved/system light/dark theme selection is restored in `<head>` before painting.
- The main script cache key is bumped to `phase11-prepaint-route-1`.

## Behavior

The browser may show the portal/page background for a very short parse interval, but it will not render the wrong public homepage before Login/Admin.

## Database

No migration is required.
