# Phase 12.7 — RDI Brand + Active Sidebar Icon Fix

This UI patch is built on Phase 12.6 and keeps all Phase 12 functionality intact.

## Changes

- Replaced the portal/sidebar orange `R` tile with the same light-bulb SVG mark used by the main RDI homepage.
- Replaced the same legacy `R` tile on Login, Signup, Account Recovery, Email Verification and public Gallery/Blog/Research News/Researcher subpages for consistent branding.
- Fixed selected sidebar icons becoming orange/faded on the orange active navigation background.
- Active sidebar icons now render solid white at full opacity in both light and dark mode.
- Updated the stylesheet cache key so browsers receive the new styles immediately.

No database migration is required.
