<?php
require_once __DIR__ . '/includes/session.php';
$auth->logout();
header('Location: ' . SITE_URL . 'login.php');
exit;
