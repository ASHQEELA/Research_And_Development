<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../app/Controllers/DashboardController.php';
$user=require_user();
(new DashboardController())->handle($user);
