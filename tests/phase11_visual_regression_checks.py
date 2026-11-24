from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
index = (ROOT / 'index.php').read_text(encoding='utf-8')
js = (ROOT / 'js/script.js').read_text(encoding='utf-8')
css = (ROOT / 'css/style.css').read_text(encoding='utf-8')

checks = {
    'notification title removes nav count': 'function portalNavLabel' in js and "c.querySelectorAll('.nav-count,.rdi-ui-icon,svg')" in js,
    'notification primary action stays orange in light mode': '#notifications .notification-actions .btnx.primary' in css and 'background:var(--portal-accent)!important' in css,
    'notification filters compact desktop grid': 'grid-template-columns:repeat(2,minmax(220px,320px))' in css,
    'profile page has hierarchy toolbar': '<h2>My Profile</h2><p class="pill">Account · security · researcher identity</p>' in index,
    'profile security cards use dedicated grid positions': '.profile-account-grid>.security-card{grid-column:2;grid-row:2}' in css,
    'member id page has hierarchy toolbar': '<h2>RDI Member IDs</h2><p class="pill">Controlled invitations · roles · member onboarding</p>' in index,
    'member id grid prevents card stretching': '#member-ids .member-id-grid' in css and 'align-items:start' in css[css.find('#member-ids .member-id-grid'):css.find('#member-ids .member-id-grid')+220],
    'gallery action has no inline plus svg': 'id="addGalleryBtn"><span>Add Gallery Item</span>' in index,
    'blog action has no inline plus svg': 'id="addBlogBtn"><span>Create Blog</span>' in index,
    'homepage action has no inline plus svg': 'id="addSectionBtn"><span>Add Section</span>' in index,
    'icon decorator avoids duplicate direct svg': "querySelector('.rdi-ui-icon, :scope > svg')" in js,
    'content table text uses ellipsis helper': 'function clip(v,n)' in js and 'class="table-secondary"' in js,
}

failed=[]
for name, ok in checks.items():
    print(('PASS: ' if ok else 'FAIL: ') + name)
    if not ok: failed.append(name)
if failed:
    raise SystemExit('Failed: ' + ', '.join(failed))
print(f'Phase 11 visual regression checks passed: {len(checks)}')
