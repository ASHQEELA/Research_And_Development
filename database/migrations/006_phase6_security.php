<?php
return function($pdo){
    $has=function($table,$col) use($pdo){$st=$pdo->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");$st->execute(array($table,$col));return (bool)$st->fetchColumn();};
    $add=function($table,$col,$def) use($pdo,$has){if(!$has($table,$col))$pdo->prepare("ALTER TABLE `$table` ADD COLUMN `$col` $def")->execute();};
    $add('users','email_verified_at','DATETIME NULL AFTER email');
    $add('users','email_verification_sent_at','DATETIME NULL AFTER email_verified_at');
    $add('users','locked_until','DATETIME NULL AFTER locked_at');
    $add('users','totp_enabled','TINYINT(1) NOT NULL DEFAULT 0 AFTER locked_until');
    $add('users','totp_secret_enc','TEXT NULL AFTER totp_enabled');
    $add('users','totp_confirmed_at','DATETIME NULL AFTER totp_secret_enc');
    $pdo->prepare("UPDATE users SET email_verified_at=COALESCE(email_verified_at,created_at,NOW()) WHERE status='Active' AND email_verified_at IS NULL")->execute();
    $pdo->prepare("CREATE TABLE IF NOT EXISTS email_verification_tokens (id VARCHAR(64) PRIMARY KEY,user_id VARCHAR(64) NOT NULL,token_hash CHAR(64) NOT NULL UNIQUE,expires_at DATETIME NOT NULL,used_at DATETIME NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,INDEX(user_id),INDEX(expires_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();
    $pdo->prepare("CREATE TABLE IF NOT EXISTS security_rate_limits (action_key VARCHAR(80) NOT NULL,subject_hash CHAR(64) NOT NULL,attempts INT UNSIGNED NOT NULL DEFAULT 0,window_started DATETIME NOT NULL,blocked_until DATETIME NULL,updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,PRIMARY KEY(action_key,subject_hash),INDEX(blocked_until)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();
};
