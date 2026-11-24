from pathlib import Path
css = Path(__file__).parents[1].joinpath('css/style.css').read_text(encoding='utf-8')
required = [
    '--portal-space-1:', '--portal-space-5:', '--portal-space-7:',
    '.admin-panel>.toolbar:first-child', '.dashboard-head',
    '.notification-page-list', '.hr-admin-tabs', '.task-history'
]
for token in required:
    assert token in css, f'missing vertical spacing rule: {token}'
print(f'Phase 10 vertical spacing checks passed: {len(required)}')
