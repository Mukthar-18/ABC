<?php
/**
 * Smart College Management System - Auth API
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$action = $_POST['action'] ?? 'login';

switch ($action) {
    case 'login':
        handleLogin();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}

function handleLogin()
{
    $auth = new Auth();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'student';

    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please enter email and password.']);
        return;
    }

    if (!validateEmail($email)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
        return;
    }

    $result = $auth->login($email, $password, $role);

    if ($result['success']) {
        $dashboards = [
            'admin' => 'admin/dashboard.php',
            'faculty' => 'faculty/dashboard.php',
            'student' => 'student/dashboard.php',
        ];
        $result['redirect'] = SITE_URL . ($dashboards[$result['role']] ?? 'index.php');
    }

    echo json_encode($result);
}
