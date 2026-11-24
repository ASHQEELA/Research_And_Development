# RDI Phase 4 — Protected File Uploads (rebuilt on fixed Phase 3)

This Phase 4 build is based on the corrected Phase 3 line that already contains the Phase 2 visibility, Super Admin, schema, collation and dark-admin UI fixes. Those repairs are preserved.

## Architecture

Browser → `POST /api/v1/uploads.php` → `UploadController` → `UploadService` → `FilePolicyService` + `FileStorageService` → repositories → MySQL metadata + protected filesystem.

Files are served only through `GET /api/v1/files.php?id=...`, which loads metadata, checks permission, resolves the randomized file below the configured storage root and streams it. Private filesystem paths are never returned to the browser.

## Migration sequence

Your database can contain the already-applied migrations below:

- `001_phase1_notifications.sql`
- `002_phase2_project_management.php`
- `002a_phase2_project_visibility_repair.php`
- `002b_phase2_superadmin_role_repair.php`
- `002c_phase2_project_schema_repair.php`
- `002d_phase2_collation_repair.php`
- `003_phase3_kanban.php`

Phase 4 adds:

- `004_phase4_protected_uploads.php`

Run:

```bat
cd C:\xampp\htdocs\rdi
C:\xampp\php\php.exe database\migrate.php
```

Only pending migrations are applied. Existing project/task data is preserved.

## `.env` setup

Keep your existing `.env`. Add:

```env
RDI_STORAGE_PATH=C:/xampp/rdi-private/uploads
RDI_UPLOAD_IMAGE_MAX_MB=8
RDI_UPLOAD_DOCUMENT_MAX_MB=20
RDI_UPLOAD_VIDEO_MAX_MB=60
```

The recommended XAMPP storage location is outside `C:\xampp\htdocs`, so Apache cannot serve private uploads directly.

Also ensure `php.ini` allows at least your largest configured upload. For the defaults above:

```ini
upload_max_filesize=64M
post_max_size=70M
```

Restart Apache after changing `php.ini`.

## Replaced URL-based upload flows

New content now uses real uploads for:

- Gallery images
- Blog thumbnails
- Homepage images/carousels/videos
- Profile pictures
- Project files
- Research-paper PDFs
- Task attachments
- Final HR documents

Legacy URLs remain readable for existing records so older data is not broken.

## Security rules

- Server uses `finfo` to inspect the real MIME type.
- Filenames stored on disk are cryptographically randomized.
- Original filenames are metadata only.
- Gallery/blog/homepage media may be public.
- Project files/papers require project access.
- Task attachments require task/project access.
- HR documents require the request owner or HR permission.
- Profile pictures are available to authenticated RDI members.
- Files are stored outside the public web root and streamed through PHP.
- File deletion removes the physical bytes and soft-deletes metadata.

## Storage diagnostic

Run:

```bat
C:\xampp\php\php.exe C:\xampp\htdocs\rdi\tools\phase4-storage-diagnose.php
```

It checks `fileinfo`, `RDI_STORAGE_PATH`, write permission, PHP upload limits, MySQL connectivity, `uploaded_files` and all Phase 4 link columns.

## Manual test checklist

1. Start Apache and MySQL.
2. Keep the current `.env` and add the storage settings above.
3. Run `database/migrate.php`; confirm `004_phase4_protected_uploads.php` applies.
4. Run `tools/phase4-storage-diagnose.php`.
5. Upload a Gallery image and verify it renders after reload.
6. Create a Blog with an uploaded thumbnail.
7. Upload homepage image/carousel/video media.
8. Update a profile picture and verify it persists after logout/login.
9. Upload a Project file and a Project Paper PDF.
10. Login as an unrelated researcher and verify the private project file returns Access Denied.
11. Upload and delete a Task attachment; verify Task History records the action.
12. Approve an HR request, upload a final PDF/DOCX and verify only the requester/authorized HR user can download it.
13. Rename a text file to `.png` and verify the Gallery upload is rejected by MIME validation.
14. Check `C:\xampp\rdi-private\uploads`: stored names should be random, not the original filenames.
15. Test the upload controls at desktop, tablet (~768 px) and mobile (~390 px). The fixed dark admin theme is preserved.

## Automated validation included

- Phase 1 NotificationService + static checks
- Phase 2 ProjectService + static checks
- Phase 3 TaskService + static checks
- Phase 4 FileStorageService + static/security checks
- PHP syntax validation
- JavaScript syntax validation

## Phase boundary

This package stops at Phase 4. SMTP/queued mail is Phase 5.
