<?php
require_once __DIR__ . '/../includes/session.php';
$auth->requireRole(['faculty']);
header('Location: ../pages/dashboard.php');
exit;
