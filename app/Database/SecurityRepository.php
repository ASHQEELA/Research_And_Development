<?php
require_once __DIR__ . '/../../includes/db.php';
class SecurityRepository {
    public function rateRow($action,$hash,$forUpdate=false){$sql="SELECT * FROM security_rate_limits WHERE action_key=? AND subject_hash=? LIMIT 1".($forUpdate?' FOR UPDATE':'');$st=db()->prepare($sql);$st->execute(array($action,$hash));$r=$st->fetch();return $r?:null;}
    public function insertRate($action,$hash,$attempts,$windowStarted,$blockedUntil){$st=db()->prepare("INSERT INTO security_rate_limits(action_key,subject_hash,attempts,window_started,blocked_until,updated_at) VALUES(?,?,?,?,?,NOW())");$st->execute(array($action,$hash,$attempts,$windowStarted,$blockedUntil));}
    public function updateRate($action,$hash,$attempts,$windowStarted,$blockedUntil){$st=db()->prepare("UPDATE security_rate_limits SET attempts=?,window_started=?,blocked_until=?,updated_at=NOW() WHERE action_key=? AND subject_hash=?");$st->execute(array($attempts,$windowStarted,$blockedUntil,$action,$hash));}
    public function clearRate($action,$hash){$st=db()->prepare("DELETE FROM security_rate_limits WHERE action_key=? AND subject_hash=?");$st->execute(array($action,$hash));}
    public function userByEmail($email){$st=db()->prepare("SELECT * FROM users WHERE LOWER(email)=? LIMIT 1");$st->execute(array(strtolower($email)));$r=$st->fetch();return $r?:null;}
    public function userById($id){$st=db()->prepare("SELECT * FROM users WHERE id=? LIMIT 1");$st->execute(array($id));$r=$st->fetch();return $r?:null;}
    public function invalidateVerificationTokens($userId){$st=db()->prepare("UPDATE email_verification_tokens SET used_at=NOW() WHERE user_id=? AND used_at IS NULL");$st->execute(array($userId));}
    public function createVerificationToken($id,$userId,$hash,$expires){$st=db()->prepare("INSERT INTO email_verification_tokens(id,user_id,token_hash,expires_at) VALUES(?,?,?,?)");$st->execute(array($id,$userId,$hash,$expires));}
    public function verificationByHash($hash){$st=db()->prepare("SELECT ev.id,ev.user_id,u.name,u.email,u.status,u.deleted_at FROM email_verification_tokens ev JOIN users u ON u.id=ev.user_id WHERE ev.token_hash=? AND ev.used_at IS NULL AND ev.expires_at>NOW() LIMIT 1");$st->execute(array($hash));$r=$st->fetch();return $r?:null;}
    public function verifyEmail($tokenId,$userId){$pdo=db();$pdo->beginTransaction();try{$st=$pdo->prepare("UPDATE users SET email_verified_at=COALESCE(email_verified_at,NOW()), status=IF(status='Pending','Active',status) WHERE id=? AND deleted_at IS NULL");$st->execute(array($userId));$st=$pdo->prepare("UPDATE email_verification_tokens SET used_at=NOW() WHERE id=? AND used_at IS NULL");$st->execute(array($tokenId));$pdo->commit();}catch(Throwable $e){$pdo->rollBack();throw $e;}}
    public function updateVerificationSent($userId){$st=db()->prepare("UPDATE users SET email_verification_sent_at=NOW() WHERE id=?");$st->execute(array($userId));}
    public function saveTotp($userId,$encrypted,$enabled){$st=db()->prepare("UPDATE users SET totp_secret_enc=?,totp_enabled=?,totp_confirmed_at=IF(?=1,NOW(),NULL) WHERE id=?");$st->execute(array($encrypted,$enabled,$enabled,$userId));}
    public function disableTotp($userId){$st=db()->prepare("UPDATE users SET totp_secret_enc=NULL,totp_enabled=0,totp_confirmed_at=NULL WHERE id=?");$st->execute(array($userId));}
}
