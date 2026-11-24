from pathlib import Path
import re, sys
root=Path(__file__).resolve().parents[1]
checks=[]
def check(name, cond):
    checks.append((name,bool(cond)))
    print(('PASS' if cond else 'FAIL')+': '+name)

mig=(root/'database/migrations/006_phase6_security.php').read_text(errors='ignore')
sec=(root/'includes/security.php').read_text(errors='ignore')
db=(root/'includes/db.php').read_text(errors='ignore')
auth=(root/'api/auth.php').read_text(errors='ignore')
ctrl=(root/'app/Controllers/SecurityController.php').read_text(errors='ignore')
totp=(root/'app/Services/TotpService.php').read_text(errors='ignore')
js=(root/'js/script.js').read_text(errors='ignore')
idx=(root/'index.php').read_text(errors='ignore')
env=(root/'.env.example').read_text(errors='ignore')
mail=(root/'app/Services/EmailTemplateService.php').read_text(errors='ignore')

check('migration 006 exists', (root/'database/migrations/006_phase6_security.php').exists())
for term in ['email_verified_at','email_verification_tokens','security_rate_limits','locked_until','totp_enabled','totp_secret_enc']:
    check('migration contains '+term, term in mig)
check('CSRF token helper exists', 'function rdi_csrf_token' in sec and 'hash_equals' in sec)
check('all API mutations centrally enforce CSRF', "api_is_request() && rdi_is_state_changing_method()" in db and 'rdi_require_csrf()' in db)
check('frontend sends CSRF header', "X-CSRF-Token" in js and 'rdiHeaders' in js)
check('research fallback POST enforces CSRF', "rdi_require_csrf();" in idx.split("if ($method === 'POST')",1)[1][:250])
check('installer is localhost-only and POST guarded', 'Installer is localhost-only' in (root/'database/install.php').read_text(errors='ignore') and 'rdi_require_csrf' in (root/'database/install.php').read_text(errors='ignore'))
check('admin repair has CSRF', '_csrf' in (root/'database/repair-admin.php').read_text(errors='ignore') and 'rdi_require_csrf' in (root/'database/repair-admin.php').read_text(errors='ignore'))
check('login rate limiting exists', "hit('login'" in auth)
check('temporary lockout uses locked_until', 'locked_until' in auth and 'account_temporarily_locked' in auth)
check('session ID regenerated after login', auth.count('session_regenerate_id(true)')>=1 and 'session_regenerate_id(true)' in ctrl)
check('session cookie is HttpOnly and SameSite', "httponly'=>true" in db and 'samesite' in db.lower())
check('session cookie secure policy is configurable', 'RDI_SESSION_COOKIE_SECURE' in db and 'RDI_SESSION_COOKIE_SECURE' in env)
check('strong password policy minimum 12', 'RDI_PASSWORD_MIN_LENGTH' in sec and 'RDI_PASSWORD_MIN_LENGTH=12' in env)
check('registration uses strong password policy', 'rdi_require_strong_password' in (root/'api/register.php').read_text(errors='ignore'))
check('password change uses strong password policy', 'rdi_require_strong_password' in (root/'api/password.php').read_text(errors='ignore'))
check('password reset uses strong password policy', 'rdi_require_strong_password' in (root/'api/reset-password.php').read_text(errors='ignore'))
check('email verification template exists', "case 'email_verification'" in mail)
check('new registrations require email verification', "'Pending'" in (root/'api/register.php').read_text(errors='ignore') and 'issueVerification' in (root/'api/register.php').read_text(errors='ignore'))
check('email verification endpoint exists under /api/v1', (root/'api/v1/security.php').exists() and "verify_email" in ctrl)
check('optional TOTP actions exist', all(x in ctrl for x in ['totp_begin','totp_confirm','totp_disable','login_2fa']))
check('TOTP secret uses authenticated encryption', 'aes-256-gcm' in totp and 'APP_KEY' in totp)
check('APP_KEY is documented', 'APP_KEY=' in env)
for header in ['Content-Security-Policy','X-Content-Type-Options','X-Frame-Options','Referrer-Policy','Permissions-Policy']:
    check('security header '+header, header in sec)
check('inline state JSON uses JSON_HEX escaping', all(x in idx for x in ['JSON_HEX_TAG','JSON_HEX_AMP','JSON_HEX_APOS','JSON_HEX_QUOT']))
check('inline app bootstrap has CSP nonce', '<script nonce=' in idx)
check('no inline event handlers remain', not re.search(r'\son[a-z]+\s*=', idx, re.I) and not re.search(r'\son[a-z]+\s*=', (root/'api/hr-document.php').read_text(errors='ignore'), re.I))
# prepared statement audit on runtime PHP
bad=[]
for base in ['api','app','includes','cron']:
    for p in (root/base).rglob('*.php'):
        t=p.read_text(errors='ignore')
        if re.search(r'->\s*(query|exec)\s*\(',t): bad.append(str(p.relative_to(root)))
check('runtime PDO avoids direct query()/exec()', not bad)
# all PHP API files must bootstrap through db.php directly or through an included controller that does; current convention is require db.php in endpoint.
missing=[]
for p in (root/'api').rglob('*.php'):
    t=p.read_text(errors='ignore')
    bootstraps=('includes/db.php' in t or '../includes/db.php' in t or '../../includes/db.php' in t or 'includes/state.php' in t or 'includes/research_news.php' in t)
    if not bootstraps: missing.append(str(p.relative_to(root)))
check('all API endpoints bootstrap central security/db layer', not missing)
# duplicate IDs
ids=re.findall(r'\bid="([^"]+)"',idx)
dup=sorted({x for x in ids if ids.count(x)>1})
check('index has no duplicate HTML ids', not dup)
check('2FA UI is responsive', '@media (max-width: 768px)' in (root/'css/style.css').read_text(errors='ignore') and 'security-card' in (root/'css/style.css').read_text(errors='ignore'))
check('real .env stays gitignored', '.env' in (root/'.gitignore').read_text(errors='ignore').splitlines())
failed=[n for n,c in checks if not c]
if failed:
    print('\nFAILED:', ', '.join(failed));sys.exit(1)
print(f'Phase 6 static/security checks passed: {len(checks)}')
