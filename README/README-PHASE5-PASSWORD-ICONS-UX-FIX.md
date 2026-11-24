# RDI Phase 5 — Password Visibility + Portal Icons UX Fix

This build is based on the Phase 5 email-delivery package with the earlier auth contrast, public navigation, portal theme, Phase 2 database/collation, Phase 3 Kanban, and Phase 4 protected-upload fixes preserved.

## Changes

### Password visibility
A reusable Show/Hide password control is now installed for every password input in the application, including:
- Login password
- Sign Up password
- Sign Up confirm password
- Reset Password new password
- Reset Password confirmation
- My Profile → Change Password → current password
- My Profile → Change Password → new password
- My Profile → Change Password → confirmation

The control is keyboard accessible, updates `aria-pressed`, has an accessible label, and works in portal light and dark themes.

### Portal icon system
A local inline-SVG icon system was added. No external icon library/CDN is required.

Icons are used for:
- Member/Admin sidebar navigation
- Dashboard, Notifications, Projects, Tasks, Profile, HR, Users, Member IDs, RBAC, Audit, Gallery, Blog, Research News, Homepage, Inbox, Settings
- View Website and Logout
- Project tabs
- Main toolbar/primary actions such as Add, Create, Save, Upload, Refresh, Mark All Read, Edit, Delete/Remove, Send/Post, Diagnostics, Automation and Change Password
- Section headings

Icons use `currentColor`, so they automatically remain readable in portal light/dark mode.

## Database
No migration is required.

## Install
1. Replace the current Phase 5 application files with this build.
2. Keep the existing `.env`, `vendor/`, `composer.lock`, protected storage and database.
3. Hard-refresh the browser with `Ctrl + F5`.

## Test checklist
- Login: Show/Hide works.
- Sign Up: both password fields have independent Show/Hide controls.
- Forgot/Reset: both reset password fields have Show/Hide controls.
- Member Portal → My Profile → Change Password: all three fields have independent Show/Hide controls.
- Toggle portal light/dark mode and confirm the password controls remain readable.
- Confirm every sidebar module has an icon.
- Open Projects and confirm Overview/Tasks/Files/Papers/Members/Discussion/Activity tabs have icons.
- Confirm main Add/Save/Edit/Upload/Refresh actions have consistent icons.
- Test desktop, tablet and mobile widths.

## Validation
- Phase 1 NotificationService + static checks: PASS
- Phase 2 ProjectService + static checks: PASS
- Phase 3 TaskService + static checks: PASS
- Phase 4 FileStorageService + static checks: PASS
- Phase 5 MailService + static checks: PASS
- JavaScript syntax: PASS
- PHP lint: 77 files PASS
- Duplicate HTML IDs: none
