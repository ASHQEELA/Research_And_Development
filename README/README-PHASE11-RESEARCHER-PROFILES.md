# RDI Phase 11 — Researcher Profiles

Phase 11 is built on the latest Phase 10 HR Workspace Structural Fixed baseline and preserves all previous HR, UI, security, project, task, upload, email, RBAC, activity/comment/search, and research-news functionality.

## Features

### Research identity
Each authenticated RDI member can manage:
- biography
- research interests (up to 20)
- expertise (up to 20)
- ORCID
- Google Scholar
- GitHub
- LinkedIn

The core RDI name, Member ID, department/team, role and profile picture continue to come from the existing user profile.

### Publications
Members can add, edit and delete research outputs with:
- title
- authors
- publication type
- year
- journal/conference/venue
- DOI
- publication URL
- per-publication public/private visibility

### Profile completeness
Completeness is calculated live from nine components:
1. profile picture
2. biography
3. research interests
4. expertise
5. ORCID
6. Google Scholar
7. GitHub
8. LinkedIn
9. at least one publication

The score is computed on request, so it cannot become stale in the database.

### Optional public researcher page
Public visibility is **disabled by default**. When a member enables it, RDI provides a shareable URL:

`#researcher?slug=<generated-public-slug>`

The public page shows the member's research identity and only publications marked public. The approved account email is never returned by the public profile API.

## Security and validation
- profile/publication mutations require an authenticated RDI session and normal CSRF protection
- a user can mutate only their own researcher profile/publications
- hidden profiles return the same 404 behavior as nonexistent public profiles
- public page requires the account to remain Active and not deleted
- ORCID format and checksum are validated
- Google Scholar, GitHub and LinkedIn URLs are restricted to their expected domains
- DOI syntax is validated and duplicate DOI entries for the same researcher are rejected
- text/tag limits are enforced server-side
- mutations are recorded in the existing audit log

## Database migration
Run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Expected new migration:

`011_phase11_researcher_profiles.php`

It creates:
- `researcher_profiles`
- `researcher_publications`

It also creates a private researcher-profile row and unique public slug for existing non-deleted users. It does **not** enable public visibility automatically.

## Diagnostic

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\phase11-researcher-profiles-diagnose.php
```

## Main files added
- `api/v1/researcher-profile.php`
- `app/Controllers/ResearcherProfileController.php`
- `app/Database/ResearcherProfileRepository.php`
- `app/Services/ResearcherProfileService.php`
- `database/migrations/011_phase11_researcher_profiles.php`
- `js/phase11-researcher-profiles.js`
- `tools/phase11-researcher-profiles-diagnose.php`
- `tests/phase11_researcher_profile_service_test.php`
- `tests/phase11_static_checks.py`

## Main files updated
- `database/schema.sql`
- `index.php`
- `js/script.js`
- `css/style.css`

## Manual test checklist
1. Run migration 011.
2. Login and open **My Profile**.
3. Confirm the Researcher Profile and Publications sections appear beneath the existing account/security cards.
4. Add biography, interests, expertise and academic/social links.
5. Verify an invalid ORCID is rejected and a valid ORCID is accepted.
6. Add a publication, edit it, then toggle its public visibility.
7. Confirm profile completeness updates.
8. Enable **Public researcher profile** and open the generated link.
9. Confirm the public page does not show the user's email.
10. Disable public visibility and confirm the old public link returns Profile unavailable.
11. Confirm a private publication does not appear publicly.
12. Test light/dark mode and desktop/tablet/mobile layouts.

No Phase 11 changes require replacing or resetting existing data.
