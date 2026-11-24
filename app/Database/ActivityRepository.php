<?php
require_once __DIR__ . '/../../includes/db.php';
class ActivityRepository {
    private $pdo;
    public function __construct($pdo=null){$this->pdo=$pdo?:db();}
    public function globalRows($limit=100,$actorId='',$action='',$entityType=''){
        $limit=max(1,min(200,(int)$limit));$where=array();$p=array();
        if($actorId!==''){$where[]='a.actor_user_id=?';$p[]=$actorId;}
        if($action!==''){$where[]='a.action=?';$p[]=$action;}
        if($entityType!==''){$where[]='a.entity_type=?';$p[]=$entityType;}
        $sql="SELECT a.*,COALESCE(u.name,'System') AS actor_name FROM audit_logs a LEFT JOIN users u ON u.id COLLATE utf8mb4_unicode_ci=a.actor_user_id COLLATE utf8mb4_unicode_ci".($where?' WHERE '.implode(' AND ',$where):'')." ORDER BY a.created_at DESC LIMIT ".$limit;
        $st=$this->pdo->prepare($sql);$st->execute($p);return $st->fetchAll();
    }
    public function projectRows($projectId,$limit=100){$limit=max(1,min(200,(int)$limit));$st=$this->pdo->prepare("SELECT a.*,COALESCE(u.name,'System') AS actor_name FROM project_activity a LEFT JOIN users u ON u.id COLLATE utf8mb4_unicode_ci=a.actor_user_id COLLATE utf8mb4_unicode_ci WHERE a.project_id=? ORDER BY a.created_at DESC LIMIT ".$limit);$st->execute(array($projectId));return $st->fetchAll();}
    public function taskRows($taskId,$limit=100){$limit=max(1,min(200,(int)$limit));$st=$this->pdo->prepare("SELECT h.*,COALESCE(u.name,'System') AS actor_name FROM task_history h LEFT JOIN users u ON u.id COLLATE utf8mb4_unicode_ci=h.actor_user_id COLLATE utf8mb4_unicode_ci WHERE h.task_id=? ORDER BY h.created_at DESC LIMIT ".$limit);$st->execute(array($taskId));return $st->fetchAll();}
    public function project($id){$st=$this->pdo->prepare("SELECT id,name,leader_user_id FROM projects WHERE id=? LIMIT 1");$st->execute(array($id));return $st->fetch()?:null;}
    public function projectAccess($projectId,$userId){$st=$this->pdo->prepare("SELECT 1 FROM projects p LEFT JOIN project_memberships pm ON pm.project_id COLLATE utf8mb4_unicode_ci=p.id COLLATE utf8mb4_unicode_ci AND pm.user_id=? WHERE p.id=? AND (p.leader_user_id=? OR pm.user_id IS NOT NULL) LIMIT 1");$st->execute(array($userId,$projectId,$userId));return (bool)$st->fetchColumn();}
    public function task($id){$st=$this->pdo->prepare("SELECT id,title,assignee_user_id,project_id,status FROM tasks WHERE id=? LIMIT 1");$st->execute(array($id));return $st->fetch()?:null;}
}
