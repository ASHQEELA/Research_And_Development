from pathlib import Path

root = Path(__file__).resolve().parents[1]
css = (root / 'css/style.css').read_text(encoding='utf-8')
index = (root / 'index.php').read_text(encoding='utf-8')

checks = {
    'checkbox native appearance restored': 'input[type="checkbox"]' in css and '-webkit-appearance:checkbox !important' in css,
    'checkbox fixed 18px geometry': 'width:18px !important' in css and 'height:18px !important' in css,
    'project membership compact grid': '.permission-grid.compact-projects' in css and 'grid-template-columns:repeat(2,minmax(0,1fr))' in css,
    'HR self grid natural height': '.hr-self-grid' in css and 'align-items:start !important' in css,
    'HR child cards do not stretch': '.hr-self-grid>.cardx' in css and 'height:auto !important' in css,
    'active HR tab hover remains active': '.hr-admin-tabs button.active:hover' in css,
    'active HR tab forces accent background': 'background:var(--adm-accent) !important' in css,
    'stylesheet cache key present': 'css/style.css?v=' in index,
}

failed = []
for name, ok in checks.items():
    print(('PASS: ' if ok else 'FAIL: ') + name)
    if not ok:
        failed.append(name)

if failed:
    raise SystemExit('Failed: ' + ', '.join(failed))
print(f'Phase 10 UI regression checks passed: {len(checks)}')

from pathlib import Path
ROOT=Path(__file__).resolve().parents[1]
index_text=(ROOT/'index.php').read_text(encoding='utf-8')
css_text=(ROOT/'css/style.css').read_text(encoding='utf-8')

# HR workspace must use independent columns so unequal card heights do not create row gaps.
assert 'class="hr-workspace-columns"' in index_text
assert 'class="hr-workspace-column hr-workspace-column-left"' in index_text
assert 'class="hr-workspace-column hr-workspace-column-right"' in index_text
assert '.hr-workspace-column{' in css_text
assert 'display:flex' in css_text[css_text.find('.hr-workspace-column{'):css_text.find('.hr-workspace-column{')+250]
