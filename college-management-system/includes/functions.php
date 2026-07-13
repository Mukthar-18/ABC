<?php
/**
 * Smart College Management System - Utility Functions
 */

function sanitizeInput($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = strip_tags($data);
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

function validateEmail($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePhone($phone)
{
    return preg_match('/^[0-9]{10}$/', $phone) === 1;
}

function formatDate($date, $format = 'd M, Y')
{
    if (!$date || $date === '0000-00-00') return 'N/A';
    $timestamp = strtotime($date);
    return $timestamp ? date($format, $timestamp) : 'N/A';
}

function formatDateTime($datetime)
{
    if (!$datetime) return 'N/A';
    $timestamp = strtotime($datetime);
    return $timestamp ? date('d M, Y h:i A', $timestamp) : 'N/A';
}

function timeAgo($datetime)
{
    if (!$datetime) return 'N/A';
    $timestamp = strtotime($datetime);
    if (!$timestamp) return 'N/A';

    $diff = time() - $timestamp;

    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hr ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    if ($diff < 2592000) return floor($diff / 604800) . ' weeks ago';
    if ($diff < 31536000) return floor($diff / 2592000) . ' months ago';
    return floor($diff / 31536000) . ' years ago';
}

function calculateGPA($marks, $total)
{
    if ($total <= 0) return 0;
    $percentage = ($marks / $total) * 100;
    if ($percentage >= 90) return 10.0;
    if ($percentage >= 80) return 9.0;
    if ($percentage >= 70) return 8.0;
    if ($percentage >= 60) return 7.0;
    if ($percentage >= 50) return 6.0;
    if ($percentage >= 40) return 5.0;
    if ($percentage >= 33) return 4.0;
    return 0.0;
}

function calculateCGPA($semesters_data)
{
    if (empty($semesters_data)) return 0;
    $totalPoints = 0;
    $totalCredits = 0;
    foreach ($semesters_data as $data) {
        $totalPoints += ($data['gpa'] ?? 0) * ($data['credits'] ?? 0);
        $totalCredits += $data['credits'] ?? 0;
    }
    return $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;
}

function getAttendancePercentage($present, $total)
{
    if ($total <= 0) return 0;
    return round(($present / $total) * 100, 2);
}

function generateStudentId($department_code, $year)
{
    $db = Database::getInstance();
    $yearShort = substr($year, -2);
    $prefix = $department_code . $yearShort;
    $lastStudent = $db->fetchOne(
        "SELECT student_id FROM students WHERE student_id LIKE ? ORDER BY id DESC LIMIT 1",
        [$prefix . '%']
    );
    if ($lastStudent) {
        $lastNum = (int)substr($lastStudent['student_id'], -4);
        $newNum = str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);
    } else {
        $newNum = '0001';
    }
    return $prefix . $newNum;
}

function getDepartmentName($id)
{
    $db = Database::getInstance();
    $dept = $db->fetchOne("SELECT name FROM departments WHERE id = ?", [$id]);
    return $dept ? $dept['name'] : 'Unknown Department';
}

function getSemesterName($semester)
{
    $names = [
        1 => 'Semester 1',
        2 => 'Semester 2',
        3 => 'Semester 3',
        4 => 'Semester 4',
        5 => 'Semester 5',
        6 => 'Semester 6',
        7 => 'Semester 7',
        8 => 'Semester 8',
    ];
    return $names[$semester] ?? 'Semester ' . $semester;
}

function uploadFile($file, $allowed_types, $target_dir)
{
    if (!isset($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload failed.'];
    }

    $filename = basename($file['name']);
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed_types)) {
        return ['success' => false, 'message' => 'File type not allowed. Allowed: ' . implode(', ', $allowed_types)];
    }

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    $newFilename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $target_path = rtrim($target_dir, '/\\') . DIRECTORY_SEPARATOR . $newFilename;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return ['success' => true, 'path' => $target_path, 'filename' => $newFilename];
    }

    return ['success' => false, 'message' => 'Failed to move uploaded file.'];
}

function deleteFile($file_path)
{
    if ($file_path && file_exists($file_path)) {
        return unlink($file_path);
    }
    return false;
}

function sendNotification($user_id, $user_type, $title, $message)
{
    $db = Database::getInstance();
    return $db->insert('notifications', [
        'user_id' => $user_id,
        'user_type' => $user_type,
        'title' => $title,
        'message' => $message,
        'is_read' => 0,
        'created_at' => date('Y-m-d H:i:s')
    ]);
}

function getNotifications($user_id, $user_type, $limit = 10)
{
    $db = Database::getInstance();
    return $db->fetchAll(
        "SELECT * FROM notifications WHERE user_id = ? AND user_type = ? ORDER BY created_at DESC LIMIT ?",
        [$user_id, $user_type, $limit]
    );
}

function markNotificationRead($id)
{
    $db = Database::getInstance();
    return $db->update('notifications', ['is_read' => 1], 'id = ?', [$id]);
}

function logActivity($user_id, $action, $details = '')
{
    $db = Database::getInstance();
    return $db->insert('activity_logs', [
        'user_id' => $user_id,
        'action' => $action,
        'details' => $details,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        'created_at' => date('Y-m-d H:i:s')
    ]);
}

function getSetting($key)
{
    $db = Database::getInstance();
    $setting = $db->fetchOne("SELECT value FROM settings WHERE `key` = ?", [$key]);
    return $setting ? $setting['value'] : null;
}

function updateSetting($key, $value)
{
    $db = Database::getInstance();
    $existing = $db->fetchOne("SELECT id FROM settings WHERE `key` = ?", [$key]);
    if ($existing) {
        return $db->update('settings', ['value' => $value], '`key` = ?', [$key]);
    } else {
        return $db->insert('settings', ['key' => $key, 'value' => $value]);
    }
}

function getSocialLinks()
{
    $db = Database::getInstance();
    return $db->fetchAll("SELECT * FROM social_links WHERE is_active = 1 ORDER BY display_order ASC");
}

function generateCSRF()
{
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $token;
    $_SESSION['csrf_token_time'] = time();
    return $token;
}

function verifyCSRF($token)
{
    if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
        return false;
    }
    if (time() - $_SESSION['csrf_token_time'] > 3600) {
        unset($_SESSION['csrf_token'], $_SESSION['csrf_token_time']);
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}
