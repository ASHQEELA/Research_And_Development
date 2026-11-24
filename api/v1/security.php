<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../app/Controllers/SecurityController.php';
(new SecurityController())->handle();
