# Phase 9 portal text alignment fix

This UI-only patch normalizes vertical alignment inside bordered portal controls.

## Fixed
- Input and select text vertical centering
- Search field alignment
- Read-only/disabled field alignment
- Button text/icon centering
- Pills, badges, notification counters
- Table actions and cells
- File input text + selector button alignment
- Project tab labels/icons
- Password show/hide control alignment
- Sidebar/top-bar icon + text alignment

Textareas intentionally remain top-aligned for multiline typing.

## Database
No migration is required.

## Files changed
- `css/style.css`
