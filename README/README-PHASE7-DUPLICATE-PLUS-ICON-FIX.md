# Phase 7 duplicate plus icon fix

The portal icon enhancer automatically adds an SVG plus icon to actions such as Add, Create, and New. Some static button labels also contained a literal leading `+`, which caused a duplicated `+ +` appearance.

Fixed labels:
- New Project
- Add Task
- Add Gallery Item
- Create Blog
- Add Section

The SVG icon remains; only the redundant text plus sign was removed.

No database migration is required.
