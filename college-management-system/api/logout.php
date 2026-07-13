<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$auth->logout();
echo json_encode(['success' => true, 'redirect' => SITE_URL . 'login.php']);
