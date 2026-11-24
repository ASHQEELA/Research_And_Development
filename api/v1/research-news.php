<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../app/Controllers/ResearchNewsController.php';
$actor=current_user();
(new ResearchNewsController())->handle($actor);
