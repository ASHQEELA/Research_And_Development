<?php
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/notifications.php';
require_once __DIR__.'/../includes/mail.php';
require_once __DIR__.'/../app/Services/ProjectService.php';
require_once __DIR__.'/../app/Services/FileStorageService.php';
require_once __DIR__.'/../app/Services/SecurityService.php';
$actor=require_permission('view_users');
if($_SERVER['REQUEST_METHOD']!=='POST')json_response(array('error'=>'Method not allowed'),405);
$d=body_json();$id=trim($d['id']??'');$action=$d['action']??'';if(!$id)json_response(array('error'=>'User id required.'),422);
$pdo=db();$st=$pdo->prepare("SELECT * FROM users WHERE id=? LIMIT 1");$st->execute(array($id));$target=$st->fetch();if(!$target)json_response(array('error'=>'User not found.'),404);
if(in_array(canonical_role($target['role']??''),array('super_admin','admin'),true) && !hasPermission($actor,'manage_admins')) json_response(array('error'=>'Only a Super Admin can manage administrator accounts.'),403);

if($action==='update'){
  if(!hasPermission($actor,'edit_users'))json_response(array('error'=>'Permission denied: edit_users'),403);
  $name=trim($d['name']??$target['name']);$email=strtolower(trim($d['email']??$target['email']));
  if(!$name||!filter_var($email,FILTER_VALIDATE_EMAIL))json_response(array('error'=>'Valid name and email required.'),422);
  $storage=new FileStorageService();$oldFile=$target['profile_file_id']??null;$newFile=$oldFile;
  if(array_key_exists('profileFileId',$d)){$newFile=trim((string)$d['profileFileId']);if($newFile==='')$newFile=null;if($newFile)$storage->assertLink($newFile,'profile_picture','user',$id);}
  $legacyImage=$newFile?null:($target['profile_image']??null);
  $emailChanged=strtolower((string)$target['email'])!==$email;
  $sql=$emailChanged?"UPDATE users SET name=?,email=?,department=?,team=?,profile_image=?,profile_file_id=?,email_verified_at=NULL,status='Pending' WHERE id=?":"UPDATE users SET name=?,email=?,department=?,team=?,profile_image=?,profile_file_id=? WHERE id=?";
  $st=$pdo->prepare($sql);
  try{$st->execute(array($name,$email,trim($d['department']??''),trim($d['team']??''),$legacyImage,$newFile,$id));}
  catch(PDOException $e){json_response(array('error'=>'Email is already in use.'),409);}
  if($oldFile&&$oldFile!==$newFile)$storage->deleteById($oldFile);
  if($emailChanged){$security=new SecurityService();$issued=$security->issueVerification($id,$email);$url=rtrim((string)rdi_env('APP_URL','http://localhost/rdi'),'/').'/index.php?verify_token='.rawurlencode($issued['token']).'#verify';$mailUser=array('id'=>$id,'name'=>$name,'email'=>$email);rdi_mail_safely(function($mail)use($mailUser,$url,$issued){$mail->emailVerification($mailUser,$url,$issued['minutes']);});}
  audit_log('user_updated','user',$id,($emailChanged?'Approved email changed; verification required. ':'').($oldFile!==$newFile?'Profile picture changed':''),$actor);json_response(array('ok'=>true,'emailVerificationRequired'=>$emailChanged));
}
if($action==='role'){
  if(!hasPermission($actor,'assign_roles'))json_response(array('error'=>'Permission denied: assign_roles'),403);
  $role=canonical_role(trim($d['role']??''));$st=$pdo->prepare("SELECT 1 FROM roles WHERE slug=?");$st->execute(array($role));if(!$st->fetchColumn())json_response(array('error'=>'Invalid role.'),422);
  if(in_array($role,array('super_admin','admin'),true) && !hasPermission($actor,'manage_admins'))json_response(array('error'=>'Only a Super Admin can assign administrator roles.'),403);
  if($id===$actor['id']&&$role!=='super_admin'&&is_super_admin($actor))json_response(array('error'=>'For safety, the current Super Admin cannot demote their own account.'),409);
  $pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute(array($role,$id));audit_log('user_role_changed','user',$id,'Role: '.$role,$actor);json_response(array('ok'=>true));
}
if($action==='status'){
  if(!hasPermission($actor,'activate_users'))json_response(array('error'=>'Permission denied: activate_users'),403);
  $status=$d['status']??'';if(!in_array($status,array('Pending','Active','Deactivated','Locked'),true))json_response(array('error'=>'Invalid account status.'),422);
  if($id===$actor['id']&&$status!=='Active')json_response(array('error'=>'You cannot disable or lock your own active admin session.'),409);
  $pdo->prepare("UPDATE users SET status=?,deleted_at=NULL,failed_login_count=0,locked_at=IF(?='Locked',NOW(),NULL),locked_until=NULL WHERE id=?")->execute(array($status,$status,$id));
  audit_log('user_status_changed','user',$id,'Status: '.$status,$actor);
  if(in_array($status,array('Active','Deactivated'),true)){
    rdi_notify_safely(function($svc) use ($id,$target,$status,$actor){$svc->accountStatusChanged($id,$target['name'],$status,$actor['name']);});
    if($status==='Active' && ($target['status']??'')!=='Active')rdi_mail_safely(function($mail) use ($id){$mail->accountActivated($id);});
  }
  json_response(array('ok'=>true));
}
if($action==='delete'){
  if(!hasPermission($actor,'delete_users'))json_response(array('error'=>'Permission denied: delete_users'),403);
  if($id===$actor['id'])json_response(array('error'=>'You cannot delete your own account.'),409);
  $pdo->prepare("UPDATE users SET status='Deleted',deleted_at=NOW() WHERE id=?")->execute(array($id));audit_log('user_soft_deleted','user',$id,null,$actor);json_response(array('ok'=>true));
}
if($action==='restore'){
  if(!hasPermission($actor,'delete_users'))json_response(array('error'=>'Permission denied: delete_users'),403);
  $pdo->prepare("UPDATE users SET status='Active',deleted_at=NULL,failed_login_count=0,locked_at=NULL,locked_until=NULL WHERE id=?")->execute(array($id));audit_log('user_restored','user',$id,null,$actor);rdi_notify_safely(function($svc) use ($id,$target,$actor){$svc->accountStatusChanged($id,$target['name'],'Active',$actor['name']);});rdi_mail_safely(function($mail) use ($id){$mail->accountActivated($id);});json_response(array('ok'=>true));
}
if($action==='permissions'){
  if(!hasPermission($actor,'assign_permissions'))json_response(array('error'=>'Permission denied: assign_permissions'),403);
  $overrides=isset($d['overrides'])&&is_array($d['overrides'])?$d['overrides']:array();
  $valid=array();$vst=$pdo->prepare("SELECT permission_key FROM permissions");$vst->execute();foreach($vst->fetchAll() as $r)$valid[$r['permission_key']]=true;
  $protected=array('manage_roles','assign_permissions','assign_roles','manage_admins','manage_security_settings','manage_system_config','manage_settings');
  $pdo->beginTransaction();try{$pdo->prepare("DELETE FROM user_permissions WHERE user_id=?")->execute(array($id));$ins=$pdo->prepare("INSERT INTO user_permissions(user_id,permission_key,allowed) VALUES(?,?,?)");foreach($overrides as $k=>$v){if(($target['role']??'')!=='super_admin'&&in_array($k,$protected,true))continue;if(isset($valid[$k])&&($v===true||$v===false||$v===1||$v===0||$v==='1'||$v==='0'))$ins->execute(array($id,$k,($v===true||$v===1||$v==='1')?1:0));}$pdo->commit();}catch(Throwable $e){$pdo->rollBack();throw $e;}
  audit_log('user_permissions_changed','user',$id,'Custom RBAC overrides updated',$actor);json_response(array('ok'=>true));
}

if($action==='projects'){
  if(!hasPermission($actor,'assign_projects'))json_response(array('error'=>'Permission denied: assign_projects'),403);
  $projectIds=isset($d['projectIds'])&&is_array($d['projectIds'])?$d['projectIds']:array();
  try{$svc=new ProjectService();$ids=$svc->setUserProjects($actor,$id,$projectIds);json_response(array('ok'=>true,'projectIds'=>$ids));}
  catch(InvalidArgumentException $e){json_response(array('error'=>$e->getMessage()),422);}
  catch(OutOfBoundsException $e){json_response(array('error'=>$e->getMessage()),404);}
  catch(DomainException $e){json_response(array('error'=>$e->getMessage()),403);}
}
json_response(array('error'=>'Invalid action.'),422);
