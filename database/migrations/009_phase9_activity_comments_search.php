<?php
return function($pdo){
    $hasColumn=function($table,$column) use($pdo){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");$st->execute(array($table,$column));return (bool)$st->fetchColumn();};
    $hasIndex=function($table,$index) use($pdo){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?");$st->execute(array($table,$index));return (bool)$st->fetchColumn();};
    if(!$hasColumn('task_comments','parent_id'))$pdo->prepare("ALTER TABLE task_comments ADD COLUMN parent_id VARCHAR(64) NULL AFTER user_id")->execute();
    if(!$hasColumn('task_comments','updated_at'))$pdo->prepare("ALTER TABLE task_comments ADD COLUMN updated_at TIMESTAMP NULL DEFAULT NULL AFTER created_at")->execute();
    if(!$hasIndex('task_comments','idx_task_comments_parent'))$pdo->prepare("ALTER TABLE task_comments ADD INDEX idx_task_comments_parent(parent_id)")->execute();

    $pdo->prepare("CREATE TABLE IF NOT EXISTS comment_mentions (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      entity_type ENUM('project','task') NOT NULL,
      entity_id VARCHAR(64) NOT NULL,
      comment_id VARCHAR(64) NOT NULL,
      mentioned_user_id VARCHAR(64) NOT NULL,
      actor_user_id VARCHAR(64) NOT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY uq_comment_mention(entity_type,comment_id,mentioned_user_id),
      INDEX idx_comment_mentions_user(mentioned_user_id,created_at),
      INDEX idx_comment_mentions_entity(entity_type,entity_id,created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    $indexes=array(
      array('audit_logs','idx_audit_entity_created','entity_type,entity_id,created_at'),
      array('projects','idx_search_projects_name','name'),
      array('tasks','idx_search_tasks_title','title'),
      array('blogs','idx_search_blogs_title_status','title,status'),
      array('research_news','idx_search_news_title_approved','title,approved'),
      array('uploaded_files','idx_search_files_original','original_name'),
      array('users','idx_search_users_name','name'),
      array('users','idx_search_users_member','rdi_member_id')
    );
    foreach($indexes as $x){if(!$hasIndex($x[0],$x[1]))$pdo->prepare("ALTER TABLE `".$x[0]."` ADD INDEX `".$x[1]."` (".$x[2].")")->execute();}
};
