<?php
require_once __DIR__ . '/../Database/MailQueueRepository.php';
require_once __DIR__ . '/EmailTemplateService.php';
require_once __DIR__ . '/../../includes/env.php';

class MailService {
    private $repo; private $templates; private $auditEnabled;
    public function __construct($repo=null,$templates=null,$auditEnabled=true){$this->repo=$repo?:new MailQueueRepository();$this->templates=$templates?:new EmailTemplateService();$this->auditEnabled=(bool)$auditEnabled;}
    private function id(){return 'mail'.bin2hex(random_bytes(10));}
    private function appUrl($suffix=''){return rtrim((string)rdi_env('APP_URL','http://localhost/rdi'),'/').$suffix;}
    private function queue($email,$name,$key,$subject,$payload,$dedupe=null,$max=5){
        $email=strtolower(trim((string)$email));if(!filter_var($email,FILTER_VALIDATE_EMAIL))return null;
        $this->templates->render($key,$payload); /* validate template/payload now, send later */
        $id=$this->repo->enqueue(array('id'=>$this->id(),'to_email'=>$email,'to_name'=>trim((string)$name),'template_key'=>$key,'subject'=>$subject,'payload_json'=>json_encode($payload,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE),'max_attempts'=>$max,'available_at'=>date('Y-m-d H:i:s'),'dedupe_key'=>$dedupe));
        if($id!==null&&$this->auditEnabled)audit_log('email_queued','mail_queue',$id,$key.' → '.$email,null);
        return $id;
    }
    private function user($userId){$u=$this->repo->userContact($userId);return ($u&&!empty($u['email'])&&($u['status']??'')==='Active'&&empty($u['deleted_at']))?$u:null;}
    public function emailVerification($user,$url,$minutes){return $this->queue($user['email'],$user['name'],'email_verification','Verify your RDI email',array('name'=>$user['name'],'url'=>$url,'minutes'=>(int)$minutes),'email-verify:'.$user['id'].':'.hash('sha256',$url));}
    public function passwordReset($user,$url,$minutes){return $this->queue($user['email'],$user['name'],'password_reset','Reset your RDI password',array('name'=>$user['name'],'url'=>$url,'minutes'=>(int)$minutes),'password-reset:'.$user['id'].':'.hash('sha256',$url));}
    public function accountActivated($userId){$u=$this->user($userId);if(!$u)return null;return $this->queue($u['email'],$u['name'],'account_activation','Your RDI account is active',array('name'=>$u['name'],'url'=>$this->appUrl('/index.php#login')),'account-active:'.$userId.':'.date('YmdHis'));}
    public function memberInvitation($memberId,$email){return $this->queue($email,'','member_invitation','Your RDI Member ID',array('member_id'=>$memberId,'approved_email'=>$email,'url'=>$this->appUrl('/index.php?member_id='.rawurlencode($memberId).'&email='.rawurlencode($email).'#register')),'member-invite:'.$memberId);}
    public function taskAssigned($taskId,$userId,$taskTitle,$projectName,$dueDate){$u=$this->user($userId);if(!$u)return null;return $this->queue($u['email'],$u['name'],'task_assignment','New RDI task assigned: '.$taskTitle,array('name'=>$u['name'],'task_title'=>$taskTitle,'project'=>$projectName,'due_date'=>$dueDate,'url'=>$this->appUrl('/index.php#admin?tab=tasks&task='.rawurlencode($taskId))),'task-assigned:'.$taskId.':'.$userId);}
    public function deadlineAlert($taskId,$userId,$taskTitle,$dueDate,$daysLeft){$u=$this->user($userId);if(!$u)return null;$when=$daysLeft<=0?'due today':('due in '.$daysLeft.' day'.($daysLeft===1?'':'s'));return $this->queue($u['email'],$u['name'],'deadline_alert','RDI task deadline reminder: '.$taskTitle,array('name'=>$u['name'],'task_title'=>$taskTitle,'due_date'=>$dueDate,'when'=>$when,'url'=>$this->appUrl('/index.php#admin?tab=tasks&task='.rawurlencode($taskId))),'deadline-email:'.$taskId.':'.$dueDate.':'.$userId);}
    public function hrDecision($userId,$requestId,$documentType,$status,$note=''){$u=$this->user($userId);if(!$u)return null;return $this->queue($u['email'],$u['name'],'hr_decision','RDI HR request '.$status,array('name'=>$u['name'],'document_type'=>$documentType,'status'=>$status,'admin_note'=>$note,'url'=>$this->appUrl('/index.php#admin?tab=hr-help')),'hr-email:'.$requestId.':'.$status);}
    public function contactConfirmation($name,$email,$subject,$messageId){return $this->queue($email,$name,'contact_confirmation','RDI received your message',array('name'=>$name,'contact_subject'=>$subject,'contact_message_id'=>$messageId),'contact-confirm:'.$messageId);}
}
