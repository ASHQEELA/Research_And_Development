<?php
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../app/Services/RolePermissionService.php';
require_once __DIR__.'/../app/Services/MemberIdService.php';
function ok7($c,$m){if(!$c){fwrite(STDERR,"FAIL: $m\n");exit(1);}echo "PASS: $m\n";}
$admin=array('id'=>'a1','role'=>'admin','permissions'=>array('view_users','manage_content'));
$super=array('id'=>'s1','role'=>'super_admin','permissions'=>array());
ok7(hasPermission($admin,'view_users'),'central hasPermission reads effective permission list');
ok7(!hasPermission($admin,'manage_roles'),'Admin does not implicitly receive Super Admin RBAC control');
ok7(hasPermission($super,'manage_roles')&&hasPermission($super,'manage_admins'),'Super Admin has platform-wide permissions');
ok7(MemberIdService::formatMemberId('RES',2026,1)==='RDI-RES-2026-0001','researcher Member ID format');
ok7(MemberIdService::formatMemberId('INT',2026,2)==='RDI-INT-2026-0002','intern Member ID format');
ok7(MemberIdService::formatMemberId('ADM',2026,3)==='RDI-ADM-2026-0003','administrator Member ID format');
class FakeRoleRepo7 {
    public $saved=array();
    public function mappings(){return array();}
    public function roles(){return array(array('slug'=>'admin','name'=>'Admin','member_code'=>'ADM'));}
    public function permissions(){return array();}
    public function role($slug){return array('slug'=>$slug);}
    public function validPermissionKeys(){return array('manage_content','manage_roles','manage_admins','manage_system_config','view_users');}
    public function setPermissions($role,$p){$this->saved=array($role,$p);}
}
$rr=new FakeRoleRepo7();$svc=new RolePermissionService($rr);$svc->updateRole($super,'admin',array('manage_content','manage_roles','manage_admins','manage_system_config','view_users'));
ok7($rr->saved[0]==='admin','Super Admin can edit Admin role template');
ok7($rr->saved[1]===array('manage_content','view_users'),'protected Super Admin permissions cannot be delegated to Admin role');
class FakeMemberRepo7 {
    public $created=array();
    public function role($slug){$codes=array('researcher'=>'RES','intern'=>'INT','admin'=>'ADM','super_admin'=>'ADM');return isset($codes[$slug])?array('slug'=>$slug,'member_code'=>$codes[$slug]):null;}
    public function createGenerated($email,$role,$department,$team,$createdBy){$codes=array('researcher'=>'RES','intern'=>'INT','admin'=>'ADM','super_admin'=>'ADM');$id=MemberIdService::formatMemberId($codes[$role],2026,9);$this->created=array($email,$role,$id);return $id;}
    public function listAll(){return array();}
    public function setStatus($id,$from,$to){return 1;}
}
$mr=new FakeMemberRepo7();$ms=new MemberIdService($mr);$ordinaryAdmin=array('id'=>'a1','name'=>'Admin','role'=>'admin','permissions'=>array('create_member_ids'));
$denied=false;try{$ms->create($ordinaryAdmin,array('email'=>'newadmin@example.com','role'=>'admin'));}catch(DomainException $e){$denied=true;}ok7($denied,'Admin cannot issue administrator Member IDs');
$id=$ms->create($ordinaryAdmin,array('email'=>'intern@example.com','role'=>'intern'));ok7($id==='RDI-INT-2026-0009','Admin can issue generated Intern Member ID');
echo "Phase 7 roles/permissions tests passed.\n";
