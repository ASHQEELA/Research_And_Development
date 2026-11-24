<?php
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../app/Services/DashboardService.php';
function ok8($c,$m){if(!$c){fwrite(STDERR,"FAIL: $m\n");exit(1);}echo "PASS: $m\n";}
class FakeDashboardRepo8 {
    public $calls=array();
    private function c($n){$this->calls[]=$n;}
    public function userSummary($id){$this->c('userSummary');return array('project_count'=>2,'active_tasks'=>3,'completed_tasks'=>4,'overdue_tasks'=>1,'pending_hr'=>1,'unread_notifications'=>2);}
    public function userProjects($id,$limit=6){$this->c('userProjects');return array(array('id'=>'p1','name'=>'Scoped Project'));}
    public function userTasks($id,$completed=false,$limit=8){$this->c($completed?'completedTasks':'activeTasks');return array(array('id'=>$completed?'done':'active'));}
    public function userDeadlines($id,$limit=8){$this->c('deadlines');return array(array('id'=>'t1'));}
    public function userHrRequests($id,$limit=6){$this->c('hr');return array(array('id'=>'h1'));}
    public function userNotifications($id,$limit=6){$this->c('notifications');return array(array('id'=>1));}
    public function countActiveMembers(){$this->c('activeMembers');return 10;}
    public function countActiveProjects(){$this->c('activeProjects');return 5;}
    public function countOpenTasks(){$this->c('openTasks');return 9;}
    public function countOverdueTasks(){$this->c('overdue');return 2;}
    public function countPendingHr(){$this->c('pendingHr');return 3;}
    public function countPendingMembers(){$this->c('pendingMembers');return 4;}
    public function countResearchToday(){$this->c('newsToday');return 6;}
    public function taskStatusCounts(){$this->c('taskChart');return array('Backlog'=>2,'Completed'=>3);}
    public function projectProgress($limit=8){$this->c('projectChart');return array(array('id'=>'p1','progress'=>75));}
    public function activityByDay($days=14){$this->c('activityChart');return array(array('date'=>'2026-10-17','total'=>7));}
    public function recentActivity($limit=8){$this->c('recentActivity');return array(array('action'=>'task_updated'));}
}
$repo=new FakeDashboardRepo8();$svc=new DashboardService($repo);
$member=array('id'=>'u1','role'=>'researcher','permissions'=>array('view_projects','update_own_tasks','request_hr_documents'));
$m=$svc->get($member);
ok8($m['mode']==='user','researcher receives user dashboard');
ok8($m['summary']['active_tasks']===3,'user dashboard returns own task summary');
ok8(count($m['projects'])===1 && $m['projects'][0]['id']==='p1','user dashboard returns scoped projects');
ok8(in_array('userProjects',$repo->calls,true) && !in_array('activeMembers',$repo->calls,true),'user dashboard does not query admin KPI counts');
$repo2=new FakeDashboardRepo8();$svc2=new DashboardService($repo2);
$admin=array('id'=>'a1','role'=>'admin','permissions'=>array('view_users','manage_tasks','view_projects','manage_projects','manage_hr_requests','manage_research_news','view_audit_logs'));
$a=$svc2->get($admin);
ok8($a['mode']==='admin','authorized administrator receives admin dashboard');
ok8($a['kpis']['activeMembers']===10 && $a['kpis']['researchNewsToday']===6,'admin dashboard returns requested KPI set');
ok8(isset($a['taskCompletion'])&&isset($a['projectProgress'])&&isset($a['userActivity']),'admin dashboard returns all three charts');
ok8(!in_array('userProjects',$repo2->calls,true),'admin dashboard does not use member-scoped project list');
$limitedRepo=new FakeDashboardRepo8();$limitedSvc=new DashboardService($limitedRepo);$limited=array('id'=>'m1','role'=>'researcher','permissions'=>array());$l=$limitedSvc->get($limited);ok8($l['mode']==='user' && empty($l['projects']) && empty($l['activeTasks']) && empty($l['hrRequests']),'missing permissions suppress protected user modules');
echo "Phase 8 dashboard tests passed.\n";
