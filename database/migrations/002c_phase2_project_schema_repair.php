<?php
return function ($pdo) {
    $tableExists=function($table) use ($pdo){
        $st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
        $st->execute(array($table));
        return (bool)$st->fetchColumn();
    };
    $columnExists=function($table,$column) use ($pdo){
        $st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
        $st->execute(array($table,$column));
        return (bool)$st->fetchColumn();
    };
    $indexExists=function($table,$index) use ($pdo){
        $st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?");
        $st->execute(array($table,$index));
        return (bool)$st->fetchColumn();
    };
    $addColumn=function($table,$column,$definition) use ($pdo,$columnExists){
        if(!$columnExists($table,$column)){
            // table/column names are fixed constants from this migration, never user input.
            $pdo->prepare("ALTER TABLE `".$table."` ADD COLUMN `".$column."` ".$definition)->execute();
        }
    };
    $addIndex=function($table,$index,$columns) use ($pdo,$indexExists){
        if(!$indexExists($table,$index)){
            $pdo->prepare("ALTER TABLE `".$table."` ADD INDEX `".$index."` (".$columns.")")->execute();
        }
    };

    // Some older installations can have the projects table without the Phase 2 columns.
    if(!$tableExists('projects')){
        $pdo->prepare("CREATE TABLE projects (
          id VARCHAR(64) PRIMARY KEY,
          name VARCHAR(220) NOT NULL,
          description TEXT NULL,
          leader_user_id VARCHAR(64) NULL,
          start_date DATE NULL,
          end_date DATE NULL,
          status VARCHAR(40) NOT NULL DEFAULT 'Active',
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          INDEX idx_projects_leader (leader_user_id),
          INDEX idx_projects_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();
    } else {
        $addColumn('projects','leader_user_id','VARCHAR(64) NULL AFTER description');
        $addColumn('projects','start_date','DATE NULL AFTER leader_user_id');
        $addColumn('projects','end_date','DATE NULL AFTER start_date');
        $addColumn('projects','updated_at','TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
        $addIndex('projects','idx_projects_leader','leader_user_id');
        $addIndex('projects','idx_projects_status','status');
    }

    if(!$tableExists('project_memberships')){
        $pdo->prepare("CREATE TABLE project_memberships (
          project_id VARCHAR(64) NOT NULL,
          user_id VARCHAR(64) NOT NULL,
          membership_role VARCHAR(100) NOT NULL DEFAULT 'Member',
          joined_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY(project_id,user_id),
          INDEX idx_project_memberships_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();
    }

    if(!$tableExists('project_files')){
        $pdo->prepare("CREATE TABLE project_files (
          id VARCHAR(64) PRIMARY KEY,
          project_id VARCHAR(64) NOT NULL,
          file_name VARCHAR(255) NOT NULL,
          file_url TEXT NULL,
          description TEXT NULL,
          added_by VARCHAR(64) NOT NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_project_files_project (project_id),
          INDEX idx_project_files_added_by (added_by)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();
    }

    if(!$tableExists('project_papers')){
        $pdo->prepare("CREATE TABLE project_papers (
          id VARCHAR(64) PRIMARY KEY,
          project_id VARCHAR(64) NOT NULL,
          title VARCHAR(255) NOT NULL,
          authors TEXT NULL,
          venue VARCHAR(255) NULL,
          doi VARCHAR(190) NULL,
          paper_url TEXT NULL,
          notes TEXT NULL,
          added_by VARCHAR(64) NOT NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_project_papers_project (project_id),
          INDEX idx_project_papers_doi (doi)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();
    }

    if(!$tableExists('project_comments')){
        $pdo->prepare("CREATE TABLE project_comments (
          id VARCHAR(64) PRIMARY KEY,
          project_id VARCHAR(64) NOT NULL,
          user_id VARCHAR(64) NOT NULL,
          parent_id VARCHAR(64) NULL,
          message TEXT NOT NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP NULL DEFAULT NULL,
          INDEX idx_project_comments_project (project_id,created_at),
          INDEX idx_project_comments_user (user_id),
          INDEX idx_project_comments_parent (parent_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();
    }

    if(!$tableExists('project_activity')){
        $pdo->prepare("CREATE TABLE project_activity (
          id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
          project_id VARCHAR(64) NOT NULL,
          actor_user_id VARCHAR(64) NULL,
          action VARCHAR(120) NOT NULL,
          details TEXT NULL,
          created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_project_activity_project (project_id,created_at),
          INDEX idx_project_activity_actor (actor_user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();
    }

    // Project list/detail queries depend on these legacy task columns too.
    if($tableExists('tasks')){
        $addColumn('tasks','project_id','VARCHAR(64) NULL');
        $addIndex('tasks','idx_tasks_project_phase2','project_id');
    }

    // Ensure leaders participate in membership-scoped access.
    $pdo->prepare("INSERT IGNORE INTO project_memberships(project_id,user_id,membership_role)
                   SELECT id,leader_user_id,'Project Lead' FROM projects
                   WHERE leader_user_id IS NOT NULL AND leader_user_id<>''")->execute();
};
