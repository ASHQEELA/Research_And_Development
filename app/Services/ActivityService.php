<?php
require_once __DIR__ . '/../Database/ActivityRepository.php';
class ActivityService {
    private $repo;
    public function __construct($repo=null){$this->repo=$repo?:new ActivityRepository();}
    public function timeline($user,$scope='global',$id='',$filters=array()){
        if($scope==='global'){
            if(!hasPermission($user,'view_audit_logs'))throw new DomainException('Permission denied: view_audit_logs');
            $rows=$this->repo->globalRows($filters['limit']??100,trim((string)($filters['actorId']??'')),trim((string)($filters['action']??'')),trim((string)($filters['entityType']??'')));
            return $this->formatRows($rows,'global');
        }
        if($id==='')throw new InvalidArgumentException('id is required.');
        if($scope==='project'){
            $p=$this->repo->project($id);if(!$p)throw new OutOfBoundsException('Project not found.');
            if(!hasPermission($user,'manage_projects')&&(!hasPermission($user,'view_projects')||!$this->repo->projectAccess($id,$user['id'])))throw new DomainException('You do not have access to this project.');
            return $this->formatRows($this->repo->projectRows($id,$filters['limit']??100),'project',$p);
        }
        if($scope==='task'){
            $t=$this->repo->task($id);if(!$t)throw new OutOfBoundsException('Task not found.');
            $allowed=hasPermission($user,'manage_tasks')||(($t['assignee_user_id']??'')===$user['id']);
            if(!$allowed&&!empty($t['project_id']))$allowed=hasPermission($user,'view_projects')&&$this->repo->projectAccess($t['project_id'],$user['id']);
            if(!$allowed)throw new DomainException('You do not have access to this task.');
            return $this->formatRows($this->repo->taskRows($id,$filters['limit']??100),'task',$t);
        }
        throw new InvalidArgumentException('Invalid activity scope.');
    }
    public function formatRows($rows,$scope,$entity=null){$out=array();foreach($rows as $r){$r['readable_line']=$this->readable($r,$scope,$entity);$out[]=$r;}return $out;}
    private function readable($r,$scope,$entity){$actor=$r['actor_name']??'System';$action=$r['action']??'activity';$details=trim((string)($r['details']??''));
        if($scope==='task'){
            $title=$entity['title']??('Task '.($r['task_id']??''));
            if($action==='status_changed')return $actor.' changed “'.$title.'” from '.($r['from_value']??'').' to '.($r['to_value']??'').'.';
            if($action==='completion_changed')return $actor.' changed “'.$title.'” completion from '.($r['from_value']??'').'%' .' to '.($r['to_value']??'').'%.';
            if($action==='comment_added')return $actor.' commented on “'.$title.'”.';
            return $actor.' '.str_replace('_',' ',$action).' on “'.$title.'”'.($details?' · '.$details:'').'.';
        }
        if($scope==='project'){
            $name=$entity['name']??'project';
            if($action==='comment_added')return $actor.' commented in '.$name.'.';
            if($action==='task_status_changed'&&$details)return $actor.' '.$details;
            return $actor.' '.str_replace('_',' ',$action).' in '.$name.($details?' · '.$details:'').'.';
        }
        $etype=$r['entity_type']??'';$eid=$r['entity_id']??'';
        if($action==='task_moved'){
            $parts=preg_split('/\s*→\s*/u',$details);if(count($parts)===2)return $actor.' changed Task '.$eid.' from '.$parts[0].' to '.$parts[1].'.';
        }
        if($action==='task_comment_added')return $actor.' commented on Task '.$eid.'.';
        if($action==='project_comment_added')return $actor.' commented on Project '.$eid.'.';
        if($action==='project_created')return $actor.' created Project '.$eid.($details?' · '.$details:'').'.';
        if($action==='member_id_created')return $actor.' created an RDI Member ID'.($details?' · '.$details:'').'.';
        if($action==='hr_employee_updated')return $actor.' updated the HR employment record for user '.$eid.($details?' · '.$details:'').'.';
        if($action==='hr_salary_added')return $actor.' added a confidential salary record for user '.$eid.'.';
        if($action==='hr_salary_deleted')return $actor.' removed a confidential salary record for user '.$eid.'.';
        if($action==='hr_attendance_saved')return $actor.' recorded attendance for user '.$eid.($details?' · '.$details:'').'.';
        if($action==='hr_leave_requested')return $actor.' submitted a leave request'.($details?' · '.$details:'').'.';
        if(strpos($action,'hr_leave_')===0)return $actor.' '.str_replace('_',' ',$action).($details?' · '.$details:'').'.';
        $verb=ucfirst(str_replace('_',' ',$action));return $actor.' — '.$verb.($etype?(' · '.ucfirst($etype).($eid?' '.$eid:'')):'').($details?' · '.$details:'').'.';
    }
}
