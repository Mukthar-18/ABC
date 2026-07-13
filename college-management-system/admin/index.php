<?php
define('PAGE_TITLE', 'Admin Dashboard');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();

$totalStudents = $db->fetchOne("SELECT COUNT(*) as count FROM students")['count'] ?? 0;
$totalFaculty = $db->fetchOne("SELECT COUNT(*) as count FROM faculty")['count'] ?? 0;
$totalDepartments = $db->fetchOne("SELECT COUNT(*) as count FROM departments")['count'] ?? 0;
$todayAttendance = $db->fetchOne("SELECT COUNT(*) as count FROM attendance WHERE date = CURDATE() AND status = 'present'")['count'] ?? 0;
$pendingFees = $db->fetchOne("SELECT COALESCE(SUM(amount - paid_amount), 0) as total FROM fees WHERE status IN ('pending','partial')")['total'] ?? 0;
$activeNotices = $db->fetchOne("SELECT COUNT(*) as count FROM notices WHERE status = 'active'")['count'] ?? 0;
$recentStudents = $db->fetchAll("SELECT s.*, d.name as dept_name FROM students s LEFT JOIN departments d ON s.department_id = d.id ORDER BY s.id DESC LIMIT 5");
$activities = $db->fetchAll("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 10");

$studentGrowth = $db->fetchAll("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count FROM students GROUP BY month ORDER BY month ASC LIMIT 12");
$deptDistribution = $db->fetchAll("SELECT d.name, COUNT(s.id) as count FROM departments d LEFT JOIN students s ON s.department_id = d.id GROUP BY d.id, d.name");

$csrf = generateCSRF();
?>
<div class="dashboard admin-panel">
    <div class="dashboard-header">
        <h1><i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard</h1>
        <div class="header-actions">
            <a href="students.php?action=add" class="btn btn-primary btn-sm"><i class="fas fa-user-plus"></i> Add Student</a>
            <a href="faculty.php?action=add" class="btn btn-secondary btn-sm"><i class="fas fa-chalkboard-teacher"></i> Add Faculty</a>
            <a href="notices.php?action=add" class="btn btn-success btn-sm"><i class="fas fa-bullhorn"></i> Post Notice</a>
            <a href="settings.php" class="btn btn-ghost btn-sm"><i class="fas fa-cog"></i> Settings</a>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="stat-card glass-card" data-aos="fade-up" data-aos-delay="0">
            <div class="stat-icon" style="background:var(--gradient-primary)"><i class="fas fa-user-graduate"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?php echo $totalStudents; ?></div>
                <div class="stat-label">Total Students</div>
            </div>
        </div>
        <div class="stat-card glass-card" data-aos="fade-up" data-aos-delay="100">
            <div class="stat-icon" style="background:var(--gradient-secondary)"><i class="fas fa-chalkboard-teacher"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?php echo $totalFaculty; ?></div>
                <div class="stat-label">Total Faculty</div>
            </div>
        </div>
        <div class="stat-card glass-card" data-aos="fade-up" data-aos-delay="200">
            <div class="stat-icon" style="background:var(--gradient-accent)"><i class="fas fa-building"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?php echo $totalDepartments; ?></div>
                <div class="stat-label">Total Departments</div>
            </div>
        </div>
        <div class="stat-card glass-card" data-aos="fade-up" data-aos-delay="300">
            <div class="stat-icon" style="background:linear-gradient(135deg,#F59E0B,#F97316)"><i class="fas fa-calendar-check"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?php echo $todayAttendance; ?></div>
                <div class="stat-label">Today's Attendance</div>
            </div>
        </div>
        <div class="stat-card glass-card" data-aos="fade-up" data-aos-delay="400">
            <div class="stat-icon" style="background:linear-gradient(135deg,#EF4444,#DC2626)"><i class="fas fa-money-bill-wave"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?php echo number_format($pendingFees, 2); ?></div>
                <div class="stat-label">Pending Fees</div>
            </div>
        </div>
        <div class="stat-card glass-card" data-aos="fade-up" data-aos-delay="500">
            <div class="stat-icon" style="background:linear-gradient(135deg,#8B5CF6,#6366F1)"><i class="fas fa-bullhorn"></i></div>
            <div class="stat-content">
                <div class="stat-value"><?php echo $activeNotices; ?></div>
                <div class="stat-label">Active Notices</div>
            </div>
        </div>
    </div>

    <div class="dashboard-grid-2">
        <div class="glass-card chart-container">
            <h3><i class="fas fa-chart-line me-2"></i>Student Growth</h3>
            <div class="chart-area">
                <canvas data-chart="line"
                    data-labels='<?php echo json_encode(array_column($studentGrowth, 'month')); ?>'
                    data-values='<?php echo json_encode(array_map('intval', array_column($studentGrowth, 'count'))); ?>'
                    data-label="Students Enrolled"></canvas>
            </div>
        </div>
        <div class="glass-card chart-container">
            <h3><i class="fas fa-chart-pie me-2"></i>Department Distribution</h3>
            <div class="chart-area">
                <?php if (!empty($deptDistribution)): ?>
                <canvas data-chart="doughnut"
                    data-labels='<?php echo json_encode(array_column($deptDistribution, 'name')); ?>'
                    data-values='<?php echo json_encode(array_map('intval', array_column($deptDistribution, 'count'))); ?>'></canvas>
                <?php else: ?>
                <p class="text-muted text-center py-5">No data available</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="dashboard-grid-2">
        <div class="glass-card" style="padding:1.5rem">
            <h3 class="mb-3"><i class="fas fa-user-plus me-2"></i>Recent Registrations</h3>
            <?php if (!empty($recentStudents)): ?>
            <div class="data-table-wrapper">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Department</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentStudents as $s): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($s['student_id'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($s['dept_name'] ?? 'N/A'); ?></td>
                            <td><span class="badge badge-<?php echo $s['status'] === 'active' ? 'success' : ($s['status'] === 'inactive' ? 'error' : 'warning'); ?>"><?php echo htmlspecialchars(ucfirst($s['status'] ?? 'unknown')); ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-muted"><i class="fas fa-inbox fa-3x mb-3"></i><p>No recent registrations</p></div>
            <?php endif; ?>
        </div>
        <div class="glass-card" style="padding:1.5rem">
            <h3 class="mb-3"><i class="fas fa-history me-2"></i>Recent Activity</h3>
            <?php if (!empty($activities)): ?>
            <div style="max-height:400px;overflow-y:auto">
                <?php foreach ($activities as $a): ?>
                <div class="d-flex align-items-start gap-3 mb-3 pb-3" style="border-bottom:1px solid var(--border)">
                    <div class="stat-icon" style="width:36px;height:36px;font-size:0.8rem;flex-shrink:0;margin-bottom:0">
                        <i class="fas fa-circle"></i>
                    </div>
                    <div>
                        <p class="mb-0 fw-semibold"><?php echo htmlspecialchars($a['action']); ?></p>
                        <small class="text-muted"><?php echo htmlspecialchars($a['details'] ?? ''); ?></small>
                        <div class="text-muted" style="font-size:0.75rem"><?php echo formatDateTime($a['created_at']); ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-5 text-muted"><i class="fas fa-history fa-3x mb-3"></i><p>No activity recorded</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
