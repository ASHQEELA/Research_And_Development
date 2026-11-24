# RDI Phase 4 UX Fix — Login, Public Navigation, Portal Light Mode

This build is based on `RDI_Phase4_Rebuilt_On_Fixed_Phase3.zip` and keeps the Phase 1–4 database/storage behavior intact. No database migration is required.

## Changes

### 1. Login password visibility
- Added a Show/Hide button inside the Team Login password field.
- The control is keyboard accessible and keeps focus on the password field.

### 2. Login attempts remaining
- The existing server lockout remains 5 failed password attempts.
- After a failed password for a valid account, the API returns the exact number of attempts remaining.
- The login screen displays the remaining count and highlights the final attempts.
- When the fifth attempt fails, the UI reports that the account is locked.
- Unknown-email failures remain generic and do not reveal whether an account exists.

### 3. Public navigation router repair
The old router reloaded the entire page on every hash change. Because `About`, `Services`, `Opportunities`, `Workflow`, `For Experts`, and `Contact` are sections inside the Home view, this caused the first click from Gallery/Blog/Research News to restore Home and a second click to scroll to the requested section.

The router now:
- switches public views client-side without a forced reload;
- maps Home-section hashes to the Home view and scrolls in the same click;
- keeps Gallery, Blog and Research News as standalone views;
- preserves active navigation state;
- gives Gallery/Blog/Research News the same complete navigation set as Home;
- adds responsive hamburger menus to those standalone public views.

### 4. Portal light mode
- Added a color-theme button to the Member Portal top bar.
- Portal light mode covers sidebar, top bar, cards, tables, inputs, Project Management, Kanban, notifications, upload controls and HR panels.
- Theme selection uses the existing `rdi-theme` localStorage preference and persists across the public website and portal.
- Dark mode remains available and unchanged as the default when selected.

## Files changed
- `index.php`
- `js/script.js`
- `css/style.css`
- `api/auth.php`

## Database
No migration is required.

## Test checklist
1. Open `#login`, type a password, and verify Show/Hide works.
2. Enter a wrong password for a valid test account. Verify `4 login attempts remaining` appears after the first failure.
3. Do not intentionally lock your production/admin account; use a disposable test account when testing all five failures.
4. From Home click About, Services and Contact: each should navigate in one click.
5. Open Gallery, then click About/Services/Contact: it should return to Home and scroll to the requested section in one click.
6. Verify Gallery, Blog and Research News all retain the full public navigation.
7. On a narrow viewport, verify their hamburger menus open/close.
8. Login to the Member Portal and click the top-bar theme button. Verify both light and dark modes across Dashboard, Projects, Kanban, Notifications and file-upload controls.
9. Reload the browser and verify the selected theme persists.

## Validation run
- Phase 1 NotificationService + 26 static checks: PASS
- Phase 2 ProjectService + 22 static checks: PASS
- Phase 3 TaskService + 20 static checks: PASS
- Phase 4 FileStorageService + 37 static/security checks: PASS
- PHP lint: 67 files PASS
- JavaScript syntax: PASS
- Duplicate HTML IDs: NONE
