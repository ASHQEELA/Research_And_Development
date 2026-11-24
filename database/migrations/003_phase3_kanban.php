<?php
return function ($pdo) {
    $hasColumn=function($table,$column) use ($pdo){
        $st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
        $st->execute(array($table,$column));return (bool)$st->fetchColumn();
    };
    $addColumn=function($table,$column,$definition) use ($pdo,$hasColumn){
        if(!$hasColumn($table,$column))$pdo->prepare("ALTER TABLE `".$table."` ADD COLUMN `".$column."` ".$definition)->execute();
    };
    $hasIndex=function($table,$index) use ($pdo){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?");$st->execute(array($table,$index));return (bool)$st->fetchColumn();};

    /* Allow old and new values during migration, then normalize to the final six-column board. */
    $pdo->prepare("ALTER TABLE tasks MODIFY status ENUM('To Do','Backlog','In Progress','On Hold','Review','Done','Completed','Cancelled') NOT NULL DEFAULT 'Backlog'")->execute();
    $pdo->prepare("UPDATE tasks SET status='Backlog' WHERE status='To Do'")->execute();
    $pdo->prepare("UPDATE tasks SET status='Completed' WHERE status='Done'")->execute();
    $pdo->prepare("ALTER TABLE tasks MODIFY status ENUM('Backlog','In Progress','On Hold','Review','Completed','Cancelled') NOT NULL DEFAULT 'Backlog'")->execute();

    $addColumn('tasks','description','TEXT NULL AFTER title');
    $addColumn('tasks','assigned_by_user_id','VARCHAR(64) NULL AFTER assignee_user_id');
    $addColumn('tasks','completion_percentage','TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER priority');
    $addColumn('tasks','updated_at','TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at');
    if(!$hasIndex('tasks','idx_tasks_assigned_by'))$pdo->prepare("ALTER TABLE tasks ADD INDEX idx_tasks_assigned_by (assigned_by_user_id)")->execute();
    if(!$hasIndex('tasks','idx_tasks_status_due'))$pdo->prepare("ALTER TABLE tasks ADD INDEX idx_tasks_status_due (status,due_date)")->execute();

    $pdo->prepare("CREATE TABLE IF NOT EXISTS task_comments (
      id VARCHAR(64) PRIMARY KEY,
      task_id VARCHAR(64) NOT NULL,
      user_id VARCHAR(64) NOT NULL,
      message TEXT NOT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_task_comments_task (task_id,created_at),
      INDEX idx_task_comments_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    /* Phase 3 stores attachment references; Phase 4 replaces these URLs with protected uploaded files. */
    $pdo->prepare("CREATE TABLE IF NOT EXISTS task_attachments (
      id VARCHAR(64) PRIMARY KEY,
      task_id VARCHAR(64) NOT NULL,
      display_name VARCHAR(255) NOT NULL,
      attachment_url TEXT NOT NULL,
      added_by VARCHAR(64) NOT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_task_attachments_task (task_id,created_at),
      INDEX idx_task_attachments_user (added_by)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    $pdo->prepare("CREATE TABLE IF NOT EXISTS task_history (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      task_id VARCHAR(64) NOT NULL,
      actor_user_id VARCHAR(64) NULL,
      action VARCHAR(120) NOT NULL,
      from_value TEXT NULL,
      to_value TEXT NULL,
      details TEXT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_task_history_task (task_id,created_at),
      INDEX idx_task_history_actor (actor_user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    $perm=$pdo->prepare("INSERT INTO permissions(permission_key,name,description) VALUES(?,?,?) ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description)");
    $perm->execute(array('comment_tasks','Comment on tasks','Add comments and attachment references to tasks the user can access.'));
    $map=$pdo->prepare("INSERT IGNORE INTO role_permissions(role_slug,permission_key) VALUES(?,?)");
    foreach(array('super_admin','admin','researcher') as $role)$map->execute(array($role,'comment_tasks'));
};
