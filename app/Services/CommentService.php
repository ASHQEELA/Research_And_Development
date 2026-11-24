<?php
require_once __DIR__ . '/../Database/ProjectRepository.php';
require_once __DIR__ . '/../Database/TaskRepository.php';
require_once __DIR__ . '/MentionService.php';
class CommentService {
    private $projects; private $tasks; private $mentionService;
    public function __construct($projects=null,$tasks=null,$mentionService=null){$this->projects=$projects?:new ProjectRepository();$this->tasks=$tasks?:new TaskRepository();$this->mentionService=$mentionService?:new MentionService();}
    private function id($prefix){return $prefix.bin2hex(random_bytes(8));}
    public function listComments($user,$entityType,$entityId){
        if($entityType==='project'){$this->assertProjectAccess($user,$entityId);return $this->projects->comments($entityId);}if($entityType==='task'){$this->assertTaskAccess($user,$entityId);return $this->tasks->comments($entityId);}throw new InvalidArgumentException('Invalid comment entity type.');
    }
    public function add($user,$entityType,$entityId,$message,$parentId=null){$message=trim((string)$message);if($message===''||strlen($message)>5000)throw new InvalidArgumentException('Comment must be between 1 and 5000 characters.');
        if($entityType==='project')return $this->addProject($user,$entityId,$message,$parentId);
        if($entityType==='task')return $this->addTask($user,$entityId,$message,$parentId);
        throw new InvalidArgumentException('Invalid comment entity type.');
    }
    private function addProject($user,$projectId,$message,$parentId){$p=$this->assertProjectAccess($user,$projectId);if(!hasPermission($user,'comment_projects')&&!hasPermission($user,'manage_projects'))throw new DomainException('Permission denied: comment_projects');if($parentId){$parent=$this->projects->comment($parentId);if(!$parent||$parent['project_id']!==$projectId)throw new InvalidArgumentException('Reply target is not part of this project.');}$id=$this->id('pc-');$this->projects->addComment(array('id'=>$id,'project_id'=>$projectId,'user_id'=>$user['id'],'parent_id'=>$parentId?:null,'message'=>$message));$this->projects->logActivity($projectId,$user['id'],'comment_added','Commented in project discussion.');audit_log('project_comment_added','project',$projectId,'Comment '.$id,$user);$this->mentionService->process($user,'project',$projectId,$id,$message,$p['name']??'Project');return $id;}
    private function addTask($user,$taskId,$message,$parentId){$t=$this->assertTaskAccess($user,$taskId);if(!hasPermission($user,'comment_tasks')&&!hasPermission($user,'manage_tasks'))throw new DomainException('Permission denied: comment_tasks');if($parentId){$parent=$this->tasks->comment($parentId);if(!$parent||$parent['task_id']!==$taskId)throw new InvalidArgumentException('Reply target is not part of this task.');}$id=$this->id('tc-');$this->tasks->addComment($id,$taskId,$user['id'],$message,$parentId?:null);$this->tasks->addHistory($taskId,$user['id'],'comment_added',null,null,'Added a task comment.');if(!empty($t['project_id']))$this->tasks->projectActivity($t['project_id'],$user['id'],'task_comment_added','Commented on task “'.$t['title'].'”.');audit_log('task_comment_added','task',$taskId,'Comment '.$id,$user);$this->mentionService->process($user,'task',$taskId,$id,$message,$t['title']??'Task');return $id;}
    private function assertProjectAccess($user,$projectId){$p=$this->projects->find($projectId);if(!$p)throw new OutOfBoundsException('Project not found.');if(!hasPermission($user,'manage_projects')&&(!hasPermission($user,'view_projects')||!$this->projects->hasAccess($projectId,$user['id'])))throw new DomainException('You do not have access to this project.');return $p;}
    private function assertTaskAccess($user,$taskId){$t=$this->tasks->find($taskId);if(!$t)throw new OutOfBoundsException('Task not found.');$allowed=hasPermission($user,'manage_tasks')||(($t['assignee_user_id']??'')===$user['id']);if(!$allowed&&!empty($t['project_id']))$allowed=hasPermission($user,'view_projects')&&$this->tasks->projectUserAccess($t['project_id'],$user['id']);if(!$allowed)throw new DomainException('You do not have access to this task.');return $t;}
}
