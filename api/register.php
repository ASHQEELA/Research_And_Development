<?php
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/notifications.php';
require_once __DIR__.'/../includes/mail.php';
require_once __DIR__.'/../app/Services/SecurityService.php';
require_once __DIR__.'/../app/Services/ResearcherProfileService.php';
if($_SERVER['REQUEST_METHOD']!=='POST')json_response(array('error'=>'Method not allowed'),405);
$d=body_json();$memberId=strtoupper(trim($d['memberId']??''));$email=strtolower(trim($d['email']??''));$name=trim($d['name']??'');$pass=(string)($d['password']??'');
if(!$memberId||!$email||!$name||$pass==='')json_response(array('error'=>'Member ID, approved email, full name and password are required.'),422);
if(!filter_var($email,FILTER_VALIDATE_EMAIL))json_response(array('error'=>'Enter a valid email address.'),422);
rdi_require_strong_password($pass,array('email'=>$email,'name'=>$name,'memberId'=>$memberId));
$security=new SecurityService();try{$security->hit('register',$security->clientKey($email),5,1800,1800);}catch(DomainException $e){json_response(array('error'=>$e->getMessage()),429);}
$pdo=db();$st=$pdo->prepare("SELECT * FROM member_invites WHERE member_id=? LIMIT 1");$st->execute(array($memberId));$inv=$st->fetch();
if(!$inv||$inv['status']!=='Unused')json_response(array('error'=>'This RDI Member ID is invalid, already used, or revoked.'),409);
if(strtolower($inv['approved_email'])!==$email)json_response(array('error'=>'The email does not match the RDI-approved email linked to this Member ID.'),403);
$st=$pdo->prepare("SELECT 1 FROM users WHERE LOWER(email)=? OR rdi_member_id=? LIMIT 1");$st->execute(array($email,$memberId));if($st->fetchColumn())json_response(array('error'=>'An account already exists for this email or Member ID.'),409);
$uid='u'.bin2hex(random_bytes(8));$requireVerify=((string)rdi_security_policy_value('securityRequireEmailVerification','RDI_REQUIRE_EMAIL_VERIFICATION','1'))!=='0' && strtolower((string)rdi_security_policy_value('securityRequireEmailVerification','RDI_REQUIRE_EMAIL_VERIFICATION','true'))!=='false';$status=$requireVerify?'Pending':'Active';
$pdo->beginTransaction();try{$st=$pdo->prepare("INSERT INTO users(id,rdi_member_id,name,email,email_verified_at,password_hash,role,department,team,status,join_date) VALUES(?,?,?,?,?,?,?,?,?,?,CURDATE())");$st->execute(array($uid,$memberId,$name,$email,$requireVerify?null:date('Y-m-d H:i:s'),password_hash($pass,PASSWORD_DEFAULT),$inv['initial_role'],$inv['department'],$inv['team'],$status));$st=$pdo->prepare("UPDATE member_invites SET status='Used',used_by=?,used_at=NOW() WHERE member_id=? AND status='Unused'");$st->execute(array($uid,$memberId));$pdo->commit();}catch(Throwable $e){$pdo->rollBack();throw $e;}
audit_log('member_registered','user',$uid,'Registered with '.$memberId,null);
/* Phase 11 profile bootstrap: registration remains successful even if an upgrade has not run migration 011 yet. */
try{(new ResearcherProfileService())->myProfile(array('id'=>$uid));}catch(Throwable $e){error_log('[RDI Phase 11 registration profile] '.$e->getMessage());}
$response=array('ok'=>true,'message'=>$requireVerify?'Account created. Check your approved email and verify it before login.':'Account created. You can now log in.');
if($requireVerify){$issued=$security->issueVerification($uid,$email);$base=rtrim((string)rdi_env('APP_URL','http://localhost/rdi'),'/');$url=$base.'/index.php?verify_token='.rawurlencode($issued['token']).'#verify';$user=array('id'=>$uid,'name'=>$name,'email'=>$email);rdi_mail_safely(function($mail)use($user,$url,$issued){$mail->emailVerification($user,$url,$issued['minutes']);});$host=$_SERVER['HTTP_HOST']??'';if(strpos($host,'localhost')===0||strpos($host,'127.0.0.1')===0)$response['devVerifyUrl']=$url;}else{rdi_notify_safely(function($svc)use($uid,$name){$svc->accountStatusChanged($uid,$name,'Active','RDI registration');});rdi_mail_safely(function($mail)use($uid){$mail->accountActivated($uid);});}
json_response($response,201);
