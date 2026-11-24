<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../app/Services/TaskService.php';
class FakeTaskRepo {
  public $task; public $history=array(); public $activity=array(); public $comments=array(); public $attachments=array();
  public function __construct(){ $this->task=array('id'=>'t1','title'=>'Draft method','description'=>'','project'=>'Alpha','project_name'=>'Alpha','project_id'=>'p1','assignee'=>'Alice','assignee_name'=>'Alice','assignee_user_id'=>'u1','assigned_by_user_id'=>'a1','assigned_by_name'=>'Admin','due_date'=>'2026-10-20','priority'=>'High','completion_percentage'=>25,'status'=>'Backlog','created_at'=>'2026-10-01','updated_at'=>'2026-10-01'); }
  public function listAll(){return array($this->task);} public function listForUser($id){return in_array($id,array('u1','u3'),true)?array($this->task):array();}
  public function find($id){return ($id===$this->task['id'])?$this->task:null;} public function projectUserAccess($pid,$uid){return $pid==='p1'&&in_array($uid,array('u1','u3'),true);}
  public function updateProgress($id,$status,$pct){$this->task['status']=$status;$this->task['completion_percentage']=$pct;return $this->task;}
  public function addHistory($taskId,$actor,$action,$from=null,$to=null,$details=null){$this->history[]=array($action,$from,$to,$details);}
  public function projectActivity($pid,$actor,$action,$details){$this->activity[]=array($action,$details);} public function comments($id){return $this->comments;} public function attachments($id){return $this->attachments;} public function history($id,$limit=100){return $this->history;}
  public function projectsForUser($uid,$all=false){return array(array('id'=>'p1','name'=>'Alpha','leader_user_id'=>'u3','status'=>'Active'));} public function activeUsers(){return array(array('id'=>'u1','name'=>'Alice','status'=>'Active'));}
  public function project($id){return $id==='p1'?array('id'=>'p1','name'=>'Alpha','leader_user_id'=>'u3','status'=>'Active'):null;} public function projectHasUser($pid,$uid){return $this->projectUserAccess($pid,$uid);} public function user($id){return $id==='u1'?array('id'=>'u1','name'=>'Alice','status'=>'Active'):null;}
  public function create($d){$d['project_name']=$d['project'];$d['assignee_name']=$d['assignee'];$d['assigned_by_name']='Admin';$d['created_at']='2026-10-08';$d['updated_at']='2026-10-08';$this->task=$d;return $d;}
  public function update($id,$d){foreach($d as $k=>$v)$this->task[$k]=$v;$this->task['project_name']=$d['project'];$this->task['assignee_name']=$d['assignee'];return $this->task;}
  public function addComment($id,$taskId,$userId,$message){$this->comments[]=array('id'=>$id,'task_id'=>$taskId,'user_id'=>$userId,'name'=>'Member','message'=>$message,'created_at'=>'2026-10-08');return $id;}
  public function addAttachment($id,$taskId,$name,$uploadId,$userId){$this->attachments[]=array('id'=>$id,'task_id'=>$taskId,'display_name'=>$name,'attachment_url'=>null,'uploaded_file_id'=>$uploadId,'added_by'=>$userId);return $id;}
  public function attachment($id){foreach($this->attachments as $a)if($a['id']===$id)return $a;return null;} public function deleteAttachment($id){return 1;}
}
class FakeTaskNotifications { public $calls=array(); public function taskAssigned(){ $this->calls[]=func_get_args(); return 1; } }
class FakeTaskFiles { public $deleted=array(); public function assertLink($id,$purpose,$type,$related){ return array('id'=>$id,'original_name'=>'reference.pdf','purpose'=>$purpose,'related_type'=>$type,'related_id'=>$related); } public function deleteById($id){$this->deleted[]=$id;return true;} }
function ok3($c,$m){if(!$c){fwrite(STDERR,"FAIL: $m\n");exit(1);}echo "PASS: $m\n";}
$repo=new FakeTaskRepo();$notifications=new FakeTaskNotifications();$files=new FakeTaskFiles();$svc=new TaskService($repo,$notifications,$files);
$assignee=array('id'=>'u1','role'=>'researcher','permissions'=>array('update_own_tasks','view_projects','comment_tasks'));
$member=array('id'=>'u3','role'=>'researcher','permissions'=>array('view_projects','comment_tasks'));
$outsider=array('id'=>'u2','role'=>'researcher','permissions'=>array('view_projects','comment_tasks'));
$admin=array('id'=>'a1','role'=>'admin','permissions'=>array('manage_tasks','view_projects','manage_projects','comment_tasks'));
ok3(count($svc->listTasks($assignee))===1,'assignee sees task');
ok3($svc->getTask($member,'t1')['canView']===true,'project member can view project task');
$denied=false;try{$svc->getTask($outsider,'t1');}catch(DomainException $e){$denied=true;}ok3($denied,'outsider cannot view project task');
$moved=$svc->moveTask($assignee,'t1','In Progress',40);ok3($moved['status']==='In Progress'&&$moved['completionPercentage']===40,'assignee can move own task and update progress');
ok3(count($repo->history)>=2,'move writes task history');ok3(count($repo->activity)===1,'move writes project activity');
$denied=false;try{$svc->moveTask($member,'t1','Review',60);}catch(DomainException $e){$denied=true;}ok3($denied,'project member cannot move task unless assigned/manage permission');
$done=$svc->moveTask($admin,'t1','Completed',80);ok3($done['completionPercentage']===100,'Completed status forces 100 percent');
$created=$svc->createTask($admin,array('title'=>'New task','description'=>'Scope','projectId'=>'p1','assigneeUserId'=>'u1','due'=>'2026-10-30','priority'=>'Medium','status'=>'Backlog','completionPercentage'=>0));ok3($created['assignedByUserId']==='a1','new task stores assigned-by user');ok3(count($notifications->calls)===1,'new assignment sends Phase 1 notification');
$cid=$svc->addComment($member,$created['id'],'Project task comment');ok3((bool)$cid&&count($repo->comments)===1,'project member with comment permission can comment');
$aid=$svc->addAttachment($member,$created['id'],'uf-test');ok3((bool)$aid&&count($repo->attachments)===1&&$repo->attachments[0]['uploaded_file_id']==='uf-test','protected task attachment link is stored');
echo "Phase 3 TaskService tests passed.\n";
