<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../app/Controllers/HrController.php';
$user=require_user();
(new HrController())->handle($user);
