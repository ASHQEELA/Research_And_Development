<?php
require_once __DIR__ . '/../Services/SecurityService.php';
require_once __DIR__ . '/../../includes/mail.php';
require_once __DIR__ . '/../../includes/notifications.php';
class SecurityController {
    private $security;
    public function __construct($security=null){$this->security=$security?:new SecurityService();}
    private function verificationUrl($token){return rtrim((string)rdi_env('APP_URL','http://localhost/rdi'),'/').'/index.php?verify_token='.rawurlencode($token).'#verify';}
    public function handle(){
        $method=isset($_SERVER['REQUEST_METHOD'])?$_SERVER['REQUEST_METHOD']:'GET';
        if($method==='GET'){ $u=current_user(); json_response(array('ok'=>true,'csrfToken'=>rdi_csrf_token(),'twoFactorEnabled'=>$u?(!empty($u['totp_enabled'])):false)); }
        if($method!=='POST')json_response(array('error'=>'Method not allowed'),405);
        $d=body_json();$action=isset($d['action'])?(string)$d['action']:'';
        if($action==='verify_email'){
            try{$this->security->hit('verify_email',$this->security->clientKey(),20,900,900);$row=$this->security->verifyEmailToken((string)($d['token']??''));audit_log('email_verified','user',$row['user_id'],'Email verified',null);rdi_notify_safely(function($svc) use ($row){$svc->accountStatusChanged($row['user_id'],$row['name'],'Active','Email verification');});rdi_mail_safely(function($mail) use ($row){$mail->accountActivated($row['user_id']);});json_response(array('ok'=>true,'message'=>'Email verified. Your RDI account is now active.'));}catch(InvalidArgumentException $e){json_response(array('error'=>$e->getMessage()),422);}catch(DomainException $e){json_response(array('error'=>$e->getMessage()),410);}
        }
        if($action==='resend_verification'){
            $email=strtolower(trim((string)($d['email']??'')));try{$this->security->hit('resend_verification',$this->security->clientKey($email),3,900,900);}catch(DomainException $e){json_response(array('error'=>$e->getMessage()),429);}
            $repo=new SecurityRepository();$u=$repo->userByEmail($email);if($u&&!$u['email_verified_at']&&!empty($u['id'])&&empty($u['deleted_at'])){$issued=$this->security->issueVerification($u['id'],$u['email']);$url=$this->verificationUrl($issued['token']);rdi_mail_safely(function($mail) use ($u,$url,$issued){$mail->emailVerification($u,$url,$issued['minutes']);});audit_log('email_verification_resent','user',$u['id'],null,null);}json_response(array('ok'=>true,'message'=>'If that account needs verification, a new link has been queued.'));
        }
        if($action==='login_2fa'){
            start_rdi_session();$pending=isset($_SESSION['rdi_pending_2fa'])?$_SESSION['rdi_pending_2fa']:null;if(!$pending||empty($pending['user_id'])||($pending['expires']??0)<time())json_response(array('error'=>'Your 2FA login session expired. Sign in again.'),401);
            try{$this->security->hit('login_2fa',$this->security->clientKey($pending['user_id']),6,600,900);}catch(DomainException $e){json_response(array('error'=>$e->getMessage()),429);}
            $repo=new SecurityRepository();$user=$repo->userById($pending['user_id']);if(!$user||!$this->security->verifyUserTotp($user,(string)($d['code']??''))){audit_log('two_factor_failed','user',$pending['user_id'],null,null);json_response(array('error'=>'Invalid authenticator code.'),401);}
            unset($_SESSION['rdi_pending_2fa']);$this->security->clear('login_2fa',$this->security->clientKey($user['id']));session_regenerate_id(true);$fresh=user_row_by_id($user['id']);$fresh['permissions']=effective_permissions($fresh);$_SESSION['rdi_user']=$fresh;$_SESSION['rdi_login_at']=time();$_SESSION['rdi_last_activity']=time();$csrf=rdi_rotate_csrf();audit_log('login_success_2fa','user',$user['id'],'2FA completed',$fresh);json_response(array('ok'=>true,'user'=>$fresh,'csrfToken'=>$csrf));
        }
        $u=require_user();
        if($action==='totp_begin'){try{$r=$this->security->beginTotp($u);audit_log('two_factor_setup_started','user',$u['id'],null,$u);json_response(array('ok'=>true,'secret'=>$r['secret'],'otpauthUri'=>$r['uri']));}catch(Throwable $e){json_response(array('error'=>$e->getMessage()),500);}}
        if($action==='totp_confirm'){try{$this->security->confirmTotp($u,(string)($d['code']??''));audit_log('two_factor_enabled','user',$u['id'],null,$u);json_response(array('ok'=>true));}catch(DomainException $e){json_response(array('error'=>$e->getMessage()),422);}catch(Throwable $e){json_response(array('error'=>$e->getMessage()),500);}}
        if($action==='totp_disable'){$password=(string)($d['password']??'');$code=(string)($d['code']??'');$repo=new SecurityRepository();$full=$repo->userById($u['id']);if(!$full||!password_verify($password,$full['password_hash']))json_response(array('error'=>'Current password is incorrect.'),401);if(!$this->security->verifyUserTotp($full,$code))json_response(array('error'=>'Invalid authenticator code.'),401);$this->security->disableTotp($u['id']);audit_log('two_factor_disabled','user',$u['id'],null,$u);json_response(array('ok'=>true));}
        json_response(array('error'=>'Invalid security action.'),422);
    }
}
