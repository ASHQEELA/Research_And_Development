from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
css = (ROOT / 'css/style.css').read_text(encoding='utf-8')
index = (ROOT / 'index.php').read_text(encoding='utf-8')

checks = {
    'phase 12.6 marker': 'Phase 12.6 — Portal visual parity with the public/main RDI site' in css,
    'portal accent reuses public brand': '--portal-accent:var(--color-brand);' in css,
    'portal uses public radial background': 'radial-gradient(ellipse 80% 60% at 95% 0%,rgba(255,94,26,.18)' in css,
    'sidebar is glass': 'backdrop-filter:blur(28px) saturate(180%);' in css and 'body.admin-body .admin-sidebar{' in css,
    'primary portal button uses orange gradient': 'linear-gradient(135deg,rgba(255,122,61,.98),rgba(255,94,26,.98))' in css,
    'portal buttons use pill radius': 'border-radius:var(--radius-pill)!important;' in css,
    'portal card glass selector exists': '.researcher-publications-card,' in css and 'backdrop-filter:blur(22px) saturate(160%);' in css,
    'portal selects use pill geometry': 'body.admin-body .admin-main select,' in css and 'border-radius:var(--radius-pill)!important;padding-inline:14px 38px!important' in css,
    'tabs use main nav gradient': 'body.admin-body .hr-admin-tabs button.active' in css and 'background:linear-gradient(135deg,var(--color-brand-lt),var(--color-brand))!important;' in css,
    'table glass skin exists': 'body.admin-body .table-wrap{' in css and 'backdrop-filter:blur(22px) saturate(160%);' in css,
    'single column preference preserved': 'Phase 11 — Portal single-column layout' in css,
    'stylesheet cache updated': 'css/style.css?v=phase12-14-dashboard-hr-layout' in index,
}

failed=[]
for name, ok in checks.items():
    print(('PASS: ' if ok else 'FAIL: ') + name)
    if not ok:
        failed.append(name)
if failed:
    raise SystemExit('Failed: ' + ', '.join(failed))
print(f'Phase 12.6 public/main-site portal style checks passed: {len(checks)}')
