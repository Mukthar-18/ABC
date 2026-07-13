<?php
/**
 * Smart College Management System - Main Dashboard
 */

define('PAGE_TITLE', 'Dashboard');
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$role = $auth->getUserRole();
$userId = $auth->getUserId();
$userName = $auth->getUserName();

// Time-based greeting
$hour = (int)date('H');
if ($hour < 12) $greeting = 'Good Morning';
elseif ($hour < 17) $greeting = 'Good Afternoon';
else $greeting = 'Good Evening';

$currentDate = date('l, d F Y');
$currentYear = date('Y');

// ──────────────────────────────────────────────
// STATS — computed per role
// ──────────────────────────────────────────────

// 1. Total Students
if ($role === 'admin') {
    $totalStudents = $db->fetchOne("SELECT COUNT(*) AS count FROM students WHERE status = 'active'")['count'] ?? 0;
} elseif ($role === 'faculty') {
    $fac = $db->fetchOne("SELECT department_id FROM faculty WHERE id = ?", [$userId]);
    $deptId = $fac['department_id'] ?? 0;
    $totalStudents = $db->fetchOne("SELECT COUNT(*) AS count FROM students WHERE department_id = ? AND status = 'active'", [$deptId])['count'] ?? 0;
} else {
    $totalStudents = '-';
}

// 2. Total Faculty
$totalFaculty = $db->fetchOne("SELECT COUNT(*) AS count FROM faculty WHERE status = 'active'")['count'] ?? 0;

// 3. Attendance Today
if ($role === 'admin') {
    $attRow = $db->fetchOne("SELECT COUNT(*) AS total, SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) AS present FROM attendance WHERE date = CURDATE()");
} elseif ($role === 'faculty') {
    $attRow = $db->fetchOne("SELECT COUNT(*) AS total, SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) AS present FROM attendance WHERE faculty_id = ? AND date = CURDATE()", [$userId]);
} else {
    $attRow = $db->fetchOne("SELECT COUNT(*) AS total, SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) AS present FROM attendance WHERE student_id = ?", [$userId]);
}
$attendanceToday = ($attRow && $attRow['total'] > 0) ? round(($attRow['present'] / $attRow['total']) * 100) : 0;

// 4. Average GPA
if ($role === 'admin') {
    $avgGpa = $db->fetchOne("SELECT ROUND(AVG(gpa),2) AS val FROM results WHERE gpa IS NOT NULL")['val'] ?? 0;
} elseif ($role === 'faculty') {
    $fac2 = $db->fetchOne("SELECT department_id FROM faculty WHERE id = ?", [$userId]);
    $dId = $fac2['department_id'] ?? 0;
    $avgGpa = $db->fetchOne("SELECT ROUND(AVG(r.gpa),2) AS val FROM results r JOIN students s ON r.student_id = s.id WHERE s.department_id = ? AND r.gpa IS NOT NULL", [$dId])['val'] ?? 0;
} else {
    $avgGpa = $db->fetchOne("SELECT ROUND(AVG(gpa),2) AS val FROM results WHERE student_id = ? AND gpa IS NOT NULL", [$userId])['val'] ?? 0;
}
$gpaPercent = $avgGpa > 0 ? round(($avgGpa / 10) * 100) : 0;

// 5. Fees Collection
if ($role === 'admin') {
    $feesRow = $db->fetchOne("SELECT SUM(amount) AS total, SUM(paid_amount) AS paid FROM fees");
} elseif ($role === 'student') {
    $feesRow = $db->fetchOne("SELECT SUM(amount) AS total, SUM(paid_amount) AS paid FROM fees WHERE student_id = ?", [$userId]);
} else {
    $feesRow = ['total' => 0, 'paid' => 0];
}
$feesPct = ($feesRow && $feesRow['total'] > 0) ? round(($feesRow['paid'] / $feesRow['total']) * 100) : 0;

// 6. Active Notices
$totalNotices = $db->fetchOne("SELECT COUNT(*) AS count FROM notices WHERE status = 'active'")['count'] ?? 0;

// ──────────────────────────────────────────────
// Chart data
// ──────────────────────────────────────────────

// Monthly attendance (line chart)
$monthlyAtt = $db->fetchAll(
    "SELECT MONTH(date) AS m, COUNT(*) AS total, SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) AS present
     FROM attendance WHERE YEAR(date) = ? GROUP BY m ORDER BY m", [$currentYear]
);
$attMonths = []; $attValues = [];
foreach ($monthlyAtt as $r) {
    $attMonths[] = date('M', mktime(0, 0, 0, (int)$r['m'], 1));
    $attValues[] = $r['total'] > 0 ? round(($r['present'] / $r['total']) * 100, 1) : 0;
}

// Department performance (bar chart)
$deptPerf = $db->fetchAll(
    "SELECT d.name, ROUND(AVG(r.gpa),2) AS avg_gpa
     FROM results r JOIN students s ON r.student_id = s.id
     JOIN departments d ON s.department_id = d.id
     WHERE r.gpa IS NOT NULL GROUP BY d.id, d.name ORDER BY avg_gpa DESC"
);
$deptLabels = []; $deptValues = [];
foreach ($deptPerf as $r) {
    $deptLabels[] = $r['name'];
    $deptValues[] = (float)($r['avg_gpa'] ?? 0);
}

// Department enrollment (pie chart – admin only)
$deptEnroll = [];
if ($role === 'admin') {
    $deptEnroll = $db->fetchAll(
        "SELECT d.name, COUNT(s.id) AS count FROM departments d
         LEFT JOIN students s ON d.id = s.department_id AND s.status = 'active'
         GROUP BY d.id, d.name ORDER BY count DESC"
    );
}

// ──────────────────────────────────────────────
// Admin data
// ──────────────────────────────────────────────
$recentActivity = [];
$recentRegistrations = [];
if ($role === 'admin') {
    $recentActivity = $db->fetchAll("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 5");
    $recentRegistrations = $db->fetchAll(
        "SELECT s.id, s.first_name, s.last_name, s.student_id, s.email, d.name AS department, s.created_at
         FROM students s LEFT JOIN departments d ON s.department_id = d.id
         ORDER BY s.created_at DESC LIMIT 5"
    );
}

// ──────────────────────────────────────────────
// Faculty data
// ──────────────────────────────────────────────
$todaysClasses = [];
$upcomingDeadlines = [];
$myStudentsCount = 0;
if ($role === 'faculty') {
    $todayDay = date('l');
    $todaysClasses = $db->fetchAll(
        "SELECT t.*, d.name AS department_name FROM timetable t
         LEFT JOIN departments d ON t.department_id = d.id
         WHERE t.faculty_id = ? AND t.day_of_week = ? ORDER BY t.start_time",
        [$userId, $todayDay]
    );
    $facMy = $db->fetchOne("SELECT department_id FROM faculty WHERE id = ?", [$userId]);
    if ($facMy && $facMy['department_id']) {
        $myStudentsCount = $db->fetchOne("SELECT COUNT(*) AS count FROM students WHERE department_id = ? AND status = 'active'", [$facMy['department_id']])['count'] ?? 0;
    }
    $upcomingDeadlines = $db->fetchAll(
        "SELECT * FROM notices WHERE category = 'deadline' AND status = 'active' ORDER BY created_at DESC LIMIT 3"
    );
    if (empty($upcomingDeadlines)) {
        $upcomingDeadlines = $db->fetchAll(
            "SELECT * FROM notices WHERE status = 'active' ORDER BY created_at DESC LIMIT 3"
        );
    }
}

// ──────────────────────────────────────────────
// Student data
// ──────────────────────────────────────────────
$studentTimetable = [];
$latestResults = [];
$feeStatus = [];
$upcomingEvents = [];
$studentAttPct = 0;
if ($role === 'student') {
    $todayDay = date('l');
    $stud = $db->fetchOne("SELECT department_id, semester FROM students WHERE id = ?", [$userId]);
    if ($stud && $stud['department_id']) {
        $studentTimetable = $db->fetchAll(
            "SELECT t.*, f.first_name, f.last_name FROM timetable t
             LEFT JOIN faculty f ON t.faculty_id = f.id
             WHERE t.department_id = ? AND t.semester = ? AND t.day_of_week = ?
             ORDER BY t.start_time",
            [$stud['department_id'], $stud['semester'], $todayDay]
        );
    }
    $latestResults = $db->fetchAll(
        "SELECT * FROM results WHERE student_id = ? ORDER BY exam_date DESC LIMIT 5", [$userId]
    );
    $feeStatus = $db->fetchAll(
        "SELECT * FROM fees WHERE student_id = ? ORDER BY due_date DESC LIMIT 5", [$userId]
    );
    $upcomingEvents = $db->fetchAll(
        "SELECT * FROM notices WHERE category = 'event' AND status = 'active' ORDER BY created_at DESC LIMIT 4"
    );
    $sa = $db->fetchOne("SELECT COUNT(*) AS total, SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) AS present FROM attendance WHERE student_id = ?", [$userId]);
    $studentAttPct = ($sa && $sa['total'] > 0) ? round(($sa['present'] / $sa['total']) * 100, 1) : 0;
}

// ──────────────────────────────────────────────
// Shared data
// ──────────────────────────────────────────────
$recentNotices = $db->fetchAll(
    "SELECT n.*, a.username AS posted_by_name FROM notices n
     LEFT JOIN admin_users a ON n.posted_by = a.id
     WHERE n.status = 'active' ORDER BY n.created_at DESC LIMIT 5"
);

$quickLinks = [
    ['icon' => 'fa-calendar-check', 'label' => 'Attendance',  'link' => SITE_URL . 'attendance.php'],
    ['icon' => 'fa-chart-bar',      'label' => 'Results',     'link' => SITE_URL . 'results.php'],
    ['icon' => 'fa-money-bill-wave', 'label' => 'Fees',       'link' => SITE_URL . 'fees.php'],
    ['icon' => 'fa-bullhorn',       'label' => 'Notices',     'link' => SITE_URL . 'notices.php'],
    ['icon' => 'fa-table',          'label' => 'Timetable',   'link' => SITE_URL . 'timetable.php'],
    ['icon' => 'fa-book',           'label' => 'Study Materials', 'link' => SITE_URL . 'study-materials.php'],
    ['icon' => 'fa-graduation-cap', 'label' => 'NPTEL',       'link' => SITE_URL . 'nptel.php'],
    ['icon' => 'fa-brain',          'label' => 'Focus Mode',  'link' => SITE_URL . 'focus-mode.php'],
];

// ──────────────────────────────────────────────
// Helpers
// ──────────────────────────────────────────────
function statusBadge($status) {
    $map = ['active' => 'badge-success', 'paid' => 'badge-success', 'present' => 'badge-success',
            'inactive' => 'badge-warning', 'pending' => 'badge-warning', 'late' => 'badge-warning',
            'suspended' => 'badge-error', 'partial' => 'badge-info', 'leave' => 'badge-info'];
    $class = $map[$status] ?? 'badge-primary';
    return '<span class="badge ' . $class . '">' . htmlspecialchars(ucfirst($status)) . '</span>';
}
function isCurrentClass($start, $end) {
    $now = date('H:i');
    return $now >= $start && $now <= $end;
}
?>

<div class="dashboard dashboard-page">
    <!-- ─── Page Header & Breadcrumb ─── -->
    <div class="dashboard-header">
        <div>
            <nav aria-label="breadcrumb" style="font-size:0.85rem;color:var(--text-muted);margin-bottom:0.25rem;">
                <span>Home</span> <span style="margin:0 0.4rem;">/</span> <span style="color:var(--text);font-weight:600;">Dashboard</span>
            </nav>
            <h1>Dashboard</h1>
        </div>
        <div class="header-actions">
            <span class="text-muted text-sm"><i class="far fa-calendar-alt me-1"></i><?php echo htmlspecialchars($currentDate); ?></span>
        </div>
    </div>

    <!-- ─── Welcome Section ─── -->
    <div class="glass-card p-4 mb-4" style="background:var(--gradient-primary);color:#fff;border:none;">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
            <div>
                <h2 style="font-size:1.6rem;font-weight:800;color:#fff;margin-bottom:0.25rem;">
                    <?php echo htmlspecialchars($greeting) . ', ' . htmlspecialchars($userName); ?>!
                </h2>
                <p style="color:rgba(255,255,255,0.85);margin:0;">Here's what's happening at your campus today.</p>
            </div>
            <div style="font-size:3rem;opacity:0.3;">
                <i class="fas fa-graduation-cap"></i>
            </div>
        </div>
    </div>

    <!-- ─── Stats Cards Row ─── -->
    <div class="dashboard-grid mb-4">
        <!-- Total Students -->
        <div class="stat-card glass-card hover-lift gradient-border">
            <div class="stat-icon" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value"><?php echo $totalStudents; ?></div>
                <div class="stat-label">Total Students</div>
            </div>
        </div>

        <!-- Total Faculty -->
        <div class="stat-card glass-card hover-lift gradient-border">
            <div class="stat-icon" style="background:linear-gradient(135deg,#06b6d4,#10b981);">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value"><?php echo $totalFaculty; ?></div>
                <div class="stat-label">Total Faculty</div>
            </div>
        </div>

        <!-- Attendance Today -->
        <div class="stat-card glass-card hover-lift gradient-border">
            <div class="d-flex align-items-center justify-content-between">
                <div class="stat-icon" style="background:linear-gradient(135deg,#f59e0b,#f97316);">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="progress-ring-container" style="width:56px;height:56px;">
                    <svg class="progress-ring" width="56" height="56" data-percent="<?php echo $attendanceToday; ?>">
                        <defs><linearGradient id="ringGrad1" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#f59e0b"/><stop offset="100%" stop-color="#f97316"/>
                        </linearGradient></defs>
                        <circle class="ring-bg" cx="28" cy="28" r="22" stroke-width="5"/>
                        <circle class="ring-fill" cx="28" cy="28" r="22" stroke-width="5" stroke="url(#ringGrad1)"
                                style="stroke-dasharray:138.23;stroke-dashoffset:138.23;"/>
                    </svg>
                    <span class="ring-text" style="font-size:0.75rem;top:50%;left:50%;transform:translate(-50%,-50%);position:absolute;font-weight:700;"><?php echo $attendanceToday; ?>%</span>
                </div>
            </div>
            <div class="stat-content mt-2">
                <div class="stat-label">Attendance Today</div>
            </div>
        </div>

        <!-- Average GPA -->
        <div class="stat-card glass-card hover-lift gradient-border">
            <div class="d-flex align-items-center justify-content-between">
                <div class="stat-icon" style="background:linear-gradient(135deg,#3b82f6,#6366f1);">
                    <i class="fas fa-star"></i>
                </div>
                <div class="progress-ring-container" style="width:56px;height:56px;">
                    <svg class="progress-ring" width="56" height="56" data-percent="<?php echo $gpaPercent; ?>">
                        <defs><linearGradient id="ringGrad2" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#3b82f6"/><stop offset="100%" stop-color="#6366f1"/>
                        </linearGradient></defs>
                        <circle class="ring-bg" cx="28" cy="28" r="22" stroke-width="5"/>
                        <circle class="ring-fill" cx="28" cy="28" r="22" stroke-width="5" stroke="url(#ringGrad2)"
                                style="stroke-dasharray:138.23;stroke-dashoffset:138.23;"/>
                    </svg>
                    <span class="ring-text" style="font-size:0.75rem;top:50%;left:50%;transform:translate(-50%,-50%);position:absolute;font-weight:700;"><?php echo $avgGpa; ?></span>
                </div>
            </div>
            <div class="stat-content mt-2">
                <div class="stat-label">Average GPA</div>
            </div>
        </div>

        <!-- Fees Collection -->
        <div class="stat-card glass-card hover-lift gradient-border">
            <div class="d-flex align-items-center justify-content-between">
                <div class="stat-icon" style="background:linear-gradient(135deg,#10b981,#059669);">
                    <i class="fas fa-coins"></i>
                </div>
                <div class="progress-ring-container" style="width:56px;height:56px;">
                    <svg class="progress-ring" width="56" height="56" data-percent="<?php echo $feesPct; ?>">
                        <defs><linearGradient id="ringGrad3" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#10b981"/><stop offset="100%" stop-color="#059669"/>
                        </linearGradient></defs>
                        <circle class="ring-bg" cx="28" cy="28" r="22" stroke-width="5"/>
                        <circle class="ring-fill" cx="28" cy="28" r="22" stroke-width="5" stroke="url(#ringGrad3)"
                                style="stroke-dasharray:138.23;stroke-dashoffset:138.23;"/>
                    </svg>
                    <span class="ring-text" style="font-size:0.75rem;top:50%;left:50%;transform:translate(-50%,-50%);position:absolute;font-weight:700;"><?php echo $feesPct; ?>%</span>
                </div>
            </div>
            <div class="stat-content mt-2">
                <div class="stat-label">Fees Collection</div>
            </div>
        </div>

        <!-- Active Notices -->
        <div class="stat-card glass-card hover-lift gradient-border">
            <div class="stat-icon" style="background:linear-gradient(135deg,#ef4444,#f97316);">
                <i class="fas fa-bullhorn"></i>
            </div>
            <div class="stat-content">
                <div class="stat-value"><?php echo $totalNotices; ?></div>
                <div class="stat-label">Active Notices</div>
            </div>
        </div>
    </div>

    <!-- ────────────────────────────────────────────── -->
    <!-- ROLE-SPECIFIC CONTENT                           -->
    <!-- ────────────────────────────────────────────── -->

    <?php if ($role === 'admin'): ?>
    <!-- ═══ ADMIN SECTION ═══ -->
    <div class="row g-3 mb-4">
        <!-- Quick Actions -->
        <div class="col-12">
            <div class="glass-card p-3">
                <h5 class="font-bold mb-3"><i class="fas fa-bolt text-primary me-2"></i>Quick Actions</h5>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?php echo SITE_URL; ?>admin/add-student.php" class="btn btn-primary btn-sm"><i class="fas fa-user-plus me-1"></i>Add Student</a>
                    <a href="<?php echo SITE_URL; ?>admin/add-faculty.php" class="btn btn-secondary btn-sm"><i class="fas fa-chalkboard-teacher me-1"></i>Add Faculty</a>
                    <a href="<?php echo SITE_URL; ?>admin/post-notice.php" class="btn btn-success btn-sm"><i class="fas fa-bullhorn me-1"></i>Post Notice</a>
                    <a href="<?php echo SITE_URL; ?>admin/timetable.php" class="btn btn-info btn-sm" style="color:#fff;"><i class="fas fa-table me-1"></i>Manage Timetable</a>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="col-lg-6">
            <div class="glass-card p-3" style="height:100%;">
                <h5 class="font-bold mb-3"><i class="fas fa-chart-line text-primary me-2"></i>Monthly Attendance Trend</h5>
                <div style="height:260px;">
                    <canvas data-chart="line"
                            data-labels='<?php echo json_encode($attMonths); ?>'
                            data-values='<?php echo json_encode($attValues); ?>'
                            data-label="Attendance %"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="glass-card p-3" style="height:100%;">
                <h5 class="font-bold mb-3"><i class="fas fa-chart-pie text-primary me-2"></i>Department Enrollment</h5>
                <div style="height:260px;">
                    <?php if (!empty($deptEnroll)): ?>
                    <canvas data-chart="doughnut"
                            data-labels='<?php echo json_encode(array_column($deptEnroll, 'name')); ?>'
                            data-values='<?php echo json_encode(array_column($deptEnroll, 'count')); ?>'></canvas>
                    <?php else: ?>
                    <div class="empty-state" style="padding:2rem;"><div class="empty-icon"><i class="fas fa-chart-pie"></i></div><h6>No enrollment data</h6></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="col-lg-6">
            <div class="glass-card p-3" style="height:100%;">
                <h5 class="font-bold mb-3"><i class="fas fa-clock text-primary me-2"></i>Recent Activity</h5>
                <?php if (!empty($recentActivity)): ?>
                <ul style="list-style:none;padding:0;margin:0;">
                    <?php foreach ($recentActivity as $act): ?>
                    <li style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.6rem 0;border-bottom:1px solid var(--border);">
                        <div style="width:32px;height:32px;border-radius:50%;background:var(--info-bg);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--info);">
                            <i class="fas fa-circle" style="font-size:0.5rem;"></i>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:0.9rem;font-weight:500;color:var(--text);"><?php echo htmlspecialchars($act['action'] ?? 'Action'); ?></div>
                            <div style="font-size:0.75rem;color:var(--text-muted);"><?php echo htmlspecialchars($act['details'] ?? ''); ?></div>
                        </div>
                        <span style="font-size:0.7rem;color:var(--text-muted);white-space:nowrap;"><?php echo timeAgo($act['created_at'] ?? ''); ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-clock"></i></div><h6>No recent activity</h6><p>Activity will appear here as actions are performed.</p></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Registrations -->
        <div class="col-lg-6">
            <div class="glass-card p-3" style="height:100%;">
                <h5 class="font-bold mb-3"><i class="fas fa-user-plus text-primary me-2"></i>Recent Registrations</h5>
                <?php if (!empty($recentRegistrations)): ?>
                <div class="data-table-wrapper" style="border:none;box-shadow:none;background:transparent;">
                    <table class="data-table" style="font-size:0.85rem;">
                        <thead><tr><th>ID</th><th>Name</th><th>Dept</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php foreach ($recentRegistrations as $reg): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($reg['student_id'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars(($reg['first_name'] ?? '') . ' ' . ($reg['last_name'] ?? '')); ?></td>
                                <td><?php echo htmlspecialchars($reg['department'] ?? 'N/A'); ?></td>
                                <td><?php echo formatDate($reg['created_at'] ?? ''); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-user-plus"></i></div><h6>No recent registrations</h6></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php elseif ($role === 'faculty'): ?>
    <!-- ═══ FACULTY SECTION ═══ -->
    <div class="row g-3 mb-4">
        <!-- Today's Classes -->
        <div class="col-lg-7">
            <div class="glass-card p-3" style="height:100%;">
                <h5 class="font-bold mb-3"><i class="fas fa-clock text-primary me-2"></i>Today's Classes</h5>
                <?php if (!empty($todaysClasses)): ?>
                <div style="position:relative;padding-left:2rem;">
                    <?php foreach ($todaysClasses as $i => $cls):
                        $isCurrent = isCurrentClass($cls['start_time'], $cls['end_time']);
                    ?>
                    <div style="position:relative;padding:0.75rem 0 0.75rem 1.25rem;border-left:2px solid <?php echo $isCurrent ? 'var(--primary)' : 'var(--border)'; ?>;margin-bottom:0.25rem;<?php echo $isCurrent ? 'background:var(--info-bg);border-radius:var(--radius-md);box-shadow:var(--shadow-glow);' : ''; ?>">
                        <div style="position:absolute;left:-8px;top:1rem;width:14px;height:14px;border-radius:50%;background:<?php echo $isCurrent ? 'var(--primary)' : 'var(--bg-card-solid)'; ?>;border:2px solid <?php echo $isCurrent ? 'var(--primary)' : 'var(--border)'; ?>;"></div>
                        <div style="font-weight:600;font-size:0.95rem;color:var(--text);"><?php echo htmlspecialchars($cls['subject'] ?? 'Class'); ?></div>
                        <div style="font-size:0.8rem;color:var(--text-muted);">
                            <?php echo date('h:i A', strtotime($cls['start_time'])); ?> – <?php echo date('h:i A', strtotime($cls['end_time'])); ?>
                            <?php if (!empty($cls['room'])): ?> &middot; Room <?php echo htmlspecialchars($cls['room']); ?><?php endif; ?>
                            <?php if (!empty($cls['department_name'])): ?> &middot; <?php echo htmlspecialchars($cls['department_name']); ?><?php endif; ?>
                            <?php if ($isCurrent): ?><span class="badge badge-primary ms-2" style="animation:pulse 2s infinite;">Live</span><?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-calendar-day"></i></div><h6>No classes today</h6></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-5">
            <!-- Quick Stats & Actions -->
            <div class="glass-card p-3 mb-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="font-bold">My Students</span>
                    <span style="font-size:1.5rem;font-weight:800;color:var(--primary);"><?php echo $myStudentsCount; ?></span>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="<?php echo SITE_URL; ?>attendance.php" class="btn btn-primary btn-sm flex-grow-1"><i class="fas fa-calendar-check me-1"></i>Take Attendance</a>
                    <a href="<?php echo SITE_URL; ?>results.php" class="btn btn-success btn-sm flex-grow-1"><i class="fas fa-upload me-1"></i>Submit Results</a>
                </div>
            </div>
            <!-- Upcoming Deadlines -->
            <div class="glass-card p-3">
                <h5 class="font-bold mb-3"><i class="fas fa-hourglass-half text-warning me-2"></i>Upcoming Deadlines</h5>
                <?php if (!empty($upcomingDeadlines)): ?>
                <ul style="list-style:none;padding:0;margin:0;">
                    <?php foreach ($upcomingDeadlines as $dl): ?>
                    <li style="padding:0.5rem 0;border-bottom:1px solid var(--border);font-size:0.85rem;">
                        <div style="font-weight:600;color:var(--text);"><?php echo htmlspecialchars($dl['title']); ?></div>
                        <div style="font-size:0.75rem;color:var(--text-muted);"><?php echo timeAgo($dl['created_at'] ?? ''); ?></div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <p class="text-muted text-sm mb-0">No upcoming deadlines</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php elseif ($role === 'student'): ?>
    <!-- ═══ STUDENT SECTION ═══ -->
    <div class="row g-3 mb-4">
        <!-- Today's Timetable -->
        <div class="col-lg-7">
            <div class="glass-card p-3" style="height:100%;">
                <h5 class="font-bold mb-3"><i class="fas fa-table text-primary me-2"></i>Today's Timetable</h5>
                <?php if (!empty($studentTimetable)): ?>
                <div style="position:relative;padding-left:2rem;">
                    <?php foreach ($studentTimetable as $i => $cls):
                        $isCurrent = isCurrentClass($cls['start_time'], $cls['end_time']);
                    ?>
                    <div style="position:relative;padding:0.75rem 0 0.75rem 1.25rem;border-left:2px solid <?php echo $isCurrent ? 'var(--primary)' : 'var(--border)'; ?>;margin-bottom:0.25rem;<?php echo $isCurrent ? 'background:var(--info-bg);border-radius:var(--radius-md);box-shadow:var(--shadow-glow);' : ''; ?>">
                        <div style="position:absolute;left:-8px;top:1rem;width:14px;height:14px;border-radius:50%;background:<?php echo $isCurrent ? 'var(--primary)' : 'var(--bg-card-solid)'; ?>;border:2px solid <?php echo $isCurrent ? 'var(--primary)' : 'var(--border)'; ?>;animation:<?php echo $isCurrent ? 'pulse 2s infinite' : 'none'; ?>;"></div>
                        <div style="font-weight:600;font-size:0.95rem;color:var(--text);"><?php echo htmlspecialchars($cls['subject'] ?? 'Class'); ?></div>
                        <div style="font-size:0.8rem;color:var(--text-muted);">
                            <?php echo date('h:i A', strtotime($cls['start_time'])); ?> – <?php echo date('h:i A', strtotime($cls['end_time'])); ?>
                            <?php if (!empty($cls['room'])): ?> &middot; Room <?php echo htmlspecialchars($cls['room']); ?><?php endif; ?>
                            <?php if (!empty($cls['first_name'])): ?> &middot; <?php echo htmlspecialchars($cls['first_name'] . ' ' . ($cls['last_name'] ?? '')); ?><?php endif; ?>
                            <?php if ($isCurrent): ?><span class="badge badge-primary ms-2" style="animation:pulse 2s infinite;">Now</span><?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-calendar-day"></i></div><h6>No classes scheduled today</h6></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-5">
            <!-- Attendance & GPA -->
            <div class="glass-card p-3 mb-3">
                <div class="row g-2">
                    <div class="col-6 text-center">
                        <div class="progress-ring-container d-inline-flex" style="width:80px;height:80px;">
                            <svg class="progress-ring" width="80" height="80" data-percent="<?php echo $studentAttPct; ?>">
                                <defs><linearGradient id="ringSt" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#10b981"/><stop offset="100%" stop-color="#3b82f6"/>
                                </linearGradient></defs>
                                <circle class="ring-bg" cx="40" cy="40" r="32" stroke-width="6"/>
                                <circle class="ring-fill" cx="40" cy="40" r="32" stroke-width="6" stroke="url(#ringSt)"
                                        style="stroke-dasharray:201.06;stroke-dashoffset:201.06;"/>
                            </svg>
                            <span class="ring-text" style="font-size:1rem;font-weight:700;"><?php echo $studentAttPct; ?>%</span>
                        </div>
                        <div class="stat-label mt-1">Attendance</div>
                    </div>
                    <div class="col-6 text-center">
                        <div style="width:80px;height:80px;border-radius:50%;background:var(--gradient-primary);display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:1.5rem;font-weight:800;"><?php echo $avgGpa; ?></div>
                        <div class="stat-label mt-1">GPA</div>
                    </div>
                </div>
            </div>
            <!-- Fee Status -->
            <div class="glass-card p-3">
                <h5 class="font-bold mb-3"><i class="fas fa-money-bill-wave text-success me-2"></i>Fee Status</h5>
                <?php if (!empty($feeStatus)): ?>
                <ul style="list-style:none;padding:0;margin:0;">
                    <?php foreach ($feeStatus as $fee): ?>
                    <li style="display:flex;justify-content:space-between;align-items:center;padding:0.5rem 0;border-bottom:1px solid var(--border);font-size:0.85rem;">
                        <span style="color:var(--text);"><?php echo htmlspecialchars($fee['academic_year'] ?? 'N/A'); ?> <?php echo htmlspecialchars(getSemesterName($fee['semester'] ?? '')); ?></span>
                        <span><?php echo statusBadge($fee['status'] ?? 'pending'); ?></span>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <p class="text-muted text-sm mb-0">No fee records found</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ────────────────────────────────────────────── -->
    <!-- CHARTS SECTION (two side-by-side glass cards)   -->
    <!-- ────────────────────────────────────────────── -->
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="glass-card p-3" style="height:100%;">
                <h5 class="font-bold mb-3"><i class="fas fa-chart-line text-primary me-2"></i>Attendance Overview (<?php echo $currentYear; ?>)</h5>
                <div style="height:280px;">
                    <?php if (!empty($attMonths)): ?>
                    <canvas data-chart="line"
                            data-labels='<?php echo json_encode($attMonths); ?>'
                            data-values='<?php echo json_encode($attValues); ?>'
                            data-label="Attendance %"></canvas>
                    <?php else: ?>
                    <div class="empty-state"><div class="empty-icon"><i class="fas fa-chart-line"></i></div><h6>No attendance data yet</h6></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="glass-card p-3" style="height:100%;">
                <h5 class="font-bold mb-3"><i class="fas fa-chart-bar text-primary me-2"></i>Department Performance (Avg GPA)</h5>
                <div style="height:280px;">
                    <?php if (!empty($deptLabels)): ?>
                    <canvas data-chart="bar"
                            data-labels='<?php echo json_encode($deptLabels); ?>'
                            data-values='<?php echo json_encode($deptValues); ?>'
                            data-label="Avg GPA"></canvas>
                    <?php else: ?>
                    <div class="empty-state"><div class="empty-icon"><i class="fas fa-chart-bar"></i></div><h6>No GPA data available</h6></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ────────────────────────────────────────────── -->
    <!-- RECENT NOTICES – scrolling notice board         -->
    <!-- ────────────────────────────────────────────── -->
    <div class="glass-card p-3 mb-4" style="overflow:hidden;">
        <h5 class="font-bold mb-3"><i class="fas fa-bullhorn text-danger me-2"></i>Recent Notices</h5>
        <?php if (!empty($recentNotices)): ?>
        <div class="notice-scroll" style="max-height:200px;overflow-y:auto;padding-right:0.5rem;">
            <?php foreach ($recentNotices as $notice): ?>
            <div style="padding:0.75rem 1rem;border-left:3px solid var(--primary);margin-bottom:0.75rem;background:var(--bg-alt);border-radius:0 var(--radius-sm) var(--radius-sm) 0;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:0.5rem;">
                    <div>
                        <strong style="color:var(--text);"><?php echo htmlspecialchars($notice['title']); ?></strong>
                        <?php if (!empty($notice['category'])): ?>
                        <span class="badge badge-info ms-1"><?php echo htmlspecialchars($notice['category']); ?></span>
                        <?php endif; ?>
                    </div>
                    <span style="font-size:0.7rem;color:var(--text-muted);white-space:nowrap;"><?php echo timeAgo($notice['created_at'] ?? ''); ?></span>
                </div>
                <p style="font-size:0.85rem;color:var(--text-secondary);margin:0.25rem 0 0 0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?php echo htmlspecialchars($notice['content']); ?></p>
                <?php if (!empty($notice['posted_by_name'])): ?>
                <small style="color:var(--text-muted);font-size:0.7rem;">Posted by <?php echo htmlspecialchars($notice['posted_by_name']); ?></small>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state"><div class="empty-icon"><i class="fas fa-bullhorn"></i></div><h6>No notices yet</h6><p>Notices will appear here when posted.</p></div>
        <?php endif; ?>
    </div>

    <!-- ────────────────────────────────────────────── -->
    <!-- QUICK LINKS GRID                                -->
    <!-- ────────────────────────────────────────────── -->
    <div class="glass-card p-3 mb-4">
        <h5 class="font-bold mb-3"><i class="fas fa-link text-primary me-2"></i>Quick Links</h5>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:0.75rem;">
            <?php foreach ($quickLinks as $link): ?>
            <a href="<?php echo $link['link']; ?>"
               class="hover-lift"
               style="display:flex;flex-direction:column;align-items:center;gap:0.5rem;padding:1rem 0.75rem;background:var(--bg-alt);border-radius:var(--radius-md);text-decoration:none;transition:all var(--transition-base);text-align:center;">
                <div style="width:42px;height:42px;border-radius:var(--radius-md);background:var(--gradient-primary);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.1rem;">
                    <i class="fas <?php echo $link['icon']; ?>"></i>
                </div>
                <span style="font-size:0.8rem;font-weight:600;color:var(--text);"><?php echo htmlspecialchars($link['label']); ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- SVG filters for progress rings -->
    <svg style="position:absolute;width:0;height:0;overflow:hidden;" aria-hidden="true">
        <defs>
            <linearGradient id="ringGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#2563EB"/><stop offset="100%" stop-color="#06B6D4"/>
            </linearGradient>
        </defs>
    </svg>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
