from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
index = (ROOT / 'index.php').read_text(encoding='utf-8')
js = (ROOT / 'js' / 'script.js').read_text(encoding='utf-8')

checks = {
    'prepaint bootstrap class exists': "classList.add('rdi-prepaint-routing')" in index,
    'prepaint route attribute exists': "setAttribute('data-rdi-prepaint-route',target)" in index,
    'saved theme restored in head': "localStorage.getItem('rdi-theme')" in index,
    'system theme handled in head': "prefers-color-scheme: light" in index,
    'unauthenticated admin prepaints login': "if(target==='admin'&&!authenticated) target='login';" in index,
    'all app views cloaked during prepaint': 'html.rdi-prepaint-routing .app-view{display:none!important}' in index,
    'admin view first-paint selector exists': 'data-rdi-prepaint-route="admin"] .app-view[data-view="admin"]' in index,
    'login view first-paint selector exists': 'data-rdi-prepaint-route="login"] .app-view[data-view="login"]' in index,
    'public routes first-paint selectors exist': all(x in index for x in [
        'data-rdi-prepaint-route="gallery"]',
        'data-rdi-prepaint-route="blog"]',
        'data-rdi-prepaint-route="research-news"]',
        'data-rdi-prepaint-route="researcher"]',
    ]),
    'router removes prepaint class after routing': "classList.remove('rdi-prepaint-routing')" in js,
    'router removes route attribute after routing': "removeAttribute('data-rdi-prepaint-route')" in js,
    'main JS cache key bumped': 'js/script.js?v=' in index,
}

failed=[]
for name, ok in checks.items():
    print(('PASS: ' if ok else 'FAIL: ') + name)
    if not ok: failed.append(name)
if failed:
    raise SystemExit('Failed: ' + ', '.join(failed))
print(f'Phase 11 prepaint route checks passed: {len(checks)}')
