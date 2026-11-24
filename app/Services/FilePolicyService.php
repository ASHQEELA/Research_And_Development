<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../Database/FileAccessRepository.php';

class FilePolicyService {
    private $repo;
    public function __construct($repo=null){$this->repo=$repo?:new FileAccessRepository();}

    public function canUpload($user,$purpose,$relatedType,$relatedId){
        if(!$user||empty($user['id']))return false;
        switch($purpose){
            case 'profile_picture':
                return $relatedType==='user' && ($relatedId===$user['id'] || hasPermission($user,'edit_users'));
            case 'gallery_image':
                return $relatedType==='gallery' && hasPermission($user,'manage_content');
            case 'blog_thumbnail':
                return $relatedType==='blog' && hasPermission($user,'manage_content');
            case 'home_media_image':
            case 'home_media_video':
                return $relatedType==='home_section' && hasPermission($user,'manage_content');
            case 'project_file':
            case 'project_paper':
                return $relatedType==='project' && $this->canManageProject($user,$relatedId);
            case 'task_attachment':
                return $relatedType==='task' && $this->canAttachTask($user,$relatedId);
            case 'hr_document':
                if($relatedType!=='hr_request'||!hasPermission($user,'manage_hr_requests')||!$this->repo->approvedHrRequestExists($relatedId))return false;
                $type=$this->repo->hrRequestType($relatedId);
                return !in_array($type,array('Salary Certificate','Payslip'),true)||hasPermission($user,'view_salary_data');
        }
        return false;
    }

    public function canView($user,$file){
        if(!$file)return false;
        if(!empty($file['is_public']))return true;
        if(!$user||empty($user['id']))return false;
        switch($file['purpose']){
            case 'profile_picture': return true; /* Internal RDI member avatar. */
            case 'project_file':
            case 'project_paper': return $this->canAccessProject($user,$file['related_id']);
            case 'task_attachment': return $this->canAccessTask($user,$file['related_id']);
            case 'hr_document':
                if($this->repo->hrRequestOwnedBy($file['related_id'],$user['id']))return true;
                if(!hasPermission($user,'manage_hr_requests'))return false;
                $type=$this->repo->hrRequestType($file['related_id']);
                return !in_array($type,array('Salary Certificate','Payslip'),true)||hasPermission($user,'view_salary_data');
        }
        return $file['owner_user_id']===$user['id'];
    }

    private function canManageProject($user,$projectId){
        if(hasPermission($user,'manage_projects'))return $this->repo->projectExists($projectId);
        return $this->repo->projectLedBy($projectId,$user['id']);
    }
    private function canAccessProject($user,$projectId){
        if(hasPermission($user,'manage_projects'))return true;
        if(!hasPermission($user,'view_projects'))return false;
        return $this->repo->projectAccessibleTo($projectId,$user['id']);
    }
    private function canAccessTask($user,$taskId){
        if(hasPermission($user,'manage_tasks'))return true;
        $t=$this->repo->taskAccessRow($taskId,$user['id']);if(!$t)return false;
        return $t['assignee_user_id']===$user['id'] || $t['leader_user_id']===$user['id'] || !empty($t['member_user_id']);
    }
    private function canAttachTask($user,$taskId){
        if(!hasPermission($user,'comment_tasks')&&!hasPermission($user,'manage_tasks'))return false;
        return $this->canAccessTask($user,$taskId);
    }
}
