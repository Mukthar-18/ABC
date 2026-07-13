<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/session.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    $role = $_SESSION['role'];
    $user_id = $_SESSION['user_id'];
    $data = [];

    $data['total_students'] = fetchCount($db, 'students', 'status', 'active');
    $data['total_faculty'] = fetchCount($db, 'faculty', 'status', 'active');
    $data['total_departments'] = fetchCount($db, 'departments');
    $data['active_notices'] = fetchCount($db, 'notices', 'status', 'active');

    $today = date('Y-m-d');
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM attendance WHERE date = ? AND status = 'present'");
    $stmt->bind_param('s', $today); $stmt->execute();
    $data['attendance_today'] = $stmt->get_result()->fetch_assoc()['total'];

    echo json_encode(['success' => true, 'data' => $data]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}

function fetchCount($db, $table, $field = null, $value = null) {
    if ($field && $value) {
        $stmt = $db->prepare("SELECT COUNT(*) as c FROM $table WHERE $field = ?");
        $stmt->bind_param('s', $value);
    } else {
        $stmt = $db->prepare("SELECT COUNT(*) as c FROM $table");
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['c'];
}
