from pathlib import Path

root = Path(__file__).resolve().parents[1]
css = (root / 'css' / 'style.css').read_text(encoding='utf-8')
index = (root / 'index.php').read_text(encoding='utf-8')

assert 'Phase 11 — Portal single-column layout' in css
assert '.project-workspace' in css and 'grid-template-columns:minmax(0,1fr)!important' in css
assert '.permission-grid.compact-projects' in css
assert '.dashboard-kpis' in css
assert '#notifications .notification-filters' in css
assert '.profile-account-grid' in css
assert '.member-id-grid' in css
assert '.researcher-profile-layout' in css
assert 'css/style.css?v=' in index
# Kanban stays intentionally horizontal.
assert '.kanban-v3' in css
print('Phase 11 single-column portal checks passed.')
