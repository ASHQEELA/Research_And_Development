<?php
return function($pdo){
    $hasColumn=function($table,$column) use($pdo){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");$st->execute(array($table,$column));return (bool)$st->fetchColumn();};
    $hasIndex=function($table,$index) use($pdo){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?");$st->execute(array($table,$index));return (bool)$st->fetchColumn();};

    $columns=array(
      'source_type'=>"VARCHAR(40) NULL AFTER source",
      'doi'=>"VARCHAR(255) NULL AFTER url",
      'arxiv_id'=>"VARCHAR(80) NULL AFTER doi",
      'canonical_title'=>"VARCHAR(500) NULL AFTER title",
      'relevance_score'=>"DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER category",
      'review_status'=>"ENUM('pending','scheduled','published','rejected','duplicate') NOT NULL DEFAULT 'pending' AFTER relevance_score",
      'scheduled_publish_at'=>"DATETIME NULL AFTER published_at",
      'reviewed_by'=>"VARCHAR(64) NULL AFTER scheduled_publish_at",
      'reviewed_at'=>"DATETIME NULL AFTER reviewed_by",
      'rejection_reason'=>"VARCHAR(500) NULL AFTER reviewed_at",
      'duplicate_of_id'=>"VARCHAR(64) NULL AFTER rejection_reason",
      'duplicate_reason'=>"VARCHAR(500) NULL AFTER duplicate_of_id",
      'ai_summary'=>"TEXT NULL AFTER summary",
      'ai_generated'=>"TINYINT(1) NOT NULL DEFAULT 0 AFTER generated",
      'created_at'=>"TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER ai_generated",
      'updated_at'=>"TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at"
    );
    foreach($columns as $name=>$def)if(!$hasColumn('research_news',$name))$pdo->prepare("ALTER TABLE research_news ADD COLUMN `$name` $def")->execute();

    $pdo->prepare("UPDATE research_news SET review_status=CASE WHEN approved=1 THEN 'published' ELSE 'pending' END WHERE review_status IS NULL OR review_status='' OR (review_status='pending' AND approved=1)")->execute();
    $pdo->prepare("UPDATE research_news SET source_type=CASE WHEN LOWER(source) LIKE 'arxiv%' THEN 'arxiv' WHEN LOWER(source) LIKE '%crossref%' THEN 'crossref' ELSE 'manual' END WHERE source_type IS NULL OR source_type=''")->execute();

    if(!$hasIndex('research_news','idx_news_review_status'))$pdo->prepare("ALTER TABLE research_news ADD INDEX idx_news_review_status(review_status,scheduled_publish_at)")->execute();
    if(!$hasIndex('research_news','idx_news_source_type'))$pdo->prepare("ALTER TABLE research_news ADD INDEX idx_news_source_type(source_type,created_at)")->execute();
    if(!$hasIndex('research_news','idx_news_doi'))$pdo->prepare("ALTER TABLE research_news ADD INDEX idx_news_doi(doi)")->execute();
    if(!$hasIndex('research_news','idx_news_arxiv'))$pdo->prepare("ALTER TABLE research_news ADD INDEX idx_news_arxiv(arxiv_id)")->execute();
    if(!$hasIndex('research_news','idx_news_relevance'))$pdo->prepare("ALTER TABLE research_news ADD INDEX idx_news_relevance(relevance_score,review_status)")->execute();
    if(!$hasIndex('research_news','idx_news_duplicate'))$pdo->prepare("ALTER TABLE research_news ADD INDEX idx_news_duplicate(duplicate_of_id)")->execute();

    $settings=array(
      'newsSources'=>'arxiv,crossref',
      'newsTopics'=>'Artificial Intelligence,Machine Learning,Computer Vision,Natural Language Processing,Robotics,Cybersecurity,Cloud Computing,IoT,Biotechnology,Renewable Energy,Quantum Computing,HCI,EEE,CSE',
      'newsTitleSimilarityThreshold'=>'88',
      'newsMinimumRelevanceScore'=>'25',
      'newsDefaultPublishDelayMinutes'=>'0'
    );
    $ins=$pdo->prepare("INSERT IGNORE INTO settings(setting_key,setting_value) VALUES(?,?)");
    foreach($settings as $k=>$v)$ins->execute(array($k,$v));
};
