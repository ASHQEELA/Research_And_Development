<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../app/Controllers/MemberIdController.php';
(new MemberIdController())->handle();
