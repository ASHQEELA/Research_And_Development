<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../app/Controllers/UploadController.php';
$u=require_user();
(new UploadController())->handle($u);
