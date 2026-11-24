from pathlib import Path
import re,sys
root=Path(__file__).resolve().parents[1]
checks=[]
def ck(c,m):checks.append((bool(c),m));print(('PASS: ' if c else 'FAIL: ')+m)
mig=(root/'database/migrations/007_phase7_roles_permissions.php').read_text(errors='ignore')
db=(root/'includes/db.php').read_text(errors='ignore')
users=(root/'api/users.php').read_text(errors='ignore')
member=(root/'app/Services/MemberIdService.php').read_text(errors='ignore')
memberrepo=(root/'app/Database/MemberIdRepository.php').read_text(errors='ignore')
role=(root/'app/Services/RolePermissionService.php').read_text(errors='ignore')
state=(root/'api/state.php').read_text(errors='ignore')
js=(root/'js/script.js').read_text(errors='ignore')
idx=(root/'index.php').read_text(errors='ignore')
install=(root/'database/install.php').read_text(errors='ignore')
ck((root/'database/migrations/007_phase7_roles_permissions.php').exists(),'migration 007 exists')
for x in ['member_id_sequences','member_code','manage_admins','manage_security_settings','manage_system_config',"'intern'",'securityPasswordMinLength'] : ck(x in mig,'migration contains '+x)
ck('function hasPermission' in db,'single central hasPermission helper exists')
legacy=[]
for base in ['api','app','cron']:
    for p in (root/base).rglob('*.php'):
        if 'has_permission(' in p.read_text(errors='ignore'):legacy.append(str(p.relative_to(root)))
ck(not legacy,'runtime application uses hasPermission helper: '+(', '.join(legacy) if legacy else 'clean'))
ck("!hasPermission($actor,'manage_admins')" in users,'administrator account changes require manage_admins')
ck('assign_permissions' in role and 'manage_system_config' in role and 'unset($clean[$protected])' in role,'protected Super Admin permissions cannot be delegated')
ck("'assign_roles','assign_permissions'" not in re.search(r"\$adminPerms=array\((.*?)\);",install,re.S).group(1),'fresh Admin role excludes role/permission administration')
ck("'manage_settings'" not in re.search(r"\$adminPerms=array\((.*?)\);",install,re.S).group(1),'fresh Admin role excludes legacy system settings')
ck('RDI-%s-%04d-%04d' in memberrepo and 'member_id_sequences' in memberrepo and 'FOR UPDATE' in memberrepo,'Member IDs are sequence-generated transactionally')
ck('formatMemberId' in member and "RDI-%s-%04d-%04d" in member,'stable Member ID format helper exists')
ck('memberId:q' not in js and 'Custom Member ID' not in idx,'manual/custom Member ID entry removed')
ck('RDI-RES-2026-0001' in idx and 'RDI-INT-2026-0001' in idx and 'RDI-ADM-2026-0001' in idx,'new Member ID formats shown in UI')
ck((root/'api/v1/roles.php').exists() and (root/'api/v1/member-ids.php').exists() and (root/'api/v1/users.php').exists(),'Phase 7 JSON endpoints are versioned under /api/v1')
ck((root/'api/v1/system-config.php').exists() and 'manage_system_config' in (root/'app/Services/SystemConfigService.php').read_text(errors='ignore'),'system configuration has dedicated permission-checked v1 service')
ck((root/'api/v1/security-policy.php').exists() and 'manage_security_settings' in (root/'app/Services/SecurityPolicyService.php').read_text(errors='ignore'),'security policy has dedicated Super Admin v1 service')
ck("$out['settings']=$current['settings']" in state,'generic state API cannot bypass system-config service')
ck('perm-manage-system-config' in idx and 'perm-manage-roles' in idx,'Super Admin pages are permission-scoped in UI')
ck("api/v1/roles.php" in js and "api/v1/member-ids.php" in js and "api/v1/users.php" in js,'frontend uses versioned Phase 7 APIs')
ck('system_configuration_changed' in (root/'app/Services/SystemConfigService.php').read_text(errors='ignore') and 'security_policy_changed' in (root/'app/Services/SecurityPolicyService.php').read_text(errors='ignore') and 'role_permissions_changed' in role and 'member_id_created' in member,'important Phase 7 actions write audit logs')
ck('DELETE up FROM user_permissions' in mig and '$protected=array' in users,'legacy/direct protected permission overrides are cleaned and blocked')
# Prepared statement audit
bad=[]
for base in ['api','app','includes','cron']:
    for p in (root/base).rglob('*.php'):
        if re.search(r'->\s*(query|exec)\s*\(',p.read_text(errors='ignore')):bad.append(str(p.relative_to(root)))
ck(not bad,'runtime PDO avoids direct query()/exec(): '+(', '.join(bad) if bad else 'clean'))
ids=re.findall(r'\bid="([^"]+)"',idx);dups=sorted({x for x in ids if ids.count(x)>1});ck(not dups,'index has no duplicate HTML ids')
css=(root/'css/style.css').read_text(errors='ignore');ck('permission-grid' in css and '@media' in css,'RBAC UI retains responsive permission grid')
failed=[m for c,m in checks if not c]
if failed:print('\nFAILED: '+', '.join(failed));sys.exit(1)
print(f'Phase 7 static/security checks passed: {len(checks)}')
