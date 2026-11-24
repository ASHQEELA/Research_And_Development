RDI Innovators — Single-file Frontend Structure
================================================

The website is now consolidated into exactly:
- index.html
- css/style.css
- js/script.js

All public and admin views share the same stylesheet and JavaScript bundle.

Hash routes:
- #home
- #gallery
- #blog
- #research-news
- #login
- #admin

Demo login:
Admin: use RDI_SEED_ADMIN_EMAIL / RDI_SEED_ADMIN_PASSWORD from your local .env
Researcher: use RDI_SEED_RESEARCHER_EMAIL / RDI_SEED_RESEARCHER_PASSWORD from your local .env

Notes:
- Content, users, tasks and admin data use browser localStorage/sessionStorage in this plain HTML/CSS/JS version.
- Real automatic email and DeepSeek/equivalent research-news automation should use a secure backend/API proxy. Do not expose private API keys in frontend JavaScript.
