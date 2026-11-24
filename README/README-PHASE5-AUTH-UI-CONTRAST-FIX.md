# RDI Phase 5 — Authentication UI Contrast Fix

This build is based on `RDI_Phase5_Rebuilt_On_Fixed_Phase4` and fixes the authentication-screen contrast mismatch visible when the site theme is light.

## Root cause
The Login/Sign Up/Forgot/Reset routes use the admin/auth component classes. The Phase 4 portal light-mode update changed the admin color tokens to light values, but several auth controls still used hard-coded dark backgrounds (`#0a1119` / `#0b1118`). The result was dark text on dark inputs/notices and an almost invisible password toggle.

## Fix
A dedicated auth token system now controls:
- Login
- Member Sign Up
- Forgot Password
- Reset Password

It includes independent light/dark values for the page, card, inputs, labels, placeholders, helper notice, controlled-access block, buttons, links, password visibility button, attempt counter, success/error text, focus rings, autofill colors and mobile layout.

No database migration is required.

## Install
Replace the current Phase 5 application files with this build, keep your existing `.env`, then hard-refresh the browser with Ctrl+F5.

## Manual checks
1. Set the website to light mode and open `#login`.
2. Confirm the controlled-access text, email/password fields, Show button and attempts text are clearly readable.
3. Open `#signup`; confirm Member ID/email/name/password fields and the controlled-registration notice are readable.
4. Open `#forgot` and `#reset` and verify fields, helper copy and validation messages.
5. Repeat the four routes in dark mode.
6. Check at ~390 px and ~768 px widths.

## Validation
- PHP lint: PASS
- JavaScript syntax: PASS
- Auth contrast static checks: PASS
