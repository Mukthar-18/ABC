<?php
require_once __DIR__ . '/../includes/session.php';
$auth->requireRole(['student']);
header('Location: ../pages/dashboard.php');
exit;
