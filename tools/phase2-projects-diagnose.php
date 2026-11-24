<?php
if(PHP_SAPI!=='cli' && !in_array($_SERVER['REMOTE_ADDR']??'',array('127.0.0.1','::1'),true)){
    http_response_code(403);exit('Localhost only.');
}
require_once __DIR__.'/../includes/db.php';

function line($label,$ok,$detail=''){
    echo ($ok?'PASS':'FAIL').'  '.$label.($detail!==''?' — '.$detail:'').PHP_EOL;
}

try{
    $pdo=db();
    line('Database connection',true);

    foreach(array('projects','project_memberships','permissions','role_permissions','users') as $table){
        $st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
        $st->execute(array($table));
        line('Table '.$table,(bool)$st->fetchColumn());
    }

    foreach(array('super_admin','admin','researcher') as $role){
        $st=$pdo->prepare("SELECT permission_key FROM role_permissions WHERE role_slug=? AND permission_key IN ('view_projects','manage_projects','comment_projects','assign_projects') ORDER BY permission_key");
        $st->execute(array($role));
        $perms=$st->fetchAll(PDO::FETCH_COLUMN);
        $needs=$role==='researcher'?array('comment_projects','view_projects'):array('assign_projects','comment_projects','manage_projects','view_projects');
        $missing=array_values(array_diff($needs,$perms));
        line($role.' Phase 2 permissions',!$missing,$missing?'missing: '.implode(', ',$missing):implode(', ',$perms));
    }

    $st=$pdo->prepare("SELECT id,email,role,status FROM users WHERE status='Active' ORDER BY email");$st->execute();
    foreach($st->fetchAll() as $row){
        $canonical=canonical_role($row['role']??'');
        if($canonical==='super_admin'){
            line('Super Admin role normalization',true,$row['email'].' · stored='.(string)$row['role'].' · canonical='.$canonical);
            line('Super Admin server project access',has_permission($row,'view_projects')&&has_permission($row,'manage_projects'),'view/manage projects');
        }
    }

    $st=$pdo->prepare("SELECT COUNT(*) FROM projects");$st->execute();
    $projectCount=(int)$st->fetchColumn();
    line('Projects in database',true,(string)$projectCount);

    $st=$pdo->prepare("SELECT COUNT(*) FROM users WHERE role IN ('user','member')");$st->execute();
    $legacy=(int)$st->fetchColumn();
    line('Legacy user/member roles removed',$legacy===0,$legacy.' remaining');

    $st=$pdo->prepare("SELECT COUNT(*) FROM projects p LEFT JOIN project_memberships pm ON pm.project_id=p.id AND pm.user_id=p.leader_user_id WHERE p.leader_user_id IS NOT NULL AND p.leader_user_id<>'' AND pm.user_id IS NULL");$st->execute();
    $leadersMissing=(int)$st->fetchColumn();
    line('Project leaders are members',$leadersMissing===0,$leadersMissing.' missing membership');

    $st=$pdo->prepare("SELECT u.id,u.email,u.role,up.allowed AS direct_override FROM users u LEFT JOIN user_permissions up ON up.user_id=u.id AND up.permission_key='view_projects' WHERE u.status='Active' AND u.role IN ('super_admin','admin','researcher') ORDER BY u.role,u.email");
    $st->execute();
    foreach($st->fetchAll() as $row){
        $effective=effective_permissions($row);
        $ok=$row['role']==='super_admin'||in_array('view_projects',$effective,true);
        $detail=$row['role'].' · '.($row['direct_override']===null?'no direct override':('direct override='.(int)$row['direct_override']));
        line('User '.$row['email'].' can view Projects',$ok,$detail);
    }
}catch(Throwable $e){
    line('Diagnostic',false,$e->getMessage());
    exit(1);
}
