from pathlib import Path

root = Path(__file__).resolve().parents[1]
index = (root / 'index.php').read_text(encoding='utf-8')
js = (root / 'js' / 'script.js').read_text(encoding='utf-8')

checks = {
    'server theme cookie validated': "$initialTheme = (isset($_COOKIE['rdi-theme'])" in index,
    'initial html theme server rendered': 'data-theme="<?= rdi_escape($initialTheme) ?>"' in index,
    'prepaint admin hidden until router': 'data-rdi-prepaint-route="admin"] .app-view[data-view="admin"]{display:block!important;visibility:hidden!important}' in index,
    'prepaint transitions disabled': 'html.rdi-prepaint-routing,html.rdi-prepaint-routing body{transition:none!important}' in index,
    'theme cookie synced from early bootstrap': "document.cookie='rdi-theme='+savedTheme" in index,
    'theme toggle persists cookie': "document.cookie='rdi-theme='+next" in js,
    'portal hash sync helper exists': 'function syncPortalHash(tab)' in js,
    'portal hash includes tab': "params.set('tab',tab)" in js,
    'last portal tab persisted': "sessionStorage.setItem('rdi-last-admin-tab',tab)" in js,
    'last portal tab restored': "sessionStorage.getItem('rdi-last-admin-tab')" in js,
    'login lands on explicit dashboard tab': js.count("location.hash='admin?tab=dashboard';location.reload()") >= 2,
    'script cache bumped': 'js/script.js?v=' in index,
}
failed = [name for name, ok in checks.items() if not ok]
for name, ok in checks.items():
    print(('[PASS] ' if ok else '[FAIL] ') + name)
if failed:
    raise SystemExit('Refresh/theme checks failed: ' + ', '.join(failed))
print(f'Passed {len(checks)} refresh/theme checks.')
