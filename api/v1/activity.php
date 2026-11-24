<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../app/Controllers/ActivityController.php';
(new ActivityController())->handle(require_user());
