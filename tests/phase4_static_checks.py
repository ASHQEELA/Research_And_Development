from pathlib import Path
root=Path(__file__).resolve().parents[1]
def read(p): return (root/p).read_text(errors='ignore')
def ok(c,m):
    if not c: raise SystemExit('FAIL: '+m)
    print('PASS:',m)
checks=[]
checks += [((root/'database/migrations/004_phase4_protected_uploads.php').exists(),'migration 004 exists')]
mig=read('database/migrations/004_phase4_protected_uploads.php')
for needle,label in [('uploaded_files','uploaded_files metadata table'),('original_name','original filename metadata'),('stored_name','stored filename metadata'),('mime_type','MIME metadata'),('size_bytes','size metadata'),('owner_user_id','owner metadata'),('related_type','related type metadata'),('related_id','related item metadata'),('created_at','upload time metadata')]: checks.append((needle in mig,label))
storage=read('app/Services/FileStorageService.php')
for needle,label in [('new finfo(FILEINFO_MIME_TYPE)','real MIME inspection'),('random_bytes','randomized storage names'),('move_uploaded_file','server-side uploaded-file move'),("chmod($dest,0600",'restrictive file mode'),('hash_file','SHA-256 metadata')]: checks.append((needle in storage,label))
conf=read('config/storage.php'); checks += [('RDI_STORAGE_PATH' in conf,'storage path comes from environment')]
env=read('.env.example'); checks += [('RDI_STORAGE_PATH=' in env,'storage env example supplied')]
git=read('.gitignore'); checks += [('.env' in git,'real .env is ignored')]
filesapi=read('api/v1/files.php'); checks += [('canView($user,$file)' in filesapi,'file serving performs permission check'),('X-Content-Type-Options: nosniff' in filesapi,'file serving sends nosniff'),('readfile($path)' in filesapi,'files stream through PHP')]
uploadapi=read('api/v1/uploads.php'); checks += [('require_user()' in uploadapi,'upload endpoint requires authenticated user')]
policy=read('app/Services/FilePolicyService.php');
for n,l in [('manage_content','CMS upload permission'),('manage_projects','project upload permission'),('comment_tasks','task upload permission'),('manage_hr_requests','HR upload permission')]: checks.append((n in policy,l))
js=read('js/script.js');
for n,l in [('rdiUpload(','shared frontend upload helper'),('gallery_image','gallery real upload'),('blog_thumbnail','blog thumbnail upload'),('profile_picture','profile picture upload'),('project_file','project file upload'),('project_paper','research paper PDF upload'),('task_attachment','task attachment upload'),('hr_document','HR final document upload')]: checks.append((n in js,l))
idx=read('index.php'); checks += [('type="file"' in idx,'frontend contains real file controls')]
css=read('css/style.css'); checks += [('@media' in css and 'profile-upload' in css,'upload UI has responsive styling')]
# no direct PDO query/exec in runtime PHP except migration/diagnostic tooling
runtime=[]
for base in ['api','app','includes','cron']:
    for p in (root/base).rglob('*.php'): runtime.append(p)
bad=[]
for p in runtime:
    t=p.read_text(errors='ignore')
    if '->query(' in t or '->exec(' in t: bad.append(str(p.relative_to(root)))
checks += [(not bad,'runtime PHP avoids direct PDO query()/exec(): '+(', '.join(bad) if bad else 'clean'))]
for c,m in checks: ok(c,m)
print(f'Phase 4 static/security checks passed: {len(checks)}')
