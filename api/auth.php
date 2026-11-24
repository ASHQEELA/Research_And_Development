<?php
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../app/Services/SecurityService.php';
start_rdi_session();
$method=isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';

if($method==='POST'){
  $threshold=max(3,(int)rdi_security_policy_value('securityLoginMaxAttempts','RDI_LOGIN_MAX_ATTEMPTS','5'));
  $d=body_json();
  $email=strtolower(trim(isset($d['email']) ? $d['email'] : ''));
  $pass=(string)(isset($d['password']) ? $d['password'] : '');
  if(!$email || !filter_var($email,FILTER_VALIDATE_EMAIL) || $pass==='') json_response(array('error'=>'Email and password are required.'),422);

  $security=new SecurityService();
  $rateKey=$security->clientKey($email);
  try{
    $security->hit('login',$rateKey,$threshold,max(60,(int)rdi_security_policy_value('securityLoginWindowSeconds','RDI_LOGIN_WINDOW_SECONDS','900')),max(60,(int)rdi_security_policy_value('securityLoginLockSeconds','RDI_LOGIN_LOCK_SECONDS','900')));
  }catch(DomainException $e){
    audit_log('login_rate_limited','user',null,$email,null);
    json_response(array('error'=>$e->getMessage(),'attemptsLeft'=>0,'maxAttempts'=>$threshold,'locked'=>true),429);
  }

  $st=db()->prepare("SELECT id,rdi_member_id,name,email,email_verified_at,password_hash,role,department,team,profile_image,status,join_date,deleted_at,failed_login_count,locked_at,locked_until,totp_enabled,totp_secret_enc FROM users WHERE LOWER(email)=? LIMIT 1");
  $st->execute(array($email));
  $u=$st->fetch();
  if(!$u){
    audit_log('login_failed','user',null,'Unknown email: '.$email,null);
    json_response(array('error'=>'Invalid email or password.'),401);
  }

  if(($u['status']??'')==='Locked' && !empty($u['locked_until']) && strtotime($u['locked_until'])<=time()){
    db()->prepare("UPDATE users SET status='Active',failed_login_count=0,locked_at=NULL,locked_until=NULL WHERE id=?")->execute(array($u['id']));
    $u['status']='Active';$u['failed_login_count']=0;$u['locked_at']=null;$u['locked_until']=null;
    audit_log('account_auto_unlocked','user',$u['id'],'Temporary login lock expired',null);
  }

  if(($u['status']??'Active')!=='Active' || !empty($u['deleted_at'])){
    $needsVerification=($u['status']==='Pending' && empty($u['email_verified_at']));
    $message=$needsVerification?'Email verification is required before login. Check your inbox or request a new verification link.':'This account is '.$u['status'].'. Please contact an RDI administrator.';
    json_response(array('error'=>$message,'code'=>($needsVerification?'EMAIL_VERIFICATION_REQUIRED':'ACCOUNT_UNAVAILABLE'),'attemptsLeft'=>($u['status']==='Locked'?0:$threshold),'maxAttempts'=>$threshold,'locked'=>($u['status']==='Locked')),403);
  }

  if(empty($u['email_verified_at']) && ((string)rdi_security_policy_value('securityRequireEmailVerification','RDI_REQUIRE_EMAIL_VERIFICATION','1'))!=='0' && strtolower((string)rdi_security_policy_value('securityRequireEmailVerification','RDI_REQUIRE_EMAIL_VERIFICATION','true'))!=='false'){
    json_response(array('error'=>'Email verification is required before login.','code'=>'EMAIL_VERIFICATION_REQUIRED','attemptsLeft'=>$threshold,'maxAttempts'=>$threshold,'locked'=>false),403);
  }

  if(!password_verify($pass,$u['password_hash'])){
    $fails=((int)($u['failed_login_count']??0))+1;
    if($fails>=$threshold){
      $lockSeconds=max(60,(int)rdi_security_policy_value('securityLoginLockSeconds','RDI_LOGIN_LOCK_SECONDS','900'));
      $until=date('Y-m-d H:i:s',time()+$lockSeconds);
      $up=db()->prepare("UPDATE users SET failed_login_count=?,status='Locked',locked_at=NOW(),locked_until=? WHERE id=?");
      $up->execute(array($fails,$until,$u['id']));
      audit_log('account_temporarily_locked','user',$u['id'],'Locked after repeated failed logins until '.$until,null);
      json_response(array('error'=>'Account temporarily locked after repeated failed login attempts. Try again later.','attemptsLeft'=>0,'maxAttempts'=>$threshold,'locked'=>true),423);
    }
    db()->prepare("UPDATE users SET failed_login_count=? WHERE id=?")->execute(array($fails,$u['id']));
    audit_log('login_failed','user',$u['id'],'Incorrect password',null);
    json_response(array('error'=>'Invalid email or password.','attemptsLeft'=>max(0,$threshold-$fails),'maxAttempts'=>$threshold,'locked'=>false),401);
  }

  $security->clear('login',$rateKey);
  db()->prepare("UPDATE users SET failed_login_count=0,locked_at=NULL,locked_until=NULL WHERE id=?")->execute(array($u['id']));
  if(function_exists('password_needs_rehash') && password_needs_rehash($u['password_hash'],PASSWORD_DEFAULT)){
    db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute(array(password_hash($pass,PASSWORD_DEFAULT),$u['id']));
  }

  if(!empty($u['totp_enabled'])){
    session_regenerate_id(true);
    $_SESSION['rdi_pending_2fa']=array('user_id'=>$u['id'],'expires'=>time()+300);
    unset($_SESSION['rdi_user']);
    audit_log('two_factor_challenge','user',$u['id'],'Password accepted; awaiting TOTP',null);
    json_response(array('ok'=>true,'requires2fa'=>true,'message'=>'Enter the 6-digit code from your authenticator app.','csrfToken'=>rdi_csrf_token()));
  }

  unset($u['password_hash'],$u['failed_login_count'],$u['deleted_at'],$u['totp_secret_enc'],$u['locked_until'],$u['locked_at']);
  $u['role']=canonical_role($u['role'] ?? 'researcher');
  $u['permissions']=effective_permissions($u);
  session_regenerate_id(true);
  $_SESSION['rdi_user']=$u;
  $_SESSION['rdi_login_at']=time();
  $_SESSION['rdi_last_activity']=time();
  $csrf=rdi_rotate_csrf();
  audit_log('login_success','user',$u['id'],'User logged in',$u);
  json_response(array('ok'=>true,'user'=>$u,'csrfToken'=>$csrf));
}

if($method==='DELETE'){
  $u=isset($_SESSION['rdi_user'])?$_SESSION['rdi_user']:null;
  if($u)audit_log('logout','user',$u['id'],'User logged out',$u);
  $_SESSION=array();
  if(ini_get('session.use_cookies')){
    $p=session_get_cookie_params();
    setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);
  }
  session_destroy();
  json_response(array('ok'=>true));
}
if($method==='GET')json_response(array('ok'=>true,'user'=>current_user(),'csrfToken'=>rdi_csrf_token()));
json_response(array('error'=>'Method not allowed'),405);
