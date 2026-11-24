<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../app/Controllers/ResearcherProfileController.php';
$user=current_user();
(new ResearcherProfileController())->handle($user);
