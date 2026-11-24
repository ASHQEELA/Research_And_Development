# Phase 11.1 — Portal Design System Refinement

This refinement is built directly on **Phase 11 Researcher Profiles** and preserves all Phase 1–11 functionality.

## What changed

The authenticated RDI portal now has one final semantic design layer instead of relying on page-by-page visual exceptions.

### Centralized semantic tokens

The portal now defines reusable tokens for:

- page background
- sidebar / topbar
- primary, raised and subtle surfaces
- text / soft text / muted text
- normal / soft / strong borders
- accent, success, warning, danger and info states
- control heights
- radii
- shadows
- content gutter and max width
- `8 / 12 / 16 / 24 / 32px` spacing rhythm

Legacy `--adm-*` variables now resolve to these semantic tokens, so older modules inherit the same design language.

### Visual hierarchy

- Topbar title is contextual and deliberately smaller.
- The first heading inside each page is the primary visual anchor.
- Card headings, labels, helper text, badges and body text use distinct scales and weights.
- Dashboard KPI numbers remain visually dominant over labels.

### Borders and grouping

- Primary work cards retain a quiet outer boundary.
- Nested cards, project list items, publication items, task cards, filters and supporting content use background separation instead of repeated outlines.
- Dividers use low-contrast semantic lines.
- Tables use row separators and a subtle table surface rather than a heavy boxed frame.

### Spacing and density

- Desktop content gutter: 30px.
- Tablet content gutter: 22px.
- Mobile content gutter: 14px.
- Cards, grids, forms and dashboard sections share the same spacing scale.
- Portal max content width is consistent across modules.

### Controls and forms

- Standard control height: 42px desktop, 44px mobile.
- Inputs, selects and buttons share compatible geometry and vertical alignment.
- Inputs use one `1px` border and one radius system.
- Checkbox / radio appearance remains native and compact (18×18).
- Disabled/read-only controls use semantic subtle surfaces.

### Buttons

- Primary: solid RDI orange.
- Secondary: raised neutral surface.
- Ghost: transparent neutral action.
- Destructive: red-tinted low-emphasis surface.
- Small buttons use a consistent 34px height.
- Button icons are normalized to 15px.
- Add Gallery Item, Create Blog and Add Section each use exactly one inline plus icon; no CSS-generated duplicate plus icon is used.

### Light / dark mode

Both themes now derive from the same semantic token names. Light mode uses:

- `#f5f7fa` page background
- white primary surfaces
- soft gray supporting surfaces
- subtle gray borders
- dark slate text

Hard-coded dark component backgrounds are overridden by the final semantic layer.

### Preserved regressions

- User Management project membership checkboxes remain compact.
- HR Management selected tabs stay readable in light mode.
- My HR Workspace keeps the independent two-column stack layout.
- Researcher Profiles and publication controls remain functional.

## Database

No migration is required for this design-system refinement.

## Browser refresh

After replacing the project, use **Ctrl + F5** once so the new stylesheet cache version is loaded.
