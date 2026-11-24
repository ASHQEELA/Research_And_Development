<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../app/Controllers/SearchController.php';
(new SearchController())->handle(require_user());
