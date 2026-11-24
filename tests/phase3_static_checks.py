from pathlib import Path
import re,sys
root=Path(__file__).resolve().parents[1]
checks=[]
def ck(c,m): checks.append((bool(c),m))
mig=(root/'database/migrations/003_phase3_kanban.php').read_text()
api=(root/'api/v1/tasks.php').read_text();ctl=(root/'app/Controllers/TaskController.php').read_text();svc=(root/'app/Services/TaskService.php').read_text();repo=(root/'app/Database/TaskRepository.php').read_text();state=(root/'api/state.php').read_text();inc=(root/'includes/state.php').read_text();js=(root/'js/script.js').read_text();css=(root/'css/style.css').read_text();idx=(root/'index.php').read_text();install=(root/'database/install.php').read_text()
for st in ['Backlog','In Progress','On Hold','Review','Completed','Cancelled']: ck(st in mig and st in js,f'Kanban status {st} exists in migration and UI')
ck('task_comments' in mig and 'task_attachments' in mig and 'task_history' in mig,'migration creates comments, attachments and history tables')
ck('completion_percentage' in mig and 'assigned_by_user_id' in mig and 'description' in mig,'migration adds Phase 3 task fields')
ck('require_user()' in api and 'TaskController' in api,'task API requires authentication and controller')
ck(('hasPermission' in svc or 'has_permission' in svc) and 'canUpdate' in svc and 'canView' in svc,'task service performs server-side permission checks')
ck('task_history' in repo and 'addHistory' in svc,'task changes write history')
ck("action==='move'" in ctl and "taskPost({action:'move'" in js,'moves save through API')
ck('ondragstart' in js and 'ondrop' in js,'desktop drag and drop implemented')
ck('onpointerdown' in js and 'onpointermove' in js and 'pointerType' in js,'touch pointer drag implemented')
ck('task-comments' in css and 'taskAttachmentForm' in js,'task comments and attachment references implemented')
ck("$out['tasks']=$current['tasks']" in state and "'tasks'=>array('table'=>'tasks'" not in inc,'legacy state endpoint cannot rewrite task table')
ck('comment_tasks' in mig and 'comment_tasks' in install,'task comment permission survives migrate/install')
ck('@media(max-width:760px)' in css and '.kanban-v3' in css,'Phase 3 board has responsive mobile rules')
viol=[]
for f in root.rglob('*.php'):
    t=f.read_text(errors='ignore')
    if re.search(r'->(?:query|exec)\s*\(',t):viol.append(str(f.relative_to(root)))
ck(not viol,'no direct PDO query()/exec() calls: '+(', '.join(viol) if viol else 'prepared statements only'))
ids=re.findall(r'\bid="([^"]+)"',idx);dups=sorted({x for x in ids if ids.count(x)>1});ck(not dups,'no duplicate HTML ids: '+(', '.join(dups) if dups else 'none'))
failed=[m for ok,m in checks if not ok]
for ok,m in checks:print(('PASS: ' if ok else 'FAIL: ')+m)
if failed:sys.exit(1)
print(f'Phase 3 static checks passed: {len(checks)}')
