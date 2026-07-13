<?php
/**
 * Smart College Management System - Session Initialization
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$auth = new Auth();

$current_page = basename($_SERVER['PHP_SELF']);
$public_pages = ['index.php', 'login.php', 'register.php', 'forgot-password.php', 'reset-password.php'];

if (!in_array($current_page, $public_pages)) {
    if (!$auth->isLoggedIn()) {
        header('Location: ' . SITE_URL . 'login.php');
        exit;
    }
}
