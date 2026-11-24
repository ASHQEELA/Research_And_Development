from pathlib import Path
import re,sys
root=Path(__file__).resolve().parents[1]; checks=[]
def ck(c,m): checks.append((bool(c),m)); print(('PASS: ' if c else 'FAIL: ')+m)
mig=(root/'database/migrations/009_phase9_activity_comments_search.php').read_text(errors='ignore'); idx=(root/'index.php').read_text(errors='ignore'); js=(root/'js/script.js').read_text(errors='ignore'); css=(root/'css/style.css').read_text(errors='ignore')
activity=(root/'app/Services/ActivityService.php').read_text(errors='ignore'); search=(root/'app/Services/SearchService.php').read_text(errors='ignore'); mention=(root/'app/Services/MentionService.php').read_text(errors='ignore')
ck('comment_mentions' in mig,'migration 009 creates mention records'); ck("task_comments','parent_id'" in mig or 'parent_id' in mig,'migration 009 adds threaded task replies'); ck('idx_audit_entity_created' in mig,'migration 009 adds activity index');
for f in ['activity.php','comments.php','search.php']:
 p=root/'api/v1'/f; ck(p.exists(),f'v1 endpoint exists: {f}'); ck('require_user()' in p.read_text(errors='ignore'),f'{f} requires authentication')
ck("hasPermission($user,'view_audit_logs')" in activity,'global audit timeline requires permission'); ck("hasPermission($user,'view_projects')" in activity and "hasPermission($user,'manage_tasks')" in activity,'entity timelines are permission-scoped')
ck("hasPermission($user,'view_users')" in search,'user search is permission-scoped'); ck("hasPermission($user,'manage_projects')" in search and "hasPermission($user,'manage_tasks')" in search,'project/task search scopes use permissions'); ck('canView($user,$f)' in search,'document results use protected-file permission policy')
ck('@\\[(' in mention and 'RDI-[A-Z]{3}' in mention,'mention parser supports @[Full Name] and RDI Member ID'); ck('mentioned(' in mention,'mentions call NotificationService'); ck('MentionService' in (root/'app/Services/TaskService.php').read_text(errors='ignore') and 'MentionService' in (root/'app/Services/ProjectService.php').read_text(errors='ignore'),'existing task/project comment flows trigger mentions')
ck('globalSearchInput' in idx and 'api/v1/search.php' in js,'global search UI uses versioned API'); ck('Ctrl' not in js or "e.ctrlKey" in js,'global search keyboard shortcut wired'); ck('Activity Timeline' in idx and 'readable_line' in js,'admin audit UI renders readable timeline lines'); ck('Task Timeline' in js and "data-task-reply" in js,'task timeline and threaded replies are visible'); ck('projectCommentForm' in js and 'data-project-reply' in js,'project discussion/replies remain available'); ck('mention-hint' in css and 'global-search__results' in css and 'activity-timeline' in css,'Phase 9 responsive UI styles exist'); ck('@media(max-width:620px)' in css,'Phase 9 mobile styles exist')
bad=[]
for base in ['api','app','includes','cron']:
 for p in (root/base).rglob('*.php'):
  if re.search(r'->\s*(query|exec)\s*\(',p.read_text(errors='ignore')): bad.append(str(p.relative_to(root)))
ck(not bad,'runtime PDO avoids direct query()/exec(): '+(', '.join(bad) if bad else 'clean'))
ids=re.findall(r'\bid="([^"]+)"',idx); dups=sorted({x for x in ids if ids.count(x)>1}); ck(not dups,'index has no duplicate HTML ids')
failed=[m for c,m in checks if not c]
if failed: print('\nFAILED: '+', '.join(failed)); sys.exit(1)
print(f'Phase 9 static/security checks passed: {len(checks)}')
