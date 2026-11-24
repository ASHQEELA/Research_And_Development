<?php
require_once __DIR__ . '/../../includes/db.php';

class FileAccessRepository {
    private $pdo;
    public function __construct($pdo=null){$this->pdo=$pdo?:db();}

    public function approvedHrRequestExists($requestId){
        $st=$this->pdo->prepare("SELECT 1 FROM hr_requests WHERE id=? AND status='Approved' LIMIT 1");
        $st->execute(array($requestId));
        return (bool)$st->fetchColumn();
    }
    public function hrRequestOwnedBy($requestId,$userId){
        $st=$this->pdo->prepare("SELECT 1 FROM hr_requests WHERE id=? AND user_id=? LIMIT 1");
        $st->execute(array($requestId,$userId));
        return (bool)$st->fetchColumn();
    }
    public function projectExists($projectId){
        $st=$this->pdo->prepare("SELECT 1 FROM projects WHERE id=? LIMIT 1");
        $st->execute(array($projectId));
        return (bool)$st->fetchColumn();
    }
    public function projectLedBy($projectId,$userId){
        $st=$this->pdo->prepare("SELECT 1 FROM projects WHERE id=? AND leader_user_id=? LIMIT 1");
        $st->execute(array($projectId,$userId));
        return (bool)$st->fetchColumn();
    }
    public function projectAccessibleTo($projectId,$userId){
        $st=$this->pdo->prepare("SELECT 1 FROM projects p LEFT JOIN project_memberships pm ON pm.project_id=p.id AND pm.user_id=? WHERE p.id=? AND (p.leader_user_id=? OR pm.user_id IS NOT NULL) LIMIT 1");
        $st->execute(array($userId,$projectId,$userId));
        return (bool)$st->fetchColumn();
    }
    public function taskAccessRow($taskId,$userId){
        $st=$this->pdo->prepare("SELECT t.assignee_user_id,t.project_id,p.leader_user_id,pm.user_id AS member_user_id FROM tasks t LEFT JOIN projects p ON p.id=t.project_id LEFT JOIN project_memberships pm ON pm.project_id=t.project_id AND pm.user_id=? WHERE t.id=? LIMIT 1");
        $st->execute(array($userId,$taskId));
        return $st->fetch()?:null;
    }
    public function hrRequestType($requestId){
        $st=$this->pdo->prepare("SELECT document_type FROM hr_requests WHERE id=? LIMIT 1");
        $st->execute(array($requestId));$v=$st->fetchColumn();return $v===false?null:$v;
    }

}
