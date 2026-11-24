<?php
return function($pdo){
    $hasIndex=function($table,$index) use($pdo){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?");$st->execute(array($table,$index));return (bool)$st->fetchColumn();};
    $add=function($table,$index,$columns) use($pdo,$hasIndex){if(!$hasIndex($table,$index))$pdo->prepare("ALTER TABLE `".$table."` ADD INDEX `".$index."` (".$columns.")")->execute();};
    $add('tasks','idx_dash_task_assignee_status_due','assignee_user_id,status,due_date');
    $add('projects','idx_dash_project_status_updated','status,updated_at');
    $add('hr_requests','idx_dash_hr_user_status_requested','user_id,status,requested_at');
    $add('research_news','idx_dash_news_approved_published','approved,published_at');
    $add('users','idx_dash_users_status_deleted','status,deleted_at');
};
