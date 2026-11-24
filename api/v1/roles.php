<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../app/Controllers/RolePermissionController.php';
(new RolePermissionController())->handle();
