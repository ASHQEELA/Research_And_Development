from pathlib import Path
index = Path('index.php').read_text(encoding='utf-8')
css = Path('css/style.css').read_text(encoding='utf-8')
assert '<i>R</i>' not in index
assert '<span class="brand-mark">R</span>' not in index
assert index.count('class="admin-logo-mark"') >= 6
assert index.count('M16 3a9 9 0 00-5 16.5') >= 10
assert 'phase12-7-logo-active-icon-fix' in index
assert 'body.admin-body .admin-nav button.active .rdi-ui-icon' in css
assert 'color:#fff!important' in css
assert 'opacity:1!important' in css
print('Phase 12.7 brand/icon checks passed.')
