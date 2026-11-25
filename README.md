# RDI Innovators Platform

**Current consolidated release:** Phase 12.16  
**Application:** RDI Innovators public website + authenticated Member/Admin Portal  
**Backend:** PHP + MySQL/MariaDB  
**Frontend:** HTML, CSS, Vanilla JavaScript  
**Default timezone:** `Asia/Dhaka`

This README is the single project guide for the current RDI codebase. It replaces the older phase-by-phase README files for normal installation, upgrade, operation, troubleshooting, and maintenance.

> **Current scope:** Phases 1–12 are implemented. Phase 13 / AI Buddy is not included in this release.

---

## 1. What RDI Includes

RDI is one PHP application containing both the public website and the authenticated research/member management portal.

Main areas include:

- Public RDI website
- Member/Admin authentication
- Notifications
- Project management
- Task/Kanban management
- Protected file uploads
- Email delivery and queued mail
- Security hardening and optional TOTP 2FA
- Role-based access control
- RDI Member ID generation
- User/Admin dashboards
- Audit/activity timeline
- Global portal search
- Comments, replies and mentions
- HR management
- Researcher profiles and publications
- Public researcher pages
- Smarter Research News workflow
- Gallery
- Automatic Blog
- Homepage customization
- Contact Inbox
- System/Security settings

---

## 2. Technology Stack

### Server

- PHP 8+
- Tested with PHP 8.3.x
- MySQL 5.7+/8.x or compatible MariaDB
- Apache/XAMPP for local development
- cPanel/shared hosting is supported

### Frontend

- HTML
- CSS
- Vanilla JavaScript
- No frontend framework is required
- No external chart library is required

### PHP dependency

PHPMailer is installed through Composer:

```json
"phpmailer/phpmailer": "^7.0"
```

Install dependencies with:

```bat
composer install --no-dev --optimize-autoloader
```

### Recommended PHP extensions

Enable/check:

- `pdo_mysql`
- `curl`
- `fileinfo`
- `SimpleXML` / XML
- `openssl`

Useful check:

```bat
C:\xampp\php\php.exe -m
```

---

# 3. Important Project Paths

```text
/
├─ index.php
├─ .env
├─ .env.example
├─ composer.json
│
├─ api/
│  ├─ v1/
│  └─ legacy/backward-compatible endpoints
│
├─ app/
│  ├─ Controllers/
│  ├─ Services/
│  └─ Database/
│
├─ assets/
├─ css/
│  └─ style.css
├─ js/
│  ├─ script.js
│  └─ phase11-researcher-profiles.js
│
├─ config/
├─ includes/
├─ cron/
├─ database/
│  ├─ schema.sql
│  ├─ install.php
│  ├─ migrate.php
│  ├─ repair-admin.php
│  └─ migrations/
│
├─ tools/
└─ tests/
```

---

# 4. Fresh Installation — XAMPP / Windows

## 4.1 Copy the project

Place the project at:

```text
C:\xampp\htdocs\rdi
```

The expected local URL is:

```text
http://localhost/rdi/
```

Do **not** open `index.php` with `file://`.

---

## 4.2 Start XAMPP

Start:

- Apache
- MySQL

---

## 4.3 Install Composer dependencies

From Command Prompt:

```bat
cd C:\xampp\htdocs\rdi
composer install --no-dev --optimize-autoloader
```

If Composer asks for a PHP executable, use:

```text
C:\xampp\php\php.exe
```

---

## 4.4 Create `.env`

Copy:

```text
.env.example
```

to:

```text
.env
```

Never commit the real `.env`.

A recommended starting configuration is:

```env
# Application
APP_ENV=local
APP_DEBUG=false
APP_URL=http://localhost/rdi
APP_TIMEZONE=Asia/Dhaka

# Security
APP_KEY=REPLACE_WITH_A_LONG_RANDOM_SECRET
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

# Database
RDI_DB_HOST=localhost
RDI_DB_PORT=3306
RDI_DB_NAME=rdi_portal
RDI_DB_USER=root
RDI_DB_PASS=
RDI_DB_CHARSET=utf8mb4

# Protected uploads
RDI_STORAGE_PATH=C:/xampp/rdi-private/uploads
RDI_UPLOAD_IMAGE_MAX_MB=8
RDI_UPLOAD_DOCUMENT_MAX_MB=20
RDI_UPLOAD_VIDEO_MAX_MB=60

# SMTP
RDI_SMTP_HOST=
RDI_SMTP_PORT=587
RDI_SMTP_USER=
RDI_SMTP_PASS=
RDI_SMTP_ENCRYPTION=tls
RDI_SMTP_FROM_EMAIL=
RDI_SMTP_FROM_NAME=RDI Innovators
RDI_SMTP_TIMEOUT=20
RDI_MAIL_WORKER_LIMIT=20

# Research News AI — optional
RDI_NEWS_AI_PROVIDER=none
RDI_GEMINI_API_KEY=
RDI_GEMINI_MODEL=gemini-2.5-flash
RDI_DEEPSEEK_API_KEY=
RDI_DEEPSEEK_MODEL=deepseek-v4-flash
RDI_NEWS_HTTP_TIMEOUT=25

# Research sources
RDI_ARXIV_CONTACT_EMAIL=
RDI_ARXIV_API_URL=https://export.arxiv.org/api/query
RDI_ARXIV_ATOM_FEED_BASE=https://rss.arxiv.org/atom/

# Prefer false in production. Enable only when a local CA/SSL problem requires it.
RDI_PUBLIC_FEED_INSECURE_SSL_FALLBACK=false

# Development seed accounts
RDI_SEED_ADMIN_EMAIL=admin@rdi.local
RDI_SEED_ADMIN_PASSWORD=CHANGE_THIS_ADMIN_PASSWORD
RDI_SEED_RESEARCHER_EMAIL=researcher@rdi.local
RDI_SEED_RESEARCHER_PASSWORD=CHANGE_THIS_RESEARCHER_PASSWORD
RDI_SEED_DEMO_ACCOUNTS=true
```

---

## 4.5 Generate `APP_KEY`

Run:

```bat
C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Copy the generated value into:

```env
APP_KEY=<generated-value>
```

Do not casually change `APP_KEY` after users enable TOTP 2FA because it is used to encrypt stored TOTP secrets.

---

## 4.6 Create protected storage

Recommended:

```text
C:\xampp\rdi-private\uploads
```

This must remain outside:

```text
C:\xampp\htdocs
```

so private files cannot be served directly by Apache.

---

## 4.7 Increase PHP upload limits

In `php.ini`, recommended values for the current defaults are:

```ini
upload_max_filesize=64M
post_max_size=70M
```

Restart Apache after changing `php.ini`.

---

## 4.8 Install the database

For a new installation open:

```text
http://localhost/rdi/database/install.php
```

The installer creates the schema, seed content/accounts when enabled, and applies pending numbered migrations.

After installation, also run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

If everything is current, it should report no pending migrations.

### Security

After successful installation, delete or rename:

```text
database/install.php
database/repair-admin.php
```

especially on production.

---

## 4.9 Login

Seed account credentials come from your `.env`:

```env
RDI_SEED_ADMIN_EMAIL=
RDI_SEED_ADMIN_PASSWORD=
```

Change/remove development credentials before production use.

---

# 5. Upgrading an Existing RDI Installation

If RDI is already installed:

1. Back up the database.
2. Back up the current application folder.
3. Keep your existing `.env`.
4. Keep your protected upload directory.
5. Replace the application source files.
6. Run Composer if `vendor/` is missing/outdated.
7. Run all pending migrations.
8. Log out and back in after RBAC/security migrations.
9. Hard refresh once after UI upgrades.

Commands:

```bat
cd C:\xampp\htdocs\rdi
composer install --no-dev --optimize-autoloader
C:\xampp\php\php.exe database\migrate.php
```

Then:

```text
Ctrl + F5
```

Never reset the database just to apply a new phase. The migration runner applies only pending migrations.

---

# 6. Database Migration Order

The current migration chain is:

| Order | Migration | Purpose |
|---|---|---|
| 001 | `001_phase1_notifications.sql` | Notifications |
| 002 | `002_phase2_project_management.php` | Project management |
| 002a | `002a_phase2_project_visibility_repair.php` | Project visibility repair |
| 002b | `002b_phase2_superadmin_role_repair.php` | Super Admin project/role repair |
| 002c | `002c_phase2_project_schema_repair.php` | Project schema repair |
| 002d | `002d_phase2_collation_repair.php` | MySQL collation repair |
| 003 | `003_phase3_kanban.php` | Kanban/task upgrade |
| 004 | `004_phase4_protected_uploads.php` | Protected uploads |
| 005 | `005_phase5_email_delivery.php` | Queued SMTP email |
| 006 | `006_phase6_security.php` | Security hardening |
| 007 | `007_phase7_roles_permissions.php` | RBAC / roles / Member IDs |
| 008 | `008_phase8_dashboards.php` | Dashboard indexes |
| 009 | `009_phase9_activity_comments_search.php` | Activity, comments, mentions, search |
| 010 | `010_phase10_hr_module.php` | HR module |
| 011 | `011_phase11_researcher_profiles.php` | Researcher profiles/publications |
| 012 | `012_phase12_smarter_research_news.php` | Smarter Research News |
| 012a | `012a_phase12_research_news_queue_collation_repair.php` | Research News queue collation repair |

Run:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\database\migrate.php
```

---

# 7. Phase-by-Phase Feature Summary

## Phase 1 — Notifications

Implemented:

- Header notification bell
- Unread count
- Recent notification dropdown
- Notification page
- Read/unread filtering
- Type filtering
- Mark one read
- Mark all read
- Deduplication keys
- Authenticated-user scoping

Events include:

- task assignment
- deadline approaching
- HR approval/rejection
- RDI Member ID created
- account activated/deactivated
- project assignment
- research update

Deadline reminders:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\cron\deadline-reminders.php
```

---

## Phase 2 — Project Management

Implemented:

- Project name/description
- Project leader
- Start/end dates
- Status
- Membership and membership roles
- Permission-scoped visibility
- Project assignment notifications
- Overview
- Tasks
- Files
- Papers
- Members
- Discussion
- Activity
- Threaded project comments

Important repairs preserved:

- project visibility repair
- Super Admin project visibility repair
- project schema repair
- MySQL collation repair
- project UI consistency fixes

Researchers only see projects they lead or belong to unless their permissions allow broader access.

---

## Phase 3 — Kanban / Tasks

Implemented six task states:

- Backlog
- In Progress
- On Hold
- Review
- Completed
- Cancelled

Features:

- Drag/drop with edge-triggered horizontal board scrolling and vertical page scrolling during drag
- Touch/pointer drag handle
- Status-select accessibility fallback
- Priority
- Deadline
- Completion percentage
- Assigned-by tracking
- Task comments
- Task attachments
- Task history
- Project activity integration
- Audit logging
- Assignment/deadline notifications

Legacy state APIs cannot bypass task authorization/history.

---

### Kanban auto-scroll (Phase 12.16)

Hold a movable task with the mouse, or use its drag handle on touch/pen. Move near the left or right edge of the visible board to scroll automatically; hold near the edge to keep moving. When the board extends beyond the viewport, the top/bottom edges also scroll the page. Move back toward the center to stop scrolling, then release over the destination column. Escape cancels. Scroll snapping is disabled only during the drag, and hidden scrollbar styling is unchanged. No database migration is needed.

The focused Chromium regression uses a standalone board fixture with a mocked move API. Run `python tests/phase12_kanban_autoscroll_browser_test.py` after installing Playwright and Chromium (`pip install playwright`, `python -m playwright install chromium`). For a system Chromium, set `CHROMIUM_PATH` to its executable. The live XAMPP/database integration should still be smoke-tested after deployment.

## Phase 4 — Protected Uploads

Real protected uploads replaced URL-only file references for:

- Gallery
- Blog thumbnails
- Homepage media
- Profile pictures
- Project files
- Research papers
- Task attachments
- HR documents

Security:

- real MIME inspection with `finfo`
- random stored filenames
- original filename kept only as metadata
- protected files stored outside web root
- permission checks before streaming
- private paths are never exposed
- deletion removes physical bytes and soft-deletes metadata

Files are served through the protected file endpoint after authorization.

Diagnostic:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\phase4-storage-diagnose.php
```

---

## Phase 5 — Email Delivery

Architecture:

```text
RDI action
→ MailService
→ mail_queue
→ cron/mail-worker.php
→ PHPMailer
→ SMTP
```

Web requests queue mail instead of waiting for SMTP.

Email events include:

- password reset
- account activation
- Member ID invitation
- task assignment
- deadline alert
- HR decision
- Contact RDI confirmation

Retry flow:

```text
queued
→ processing
→ sent
     or
→ retry
→ failed
```

Maximum attempts are handled by the worker with increasing retry delays.

Mail diagnostic:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\mail-diagnose.php
```

Manual mail worker:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\cron\mail-worker.php
```

---

## Phase 6 — Security Hardening

Implemented:

### CSRF

- Central protection for state-changing API requests
- Frontend sends `X-CSRF-Token`

### Login protection

- Failed-login tracking
- Temporary account lockout
- Rate limits for registration/reset/contact flows

### Sessions

- HttpOnly cookies
- configurable SameSite
- secure-cookie support
- strict session mode
- session regeneration
- idle expiry

### Password policy

Default policy requires:

- minimum 12 characters
- uppercase
- lowercase
- number
- symbol

### Email verification

- expiring verification tokens
- queued verification email
- resend verification
- unverified login restriction when enabled

### Optional TOTP 2FA

- authenticator-app compatible
- `otpauth://` setup
- AES-256-GCM encryption at rest using `APP_KEY`
- two-step login

### Browser/server headers

Includes:

- Content-Security-Policy
- X-Content-Type-Options
- X-Frame-Options
- Referrer-Policy
- Permissions-Policy
- Cross-Origin-Opener-Policy
- Cross-Origin-Resource-Policy
- HSTS on HTTPS

Security diagnostic:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\security-diagnose.php
```

---

## Phase 7 — Roles, Permissions and RDI Member IDs

### Super Admin

Only Super Admin can manage:

- role permission templates
- Admin/Super Admin accounts
- protected permission overrides
- security policy
- system configuration
- administrator Member IDs

### Admin

Operational access can include:

- normal user management
- Researcher/Intern Member IDs
- projects
- tasks
- HR
- gallery/blog/homepage
- Research News
- audit logs

Admin cannot change protected Super Admin controls.

### Researcher / Intern

Receives scoped access based on:

- role permissions
- project membership
- task assignment

### Member IDs

Generated server-side:

```text
RDI-RES-YYYY-####
RDI-INT-YYYY-####
RDI-ADM-YYYY-####
```

Role changes do not rewrite an existing Member ID.

---

## Phase 8 — Dashboards

### Member dashboard

Shows permission/user-scoped:

- My Projects
- My Active Tasks
- Upcoming Deadlines
- Completed Tasks
- HR Requests
- Recent Notifications

### Admin dashboard

KPIs include:

- Active Members
- Active Projects
- Open Tasks
- Overdue Tasks
- Pending HR Requests
- Pending Members
- Research News Today

Visuals include:

- Task Completion
- Project Progress
- User Activity — 14 days
- Recent platform activity
- notifications

Current UI refinement:

- compact KPI overview
- Dashboard follows the same independent card-column rhythm as My HR Workspace
- redundant page subtitles removed
- stale `dashboardIntro` renderer references removed in Phase 12.15 so Dashboard rendering no longer stops with a `textContent` null error

---

## Phase 9 — Activity, Comments, Mentions and Global Search

### Activity Timeline

Readable activity instead of raw audit rows.

Scopes include:

- global
- project
- task

### Mentions

Supported syntax:

```text
@RDI-RES-2026-0001
@[Full Name]
```

Mention notifications are created only when the mentioned user is authorized to access the related project/task.

### Threaded comments

Project/task discussions support replies.

### Global search

Searches permission-aware groups:

- Users
- Projects
- Tasks
- Blogs
- Research News
- Documents/files

Security filtering is applied before results are returned.

Current search UI fixes include:

- main-site glass/pill input styling
- redesigned search button
- compact results overlay
- result count caps
- long text truncation
- no oversized overlay
- dropdown closes after selection
- Escape/outside-click close behavior

---

## Phase 10 — HR Module

### Employee records

Stores/manages:

- position
- department/team
- joining date
- employment status
- notes

### Attendance

HR can record attendance; members see their own attendance.

### Leave

Workflow:

```text
Member request
→ HR notification
→ approve/reject
→ member notification
→ approved leave appears in attendance
```

### HR documents

Supported document flows include:

- Salary Certificate
- Payslip
- Employment Certificate
- Certificate
- NOC
- NDA
- Joining Letter

Workflow:

```text
Requested
→ Accepted
→ Under Review
→ Approved
       or
→ Rejected
```

### Salary security

Separate permissions protect salary data:

- `view_salary_data`
- `manage_salary_data`

Salary documents use stored salary records instead of user-entered salary values.

### HR history

Includes:

- certificate history
- NDA history

Current HR UI fixes preserve:

- selected-tab contrast
- natural card sizing
- independent card columns in My HR Workspace
- no large blank area created by CSS grid row stretching

---

## Phase 11 — Researcher Profiles

Research identity fields include:

- Biography
- Research interests
- Expertise
- ORCID
- Google Scholar
- GitHub
- LinkedIn

### Publications

Researchers can add/edit publications and choose whether each publication is public.

### Profile completeness

Computed dynamically from:

1. profile picture
2. biography
3. research interests
4. expertise
5. ORCID
6. Google Scholar
7. GitHub
8. LinkedIn
9. at least one publication

### Public researcher profile

Disabled by default.

When enabled:

```text
#researcher?slug=<public-slug>
```

Public rules:

- approved email is never exposed
- only public publications are shown
- account must remain Active
- hidden and nonexistent profiles use unavailable/404 behavior

Validation includes:

- ORCID checksum
- Google Scholar domain
- GitHub domain
- LinkedIn domain
- DOI validation
- duplicate DOI prevention per researcher

Diagnostic:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\phase11-researcher-profiles-diagnose.php
```

---

## Phase 12 — Smarter Research News

Workflow:

```text
Discover
→ Relevance Score
→ Duplicate Detection
→ AI/Fallback Summary
→ Admin Review
→ Approve / Edit / Reject / Schedule
→ Publish
```

### Sources

- arXiv
- Crossref

### Filters

- Topic
- Source
- Status
- Search

### Duplicate detection

Checked in order:

1. normalized DOI
2. normalized arXiv ID
3. normalized title
4. title similarity

Default title similarity threshold:

```text
88%
```

### Relevance score

Each discovered record receives a `0–100` score based on research topics, metadata quality, identifiers and recency.

### Review queue

Statuses include:

- Pending review
- Scheduled
- Published
- Duplicate
- Rejected

Actions:

- Approve now
- Schedule
- Edit
- Reject

### AI summaries

Optional:

- Gemini
- DeepSeek

AI keys remain server-side.

If AI is disabled or fails, source abstracts/metadata remain the fallback.

### Scheduled publishing

The scheduler uses a 12-hour AM/PM interface with clickable:

- Today
- Tomorrow
- +2 Days
- +7 Days
- 1–12 hour selector
- 5-minute interval selector
- AM/PM
- quick clock values
- relative delay buttons

Past schedule times are rejected.

### arXiv resilience

The connector uses:

- proper User-Agent
- HTTP/1.1 retry strategy
- IPv4 retry for Windows/cURL edge cases
- compressed response handling
- normal arXiv API first
- official arXiv Atom category-feed fallback

The Crossref path remains separate.

### Queue database repair

Migration `012a` repairs older installations where incompatible MySQL collations could break the review queue join.

### Public Research News

Only approved `published` items are exposed publicly.

Pending, rejected, duplicate and not-yet-due scheduled items stay private.

Diagnostic:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\phase12-research-news-diagnose.php
```

Database-only diagnostic:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\phase12-research-news-diagnose.php --no-network
```

Healthy network output should include:

```text
DB: ok
cURL: ON
arXiv: ok
Crossref: ok
```

---

# 8. Current Design System and UI Fixes

The current release includes the accumulated design/UI corrections rather than the original phase styling.

## Portal design

The portal now follows the visual language of the public RDI website:

- black/white + RDI orange
- translucent glass surfaces
- orange radial accents
- orange gradient primary actions
- rounded pill controls
- subtle borders
- consistent shadows
- same light/dark semantic tokens

## Spacing and hierarchy

Standardized:

- `8 / 12 / 16 / 24 / 32px` spacing rhythm
- consistent page gutters
- consistent control heights
- normalized typography hierarchy
- normalized card padding
- reduced nested borders
- subtle dividers

## Portal layout

Portal content is generally top-to-bottom/single-column.

Functional structures intentionally remain horizontal where necessary:

- sidebar/topbar
- table columns
- action rows
- Kanban workflow columns

Dashboard uses a compact KPI overview plus independent card stacks similar to My HR Workspace.

## Branding

- RDI light-bulb logo is used instead of the old orange `R` tile
- selected sidebar icons remain solid white on orange

## Search

- main-site glass/pill input style
- orange search button
- compact suggestion dropdown
- permission-aware results
- capped result display
- proper truncation
- closes on result click/outside click/Escape

## Dropdowns

Native-looking single-select menus are replaced visually with the animated RDI dropdown system:

- glass menu
- orange hover
- selected state
- selected checkmark
- animated chevron
- keyboard navigation
- Escape close
- light/dark support
- dynamically created selects are enhanced
- original `<select>` values/change events remain intact

Multi-select controls remain native.

## Scrollbars

Visible scrollbar tracks/thumbs are hidden application-wide while scrolling remains enabled for:

- page/body
- sidebar
- search results
- tables
- modals
- dropdowns
- overflow areas

Mouse wheel, touch and trackpad scrolling still work.

## Activity Timeline

Fixed:

- orange connector aligned under event dots
- collision-safe filter layout
- equal-height Apply/Clear buttons
- responsive filter stacking

## Portal subtitle cleanup

Removed repetitive page subtitles and descriptive heading pills while retaining:

- live counters
- notices
- statuses
- field help
- useful card-level descriptions

---

# 9. SMTP / Email Setup

## Gmail example

```env
RDI_SMTP_HOST=smtp.gmail.com
RDI_SMTP_PORT=587
RDI_SMTP_USER=your-account@gmail.com
RDI_SMTP_PASS=GOOGLE_APP_PASSWORD
RDI_SMTP_ENCRYPTION=tls
RDI_SMTP_FROM_EMAIL=your-account@gmail.com
RDI_SMTP_FROM_NAME=RDI Innovators
```

Use an App Password, not the normal Gmail password.

Run:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\mail-diagnose.php
```

Then test:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\cron\mail-worker.php
```

---

# 10. Cron / Scheduled Jobs

Three important CLI workers exist.

## Mail queue

Recommended every 1–5 minutes:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\cron\mail-worker.php
```

## Deadline reminders

Daily or hourly is safe because reminder deduplication is built in:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\cron\deadline-reminders.php
```

## Research News

Recommended every 5–15 minutes:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\cron\research-news.php
```

The configured Research News scan interval determines how often external sources are fetched; frequent cron execution also allows scheduled publications to go live close to their target time.

---

# 11. Windows Task Scheduler Example

For each job:

### Program/script

```text
C:\xampp\php\php.exe
```

### Research News argument

```text
C:\xampp\htdocs\rdi\cron\research-news.php
```

### Mail argument

```text
C:\xampp\htdocs\rdi\cron\mail-worker.php
```

### Deadline argument

```text
C:\xampp\htdocs\rdi\cron\deadline-reminders.php
```

### Start in

```text
C:\xampp\htdocs\rdi
```

---

# 12. Public / Portal Routing

The application uses hash-based frontend routes.

Important public routes include:

```text
#home
#gallery
#blog
#research-news
#login
#researcher?slug=<slug>
```

Authenticated portal routes use:

```text
#admin?tab=<section>
```

Examples:

```text
#admin?tab=dashboard
#admin?tab=notifications
#admin?tab=projects
#admin?tab=profile
#admin?tab=hr
#admin?tab=news
```

The portal stores/restores the active tab on refresh.

The early pre-paint bootstrap prevents:

- public homepage flashing before Login/Admin
- wrong portal route on refresh
- dark-mode flash before light mode is applied

---

# 13. Protected File Storage Rules

Recommended path:

```text
C:\xampp\rdi-private\uploads
```

Do not place protected storage inside `htdocs`.

Security rules include:

- MIME validation
- randomized disk names
- authorization before download
- private filesystem path not exposed
- project access enforcement
- task/project attachment enforcement
- HR-owner/HR-permission enforcement
- salary-document permission enforcement

---

# 14. Useful Diagnostics

## Database/project

```bat
C:\xampp\php\php.exe tools\phase2-projects-diagnose.php
C:\xampp\php\php.exe tools\phase2-projects-db-diagnose.php
```

## Protected storage

```bat
C:\xampp\php\php.exe tools\phase4-storage-diagnose.php
```

## Email

```bat
C:\xampp\php\php.exe tools\mail-diagnose.php
```

## Security

```bat
C:\xampp\php\php.exe tools\security-diagnose.php
```

## Researcher profiles

```bat
C:\xampp\php\php.exe tools\phase11-researcher-profiles-diagnose.php
```

## Research News

```bat
C:\xampp\php\php.exe tools\phase12-research-news-diagnose.php
```

or:

```bat
C:\xampp\php\php.exe tools\phase12-research-news-diagnose.php --no-network
```

---

# 15. Common Troubleshooting

## `Illegal mix of collations`

Run:

```bat
C:\xampp\php\php.exe database\migrate.php
```

The project includes repair migrations for earlier project tables and the Phase 12 Research News queue.

---

## Research News table says operation could not be completed

Run:

```bat
C:\xampp\php\php.exe database\migrate.php
C:\xampp\php\php.exe tools\phase12-research-news-diagnose.php --no-network
```

Confirm:

```text
Phase 12 columns: ok
Review queue query: ok
```

---

## `arXiv: error`

Run:

```bat
C:\xampp\php\php.exe tools\phase12-research-news-diagnose.php
```

Check:

- cURL enabled
- outbound internet available
- firewall/proxy
- system CA certificates
- `RDI_ARXIV_API_URL`
- `RDI_ARXIV_ATOM_FEED_BASE`

Optionally set:

```env
RDI_ARXIV_CONTACT_EMAIL=your-email@example.com
```

The current connector automatically retries and can fall back to the official arXiv Atom category feed.

---

## Crossref works but arXiv fails

This normally indicates a network/SSL/DNS-specific issue rather than a database problem.

The current arXiv connector includes Windows-friendly retry/fallback handling. Use the diagnostic output to see the exact error.

---

## Email is queued but not sent

Check:

```bat
C:\xampp\php\php.exe tools\mail-diagnose.php
C:\xampp\php\php.exe cron\mail-worker.php
```

Then verify SMTP host, port, TLS mode, username and password.

---

## Upload fails

Check:

```bat
C:\xampp\php\php.exe tools\phase4-storage-diagnose.php
```

Also verify:

```ini
upload_max_filesize=64M
post_max_size=70M
```

and that:

```text
C:\xampp\rdi-private\uploads
```

exists and is writable.

---

## Login is locked

Repeated failed logins trigger temporary throttling.

Check:

- security policy
- login attempt window
- lock duration
- audit log

For a local seed-account repair, use the provided localhost-only repair flow, then remove/rename the repair script again.

---

## Browser still shows old UI

Use:

```text
Ctrl + F5
```

The project uses versioned CSS/JS cache keys, but a hard refresh is recommended after replacing a development build.

---

## Dashboard shows a `textContent` null error

This was a Phase 12.14 regression after subtitle cleanup. The current Phase 12.15 build removes stale `dashboardIntro` JavaScript references.

If this appears, verify you are running the current `js/script.js` and hard refresh.

---

# 16. Testing and Validation

The project contains regression tests for every major phase.

Main test groups are under:

```text
tests/
```

Examples:

```bat
C:\xampp\php\php.exe tests\phase1_notification_service_test.php
C:\xampp\php\php.exe tests\phase3_task_service_test.php
C:\xampp\php\php.exe tests\phase5_mail_service_test.php
C:\xampp\php\php.exe tests\phase7_roles_permissions_test.php
C:\xampp\php\php.exe tests\phase8_dashboard_service_test.php
C:\xampp\php\php.exe tests\phase9_services_test.php
C:\xampp\php\php.exe tests\phase10_hr_service_test.php
C:\xampp\php\php.exe tests\phase11_researcher_profile_service_test.php
C:\xampp\php\php.exe tests\phase12_research_news_service_test.php
```

Static/security checks include:

```bat
python tests\phase3_static_checks.py
python tests\phase5_static_checks.py
python tests\phase7_static_checks.py
python tests\phase9_static_checks.py
python tests\phase10_static_checks.py
python tests\phase11_static_checks.py
python tests\phase12_static_checks.py
```

JavaScript syntax:

```bat
node --check js\script.js
node --check js\phase11-researcher-profiles.js
```

The consolidated Phase 12.15 source was also syntax-checked during README preparation:

```text
148 PHP files: syntax OK
js/script.js: syntax OK
js/phase11-researcher-profiles.js: syntax OK
```

---

# 17. cPanel / Production Deployment

## Database

1. Create MySQL database.
2. Create MySQL user.
3. Grant required privileges.
4. Put credentials in `.env`.

Example:

```env
RDI_DB_HOST=localhost
RDI_DB_NAME=cpanel_database
RDI_DB_USER=cpanel_user
RDI_DB_PASS=strong-password
```

## Application

Set:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example
APP_TIMEZONE=Asia/Dhaka
RDI_SESSION_COOKIE_SECURE=true
```

Use a strong unique:

```env
APP_KEY=
```

Do not expose:

- `.env`
- database credentials
- SMTP password
- AI API keys
- private upload directory

## Composer

On the server:

```bash
composer install --no-dev --optimize-autoloader
```

or upload a locally built `vendor/` directory if your host does not provide Composer.

## Migrations

```bash
php database/migrate.php
```

## Cron examples

Mail:

```cron
*/2 * * * * /usr/local/bin/php /home/USERNAME/public_html/rdi/cron/mail-worker.php
```

Research News:

```cron
*/10 * * * * /usr/local/bin/php /home/USERNAME/public_html/rdi/cron/research-news.php
```

Deadline reminders:

```cron
0 8 * * * /usr/local/bin/php /home/USERNAME/public_html/rdi/cron/deadline-reminders.php
```

Adjust paths to your hosting account.

---

# 18. Production Security Checklist

Before launch:

- [ ] Change/remove development seed passwords
- [ ] Set `APP_ENV=production`
- [ ] Keep `APP_DEBUG=false`
- [ ] Set HTTPS `APP_URL`
- [ ] Set `RDI_SESSION_COOKIE_SECURE=true`
- [ ] Generate a strong `APP_KEY`
- [ ] Keep `.env` outside public exposure
- [ ] Remove/rename `database/install.php`
- [ ] Remove/rename `database/repair-admin.php`
- [ ] Keep upload storage outside public web root
- [ ] Confirm SMTP uses an App Password/API-specific credential
- [ ] Confirm PHP upload limits
- [ ] Run migrations
- [ ] Run diagnostics
- [ ] Configure cron jobs
- [ ] Test Super Admin/Admin/Researcher boundaries
- [ ] Test protected files with an unrelated user
- [ ] Test email verification
- [ ] Test TOTP 2FA
- [ ] Test Research News public/private states
- [ ] Test light/dark mode
- [ ] Test desktop/tablet/mobile

---

# 19. Backup Strategy

Back up both:

## Database

Export:

```text
rdi_portal
```

using phpMyAdmin or `mysqldump`.

## Protected files

Back up:

```text
C:\xampp\rdi-private\uploads
```

The database alone is not enough because upload metadata and physical files must stay synchronized.

Also preserve your:

```text
.env
```

securely, but never commit it to Git.

---

# 20. Current UI / UX Behavior

The current build intentionally uses:

- main-site RDI visual styling throughout the portal
- light-bulb brand logo
- orange gradient primary actions
- glass cards
- light/dark themes
- hidden visual scrollbars with scrolling preserved
- animated custom dropdowns
- main-site styled search controls
- compact global search results
- single-column portal content flow where appropriate
- horizontal Kanban workflow columns
- responsive sidebar drawer at smaller widths
- route persistence after refresh

---

# 21. Important Security Boundaries

Never rely only on hidden buttons in the frontend.

Server-side authorization is enforced for:

- project visibility
- task access
- user management
- Admin/Super Admin management
- role/permission changes
- HR records
- salary data
- private files
- Research News review actions
- researcher-profile mutations

Sensitive data such as database credentials, SMTP passwords and AI keys must remain server-side in `.env`.

---

# 22. Current Release Notes — Phase 12.16

The current consolidated state includes all Phase 1–12 functionality plus the later corrective/UI releases:

- project visibility/schema/collation repairs
- Super Admin project repairs
- authentication contrast/navigation fixes
- protected uploads
- queued SMTP
- password visibility and portal icons
- light-mode surface cleanup
- security hardening
- RBAC boundary corrections
- duplicate plus-icon removal
- dashboard/UI hierarchy fixes
- project description contrast
- horizontal/vertical spacing normalization
- control and text alignment normalization
- HR workspace structural fix
- project mention-scope fix
- researcher-profile UI fixes
- centralized design tokens
- single-column portal content layout
- first-paint login-route fix
- refresh-route persistence
- theme-flash prevention
- public Research News dropdown styling
- portal styling aligned to main RDI site
- RDI light-bulb branding
- active sidebar icon contrast fix
- redesigned search inputs/buttons
- compact global-search overlay
- hidden visual scrollbars
- animated custom dropdowns
- Activity Timeline geometry/filter fix
- Dashboard aligned with HR Workspace card rhythm
- redundant portal subtitles removed
- Dashboard `dashboardIntro` stale-render reference removed
- Kanban edge-triggered auto-scroll for mouse and touch/pen, with drop-target refresh and drag cleanup

---

# 23. Next Planned Phase

Phase 13 / AI Buddy is **not included** in this release.

The intended future direction is a permission-aware research copilot that can use authorized project/file context without exposing model keys to browser JavaScript.

Do not assume Phase 13 database tables or APIs exist until that phase is actually installed.

---

# 24. Recommended Update Procedure Going Forward

For every future RDI build:

1. Back up DB.
2. Back up protected files.
3. Keep `.env`.
4. Replace source.
5. Run Composer if dependencies changed.
6. Run:
   ```bat
   C:\xampp\php\php.exe database\migrate.php
   ```
7. Run relevant diagnostic.
8. Log out/in if RBAC/security changed.
9. Press `Ctrl + F5`.
10. Test:
    - Super Admin
    - Admin
    - Researcher/Intern
    - light mode
    - dark mode
    - mobile/tablet/desktop
    - private file access
    - cron/email
    - Research News

---

## RDI Innovators

This README describes the consolidated project state through **Phase 12.16** and is intended to be used as the root `README.md` for the project.
