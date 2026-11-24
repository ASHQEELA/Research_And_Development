# Phase 12.11 — Hidden Scrollbars

All visible scrollbar tracks/thumbs are hidden across the application while scrolling remains enabled.

Covered surfaces include:
- page/body scrolling
- portal sidebar
- global-search result panel
- tables and horizontally scrollable wrappers
- modals and dropdowns
- public-site sections
- any existing overflow containers

Implementation uses `scrollbar-width: none` for Firefox, `-ms-overflow-style: none`, and zero-sized hidden `::-webkit-scrollbar` rules for Chromium/Edge/Brave/Safari. Existing overflow behavior is not changed.

No database migration is required.
