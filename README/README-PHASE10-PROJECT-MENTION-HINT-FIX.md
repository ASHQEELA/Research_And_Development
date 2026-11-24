# Phase 10 Project mentionHint scope fix

Fixes the Projects runtime error:

`mentionHint is not defined`

## Cause
Phase 9 introduced the reusable mention hint for comments. During later phase merges, the helper remained inside the Task Management JavaScript scope while the Project Discussion renderer lived in a separate module scope.

## Fix
The Projects module now defines its own local `mentionHint()` helper. No global variable is required and no security/permission behavior changes.

## Files changed
- `js/script.js`
- `tests/phase10_project_mention_scope_check.py`

No database migration is required.
