<?php
return function($pdo){
    $pdo->prepare("CREATE TABLE IF NOT EXISTS researcher_profiles (
      user_id VARCHAR(64) PRIMARY KEY,
      biography TEXT NULL,
      research_interests LONGTEXT NULL,
      expertise LONGTEXT NULL,
      orcid VARCHAR(32) NULL,
      google_scholar_url VARCHAR(600) NULL,
      github_url VARCHAR(600) NULL,
      linkedin_url VARCHAR(600) NULL,
      public_slug VARCHAR(190) NOT NULL,
      is_public TINYINT(1) NOT NULL DEFAULT 0,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_researcher_profiles_slug(public_slug),
      INDEX idx_researcher_profiles_public(is_public,updated_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    $pdo->prepare("CREATE TABLE IF NOT EXISTS researcher_publications (
      id VARCHAR(64) PRIMARY KEY,
      user_id VARCHAR(64) NOT NULL,
      title VARCHAR(500) NOT NULL,
      authors TEXT NULL,
      publication_type VARCHAR(80) NULL,
      venue VARCHAR(300) NULL,
      publication_year SMALLINT UNSIGNED NULL,
      doi VARCHAR(255) NULL,
      url VARCHAR(800) NULL,
      is_public TINYINT(1) NOT NULL DEFAULT 1,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX idx_researcher_publications_user(user_id,publication_year),
      INDEX idx_researcher_publications_public(user_id,is_public),
      UNIQUE KEY uq_researcher_publications_doi(user_id,doi)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();

    $slugify=function($value){
      $value=strtolower(trim((string)$value));
      $value=preg_replace('/[^a-z0-9]+/','-',$value);
      $value=trim($value,'-');
      return $value!==''?$value:'researcher';
    };
    $userStmt=$pdo->prepare("SELECT id,rdi_member_id,name FROM users WHERE deleted_at IS NULL");$userStmt->execute();$users=$userStmt->fetchAll(PDO::FETCH_ASSOC);
    $exists=$pdo->prepare("SELECT 1 FROM researcher_profiles WHERE user_id=? LIMIT 1");
    $slugTaken=$pdo->prepare("SELECT 1 FROM researcher_profiles WHERE public_slug=? LIMIT 1");
    $insert=$pdo->prepare("INSERT INTO researcher_profiles(user_id,public_slug,is_public) VALUES(?,?,0)");
    foreach($users as $u){
      $exists->execute(array($u['id']));
      if($exists->fetchColumn())continue;
      $base=$slugify($u['name']);
      $suffix=$slugify($u['rdi_member_id']?:substr($u['id'],-8));
      $slug=substr($base.'-'.$suffix,0,180);
      $candidate=$slug;$n=2;
      while(true){$slugTaken->execute(array($candidate));if(!$slugTaken->fetchColumn())break;$candidate=substr($slug,0,170).'-'.$n;$n++;}
      $insert->execute(array($u['id'],$candidate));
    }
};
