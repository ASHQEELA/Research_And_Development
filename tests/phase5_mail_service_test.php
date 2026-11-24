<?php
require_once __DIR__.'/../app/Services/EmailTemplateService.php';
require_once __DIR__.'/../app/Services/MailService.php';
require_once __DIR__.'/../app/Services/MailWorkerService.php';

function ok($cond,$msg){if(!$cond){fwrite(STDERR,"FAIL: $msg\n");exit(1);}echo "PASS: $msg\n";}

class FakeMailRepo {
    public $queued=array(); public $contacts=array(); public $jobs=array(); public $sent=array(); public $retry=array(); public $claimed=array();
    public function enqueue($row){$this->queued[]=$row;return $row['id'];}
    public function userContact($id){return isset($this->contacts[$id])?$this->contacts[$id]:null;}
    public function recoverStale($m){return 0;}
    public function nextCandidates($limit=20){return array_values($this->jobs);}
    public function claim($id){$this->claimed[]=$id;return true;}
    public function find($id){return $this->jobs[$id];}
    public function markSent($id){$this->sent[]=$id;}
    public function markRetry($id,$error,$at,$failed=false){$this->retry[]=array($id,$error,$failed);}
}
class FakeMailer {public $sent=array(); public $fail=false; public function send($job){if($this->fail)throw new RuntimeException('SMTP unavailable');$this->sent[]=$job['id'];return true;}}

$t=new EmailTemplateService();
foreach(array('password_reset','account_activation','member_invitation','task_assignment','deadline_alert','hr_decision','contact_confirmation') as $key){
    $payload=array('name'=>'Test User','url'=>'https://example.test/rdi','minutes'=>30,'member_id'=>'RDI-RES-2026-0001','approved_email'=>'test@example.com','task_title'=>'Review paper','project'=>'RDI','due_date'=>'2026-10-12','when'=>'due in 2 days','document_type'=>'NOC','status'=>'Approved','admin_note'=>'Ready','contact_subject'=>'Partnership');
    $r=$t->render($key,$payload);ok(strpos($r['html'],'<html>')!==false,$key.' HTML template renders');ok(trim($r['text'])!=='',$key.' plain-text fallback renders');
}

$repo=new FakeMailRepo();$repo->contacts['u1']=array('id'=>'u1','name'=>'Researcher','email'=>'researcher@example.com','status'=>'Active','deleted_at'=>null);
$mail=new MailService($repo,$t,false);
$id=$mail->taskAssigned('t1','u1','Review paper','RDI Website','2026-10-12');ok($id!==null,'Task assignment queues mail');ok(count($repo->queued)===1,'Exactly one queue row created');ok($repo->queued[0]['template_key']==='task_assignment','Task assignment uses correct template');ok(strpos($repo->queued[0]['dedupe_key'],'task-assigned:t1:u1')===0,'Task assignment has dedupe key');
$mail->memberInvitation('RDI-RES-2026-0001','invite@example.com');ok(count($repo->queued)===2,'Member invitation queues mail');
$mail->contactConfirmation('Visitor','visitor@example.com','Question','m1');ok(count($repo->queued)===3,'Contact confirmation queues mail');

$job=array('id'=>'mail1','to_email'=>'a@example.com','to_name'=>'A','template_key'=>'contact_confirmation','subject'=>'Test','payload_json'=>'{"name":"A","contact_subject":"Test"}','attempts'=>1,'max_attempts'=>5);
$wr=new FakeMailRepo();$wr->jobs['mail1']=$job;$fm=new FakeMailer();$worker=new MailWorkerService($wr,$fm,false);$sum=$worker->run(10);ok($sum['sent']===1&&$sum['failed']===0,'Worker marks successful mail sent');ok(in_array('mail1',$wr->sent,true),'Repository markSent called');
$wr2=new FakeMailRepo();$wr2->jobs['mail1']=$job;$fm2=new FakeMailer();$fm2->fail=true;$worker2=new MailWorkerService($wr2,$fm2,false);$sum2=$worker2->run(10);ok($sum2['retried']===1,'Worker schedules retry after SMTP failure');ok($wr2->retry[0][2]===false,'Retry is not terminal before max attempts');

echo "Phase 5 mail service tests complete.\n";
