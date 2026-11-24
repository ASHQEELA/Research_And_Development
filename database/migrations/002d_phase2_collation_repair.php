<?php
return function ($pdo) {
    $tableExists=function($table) use ($pdo){
        $st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
        $st->execute(array($table));
        return (bool)$st->fetchColumn();
    };

    // Older RDI installs were created with MySQL's default utf8mb4_general_ci,
    // while Phase 2 tables use utf8mb4_unicode_ci. Project joins compare ID
    // columns across these tables, so mixed collations can raise MySQL 1267.
    // Normalize the complete project-access/query surface to one collation.
    $tables=array(
        'users',
        'projects',
        'project_memberships',
        'tasks',
        'project_files',
        'project_papers',
        'project_comments',
        'project_activity'
    );

    foreach($tables as $table){
        if(!$tableExists($table))continue;
        // Table names are fixed constants above; no user input is interpolated.
        $pdo->prepare("ALTER TABLE `".$table."` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")->execute();
    }

};
