<?php
require_once __DIR__ . '/../Database/SecurityRepository.php';
require_once __DIR__ . '/TotpService.php';
require_once __DIR__ . '/../../includes/env.php';
class SecurityService {
    private $repo; private $totp;
    public function __construct($repo=null,$totp=null){$this->repo=$repo?:new SecurityRepository();$this->totp=$totp?:new TotpService();}
    public function clientKey($suffix=''){ $ip=isset($_SERVER['REMOTE_ADDR'])?(string)$_SERVER['REMOTE_ADDR']:'cli'; return $ip.'|'.strtolower(trim((string)$suffix)); }
    private function hashSubject($subject){return hash('sha256',(string)$subject);}
    public function hit($action,$subject,$limit=10,$windowSeconds=900,$blockSeconds=900){
        $hash=$this->hashSubject($subject);$pdo=db();$now=time();$pdo->beginTransaction();
        try{$row=$this->repo->rateRow($action,$hash,true);if($row&&$row['blocked_until']&&strtotime($row['blocked_until'])>$now){$retry=max(1,strtotime($row['blocked_until'])-$now);$pdo->commit();throw new DomainException('Too many requests. Try again in '.$retry.' seconds.');}
            $start=$row?strtotime($row['window_started']):0;$attempts=0;if(!$row||!$start||($now-$start)>$windowSeconds){$attempts=1;$windowStart=date('Y-m-d H:i:s',$now);}else{$attempts=((int)$row['attempts'])+1;$windowStart=$row['window_started'];}
            $blocked=null;if($attempts>$limit)$blocked=date('Y-m-d H:i:s',$now+$blockSeconds);
            if($row)$this->repo->updateRate($action,$hash,$attempts,$windowStart,$blocked);else $this->repo->insertRate($action,$hash,$attempts,$windowStart,$blocked);
            $pdo->commit();if($blocked)throw new DomainException('Too many requests. Try again later.');return true;
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    public function clear($action,$subject){$this->repo->clearRate($action,$this->hashSubject($subject));}
    public function issueVerification($userId,$email){$raw=bin2hex(random_bytes(32));$hash=hash('sha256',$raw);$mins=max(30,min(2880,(int)rdi_env('RDI_EMAIL_VERIFY_MINUTES','1440')));$this->repo->invalidateVerificationTokens($userId);$this->repo->createVerificationToken('ev'.bin2hex(random_bytes(8)),$userId,$hash,date('Y-m-d H:i:s',time()+$mins*60));$this->repo->updateVerificationSent($userId);return array('token'=>$raw,'minutes'=>$mins);}
    public function verifyEmailToken($token){if(strlen((string)$token)<40)throw new InvalidArgumentException('Verification link is invalid.');$row=$this->repo->verificationByHash(hash('sha256',$token));if(!$row)throw new DomainException('Verification link is invalid, expired, or already used.');$this->repo->verifyEmail($row['id'],$row['user_id']);return $row;}
    public function beginTotp($user){$secret=$this->totp->generateSecret();start_rdi_session();$_SESSION['rdi_totp_setup']=array('user_id'=>$user['id'],'secret'=>$secret,'expires'=>time()+600);return array('secret'=>$secret,'uri'=>$this->totp->otpauthUri($secret,$user['email']));}
    public function confirmTotp($user,$code){start_rdi_session();$p=isset($_SESSION['rdi_totp_setup'])?$_SESSION['rdi_totp_setup']:null;if(!$p||$p['user_id']!==$user['id']||$p['expires']<time())throw new DomainException('2FA setup expired. Start setup again.');if(!$this->totp->verify($p['secret'],$code))throw new DomainException('Invalid authenticator code.');$enc=$this->totp->encryptSecret($p['secret']);$this->repo->saveTotp($user['id'],$enc,1);unset($_SESSION['rdi_totp_setup']);return true;}
    public function verifyUserTotp($user,$code){if(empty($user['totp_enabled'])||empty($user['totp_secret_enc']))return false;$secret=$this->totp->decryptSecret($user['totp_secret_enc']);return $secret?$this->totp->verify($secret,$code):false;}
    public function disableTotp($userId){$this->repo->disableTotp($userId);start_rdi_session();unset($_SESSION['rdi_totp_setup']);}
}
