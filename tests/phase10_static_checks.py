from pathlib import Path
import re,sys
root=Path(__file__).resolve().parents[1]; checks=[]
def ck(c,m): checks.append((bool(c),m)); print(('PASS: ' if c else 'FAIL: ')+m)
def rd(p): return (root/p).read_text(errors='ignore')
mig=rd('database/migrations/010_phase10_hr_module.php'); svc=rd('app/Services/HrService.php'); repo=rd('app/Database/HrRepository.php'); idx=rd('index.php'); js=rd('js/script.js'); css=rd('css/style.css'); policy=rd('app/Services/FilePolicyService.php')
ck((root/'database/migrations/010_phase10_hr_module.php').exists(),'migration 010 exists')
for n,l in [('hr_employees','employee information table'),('position_title','position field'),('joining_date','joining date field'),('employment_status','employment status field'),('hr_salary_records','salary history table'),('hr_attendance','attendance table'),('hr_leave_requests','leave request table'),('hr_certificate_history','certificate history table'),('hr_nda_records','NDA records table'),('pay_period','pay period stored for salary documents')]: ck(n in mig,l)
for p in ['view_hr_records','manage_hr_records','manage_attendance','request_leave','manage_leave_requests','view_salary_data','manage_salary_data']: ck(p in mig,'permission added: '+p)
ck("hasPermission($user,'view_salary_data')" in svc or "$this->need($user,'view_salary_data')" in svc,'salary reads are permission protected')
ck("$this->need($user,'manage_salary_data')" in svc,'salary writes require salary management permission')
ck("No salary record covers pay period" in svc and "Net Pay" in svc,'payslip generation uses stored salary data')
ck('hr_leave_' in svc and 'notifyPermissionHolders' in svc,'leave workflow emits notifications')
ck('hrDecision' in svc,'document approval/rejection retains notification/email integration')
ck('api/v1/hr.php' in js,'frontend uses versioned HR API')
ck((root/'api/v1/hr.php').exists() and 'require_user()' in rd('api/v1/hr.php'),'v1 HR endpoint requires authentication')
ck('HrController' in rd('api/v1/hr.php') and 'HrService' in rd('app/Controllers/HrController.php'),'HR endpoint uses controller/service layers')
ck('hr-admin-tabs' in idx and 'salaryForm' in idx and 'attendanceForm' in idx and 'leaveRequestForm' in idx,'responsive HR management UI contains required workflows')
ck('perm-view-salary-data' in idx and 'perm-manage-salary-data' in idx,'salary UI is permission-scoped')
ck('@media(max-width:680px)' in css and 'hr-admin-tabs' in css and 'hr-self-grid' in css,'Phase 10 HR UI has mobile/tablet styling')
ck("hrRequestOwnedBy" in policy and "view_salary_data" in policy,'protected salary documents require salary permission for HR viewers')
hrdoc=rd('api/hr-document.php'); ck("view_salary_data" in hrdoc and "Salary Certificate" in hrdoc,'generated salary documents enforce salary permission')
notif=rd('app/Services/NotificationService.php'); ck('notifyPermissionHolders' in notif,'NotificationService supports HR permission-holder notifications')
install=rd('database/install.php'); ck('view_hr_records' in install and 'request_leave' in install,'fresh installer seeds Phase 10 HR permissions')
# prepared statement audit
bad=[]
for base in ['api','app','includes','cron']:
 for p in (root/base).rglob('*.php'):
  t=p.read_text(errors='ignore')
  if re.search(r'->\s*(query|exec)\s*\(',t): bad.append(str(p.relative_to(root)))
ck(not bad,'runtime PDO avoids direct query()/exec(): '+(', '.join(bad) if bad else 'clean'))
ids=re.findall(r'\bid="([^"]+)"',idx);dups=sorted({x for x in ids if ids.count(x)>1});ck(not dups,'index has no duplicate HTML ids')
failed=[m for c,m in checks if not c]
if failed: print('\nFAILED: '+', '.join(failed));sys.exit(1)
print(f'Phase 10 static/security checks passed: {len(checks)}')
