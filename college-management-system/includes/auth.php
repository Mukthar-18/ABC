<?php
/**
 * Smart College Management System - Authentication Class
 */

class Auth
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function login($email, $password, $role)
    {
        try {
            $table = '';
            $idField = '';
            $nameField = '';
            $emailField = '';
            $passField = '';
            $statusField = '';

            switch ($role) {
                case 'admin':
                    $table = 'admins';
                    $idField = 'id';
                    $nameField = 'name';
                    $emailField = 'email';
                    $passField = 'password';
                    break;
                case 'faculty':
                    $table = 'faculty';
                    $idField = 'id';
                    $nameField = 'name';
                    $emailField = 'email';
                    $passField = 'password';
                    $statusField = 'status';
                    break;
                case 'student':
                    $table = 'students';
                    $idField = 'id';
                    $nameField = 'name';
                    $emailField = 'email';
                    $passField = 'password';
                    $statusField = 'status';
                    break;
                default:
                    return ['success' => false, 'message' => 'Invalid role selected.'];
            }

            $user = $this->db->fetchOne(
                "SELECT * FROM {$table} WHERE {$emailField} = ? LIMIT 1",
                [$email]
            );

            if (!$user) {
                return ['success' => false, 'message' => 'No account found with this email.'];
            }

            if ($statusField && isset($user[$statusField]) && $user[$statusField] !== 'active') {
                return ['success' => false, 'message' => 'Your account is not active. Please contact administration.'];
            }

            if (!password_verify($password, $user[$passField])) {
                return ['success' => false, 'message' => 'Invalid password.'];
            }

            $_SESSION['user_id'] = $user[$idField];
            $_SESSION['user_role'] = $role;
            $_SESSION['user_name'] = $user[$nameField];
            $_SESSION['user_email'] = $user[$emailField];
            $_SESSION['logged_in'] = true;

            return ['success' => true, 'message' => 'Login successful.', 'role' => $role];
        } catch (Exception $e) {
            error_log('Login error: ' . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred. Please try again.'];
        }
    }

    public function logout()
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }
        session_destroy();
    }

    public function isLoggedIn()
    {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    public function getUserRole()
    {
        return $_SESSION['user_role'] ?? null;
    }

    public function getUserId()
    {
        return $_SESSION['user_id'] ?? null;
    }

    public function getUserName()
    {
        return $_SESSION['user_name'] ?? null;
    }

    public function getUserEmail()
    {
        return $_SESSION['user_email'] ?? null;
    }

    public function requireLogin()
    {
        if (!$this->isLoggedIn()) {
            header('Location: ' . SITE_URL . 'login.php');
            exit;
        }
    }

    public function requireRole($roles)
    {
        $this->requireLogin();
        $userRole = $this->getUserRole();
        if (!in_array($userRole, (array)$roles)) {
            header('HTTP/1.1 403 Forbidden');
            die('Access denied. You do not have permission to access this page.');
        }
    }

    public function hashPassword($password)
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public function verifyPassword($password, $hash)
    {
        return password_verify($password, $hash);
    }

    public function generateOTP()
    {
        return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function sendOTP($email, $otp)
    {
        $logFile = __DIR__ . '/../logs/otp.log';
        $logDir = dirname($logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[{$timestamp}] OTP sent to {$email}: {$otp}" . PHP_EOL;
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);

        return true;
    }
}
