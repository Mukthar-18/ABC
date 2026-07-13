<?php
define('PAGE_TITLE', 'Backup & Maintenance');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();
$csrf = generateCSRF();
$errors = [];
$success = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        if ($action === 'backup') {
            $tables = [];
            $result = $db->query("SHOW TABLES");
            if ($result) {
                $r = $result->get_result();
                while ($row = $r->fetch_row()) $tables[] = $row[0];
            }
            $sql = "-- Smart College Management System Database Backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
            foreach ($tables as $table) {
                $sql .= "DROP TABLE IF EXISTS `$table`;\n";
                $create = $db->query("SHOW CREATE TABLE `$table`");
                if ($create) {
                    $c = $create->get_result()->fetch_row();
                    $sql .= $c[1] . ";\n\n";
                }
                $rows = $db->fetchAll("SELECT * FROM `$table`");
                if (!empty($rows)) {
                    $columns = array_keys($rows[0]);
                    $colList = '`' . implode('`, `', $columns) . '`';
                    foreach ($rows as $row) {
                        $values = array_map(function($v) {
                            return $v === null ? 'NULL' : "'" . str_replace("'", "\\'", $v) . "'";
                        }, array_values($row));
                        $sql .= "INSERT INTO `$table` ($colList) VALUES (" . implode(', ', $values) . ");\n";
                    }
                    $sql .= "\n";
                }
            }
            $filename = 'backup_' . date('Ymd_His') . '.sql';
            header('Content-Type: application/octet-stream');
            header("Content-Disposition: attachment; filename=$filename");
            echo $sql;
            logActivity($auth->getUserId(), 'Database backup downloaded');
            exit;
        } elseif ($action === 'clear_cache') {
            $cacheDir = __DIR__ . '/../cache';
            $cleared = 0;
            if (is_dir($cacheDir)) {
                $files = glob($cacheDir . '/*');
                foreach ($files as $f) {
                    if (is_file($f)) { unlink($f); $cleared++; }
                }
            }
            $twigCache = __DIR__ . '/../var/cache';
            if (is_dir($twigCache)) {
                $files = glob($twigCache . '/*', GLOB_ONLYDIR);
                foreach ($files as $f) {
                    array_map('unlink', glob($f . '/*.*'));
                    rmdir($f);
                    $cleared++;
                }
            }
            $success = "Cache cleared ($cleared files).";
            logActivity($auth->getUserId(), 'Cache cleared');
        } elseif ($action === 'health_check') {
            $checks = [];
            try {
                $db->query("SELECT 1");
                $checks[] = ['name' => 'Database Connection', 'status' => 'ok', 'detail' => 'Connected successfully'];
            } catch (Exception $e) {
                $checks[] = ['name' => 'Database Connection', 'status' => 'error', 'detail' => $e->getMessage()];
            }
            $uploadDirs = ['uploads/profiles','uploads/notices','uploads/materials','uploads/nptel','uploads/gallery','uploads/logo','uploads/banner','uploads/hero'];
            foreach ($uploadDirs as $dir) {
                $path = __DIR__ . '/../' . $dir;
                $checks[] = ['name' => "Directory: $dir", 'status' => is_dir($path) ? 'ok' : 'warning', 'detail' => is_dir($path) ? 'Writable' : 'Missing'];
            }
            $requiredExts = ['mysqli', 'json', 'mbstring', 'session'];
            foreach ($requiredExts as $ext) {
                $checks[] = ['name' => "Extension: $ext", 'status' => extension_loaded($ext) ? 'ok' : 'error', 'detail' => extension_loaded($ext) ? 'Loaded' : 'Missing'];
            }
            $_SESSION['health_checks'] = $checks;
            $success = 'Health check completed.';
        } elseif ($action === 'clear_logs') {
            $logFile = __DIR__ . '/../logs/activity.log';
            if (file_exists($logFile)) {
                file_put_contents($logFile, '');
                $success = 'Activity log cleared.';
            } else $errors[] = 'No log file found.';
        }
    }
}
$healthChecks = $_SESSION['health_checks'] ?? [];
unset($_SESSION['health_checks']);
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-shield-alt me-2"></i>Backup & Maintenance</h1>
    </div>
    <?php if ($errors): ?><div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="dashboard-grid">
        <div class="glass-card" style="padding:1.5rem">
            <h4><i class="fas fa-database me-2" style="color:var(--primary)"></i>Database Backup</h4>
            <p class="text-muted mb-3">Download a complete SQL dump of your database. Includes all tables and data.</p>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                <input type="hidden" name="action" value="backup">
                <button type="submit" class="btn btn-primary"><i class="fas fa-download me-2"></i>Download Backup</button>
            </form>
        </div>
        <div class="glass-card" style="padding:1.5rem">
            <h4><i class="fas fa-trash-alt me-2" style="color:var(--warning)"></i>Clear Cache</h4>
            <p class="text-muted mb-3">Remove temporary cached files to free up space and resolve issues.</p>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                <input type="hidden" name="action" value="clear_cache">
                <button type="submit" class="btn btn-warning" style="background:var(--warning);color:#fff"><i class="fas fa-broom me-2"></i>Clear Cache</button>
            </form>
        </div>
        <div class="glass-card" style="padding:1.5rem">
            <h4><i class="fas fa-heartbeat me-2" style="color:var(--success)"></i>System Health Check</h4>
            <p class="text-muted mb-3">Run diagnostics to verify your system is running properly.</p>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                <input type="hidden" name="action" value="health_check">
                <button type="submit" class="btn btn-success"><i class="fas fa-stethoscope me-2"></i>Run Check</button>
            </form>
        </div>
        <div class="glass-card" style="padding:1.5rem">
            <h4><i class="fas fa-history me-2" style="color:var(--error)"></i>Clear Activity Logs</h4>
            <p class="text-muted mb-3">Remove all recorded activity log entries.</p>
            <form method="post" onsubmit="return confirm('Clear all activity logs?')">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                <input type="hidden" name="action" value="clear_logs">
                <button type="submit" class="btn btn-error"><i class="fas fa-eraser me-2"></i>Clear Logs</button>
            </form>
        </div>
    </div>

    <?php if (!empty($healthChecks)): ?>
    <div class="glass-card mt-3" style="padding:1.5rem">
        <h4 class="mb-3"><i class="fas fa-clipboard-check me-2" style="color:var(--success)"></i>Health Check Results</h4>
        <div class="data-table-wrapper">
            <table class="data-table">
                <thead><tr><th>Item</th><th>Status</th><th>Detail</th></tr></thead>
                <tbody>
                    <?php foreach ($healthChecks as $check): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($check['name']); ?></td>
                        <td><span class="badge badge-<?php echo $check['status'] === 'ok' ? 'success' : ($check['status'] === 'warning' ? 'warning' : 'error'); ?>"><?php echo htmlspecialchars(ucfirst($check['status'])); ?></span></td>
                        <td><?php echo htmlspecialchars($check['detail']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="glass-card mt-3" style="padding:1.5rem">
        <h4 class="mb-3"><i class="fas fa-list-alt me-2"></i>Recent Activity Log</h4>
        <?php
        $logs = $db->fetchAll("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 50");
        ?>
        <?php if (!empty($logs)): ?>
        <div style="max-height:400px;overflow-y:auto">
            <table class="data-table">
                <thead><tr><th>Time</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <tr>
                        <td style="font-size:0.8rem"><?php echo formatDateTime($log['created_at']); ?></td>
                        <td><?php echo htmlspecialchars($log['action']); ?></td>
                        <td><?php echo htmlspecialchars($log['details'] ?? ''); ?></td>
                        <td style="font-size:0.8rem"><?php echo htmlspecialchars($log['ip_address'] ?? ''); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="text-muted text-center py-3">No activity logs recorded yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
