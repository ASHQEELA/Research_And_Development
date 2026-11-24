<?php
require_once __DIR__ . '/../../includes/db.php';

class DashboardRepository {
    private $pdo;
    public function __construct($pdo=null){$this->pdo=$pdo?:db();}

    public function userProjects($userId,$limit=6){
        $limit=max(1,min(20,(int)$limit));
        $sql="SELECT DISTINCT p.id,p.name,p.description,p.status,p.start_date,p.end_date,p.leader_user_id,
                     lu.name AS leader_name,pm.membership_role,
                     COALESCE(tp.task_count,0) AS task_count,COALESCE(tp.avg_progress,0) AS progress
              FROM projects p
              LEFT JOIN users lu ON lu.id=p.leader_user_id
              LEFT JOIN project_memberships pm ON pm.project_id=p.id AND pm.user_id=?
              LEFT JOIN (
                SELECT project_id,COUNT(*) AS task_count,ROUND(AVG(completion_percentage)) AS avg_progress
                FROM tasks WHERE project_id IS NOT NULL GROUP BY project_id
              ) tp ON tp.project_id=p.id
              WHERE p.leader_user_id=? OR pm.user_id IS NOT NULL
              ORDER BY FIELD(p.status,'Active','Planned','On Hold','Completed','Cancelled'),COALESCE(p.end_date,'9999-12-31'),p.name
              LIMIT ".$limit;
        $st=$this->pdo->prepare($sql);$st->execute(array($userId,$userId));return $st->fetchAll();
    }

    public function userTasks($userId,$completed=false,$limit=8){
        $limit=max(1,min(30,(int)$limit));
        $where=$completed?"t.status='Completed'":"t.status NOT IN ('Completed','Cancelled')";
        $sql="SELECT t.id,t.title,t.description,t.status,t.priority,t.due_date,t.completion_percentage,t.project_id,
                     COALESCE(p.name,t.project,'No project') AS project_name,t.updated_at
              FROM tasks t LEFT JOIN projects p ON p.id=t.project_id
              WHERE t.assignee_user_id=? AND $where
              ORDER BY ".($completed?"t.updated_at DESC":"CASE WHEN t.due_date IS NULL THEN 1 ELSE 0 END,t.due_date ASC,FIELD(t.priority,'High','Medium','Low'),t.updated_at DESC")."
              LIMIT ".$limit;
        $st=$this->pdo->prepare($sql);$st->execute(array($userId));return $st->fetchAll();
    }

    public function userDeadlines($userId,$limit=8){
        $limit=max(1,min(30,(int)$limit));
        $st=$this->pdo->prepare("SELECT t.id,t.title,t.status,t.priority,t.due_date,t.completion_percentage,t.project_id,COALESCE(p.name,t.project,'No project') AS project_name,DATEDIFF(t.due_date,CURDATE()) AS days_remaining FROM tasks t LEFT JOIN projects p ON p.id=t.project_id WHERE t.assignee_user_id=? AND t.due_date IS NOT NULL AND t.status NOT IN ('Completed','Cancelled') ORDER BY t.due_date ASC LIMIT ".$limit);
        $st->execute(array($userId));return $st->fetchAll();
    }

    public function userHrRequests($userId,$limit=6){
        $limit=max(1,min(20,(int)$limit));
        $st=$this->pdo->prepare("SELECT id,document_type,status,request_note,admin_note,requested_at,reviewed_at,approved_at FROM hr_requests WHERE user_id=? ORDER BY requested_at DESC LIMIT ".$limit);
        $st->execute(array($userId));return $st->fetchAll();
    }

    public function userNotifications($userId,$limit=6){
        $limit=max(1,min(20,(int)$limit));
        $st=$this->pdo->prepare("SELECT id,type,title,message,link,is_read,created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT ".$limit);
        $st->execute(array($userId));return $st->fetchAll();
    }

    public function userSummary($userId){
        $sql="SELECT
          (SELECT COUNT(DISTINCT p.id) FROM projects p LEFT JOIN project_memberships pm ON pm.project_id=p.id AND pm.user_id=? WHERE p.leader_user_id=? OR pm.user_id IS NOT NULL) AS project_count,
          (SELECT COUNT(*) FROM tasks WHERE assignee_user_id=? AND status NOT IN ('Completed','Cancelled')) AS active_tasks,
          (SELECT COUNT(*) FROM tasks WHERE assignee_user_id=? AND status='Completed') AS completed_tasks,
          (SELECT COUNT(*) FROM tasks WHERE assignee_user_id=? AND due_date<CURDATE() AND status NOT IN ('Completed','Cancelled')) AS overdue_tasks,
          ((SELECT COUNT(*) FROM hr_requests WHERE user_id=? AND status IN ('Requested','Accepted','Under Review')) + (SELECT COUNT(*) FROM hr_leave_requests WHERE user_id=? AND status='Requested')) AS pending_hr,
          (SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0) AS unread_notifications";
        $st=$this->pdo->prepare($sql);$st->execute(array($userId,$userId,$userId,$userId,$userId,$userId,$userId,$userId));return $st->fetch()?:array();
    }

    public function countActiveMembers(){ $st=$this->pdo->prepare("SELECT COUNT(*) FROM users WHERE status='Active' AND deleted_at IS NULL");$st->execute();return (int)$st->fetchColumn(); }
    public function countActiveProjects(){ $st=$this->pdo->prepare("SELECT COUNT(*) FROM projects WHERE status='Active'");$st->execute();return (int)$st->fetchColumn(); }
    public function countOpenTasks(){ $st=$this->pdo->prepare("SELECT COUNT(*) FROM tasks WHERE status NOT IN ('Completed','Cancelled')");$st->execute();return (int)$st->fetchColumn(); }
    public function countOverdueTasks(){ $st=$this->pdo->prepare("SELECT COUNT(*) FROM tasks WHERE due_date<CURDATE() AND status NOT IN ('Completed','Cancelled')");$st->execute();return (int)$st->fetchColumn(); }
    public function countPendingHr(){ $st=$this->pdo->prepare("SELECT (SELECT COUNT(*) FROM hr_requests WHERE status IN ('Requested','Accepted','Under Review')) + (SELECT COUNT(*) FROM hr_leave_requests WHERE status='Requested')");$st->execute();return (int)$st->fetchColumn(); }
    public function countPendingMembers(){ $st=$this->pdo->prepare("SELECT COUNT(*) FROM users WHERE status='Pending' AND deleted_at IS NULL");$st->execute();return (int)$st->fetchColumn(); }
    public function countResearchToday(){ $st=$this->pdo->prepare("SELECT COUNT(*) FROM research_news WHERE approved=1 AND published_at>=CURDATE() AND published_at<DATE_ADD(CURDATE(),INTERVAL 1 DAY)");$st->execute();return (int)$st->fetchColumn(); }

    public function taskStatusCounts(){
        $out=array('Backlog'=>0,'In Progress'=>0,'On Hold'=>0,'Review'=>0,'Completed'=>0,'Cancelled'=>0);
        $st=$this->pdo->prepare("SELECT status,COUNT(*) AS total FROM tasks GROUP BY status");$st->execute();foreach($st->fetchAll() as $r)if(isset($out[$r['status']]))$out[$r['status']]=(int)$r['total'];return $out;
    }

    public function projectProgress($limit=8){
        $limit=max(1,min(20,(int)$limit));
        $st=$this->pdo->prepare("SELECT p.id,p.name,p.status,COUNT(t.id) AS task_count,COALESCE(ROUND(AVG(t.completion_percentage)),0) AS progress FROM projects p LEFT JOIN tasks t ON t.project_id=p.id GROUP BY p.id,p.name,p.status,p.updated_at ORDER BY FIELD(p.status,'Active','Planned','On Hold','Completed','Cancelled'),p.updated_at DESC LIMIT ".$limit);
        $st->execute();return $st->fetchAll();
    }

    public function activityByDay($days=14){
        $days=max(7,min(31,(int)$days));
        $st=$this->pdo->prepare("SELECT DATE(created_at) AS activity_date,COUNT(*) AS total FROM audit_logs WHERE created_at>=DATE_SUB(CURDATE(),INTERVAL ".($days-1)." DAY) GROUP BY DATE(created_at) ORDER BY activity_date ASC");$st->execute();$map=array();foreach($st->fetchAll() as $r)$map[$r['activity_date']]=(int)$r['total'];
        $out=array();$start=new DateTimeImmutable('today -'.($days-1).' days');for($i=0;$i<$days;$i++){$d=$start->modify('+'.$i.' days')->format('Y-m-d');$out[]=array('date'=>$d,'total'=>$map[$d]??0);}return $out;
    }

    public function recentActivity($limit=8){
        $limit=max(1,min(30,(int)$limit));
        $st=$this->pdo->prepare("SELECT a.id,a.action,a.entity_type,a.entity_id,a.details,a.created_at,COALESCE(u.name,'System') AS actor_name FROM audit_logs a LEFT JOIN users u ON u.id=a.actor_user_id ORDER BY a.created_at DESC LIMIT ".$limit);$st->execute();return $st->fetchAll();
    }
}
