<?php
return function ($pdo) {
    $hasColumn=function($table,$column) use ($pdo){
        $st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
        $st->execute(array($table,$column));return (bool)$st->fetchColumn();
    };
    $addColumn=function($table,$column,$definition) use ($pdo,$hasColumn){
        if(!$hasColumn($table,$column))$pdo->prepare("ALTER TABLE `".$table."` ADD COLUMN `".$column."` ".$definition)->execute();
    };
    $hasIndex=function($table,$index) use ($pdo){
        $st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?");
        $st->execute(array($table,$index));return (bool)$st->fetchColumn();
    };

    $pdo->prepare("CREATE TABLE IF NOT EXISTS uploaded_files (
      id VARCHAR(64) PRIMARY KEY,
      original_name VARCHAR(255) NOT NULL,
      stored_name VARCHAR(500) NOT NULL,
      mime_type VARCHAR(160) NOT NULL,
      size_bytes BIGINT UNSIGNED NOT NULL,
      owner_user_id VARCHAR(64) NULL,
      related_type VARCHAR(64) NOT NULL,
      related_id VARCHAR(64) NOT NULL,
      purpose VARCHAR(64) NOT NULL,
      is_public TINYINT(1) NOT NULL DEFAULT 0,
      sha256 CHAR(64) NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      deleted_at DATETIME NULL,
      UNIQUE KEY uq_uploaded_stored_name (stored_name),
      INDEX idx_uploaded_related (related_type,related_id,purpose,deleted_at),
      INDEX idx_uploaded_owner (owner_user_id,created_at),
      INDEX idx_uploaded_public (is_public,deleted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    $addColumn('users','profile_file_id','VARCHAR(64) NULL');
    $addColumn('gallery','image_file_id','VARCHAR(64) NULL');
    $addColumn('blogs','thumbnail_file_id','VARCHAR(64) NULL');
    $addColumn('home_sections','media_file_ids','TEXT NULL');
    $addColumn('project_files','uploaded_file_id','VARCHAR(64) NULL');
    $addColumn('project_papers','pdf_file_id','VARCHAR(64) NULL');
    $addColumn('task_attachments','uploaded_file_id','VARCHAR(64) NULL');
    $addColumn('hr_documents','uploaded_file_id','VARCHAR(64) NULL');

    /* Preserve legacy URL/path data, but new Phase 4 records use uploaded_file_id columns. */
    $pdo->prepare("ALTER TABLE gallery MODIFY image TEXT NULL")->execute();
    $pdo->prepare("ALTER TABLE project_files MODIFY file_url TEXT NULL")->execute();
    $pdo->prepare("ALTER TABLE task_attachments MODIFY attachment_url TEXT NULL")->execute();

    foreach(array(
      array('users','idx_users_profile_file','profile_file_id'),
      array('gallery','idx_gallery_image_file','image_file_id'),
      array('blogs','idx_blogs_thumbnail_file','thumbnail_file_id'),
      array('project_files','idx_project_files_upload','uploaded_file_id'),
      array('project_papers','idx_project_papers_pdf','pdf_file_id'),
      array('task_attachments','idx_task_attachments_upload','uploaded_file_id'),
      array('hr_documents','idx_hr_documents_upload','uploaded_file_id')
    ) as $idx){if(!$hasIndex($idx[0],$idx[1]))$pdo->prepare("ALTER TABLE `".$idx[0]."` ADD INDEX `".$idx[1]."` (`".$idx[2]."`)")->execute();}
};
