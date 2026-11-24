# Phase 6 light-mode surface consistency fix

This patch fixes remaining dark/black surfaces that could still appear while the portal is in **light mode**.

## Fixed areas
- Two-Factor Authentication status notice in My Profile
- Roles & Permissions supporting surfaces
- HR Help Bot support blocks
- Task Management remaining dark cards/selects/drop zones
- Notification list action surfaces
- Generic notice, badge, pill, and empty-state surfaces in white mode
- Shared light-theme surface consistency for portal cards and utility blocks

## Files changed
- `css/style.css`

## How to apply
Replace your current project files with this build, keeping your existing `.env`, `vendor/`, and protected upload directory.
