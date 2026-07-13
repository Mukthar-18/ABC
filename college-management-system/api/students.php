<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/session.php';
$auth->requireRole(['admin']);

$method = $_SERVER['REQUEST_METHOD'];
$db = Database::getInstance()->getConnection();

try {
    if ($method === 'GET') {
        $search = $_GET['search'] ?? '';
        $dept = $_GET['department'] ?? '';
        $sem = $_GET['semester'] ?? '';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;
        $where = [];
        $params = [];
        $types = '';
        if ($search) { $where[] = "(s.first_name LIKE ? OR s.last_name LIKE ? OR s.student_id LIKE ?)"; $like = "%$search%"; $params[] = $like; $params[] = $like; $params[] = $like; $types .= 'sss'; }
        if ($dept) { $where[] = "s.department_id = ?"; $params[] = (int)$dept; $types .= 'i'; }
        if ($sem) { $where[] = "s.semester = ?"; $params[] = (int)$sem; $types .= 'i'; }
        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $countSql = "SELECT COUNT(*) as total FROM students s $whereClause";
        $countStmt = $db->prepare($countSql);
        if ($params) $countStmt->bind_param($types, ...$params);
        $countStmt->execute();
        $total = $countStmt->get_result()->fetch_assoc()['total'];
        $sql = "SELECT s.*, d.name as department_name FROM students s LEFT JOIN departments d ON s.department_id = d.id $whereClause ORDER BY s.created_at DESC LIMIT ? OFFSET ?";
        $stmt = $db->prepare($sql);
        $bindParams = array_merge($params, [$limit, $offset]);
        $bindTypes = $types . 'ii';
        $stmt->bind_param($bindTypes, ...$bindParams);
        $stmt->execute();
        $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['success' => true, 'data' => $students, 'total' => $total, 'page' => $page, 'pages' => ceil($total / $limit)]);
    } elseif ($method === 'DELETE') {
        parse_str(file_get_contents("php://input"), $data);
        $id = (int)($data['id'] ?? 0);
        if ($id) {
            $stmt = $db->prepare("DELETE FROM students WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            echo json_encode(['success' => true, 'message' => 'Student deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
        }
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
