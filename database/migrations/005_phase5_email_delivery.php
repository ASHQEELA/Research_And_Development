<?php
return function ($pdo) {
    $pdo->prepare("CREATE TABLE IF NOT EXISTS mail_queue (
      id VARCHAR(64) PRIMARY KEY,
      to_email VARCHAR(190) NOT NULL,
      to_name VARCHAR(190) NULL,
      template_key VARCHAR(80) NOT NULL,
      subject VARCHAR(255) NOT NULL,
      payload_json LONGTEXT NOT NULL,
      status ENUM('queued','processing','retry','sent','failed') NOT NULL DEFAULT 'queued',
      attempts INT UNSIGNED NOT NULL DEFAULT 0,
      max_attempts INT UNSIGNED NOT NULL DEFAULT 5,
      available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      locked_at DATETIME NULL,
      sent_at DATETIME NULL,
      last_error TEXT NULL,
      dedupe_key VARCHAR(190) NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_mail_queue_dedupe (dedupe_key),
      INDEX idx_mail_queue_work (status,available_at,created_at),
      INDEX idx_mail_queue_recipient (to_email,created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();
};
