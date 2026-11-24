from pathlib import Path
import re

ROOT = Path(__file__).resolve().parents[1]
css = (ROOT / 'css' / 'style.css').read_text(encoding='utf-8')
index = (ROOT / 'index.php').read_text(encoding='utf-8')

checks = []
def check(name, cond):
    checks.append((name, bool(cond)))

# Semantic tokens and theme centralization.
for token in [
    '--portal-bg:', '--portal-surface:', '--portal-surface-raised:',
    '--portal-control:', '--portal-text:', '--portal-muted:',
    '--portal-border:', '--portal-border-soft:', '--portal-accent:',
    '--portal-control-height:', '--portal-content-gutter:',
    '--portal-space-1:', '--portal-space-2:', '--portal-space-3:',
    '--portal-space-4:', '--portal-space-5:'
]:
    check(f'token {token}', token in css)

check('light semantic theme exists', '[data-theme="light"] body.admin-body{' in css)
check('legacy adm bg aliased', '--adm-bg:var(--portal-bg);' in css)
check('legacy control height aliased', '--adm-control-height:var(--portal-control-height);' in css)
check('light inputs use semantic control token', 'background:var(--portal-control,#fff) !important;' in css)
check('light input border uses semantic token', 'border-color:var(--portal-border,#d6dee8) !important;' in css)

# Geometry / hierarchy / reduced borders.
check('desktop gutter 30', '--portal-content-gutter:30px;' in css)
check('spacing 8', '--portal-space-1:8px;' in css)
check('spacing 12', '--portal-space-2:12px;' in css)
check('spacing 16', '--portal-space-3:16px;' in css)
check('spacing 24', '--portal-space-4:24px;' in css)
check('spacing 32', '--portal-space-5:32px;' in css)
check('controls standard height', 'min-height:var(--portal-control-height);' in css)
check('nested items remove border', '.publication-item,\nbody.admin-body .project-comment' in css and 'border-color:transparent;' in css)
check('table outer border removed', 'body.admin-body .table-wrap{\n  overflow:auto;\n  border:0;' in css)
check('filters use no border', 'body.admin-body .notification-filters{\n  padding:12px;' in css and '  border:0;' in css)
check('active tabs semantic accent', 'background:var(--portal-accent)!important;' in css)

# Preserve checkbox regression fix.
check('checkbox 18x18 important', 'width:18px!important;' in css and 'height:18px!important;' in css)
check('checkbox appearance restored', '-webkit-appearance:auto!important;' in css or '-webkit-appearance:checkbox !important;' in css)

# Creation actions use the centralized icon decorator: no inline SVG duplication.
for bid, label in [('addGalleryBtn','Add Gallery Item'), ('addBlogBtn','Create Blog'), ('addSectionBtn','Add Section')]:
    m = re.search(rf'<button class="btnx primary" id="{bid}">(.*?)</button>', index, re.S)
    check(f'{bid} exists', bool(m))
    if m:
        body = m.group(1)
        check(f'{bid} no inline svg', body.count('<svg') == 0)
        check(f'{bid} label preserved', label in body)

script = (ROOT / 'js' / 'script.js').read_text(encoding='utf-8')
check('centralized plus icons mapped', "addGalleryBtn:'plus'" in script and "addBlogBtn:'plus'" in script and "addSectionBtn:'plus'" in script)
check('icon decorator prevents duplicate svg', "querySelector('.rdi-ui-icon, :scope > svg')" in script)
check('no css plus pseudo icon', not re.search(r'content\s*:\s*["\']\+["\']', css))
check('stylesheet cache bumped', bool(re.search(r'css/style\.css\?v=[^\"\']+', index)))

failed = [name for name, ok in checks if not ok]
for name, ok in checks:
    print(('PASS' if ok else 'FAIL') + ': ' + name)

if failed:
    raise SystemExit(f'Failed {len(failed)} design-system check(s): ' + ', '.join(failed))
print(f'All {len(checks)} Phase 11.1 design-system checks passed.')
