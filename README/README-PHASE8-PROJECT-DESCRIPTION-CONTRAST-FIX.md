# Phase 8 Project Description light-mode contrast fix

## Problem
The Project Overview description used a hard-coded dark-theme text color (`#d7dee8`). In light mode that pale gray remained unchanged on a white card, producing very low contrast.

## Fix
- Replaced the hard-coded Project Description color with the portal theme token.
- Added an explicit light-mode description color with stronger contrast.
- Increased contrast for the Started / Target end / Last updated metadata row and its bold values.

## Database
No migration is required.

## After replacing files
Use Ctrl + F5 once so the browser reloads the updated stylesheet.
