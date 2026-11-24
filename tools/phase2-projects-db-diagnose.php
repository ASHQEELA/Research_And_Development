<?php
if(PHP_SAPI!=='cli' && !in_array($_SERVER['REMOTE_ADDR']??'',array('127.0.0.1','::1'),true)){
    http_response_code(403);exit('Localhost only.');
}
require_once __DIR__.'/../includes/db.php';

function p2line($label,$ok,$detail=''){
    echo ($ok?'PASS':'FAIL').'  '.$label.($detail!==''?' — '.$detail:'').PHP_EOL;
}
function p2hasTable($pdo,$table){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");$st->execute(array($table));return (bool)$st->fetchColumn();}
function p2hasColumn($pdo,$table,$column){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");$st->execute(array($table,$column));return (bool)$st->fetchColumn();}
function p2collation($pdo,$table,$column){
    $st=$pdo->prepare("SELECT COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? LIMIT 1");
    $st->execute(array($table,$column));
    $v=$st->fetchColumn();return $v===false?null:$v;
}

try{
    $pdo=db();
    p2line('Database connection',true);
    $tables=array('projects','project_memberships','project_files','project_papers','project_comments','project_activity','tasks','users');
    foreach($tables as $table)p2line('Table '.$table,p2hasTable($pdo,$table));

    $required=array(
      'projects'=>array('id','name','description','leader_user_id','start_date','end_date','status','created_at','updated_at'),
      'project_memberships'=>array('project_id','user_id','membership_role','joined_at'),
      'tasks'=>array('id','title','project_id'),
      'users'=>array('id','name','email','role')
    );
    foreach($required as $table=>$cols){
        if(!p2hasTable($pdo,$table))continue;
        foreach($cols as $col)p2line($table.'.'.$col,p2hasColumn($pdo,$table,$col));
    }

    echo PHP_EOL.'Collation checks'.PHP_EOL;
    $pairs=array(
      array('projects','id'),
      array('projects','leader_user_id'),
      array('users','id'),
      array('project_memberships','project_id'),
      array('project_memberships','user_id'),
      array('tasks','project_id')
    );
    $expected='utf8mb4_unicode_ci';
    foreach($pairs as $pair){
        $coll=p2collation($pdo,$pair[0],$pair[1]);
        p2line($pair[0].'.'.$pair[1].' collation',$coll===$expected,$coll?:'not a text column / missing');
    }

    try{
        $st=$pdo->prepare("SELECT p.*,u.name AS leader_name,u.email AS leader_email,(SELECT COUNT(*) FROM project_memberships pm WHERE pm.project_id=p.id) AS member_count,(SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id) AS task_count FROM projects p LEFT JOIN users u ON u.id=p.leader_user_id ORDER BY COALESCE(p.start_date,'9999-12-31'),p.name");
        $st->execute();
        $rows=$st->fetchAll();
        p2line('Exact Phase 2 project list query',true,count($rows).' project(s) returned');
    }catch(Throwable $e){
        p2line('Exact Phase 2 project list query',false,$e->getMessage());
    }

    $st=$pdo->prepare("SELECT migration,applied_at FROM schema_migrations WHERE migration LIKE '002%' ORDER BY migration");
    $st->execute();
    $migrations=$st->fetchAll();
    p2line('Phase 2 migration records',!empty($migrations),$migrations?implode(', ',array_map(function($r){return $r['migration'];},$migrations)):'none');
}catch(Throwable $e){
    p2line('Diagnostic',false,$e->getMessage());
    exit(1);
}
