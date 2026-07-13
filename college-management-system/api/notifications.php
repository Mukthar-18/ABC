<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/session.php';

$db = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['role'];
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? AND user_type = ? ORDER BY created_at DESC LIMIT 10");
        $stmt->bind_param('is', $user_id, $user_type);
        $stmt->execute();
        $notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['success' => true, 'data' => $notifications]);
    } elseif ($method === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_read') {
        $id = (int)$_POST['id'];
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $id, $user_id);
        $stmt->execute();
        echo json_encode(['success' => true]);
    } elseif ($method === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_all_read') {
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND user_type = ?");
        $stmt->bind_param('is', $user_id, $user_type);
        $stmt->execute();
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
