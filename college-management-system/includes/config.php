<?php
/**
 * Smart College Management System - Configuration
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'college_management');

// Site Configuration
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
define('SITE_URL', $protocol . $host . (strpos($host, 'localhost') !== false ? $scriptDir . '/../' : '/'));
define('SITE_NAME', 'Smart College Management System');
define('ADMIN_EMAIL', 'admin@college.edu');

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error Reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session Handling
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
