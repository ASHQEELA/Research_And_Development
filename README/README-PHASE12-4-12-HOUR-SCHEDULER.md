# Phase 12.4 — 12-Hour Click-to-Schedule Research News

This patch improves **Admin → Research News → Schedule** on top of Phase 12.3.

## Changes

- Removed the raw browser `prompt()` scheduler.
- Clicking **Schedule** now opens an inline scheduling card.
- Time is selected in a clear **12-hour format** using:
  - Hour: 1–12
  - Minute: 00–55 in 5-minute steps
  - Clickable **AM / PM** buttons
- Added clickable quick date values:
  - Today
  - Tomorrow
  - +2 Days
  - +7 Days
- Added clickable quick clock values:
  - 9:00 AM
  - 12:00 PM
  - 3:00 PM
  - 6:00 PM
  - 9:00 PM
- Added clickable relative values:
  - +1 Hour
  - +3 Hours
  - +6 Hours
  - +12 Hours
  - +24 Hours
- Added a live schedule preview such as:
  - `Will publish: Nov 25, 2026 at 6:30 PM`
- The Research News queue **Schedule** column now always renders with AM/PM.
- Client and server both reject a schedule time in the past instead of silently publishing immediately.

## Database

No database migration is required for Phase 12.4.

## Upgrade

Replace the application files with this build and press **Ctrl + F5** once.

The server continues to interpret scheduled values using `APP_TIMEZONE` (default `Asia/Dhaka`).
