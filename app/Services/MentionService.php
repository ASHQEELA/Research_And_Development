<?php
require_once __DIR__ . '/../Database/MentionRepository.php';
require_once __DIR__ . '/NotificationService.php';
class MentionService {
    private $repo; private $notifications;
    public function __construct($repo=null,$notifications=null){$this->repo=$repo;$this->notifications=$notifications?:new NotificationService();}
    private function repo(){if(!$this->repo)$this->repo=new MentionRepository();return $this->repo;}
    public function process($actor,$entityType,$entityId,$commentId,$message,$label){foreach($this->mentionUsers($message) as $u){if($u['id']===$actor['id']||!$this->recipientCanAccess($entityType,$entityId,$u['id']))continue;if(!$this->repo()->record($entityType,$entityId,$commentId,$u['id'],$actor['id']))continue;$this->notifications->mentioned($u['id'],$actor['name']??'A teammate',$entityType,$entityId,$label);}}
    private function effectivePermission($userId,$permission){$role=$this->repo()->userRole($userId);if($role==='super_admin')return true;$override=$this->repo()->permissionOverride($userId,$permission);if($override!==null)return $override;return $role?$this->repo()->roleHasPermission($role,$permission):false;}
    private function recipientCanAccess($entityType,$entityId,$userId){if($entityType==='project'){if($this->effectivePermission($userId,'manage_projects'))return true;return $this->effectivePermission($userId,'view_projects')&&$this->repo()->projectAccess($entityId,$userId);}if($this->effectivePermission($userId,'manage_tasks'))return true;$row=$this->repo()->taskAccessRow($entityId,$userId);if(!$row)return false;if(($row['assignee_user_id']??'')===$userId)return true;return !empty($row['project_id'])&&$this->effectivePermission($userId,'view_projects')&&(($row['leader_user_id']??'')===$userId||!empty($row['member_user_id']));}
    private function mentionUsers($message){$found=array();if(preg_match_all('/@\[([^\]]{1,160})\]|@(RDI-[A-Z]{3}-\d{4}-\d{4})/u',(string)$message,$m,PREG_SET_ORDER)){foreach($m as $x){$u=!empty($x[2])?$this->repo()->findByMemberId($x[2]):$this->repo()->findByName($x[1]);if($u)$found[$u['id']]=$u;}}return array_values($found);}
}
