<?php
return function($pdo){
    $has=function($table,$col) use($pdo){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");$st->execute(array($table,$col));return (bool)$st->fetchColumn();};
    if(!$has('roles','member_code'))$pdo->prepare("ALTER TABLE roles ADD COLUMN member_code CHAR(3) NULL AFTER name")->execute();
    $pdo->prepare("CREATE TABLE IF NOT EXISTS member_id_sequences (member_code CHAR(3) NOT NULL, seq_year SMALLINT UNSIGNED NOT NULL, last_number INT UNSIGNED NOT NULL DEFAULT 0, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY(member_code,seq_year)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    $roles=array(
        array('super_admin','Super Admin','ADM','Full platform administration, security, configuration and RBAC control.'),
        array('admin','Admin','ADM','Operational administration for users, projects, tasks, HR, blogs and gallery.'),
        array('researcher','User / Researcher','RES','Standard RDI research member.'),
        array('intern','Intern','INT','RDI intern with scoped project/task access.')
    );
    $st=$pdo->prepare("INSERT INTO roles(slug,name,member_code,description,is_system) VALUES(?,?,?,?,1) ON DUPLICATE KEY UPDATE name=VALUES(name),member_code=VALUES(member_code),description=VALUES(description)");
    foreach($roles as $r)$st->execute($r);

    $permissions=array(
        array('manage_admins','Manage administrators','Create, edit, activate, deactivate and assign Admin/Super Admin accounts.'),
        array('manage_security_settings','Manage security settings','Control platform security policy and security-sensitive administration.'),
        array('manage_system_config','Manage system configuration','Control platform-wide configuration and automation settings.')
    );
    $pst=$pdo->prepare("INSERT INTO permissions(permission_key,name,description) VALUES(?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description)");
    foreach($permissions as $p)$pst->execute($p);

    /* Phase 7 role boundary: Super Admin owns RBAC/security/config/admins. */
    $pdo->prepare("DELETE FROM role_permissions WHERE role_slug IN ('super_admin','admin','researcher','intern')")->execute();
    $all=$pdo->prepare("SELECT permission_key FROM permissions");$all->execute();$keys=$all->fetchAll(PDO::FETCH_COLUMN);
    $ins=$pdo->prepare("INSERT IGNORE INTO role_permissions(role_slug,permission_key) VALUES(?,?)");
    foreach($keys as $p)$ins->execute(array('super_admin',$p));
    $adminPerms=array('view_users','edit_users','activate_users','delete_users','create_member_ids','assign_projects','view_projects','manage_projects','comment_projects','manage_tasks','update_own_tasks','comment_tasks','use_ai_buddy','manage_ai_buddy','view_audit_logs','manage_content','manage_research_news','manage_hr_requests','request_hr_documents');
    foreach($adminPerms as $p)$ins->execute(array('admin',$p));
    $memberPerms=array('view_projects','comment_projects','update_own_tasks','comment_tasks','use_ai_buddy','request_hr_documents');
    foreach($memberPerms as $p){$ins->execute(array('researcher',$p));$ins->execute(array('intern',$p));}
    $protected=array('manage_roles','assign_permissions','assign_roles','manage_admins','manage_security_settings','manage_system_config','manage_settings');
    $ph=implode(',',array_fill(0,count($protected),'?'));
    $clean=$pdo->prepare("DELETE up FROM user_permissions up JOIN users u ON u.id=up.user_id WHERE u.role<>'super_admin' AND up.permission_key IN ($ph)");$clean->execute($protected);

    $set=$pdo->prepare("INSERT IGNORE INTO settings(setting_key,setting_value) VALUES(?,?)");
    foreach(array('securityPasswordMinLength'=>'12','securityLoginMaxAttempts'=>'5','securityLoginWindowSeconds'=>'900','securityLoginLockSeconds'=>'900','securityRequireEmailVerification'=>'1','securityTotpIssuer'=>'RDI Innovators') as $k=>$v)$set->execute(array($k,$v));

    /* Seed sequence counters from all existing stable Member IDs, without changing them. */
    $max=array();$scan=$pdo->prepare("SELECT rdi_member_id AS member_id FROM users WHERE rdi_member_id IS NOT NULL UNION ALL SELECT member_id FROM member_invites");$scan->execute();
    foreach($scan->fetchAll(PDO::FETCH_COLUMN) as $id){if(preg_match('/^RDI-(RES|INT|ADM)-(\\d{4})-(\\d{4,})$/',(string)$id,$m)){$k=$m[1].'-'.$m[2];$n=(int)$m[3];if(!isset($max[$k])||$n>$max[$k])$max[$k]=$n;}}
    $seq=$pdo->prepare("INSERT INTO member_id_sequences(member_code,seq_year,last_number) VALUES(?,?,?) ON DUPLICATE KEY UPDATE last_number=GREATEST(last_number,VALUES(last_number))");
    foreach($max as $k=>$n){list($code,$year)=explode('-',$k,2);$seq->execute(array($code,(int)$year,$n));}
};
