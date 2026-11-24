<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../app/Controllers/TaskController.php';
$user=require_user();
$controller=new TaskController();
$controller->handle($user);
