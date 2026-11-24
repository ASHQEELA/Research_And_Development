# RDI Phase 6 — Security Hardening

> **Rebuilt baseline note (current project):** This Phase 6 package is built on the latest fixed Phase 5 line, so it preserves the Phase 2 visibility/Super Admin/schema/collation repairs, the dark admin UI consistency work, Phase 3 Kanban, Phase 4 protected uploads, the public one-click router, portal light/dark mode, auth contrast fixes, password show/hide controls, portal SVG icons, and the working Phase 5 PHPMailer queue.
>
> When upgrading an existing local install, keep your current `.env`, `composer.lock`, `vendor/` directory, and `C:/xampp/rdi-private/uploads` storage. Replace the application source files, add the new Phase 6 `.env` keys, then run migration `006`.

Phase 6 hardens the Phase 5 PHP/MySQL application while preserving Notifications, Project Management, Kanban, protected file uploads, and queued SMTP email.

## Architecture summary

Security is centralized instead of being repeated inside individual UI pages:

```
HTTP request
   |
   +-- includes/db.php
   |      +-- secure session bootstrap
   |      +-- security headers
   |      +-- global CSRF enforcement for state-changing /api/ requests
   |
   +-- /api/v1/security.php
          |
          +-- SecurityController
                  |
                  +-- SecurityService
                          |
                          +-- SecurityRepository -> PDO prepared statements -> MySQL
                          +-- TotpService -> encrypted TOTP secrets
```

The browser receives a CSRF token from the authenticated/server bootstrap and sends it in `X-CSRF-Token` for mutations. Permission checks from the previous phases remain server-side.

## Migration

Added:

```
database/migrations/006_phase6_security.php
```

It adds the following account fields:

- `email_verified_at`
- `email_verification_sent_at`
- `locked_until`
- `totp_enabled`
- `totp_secret_enc`
- `totp_confirmed_at`

It creates:

- `email_verification_tokens`
- `security_rate_limits`

Existing active accounts are marked email-verified during the migration so the upgrade does not lock existing RDI members out. New registrations use email verification when `RDI_REQUIRE_EMAIL_VERIFICATION=true`.

## Security controls implemented

### CSRF

- Every state-changing `/api/` request is checked centrally.
- Frontend mutations send `X-CSRF-Token`.
- The research-news fallback POST is explicitly protected.
- Installer and admin-repair browser forms are localhost-only and CSRF protected.

### Login throttling and rate limiting

- Login attempts are stored in MySQL.
- Repeated failed logins cause a temporary lockout using `locked_until`.
- Registration, password reset and contact flows are rate limited.
- Manual administrator locks remain distinct from automatically expiring login locks.

### Sessions and cookies

- HttpOnly session cookies.
- Configurable SameSite policy.
- Secure cookies can be automatic locally and forced on production HTTPS.
- PHP strict session mode and cookie-only sessions.
- Session ID regeneration after successful authentication.
- Idle session expiry.

### Password policy

Default policy requires at least 12 characters, including upper case, lower case, a number and a symbol. Common passwords and passwords containing account identity values are rejected. Registration, password changes and password resets use the same centralized policy.

### Email verification

- New users receive a queued verification email through the existing Phase 5 mail system.
- Verification tokens are single-purpose and expiring.
- Unverified accounts cannot complete a normal login when verification is required.
- A resend-verification action is provided.
- Existing active users remain verified during migration.

### Optional TOTP 2FA

Users can enable TOTP from their profile. Setup exposes a standard `otpauth://` URI/manual key for use with an authenticator application. TOTP secrets are encrypted at rest using AES-256-GCM and `APP_KEY`; they are not stored as plaintext.

A TOTP-enabled login completes in two steps:

1. email/password authentication
2. six-digit TOTP verification

The final authenticated session is created only after the second step succeeds.

### Headers / browser hardening

The PHP bootstrap emits security headers including:

- `Content-Security-Policy`
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY`
- `Referrer-Policy`
- `Permissions-Policy`
- `Cross-Origin-Opener-Policy`
- `Cross-Origin-Resource-Policy`
- HSTS when served over HTTPS

Inline application bootstrap data uses JSON hex escaping and a CSP nonce. Inline DOM event handlers were removed.

### Database/output review

Runtime database access under the application/API/cron/tools paths was scanned for direct PDO `query()`/`exec()` calls and none remain. The existing prepared-statement repository pattern is retained. User-controlled bootstrap output is JSON-hex escaped; printable HR content is HTML escaped.

## Environment setup

Keep your real `.env`; do not replace it with `.env.example`. Add the Phase 6 values if they are not already present:

```env
APP_KEY=REPLACE_WITH_A_LONG_RANDOM_VALUE
RDI_SESSION_COOKIE_SECURE=auto
RDI_SESSION_SAMESITE=Lax
RDI_SESSION_LIFETIME_SECONDS=7200
RDI_PASSWORD_MIN_LENGTH=12
RDI_REQUIRE_EMAIL_VERIFICATION=true
RDI_EMAIL_VERIFY_MINUTES=1440
RDI_LOGIN_MAX_ATTEMPTS=5
RDI_LOGIN_WINDOW_SECONDS=900
RDI_LOGIN_LOCK_SECONDS=900
RDI_TOTP_ISSUER=RDI Innovators
```

Generate a strong `APP_KEY` on XAMPP/Windows:

```bat
C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Copy the printed random value into:

```env
APP_KEY=<generated-value>
```

Do not change `APP_KEY` after users enable 2FA unless you have a key-rotation plan; the key is needed to decrypt stored TOTP secrets.

For production HTTPS use:

```env
APP_URL=https://your-rdi-domain.example
RDI_SESSION_COOKIE_SECURE=true
```

The real `.env` remains excluded by `.gitignore`.

## Apply Phase 6

From Command Prompt:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Expected output includes:

```
Applied: 006_phase6_security.php
```

If it says `No pending migrations`, migration 006 has already been recorded.

Run the security diagnostic:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\security-diagnose.php
```

Because new accounts require verification, keep the Phase 5 mail worker running:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\cron\mail-worker.php
```

## Changed files

### Added

```
api/v1/security.php
app/Controllers/SecurityController.php
app/Database/SecurityRepository.php
app/Services/SecurityService.php
app/Services/TotpService.php
database/migrations/006_phase6_security.php
includes/security.php
tests/phase6_security_helpers_test.php
tests/phase6_static_checks.py
tools/security-diagnose.php
README-PHASE6-SECURITY-HARDENING.md
```

### Updated

```
.env.example
README-MYSQL-SETUP.txt
README-PDF-FEATURES.txt
README-RDI-ADMIN.txt
api/auth.php
api/contact.php
api/forgot-password.php
api/hr-document.php
api/password.php
api/register.php
api/reset-password.php
api/users.php
app/Services/EmailTemplateService.php
app/Services/MailService.php
css/style.css
database/install.php
database/repair-admin.php
database/schema.sql
includes/db.php
includes/state.php
index.php
js/script.js
```

## Phase 6 test checklist

### 1. Upgrade / existing user regression

1. Run migration 006.
2. Log in with an existing active account.
3. Confirm Notifications, Projects, Kanban, uploads and dashboard navigation still work.
4. Confirm the migrated existing active account is not unexpectedly asked to verify its old email.

### 2. CSRF

1. Log in normally and perform a task/project/profile mutation from the UI — it should succeed.
2. In a REST client, send the same state-changing API request without `X-CSRF-Token` — expect HTTP 419 / CSRF failure.
3. Reload the web app and verify normal UI actions continue to work.

### 3. Login lockout

1. Use a test account and enter an incorrect password repeatedly up to the configured limit.
2. Confirm the account receives a temporary lockout.
3. Confirm correct credentials are rejected during the active lock period.
4. After the lock expires, confirm login is possible again.
5. Confirm the lock event appears in the audit log.

### 4. Password policy

Test registration/password-change/reset with:

- a short password — reject
- all-lowercase — reject
- no number — reject
- no symbol — reject
- common password wording — reject
- a strong 12+ character mixed password — accept

### 5. Email verification

1. Create a new Admin-issued Member ID and register a test user.
2. Confirm the account is not allowed to fully log in before verification.
3. Run the Phase 5 mail worker and open the verification link from the queued email.
4. Confirm the verification token works only for its intended user and expires according to configuration.
5. Confirm login succeeds after verification.
6. Test Resend Verification.

### 6. TOTP 2FA

1. Login as a verified test user.
2. Profile -> Security -> Enable two-factor authentication.
3. Add the manual key/URI to an authenticator app.
4. Confirm setup with the current six-digit code.
5. Logout.
6. Login with email/password — the app should request the TOTP code before creating the final authenticated session.
7. Enter an invalid TOTP — reject.
8. Enter a valid TOTP — accept.
9. Disable 2FA from the profile and confirm normal one-step login returns.

### 7. Headers and output escaping

Use browser DevTools -> Network and inspect the main PHP response. Confirm CSP, nosniff, frame, referrer and permissions headers are present.

Enter harmless markup-like text such as `<script>alert(1)</script>` into an editable text field in a local test account/content item. It must be displayed as data where applicable and must not execute as script.

### 8. Responsive security UI

Test Login, Verification and Profile/2FA screens around:

- 390px mobile
- 768px tablet
- desktop

The forms must remain usable without horizontal overflow.

## Automated validation completed

The packaged source passed:

- all Phase 1 notification tests/checks
- all Phase 2 project tests/checks
- all Phase 3 task/Kanban tests/checks
- all Phase 4 file-storage tests/checks
- all Phase 5 mail tests/checks
- Phase 6 security helper tests
- 41 Phase 6 static/security checks
- PHP syntax lint across 86 PHP files
- JavaScript syntax check
- no direct runtime PDO `query()` / `exec()` calls
- no inline event-handler attributes in PHP UI output

## Production deployment notes

Before production deployment:

1. Use HTTPS and set `APP_URL` to the HTTPS domain.
2. Set `RDI_SESSION_COOKIE_SECURE=true`.
3. Generate and protect a unique production `APP_KEY`.
4. Use a dedicated least-privilege MySQL user instead of XAMPP `root`.
5. Configure SMTP and keep the mail worker scheduled.
6. Keep the deadline reminder cron scheduled.
7. Keep protected upload storage outside the public web root.
8. Delete/disable `database/install.php` and `database/repair-admin.php` after setup, or otherwise restrict them at the server layer.
9. Do not deploy `.env`, logs, test fixtures, or local database exports through public source control.
10. Back up both MySQL and the protected upload directory.

Phase 7 (roles and permissions) is intentionally not included in this package.
