<?php
require_once __DIR__ . '/../Database/DashboardRepository.php';

class DashboardService {
    private $repo;
    public function __construct($repo=null){$this->repo=$repo?:new DashboardRepository();}

    public function get($user){
        if(!$user||empty($user['id']))throw new DomainException('Authentication required.');
        $adminMode=hasPermission($user,'view_users') && (hasPermission($user,'manage_tasks')||hasPermission($user,'manage_projects'));
        $base=array(
            'mode'=>$adminMode?'admin':'user',
            'generatedAt'=>date('c'),
            'links'=>array('researchWorkspace'=>hasPermission($user,'view_projects')?'#admin?tab=projects':null)
        );
        if($adminMode)return array_merge($base,$this->admin($user));
        return array_merge($base,$this->member($user));
    }

    private function member($user){
        $id=$user['id'];
        return array(
            'summary'=>$this->repo->userSummary($id),
            'projects'=>hasPermission($user,'view_projects')?$this->repo->userProjects($id):array(),
            'activeTasks'=>(hasPermission($user,'update_own_tasks')||hasPermission($user,'manage_tasks'))?$this->repo->userTasks($id,false):array(),
            'completedTasks'=>(hasPermission($user,'update_own_tasks')||hasPermission($user,'manage_tasks'))?$this->repo->userTasks($id,true,5):array(),
            'deadlines'=>(hasPermission($user,'update_own_tasks')||hasPermission($user,'manage_tasks'))?$this->repo->userDeadlines($id):array(),
            'hrRequests'=>hasPermission($user,'request_hr_documents')?$this->repo->userHrRequests($id):array(),
            'notifications'=>$this->repo->userNotifications($id)
        );
    }

    private function admin($user){
        $kpis=array();
        if(hasPermission($user,'view_users')){$kpis['activeMembers']=$this->repo->countActiveMembers();$kpis['pendingMembers']=$this->repo->countPendingMembers();}
        if(hasPermission($user,'view_projects')||hasPermission($user,'manage_projects'))$kpis['activeProjects']=$this->repo->countActiveProjects();
        if(hasPermission($user,'manage_tasks')){$kpis['openTasks']=$this->repo->countOpenTasks();$kpis['overdueTasks']=$this->repo->countOverdueTasks();}
        if(hasPermission($user,'manage_hr_requests'))$kpis['pendingHrRequests']=$this->repo->countPendingHr();
        if(hasPermission($user,'manage_research_news'))$kpis['researchNewsToday']=$this->repo->countResearchToday();
        return array(
            'kpis'=>$kpis,
            'taskCompletion'=>hasPermission($user,'manage_tasks')?$this->repo->taskStatusCounts():array(),
            'projectProgress'=>(hasPermission($user,'view_projects')||hasPermission($user,'manage_projects'))?$this->repo->projectProgress():array(),
            'userActivity'=>hasPermission($user,'view_audit_logs')?$this->repo->activityByDay(14):array(),
            'recentActivity'=>hasPermission($user,'view_audit_logs')?$this->repo->recentActivity():array(),
            'notifications'=>$this->repo->userNotifications($user['id'],5)
        );
    }
}
