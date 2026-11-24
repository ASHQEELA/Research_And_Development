from pathlib import Path
import re,sys
root=Path(__file__).resolve().parents[1]
checks=[]
def ck(c,m):checks.append((bool(c),m));print(('PASS: ' if c else 'FAIL: ')+m)
repo=(root/'app/Database/DashboardRepository.php').read_text(errors='ignore')
svc=(root/'app/Services/DashboardService.php').read_text(errors='ignore')
ctrl=(root/'app/Controllers/DashboardController.php').read_text(errors='ignore')
api=(root/'api/v1/dashboard.php').read_text(errors='ignore')
js=(root/'js/script.js').read_text(errors='ignore')
idx=(root/'index.php').read_text(errors='ignore')
css=(root/'css/style.css').read_text(errors='ignore')
mig=(root/'database/migrations/008_phase8_dashboards.php').read_text(errors='ignore')
ck((root/'database/migrations/008_phase8_dashboards.php').exists(),'migration 008 exists')
for x in ['idx_dash_task_assignee_status_due','idx_dash_project_status_updated','idx_dash_hr_user_status_requested','idx_dash_news_approved_published']:ck(x in mig,'dashboard migration contains '+x)
ck((root/'api/v1/dashboard.php').exists(),'versioned dashboard API exists')
ck('require_user()' in api,'dashboard API requires authentication')
ck('DashboardController' in api and 'DashboardService' in ctrl and 'DashboardRepository' in svc,'dashboard follows controller/service/repository layers')
ck("hasPermission($user,'view_users')" in svc and "hasPermission($user,'manage_tasks')" in svc,'admin dashboard selection is permission-aware')
ck('userProjects($id)' in svc and 'userTasks($id,false)' in svc,'member dashboard uses user-scoped repository methods')
for label in ['Active Members','Active Projects','Open Tasks','Overdue Tasks','Pending HR Requests','Pending Members','Research News Today']:ck(label in js,'admin KPI rendered: '+label)
for label in ['My Projects','My Active Tasks','Upcoming Deadlines','Completed Tasks','HR Requests','Recent Notifications','Research Workspace']:ck(label in idx,'user dashboard section exists: '+label)
for chart in ['taskCompletionChart','projectProgressChart','userActivityChart']:ck(chart in idx and chart in js,'dashboard chart wired: '+chart)
ck("api/v1/dashboard.php" in js,'frontend loads dashboard from versioned API')
ck('dashboard-chart-grid' in css and '@media(max-width:620px)' in css,'dashboard has responsive mobile/tablet styles')
ck('activity-svg' in css and 'chart-bar-row' in css and 'project-progress-row' in css,'responsive chart styling exists')
# Prepared statement audit
bad=[]
for base in ['api','app','includes','cron']:
    for p in (root/base).rglob('*.php'):
        if re.search(r'->\s*(query|exec)\s*\(',p.read_text(errors='ignore')):bad.append(str(p.relative_to(root)))
ck(not bad,'runtime PDO avoids direct query()/exec(): '+(', '.join(bad) if bad else 'clean'))
ids=re.findall(r'\bid="([^"]+)"',idx);dups=sorted({x for x in ids if ids.count(x)>1});ck(not dups,'index has no duplicate HTML ids')
failed=[m for c,m in checks if not c]
if failed:print('\nFAILED: '+', '.join(failed));sys.exit(1)
print(f'Phase 8 static/security checks passed: {len(checks)}')
