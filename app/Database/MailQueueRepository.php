<?php
require_once __DIR__ . '/../../includes/db.php';

class MailQueueRepository {
    public function enqueue($row) {
        $sql="INSERT INTO mail_queue(id,to_email,to_name,template_key,subject,payload_json,status,attempts,max_attempts,available_at,dedupe_key)
              VALUES(?,?,?,?,?,?,'queued',0,?,?,?)";
        $st=db()->prepare($sql);
        try {
            $st->execute(array($row['id'],$row['to_email'],$row['to_name'],$row['template_key'],$row['subject'],$row['payload_json'],$row['max_attempts'],$row['available_at'],$row['dedupe_key']));
            return $row['id'];
        } catch (PDOException $e) {
            if ((string)$e->getCode()==='23000' && !empty($row['dedupe_key'])) return null;
            throw $e;
        }
    }
    public function userContact($userId) {
        $st=db()->prepare("SELECT id,name,email,status,deleted_at FROM users WHERE id=? LIMIT 1");$st->execute(array($userId));$r=$st->fetch();return $r?:null;
    }
    public function nextCandidates($limit=20) {
        $limit=max(1,min(100,(int)$limit));
        $st=db()->prepare("SELECT * FROM mail_queue WHERE status IN ('queued','retry') AND available_at<=NOW() AND attempts<max_attempts ORDER BY created_at ASC LIMIT ".$limit);
        $st->execute();return $st->fetchAll();
    }
    public function claim($id) {
        $st=db()->prepare("UPDATE mail_queue SET status='processing',locked_at=NOW(),attempts=attempts+1 WHERE id=? AND status IN ('queued','retry') AND available_at<=NOW() AND attempts<max_attempts");
        $st->execute(array($id));return $st->rowCount()===1;
    }
    public function find($id) {$st=db()->prepare("SELECT * FROM mail_queue WHERE id=? LIMIT 1");$st->execute(array($id));$r=$st->fetch();return $r?:null;}
    public function markSent($id) {$st=db()->prepare("UPDATE mail_queue SET status='sent',sent_at=NOW(),locked_at=NULL,last_error=NULL WHERE id=?");$st->execute(array($id));}
    public function markRetry($id,$error,$availableAt,$failed=false) {
        $status=$failed?'failed':'retry';$st=db()->prepare("UPDATE mail_queue SET status=?,available_at=?,locked_at=NULL,last_error=? WHERE id=?");$st->execute(array($status,$availableAt,substr((string)$error,0,4000),$id));
    }
    public function updateContactEmailStatus($messageId,$status) {if(!$messageId)return;$st=db()->prepare("UPDATE contact_messages SET email_status=? WHERE id=?");$st->execute(array($status,$messageId));}
    public function recoverStale($minutes=20) {
        $minutes=max(5,min(240,(int)$minutes));
        $cutoff=date('Y-m-d H:i:s',time()-($minutes*60));
        $st=db()->prepare("UPDATE mail_queue SET status='retry',locked_at=NULL,available_at=NOW(),last_error=CONCAT(COALESCE(last_error,''),' [Recovered stale worker lock]') WHERE status='processing' AND locked_at<?");$st->execute(array($cutoff));return $st->rowCount();
    }
}
