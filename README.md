<div align="center">

# 💡 RDI Innovators

**Research. Collaborate. Innovate.**

An integrated research management, academic discovery and team collaboration platform.

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-Vanilla-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![Release](https://img.shields.io/badge/Phase-12.16-E87520?style=for-the-badge)

![Research](https://img.shields.io/badge/Research-arXiv%20%7C%20Crossref-B31B1B)
![AI](https://img.shields.io/badge/AI-Optional%20Summaries-7952B3)
![Security](https://img.shields.io/badge/Security-RBAC%20%7C%20TOTP-238636)
![UI](https://img.shields.io/badge/Interface-Light%20%7C%20Dark-333333)

[![Stars](https://img.shields.io/github/stars/ASHQEELA/Research_And_Development?style=social)](https://github.com/ASHQEELA/Research_And_Development/stargazers)
[![Forks](https://img.shields.io/github/forks/ASHQEELA/Research_And_Development?style=social)](https://github.com/ASHQEELA/Research_And_Development/forks)

[Features](#-key-features) · [Architecture](#-system-architecture) · [Installation](#-getting-started) · [Testing](#-testing-and-validation) · [Report an issue](https://github.com/ASHQEELA/Research_And_Development/issues)

</div>

---

## 📖 Overview

**RDI Innovators (Research and Development Innovators)** combines a public-facing research website with an authenticated workspace for researchers, interns and administrators. The platform brings project planning, task execution, academic profiles, research discovery, HR operations and content publishing into a single application.

Its distinguishing feature is a curated research discovery pipeline that connects academic publication sources with optional AI summarization and human editorial review. Teams can discover relevant research, organize their work and share approved findings without switching between separate systems.

The application uses PHP and MySQL/MariaDB on the server and native web technologies on the client. No frontend framework or JavaScript build pipeline is required.

> **Release scope:** Phase 12.16 consolidates Phases 1–12. Phase 13 (AI Buddy) is planned, not part of the current implementation.

<!-- SCREENSHOTS: Uncomment after adding actual, sanitized images to screenshots/.
## 📸 Platform Preview

![Public website](screenshots/homepage.png)

| Member workspace | Admin dashboard |
| --- | --- |
| ![Member dashboard](screenshots/member-dashboard.png) | ![Admin dashboard](screenshots/admin-dashboard.png) |

| Kanban board | Research discovery |
| --- | --- |
| ![Kanban board](screenshots/kanban.png) | ![Research news](screenshots/research-news.png) |

### Kanban in action
![Kanban demonstration](screenshots/kanban-demo.gif)
-->

## ✨ Key Features

| Module | Capabilities |
| --- | --- |
| Public website | Homepage customization, gallery, blog, contact inbox and published research news |
| Research projects | Ownership, member assignments, start and end dates, papers, attachments and discussions |
| Task management | Six-state Kanban board, priorities, due dates, progress, drag-and-drop and edge auto-scroll |
| Research discovery | arXiv/Crossref ingestion, topic filtering, ranking, duplicate checks and editorial queue |
| Academic identity | Research interests, publications, ORCID, Google Scholar and opt-in public profiles |
| Collaboration | Threaded comments, mentions, scoped search and activity history |
| Member workspace | Personalized dashboards, alerts, assigned work and deadline reminders |
| HR workspace | Attendance, leave requests, staff records, document requests and salary-related access controls |
| Administration | Member IDs, role permissions, content management, audit records and security settings |
| Protected storage | Authorized upload/download workflows for project files, papers and HR documents |
| Email automation | Background SMTP delivery, retry handling and transactional notifications |

### Project and task workflow

The Kanban workspace supports six statuses: Backlog, In Progress, On Hold, Review, Completed and Cancelled. These are available states rather than a mandatory linear sequence. Authorized members can move tasks, discuss changes, attach supporting documents and track their progress. The Phase 12.16 update adds automatic scrolling during drag operations, making wide boards easier to navigate.

### Researcher identity

Researchers can build academic profiles, associate external scholarly identifiers and manage publication records. Public visibility is opt-in, with publication-level visibility controls and private account information kept out of public profiles.

## 🔬 Research Discovery & Publishing

```mermaid
flowchart TD
    A[arXiv] --> C[Collect research metadata]
    B[Crossref] --> C
    C --> D[Score and filter by relevance]
    D --> E{Already discovered?}
    E -->|Yes| F[Mark as duplicate]
    E -->|No| G[Optional AI or source summary]
    G --> H[Editorial review]
    H -->|Approve| I[Publish]
    H -->|Schedule| J[Publication worker]
    J --> I
    H -->|Reject| K[Keep private]
    H -->|Edit| H
    I --> L[Public research feed]
```

The discovery service identifies duplicate papers using DOI, arXiv identifiers and normalized or similar titles. Candidate papers receive a relevance score and enter a review queue. Gemini or DeepSeek can optionally prepare summaries; source metadata and abstracts provide a fallback when AI is unavailable. Only published items appear on the public feed.

## 🏗️ System Architecture

The diagram is a conceptual view of the application's major components, not a deployment topology or a complete endpoint map.

```mermaid
flowchart TD
    U[Website visitors] --> UI[HTML / CSS / JavaScript]
    M[Researchers and administrators] --> UI
    UI --> API[PHP API and application entry point]
    API --> S[Controllers and services]
    S --> DB[(MySQL / MariaDB)]
    S --> FS[Protected filesystem]
    S --> MQ[(Mail queue)]
    CR[Cron / CLI workers] --> S
    CR --> MQ
    MQ --> SMTP[PHPMailer / SMTP]
    S --> RS[arXiv / Crossref]
    S --> AI[Optional Gemini / DeepSeek]
```

## 🛠️ Technology Stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8+ (8.3.x documented test environment) |
| Database | MySQL 5.7+/8.x or compatible MariaDB |
| Frontend | HTML, CSS, vanilla JavaScript |
| Data access | PDO MySQL |
| Email | PHPMailer 7.x, SMTP, Composer |
| Research sources | arXiv API/Atom feeds, Crossref |
| Optional AI | Gemini, DeepSeek |
| Authentication | PHP sessions, email verification, optional TOTP |
| Background jobs | PHP CLI, cron / Windows Task Scheduler |
| Hosting | Apache, XAMPP, cPanel-compatible hosting |
| Testing | PHP scripts, Python static checks, Playwright/Chromium |

## 🔐 Security and Permissions

The platform includes server-side role and resource authorization, CSRF protection, login throttling, session safeguards, email verification, optional authenticator-based 2FA and audit history. Protected files are stored outside the web root and delivered through permission-checked handlers. API and SMTP secrets belong on the server, never in client-side JavaScript.

| Role | Typical access |
| --- | --- |
| Super Admin | System policies, protected role changes and administrator management |
| Admin | Operational modules and member administration within assigned permissions |
| Researcher | Authorized projects, tasks, academic profile and personal workspace |
| Intern | Assigned work and permitted member services |
| Visitor | Public website and published content |

These are documented security mechanisms, not a claim of independent security certification or penetration testing.

## 📁 Project Structure

```text
Research_And_Development/
├── api/                 # Versioned and legacy API handlers
├── app/                 # Controllers, services and database logic
├── assets/              # Static media
├── config/              # Application configuration
├── cron/                # Background job entry points
├── css/                 # Stylesheets
├── database/            # Schema, installer and migrations
├── email-templates/     # Transactional email layouts
├── includes/            # Shared PHP components
├── js/                  # Client logic
├── README/              # Existing documentation directory
├── tests/               # Regression and static checks
├── tools/               # Diagnostic utilities
├── .env.example         # Configuration template
├── .htaccess            # Apache configuration
├── composer.json        # PHP dependencies
├── composer.lock        # Locked dependency versions
├── index.php            # Main entry point
└── README.md
```

## 🚀 Getting Started

### Requirements

Install XAMPP or an equivalent Apache/PHP/MySQL environment, Git and Composer. Enable `pdo_mysql`, `curl`, `fileinfo`, XML/SimpleXML and `openssl`. PHP 8.3 is recommended to match the documented development environment.

### 1. Clone and install dependencies

Start Apache and MySQL in XAMPP. Run these commands in PowerShell (choose a different unused folder if `rdi` already exists):

```powershell
cd C:\xampp\htdocs
git clone https://github.com/ASHQEELA/Research_And_Development.git rdi
cd rdi
composer install --no-dev --optimize-autoloader
Copy-Item .env.example .env
```

### 2. Configure the environment

Edit `.env` using the repository's [configuration template](.env.example). The following is a partial **local-development example**, not a complete environment file:

```dotenv
APP_ENV=local
APP_DEBUG=false
APP_URL=http://localhost/rdi
APP_TIMEZONE=Asia/Dhaka
APP_KEY=REPLACE_WITH_GENERATED_KEY

RDI_DB_HOST=localhost
RDI_DB_PORT=3306
RDI_DB_NAME=rdi_portal
RDI_DB_USER=root
RDI_DB_PASS=
RDI_DB_CHARSET=utf8mb4

RDI_STORAGE_PATH=C:/xampp/rdi-private/uploads
RDI_NEWS_AI_PROVIDER=none
```

Generate a unique application key and paste the result into `APP_KEY`:

```powershell
C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
New-Item -ItemType Directory -Force C:\xampp\rdi-private\uploads
```

Keep the key stable after configuring TOTP because it protects stored authenticator secrets. Use strong, unique seed credentials in `.env` if local demo accounts are enabled. Do not commit `.env` or private storage to Git.

For the documented upload sizes, set the following in `php.ini`, then restart Apache:

```ini
upload_max_filesize=64M
post_max_size=70M
```

### 3. Initialize the database

On a fresh local installation, visit [the installer](http://localhost/rdi/database/install.php) to initialize the schema and configured seed data. Then run migrations from the project folder:

```powershell
C:\xampp\php\php.exe database\migrate.php
```

Remove or disable the installer and administrator repair script after initialization, particularly on production systems. For existing installations, use the upgrade procedure instead of reinstalling the database.

### 4. Open the application

Visit **[http://localhost/rdi/](http://localhost/rdi/)**. Use your configured local administrator credentials to sign in. PHP must be served through Apache, not opened as a local file.

## ⚙️ Integrations and Automation

### SMTP and optional AI

Configure `RDI_SMTP_HOST`, `RDI_SMTP_PORT`, `RDI_SMTP_USER`, `RDI_SMTP_PASS`, `RDI_SMTP_ENCRYPTION` and sender values using `.env.example`. Configure `RDI_NEWS_AI_PROVIDER` and the corresponding server-side Gemini or DeepSeek key only if AI summaries are needed. Research ingestion works with AI disabled.

### Scheduled jobs

From the project root, run these manually for development or configure Windows Task Scheduler / cron for routine execution:

| Job | Command | Suggested frequency |
| --- | --- | --- |
| Email delivery | `php cron/mail-worker.php` | Every 2 minutes |
| Research discovery and publishing | `php cron/research-news.php` | Every 10 minutes |
| Deadline alerts | `php cron/deadline-reminders.php` | Daily |

On XAMPP, substitute `C:\xampp\php\php.exe` if PHP is not on PATH. Set the task's working directory to the project root. The news scan interval is separately configurable; scheduled publication depends on worker execution.

## 🌐 Deployment and Upgrades

For Apache/cPanel, configure a dedicated database and user, install Composer dependencies, populate `.env`, initialize the database in a restricted environment, run migrations and configure the scheduled jobs. Use HTTPS and keep protected storage outside the document root.

Example production overrides:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example
RDI_SESSION_COOKIE_SECURE=true
RDI_SEED_DEMO_ACCOUNTS=false
RDI_PUBLIC_FEED_INSECURE_SSL_FALLBACK=false
```

Before going live, verify secret-file access restrictions, role boundaries, private download permissions, authentication flows, SMTP, cron and public/private research states. Disable setup and repair entry points. Back up the database, private uploads and configuration securely; do not publish these backups.

For upgrades, preserve the existing `.env`, application key and protected files, back up data, deploy the new source, refresh dependencies and run `php database/migrate.php`. Never reset a populated database merely to apply a new phase.

## 🧪 Testing and Validation

Representative checks from the repository (run from its root):

```bash
php tests/phase1_notification_service_test.php
php tests/phase3_task_service_test.php
php tests/phase5_mail_service_test.php
php tests/phase7_roles_permissions_test.php
php tests/phase11_researcher_profile_service_test.php
php tests/phase12_research_news_service_test.php
python tests/phase12_static_checks.py
node --check js/script.js
```

The focused Kanban auto-scroll browser test uses a fixture and mocked move API:

```bash
python -m pip install playwright
python -m playwright install chromium
python tests/phase12_kanban_autoscroll_browser_test.py
```

Use a separate test database where applicable. A full deployment smoke test should exercise each role, mobile/desktop layouts, light/dark themes, task moves, private files and background workers. The commands above are documented test entry points; this README does not assert fresh passing results.

## 🩺 Diagnostics

| Area | Command |
| --- | --- |
| Project data | `php tools/phase2-projects-db-diagnose.php` |
| Protected storage | `php tools/phase4-storage-diagnose.php` |
| Email | `php tools/mail-diagnose.php` |
| Security | `php tools/security-diagnose.php` |
| Research profiles | `php tools/phase11-researcher-profiles-diagnose.php` |
| Research news | `php tools/phase12-research-news-diagnose.php` |
| Research news (database only) | `php tools/phase12-research-news-diagnose.php --no-network` |

For collation or schema issues, check pending migrations. For mail delivery issues, inspect SMTP configuration and run the mail worker. For research source failures, check cURL, TLS certificates and outbound network access. Do not disable TLS validation in production to work around network errors.

## 📚 Documentation

- [Environment configuration](.env.example)
- [Database and migrations](database/)
- [API source](api/)
- [Existing documentation](README/)
- [Regression tests](tests/)
- [Maintenance utilities](tools/)

<!-- Optional: add a link to README/OPERATIONS.md after archiving the previous consolidated README there. -->

## 🗺️ Development Roadmap

The current consolidated release covers notifications, projects, tasks, protected uploads, mail, security, permissions, dashboards, collaboration, HR, researcher profiles and smarter research news. Phase 12.16 also includes the Kanban auto-scroll enhancement.

**Planned next phase:** a permission-aware AI Buddy for research assistance using authorized project and document context. It is not implemented in this release.

## 🤝 Feedback and Contributions

Use [GitHub Issues](https://github.com/ASHQEELA/Research_And_Development/issues) to report reproducible bugs or propose improvements. Include the affected module, reproduction steps and expected behavior. Remove any credentials, personal records or confidential research information before sharing logs or screenshots.

Discuss substantial changes with the maintainers before opening a pull request. Refer to the repository's applicable licensing terms before using or redistributing the source.

## 📄 License

No license is declared in this README. Contact the repository owner for applicable usage and redistribution permissions.

---

<div align="center">

**RDI Innovators — Research. Collaborate. Innovate.**

If this platform is useful to you, consider starring the repository.

[![Star on GitHub](https://img.shields.io/badge/Star_on-GitHub-181717?style=for-the-badge&logo=github)](https://github.com/ASHQEELA/Research_And_Development)

</div>
