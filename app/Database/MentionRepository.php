<?php
require_once __DIR__ . '/../../includes/db.php';
class MentionRepository {
    private $pdo;
    public function __construct($pdo=null){$this->pdo=$pdo?:db();}
    public function findByMemberId($memberId){$st=$this->pdo->prepare("SELECT id,rdi_member_id,name,email,role,status FROM users WHERE rdi_member_id=? AND status='Active' AND deleted_at IS NULL LIMIT 1");$st->execute(array($memberId));return $st->fetch()?:null;}
    public function findByName($name){$st=$this->pdo->prepare("SELECT id,rdi_member_id,name,email,role,status FROM users WHERE LOWER(name)=LOWER(?) AND status='Active' AND deleted_at IS NULL LIMIT 2");$st->execute(array($name));$rows=$st->fetchAll();return count($rows)===1?$rows[0]:null;}
    public function record($entityType,$entityId,$commentId,$mentionedUserId,$actorUserId){$st=$this->pdo->prepare("INSERT IGNORE INTO comment_mentions(entity_type,entity_id,comment_id,mentioned_user_id,actor_user_id) VALUES(?,?,?,?,?)");$st->execute(array($entityType,$entityId,$commentId,$mentionedUserId,$actorUserId));return $st->rowCount()>0;}
    public function userRole($userId){$st=$this->pdo->prepare("SELECT role FROM users WHERE id=? AND deleted_at IS NULL LIMIT 1");$st->execute(array($userId));$v=$st->fetchColumn();return $v===false?null:$v;}
    public function permissionOverride($userId,$permission){$st=$this->pdo->prepare("SELECT allowed FROM user_permissions WHERE user_id=? AND permission_key=? LIMIT 1");$st->execute(array($userId,$permission));$v=$st->fetchColumn();return $v===false?null:(bool)$v;}
    public function roleHasPermission($role,$permission){$st=$this->pdo->prepare("SELECT 1 FROM role_permissions WHERE role_slug=? AND permission_key=? LIMIT 1");$st->execute(array($role,$permission));return (bool)$st->fetchColumn();}
    public function projectAccess($projectId,$userId){$st=$this->pdo->prepare("SELECT 1 FROM projects p LEFT JOIN project_memberships pm ON pm.project_id COLLATE utf8mb4_unicode_ci=p.id COLLATE utf8mb4_unicode_ci AND pm.user_id=? WHERE p.id=? AND (p.leader_user_id=? OR pm.user_id IS NOT NULL) LIMIT 1");$st->execute(array($userId,$projectId,$userId));return (bool)$st->fetchColumn();}
    public function taskAccessRow($taskId,$userId){$st=$this->pdo->prepare("SELECT t.assignee_user_id,t.project_id,p.leader_user_id,pm.user_id AS member_user_id FROM tasks t LEFT JOIN projects p ON p.id COLLATE utf8mb4_unicode_ci=t.project_id COLLATE utf8mb4_unicode_ci LEFT JOIN project_memberships pm ON pm.project_id COLLATE utf8mb4_unicode_ci=t.project_id COLLATE utf8mb4_unicode_ci AND pm.user_id=? WHERE t.id=? LIMIT 1");$st->execute(array($userId,$taskId));return $st->fetch()?:null;}
}
