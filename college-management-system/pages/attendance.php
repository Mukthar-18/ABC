<?php
define('PAGE_TITLE', 'Attendance Management');
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$role = $auth->getUserRole();
$userId = $auth->getUserId();

$selectedSubject = $_GET['subject'] ?? '';
$selectedSemester = $_GET['semester'] ?? '';
$selectedDept = $_GET['department'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$search = $_GET['search'] ?? '';

$subjects = $db->fetchAll("SELECT DISTINCT subject FROM attendance WHERE subject IS NOT NULL AND subject != '' ORDER BY subject");
$semesters = range(1, 8);

if ($role === 'admin') {
    $departments = $db->fetchAll("SELECT * FROM departments ORDER BY name");
    $studentList = [];
    $where = "WHERE 1=1";
    $params = [];
    if ($selectedDept) { $where .= " AND s.department_id = ?"; $params[] = (int)$selectedDept; }
    if ($selectedSemester) { $where .= " AND s.semester = ?"; $params[] = (int)$selectedSemester; }
    if ($search) { $where .= " AND (s.first_name LIKE ? OR s.last_name LIKE ? OR s.student_id LIKE ?)"; $s = "%$search%"; $params[] = $s; $params[] = $s; $params[] = $s; }
    $studentList = $db->fetchAll("SELECT s.id, s.first_name, s.last_name, s.student_id, d.name AS dept_name FROM students s LEFT JOIN departments d ON s.department_id = d.id $where ORDER BY s.first_name", $params);
} elseif ($role === 'faculty') {
    $fac = $db->fetchOne("SELECT department_id FROM faculty WHERE id = ?", [$userId]);
    $deptId = $fac['department_id'] ?? 0;
    $departments = $db->fetchAll("SELECT * FROM departments WHERE id = ? ORDER BY name", [$deptId]);
    $studentList = $db->fetchAll("SELECT s.id, s.first_name, s.last_name, s.student_id FROM students s WHERE s.department_id = ? AND s.status = 'active' ORDER BY s.first_name", [$deptId]);
    $mySubjects = $db->fetchAll("SELECT DISTINCT t.subject FROM timetable t WHERE t.faculty_id = ? AND t.subject IS NOT NULL AND t.subject != '' ORDER BY t.subject", [$userId]);
    if (empty($mySubjects)) {
        $mySubjects = $db->fetchAll("SELECT DISTINCT subject FROM attendance WHERE faculty_id = ? AND subject IS NOT NULL AND subject != '' ORDER BY subject", [$userId]);
    }
    $subjects = $mySubjects;
}
?>
<div class="module-page">
    <div class="page-header">
        <div>
            <nav aria-label="breadcrumb" style="font-size:0.85rem;color:var(--text-muted);margin-bottom:0.25rem;">
                <span>Home</span> <span style="margin:0 0.4rem;">/</span> <span style="color:var(--text);font-weight:600;">Attendance</span>
            </nav>
            <h1>Attendance Management</h1>
        </div>
        <div class="page-actions">
            <button class="btn btn-primary btn-sm" onclick="exportAttendance()"><i class="fas fa-download me-1"></i>Download Report</button>
        </div>
    </div>

    <ul class="nav nav-tabs mb-4" id="attendanceTabs" role="tablist" style="border-bottom:1px solid var(--border);">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="daily-tab" data-bs-toggle="tab" data-bs-target="#daily" type="button" role="tab" style="color:var(--text);font-weight:600;border:none;border-bottom:2px solid transparent;background:transparent;padding:0.75rem 1.25rem;" onmouseover="this.style.borderBottomColor='var(--primary)'" onmouseout="this.style.borderBottomColor='transparent'">
                <i class="fas fa-calendar-day me-1"></i> Daily Attendance
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="monthly-tab" data-bs-toggle="tab" data-bs-target="#monthly" type="button" role="tab" style="color:var(--text);font-weight:600;border:none;border-bottom:2px solid transparent;background:transparent;padding:0.75rem 1.25rem;" onmouseover="this.style.borderBottomColor='var(--primary)'" onmouseout="this.style.borderBottomColor='transparent'">
                <i class="fas fa-calendar-alt me-1"></i> Monthly Attendance
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="report-tab" data-bs-toggle="tab" data-bs-target="#report" type="button" role="tab" style="color:var(--text);font-weight:600;border:none;border-bottom:2px solid transparent;background:transparent;padding:0.75rem 1.25rem;" onmouseover="this.style.borderBottomColor='var(--primary)'" onmouseout="this.style.borderBottomColor='transparent'">
                <i class="fas fa-chart-bar me-1"></i> Attendance Report
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="daily" role="tabpanel">
            <?php if ($role === 'faculty'): ?>
            <div class="glass-card p-4 mb-4">
                <h5 class="font-bold mb-3"><i class="fas fa-pen me-2 text-primary"></i>Mark Attendance</h5>
                <form method="POST" action="<?php echo SITE_URL; ?>api/mark-attendance.php" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Subject</label>
                            <select name="subject" class="form-input" required>
                                <option value="">Select Subject</option>
                                <?php foreach ($subjects as $s): ?>
                                <option value="<?php echo htmlspecialchars($s['subject']); ?>"><?php echo htmlspecialchars($s['subject']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date</label>
                            <input type="date" name="date" class="form-input" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Semester</label>
                            <select name="semester" class="form-input">
                                <option value="">All Semesters</option>
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo $i == 1 ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <?php if (!empty($studentList)): ?>
                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Student ID</th>
                                    <th>Name</th>
                                    <th class="text-center">Present</th>
                                    <th class="text-center">Absent</th>
                                    <th class="text-center">Late</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($studentList as $i => $s): ?>
                                <tr class="searchable-item">
                                    <td><?php echo $i + 1; ?></td>
                                    <td><?php echo htmlspecialchars($s['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></td>
                                    <td class="text-center">
                                        <input type="radio" name="status[<?php echo $s['id']; ?>]" value="present" checked style="accent-color:var(--success);width:18px;height:18px;cursor:pointer;">
                                    </td>
                                    <td class="text-center">
                                        <input type="radio" name="status[<?php echo $s['id']; ?>]" value="absent" style="accent-color:var(--error);width:18px;height:18px;cursor:pointer;">
                                    </td>
                                    <td class="text-center">
                                        <input type="radio" name="status[<?php echo $s['id']; ?>]" value="late" style="accent-color:var(--warning);width:18px;height:18px;cursor:pointer;">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-save me-1"></i>Submit Attendance</button>
                    <?php else: ?>
                    <div class="empty-state"><div class="empty-icon"><i class="fas fa-users"></i></div><h6>No students found</h6><p>No students assigned to your department.</p></div>
                    <?php endif; ?>
                </form>
            </div>
            <?php elseif ($role === 'student'): ?>
            <?php
            $attendance = $db->fetchAll(
                "SELECT a.*, s.name AS sub_name FROM attendance a LEFT JOIN (SELECT DISTINCT subject, name FROM subjects) s ON a.subject = s.name WHERE a.student_id = ? ORDER BY a.date DESC LIMIT 60",
                [$userId]
            );
            $attStats = $db->fetchOne(
                "SELECT COUNT(*) AS total, SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) AS present, SUM(CASE WHEN status='absent' THEN 1 ELSE 0 END) AS absent, SUM(CASE WHEN status='late' THEN 1 ELSE 0 END) AS late, SUM(CASE WHEN status='leave' THEN 1 ELSE 0 END) AS `leave` FROM attendance WHERE student_id = ?",
                [$userId]
            );
            $total = $attStats['total'] ?? 0;
            $present = $attStats['present'] ?? 0;
            $pct = $total > 0 ? round(($present / $total) * 100, 1) : 0;
            $circumference = 283;
            $offset = $circumference - ($pct / 100) * $circumference;
            ?>
            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="glass-card p-4 text-center">
                        <h6 class="text-muted mb-3">Overall Attendance</h6>
                        <div class="progress-ring-container d-inline-flex" style="width:120px;height:120px;">
                            <svg class="progress-ring" width="120" height="120">
                                <defs><linearGradient id="attRingGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#10b981"/><stop offset="100%" stop-color="#3b82f6"/>
                                </linearGradient></defs>
                                <circle class="ring-bg" cx="60" cy="60" r="45" stroke-width="8"/>
                                <circle class="ring-fill" cx="60" cy="60" r="45" stroke-width="8" stroke="url(#attRingGrad)"
                                        style="stroke-dasharray:<?php echo $circumference; ?>;stroke-dashoffset:<?php echo $offset; ?>;transition:stroke-dashoffset 1.5s ease;"/>
                            </svg>
                            <span class="ring-text" style="font-size:1.5rem;font-weight:800;"><?php echo $pct; ?>%</span>
                        </div>
                        <div class="d-flex justify-content-center gap-3 mt-3">
                            <div><span class="badge badge-success">Present: <?php echo $present; ?></span></div>
                            <div><span class="badge badge-error">Absent: <?php echo ($attStats['absent'] ?? 0); ?></span></div>
                            <div><span class="badge badge-warning">Late: <?php echo ($attStats['late'] ?? 0); ?></span></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="glass-card p-4">
                        <h5 class="font-bold mb-3"><i class="fas fa-list me-2 text-primary"></i>Recent Records</h5>
                        <?php if (!empty($attendance)): ?>
                        <div class="data-table-wrapper" style="border:none;box-shadow:none;background:transparent;">
                            <table class="data-table">
                                <thead><tr><th>Date</th><th>Subject</th><th>Status</th></tr></thead>
                                <tbody>
                                    <?php foreach ($attendance as $a): ?>
                                    <tr>
                                        <td data-label="Date"><?php echo formatDate($a['date']); ?></td>
                                        <td data-label="Subject"><?php echo htmlspecialchars($a['subject'] ?? 'N/A'); ?></td>
                                        <td data-label="Status">
                                            <span class="badge <?php
                                                $m = ['present'=>'badge-success','absent'=>'badge-error','late'=>'badge-warning','leave'=>'badge-info'];
                                                echo $m[$a['status']] ?? 'badge-primary';
                                            ?>"><?php echo htmlspecialchars(ucfirst($a['status'])); ?></span>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="empty-state"><div class="empty-icon"><i class="fas fa-calendar-check"></i></div><h6>No attendance records</h6></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php elseif ($role === 'admin'): ?>
            <div class="filter-bar glass-card mb-4">
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" class="search-input" placeholder="Search students..." data-target="studentTable" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <select class="filter-select" id="deptFilter" onchange="filterAttendance()">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $d): ?>
                    <option value="<?php echo $d['id']; ?>" <?php echo $selectedDept == $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <select class="filter-select" id="semFilter" onchange="filterAttendance()">
                    <option value="">All Semesters</option>
                    <?php foreach ($semesters as $s): ?>
                    <option value="<?php echo $s; ?>" <?php echo $selectedSemester == $s ? 'selected' : ''; ?>>Semester <?php echo $s; ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="date" class="form-input" style="width:auto;padding:0.6rem 1rem;" id="dateFrom" value="<?php echo $dateFrom; ?>" onchange="filterAttendance()">
                <input type="date" class="form-input" style="width:auto;padding:0.6rem 1rem;" id="dateTo" value="<?php echo $dateTo; ?>" onchange="filterAttendance()">
                <a href="<?php echo SITE_URL; ?>pages/attendance.php" class="btn btn-ghost btn-sm"><i class="fas fa-redo me-1"></i>Reset</a>
            </div>
            <div class="glass-card p-4">
                <h5 class="font-bold mb-3"><i class="fas fa-users me-2 text-primary"></i>Student Attendance Overview</h5>
                <?php if (!empty($studentList)): ?>
                <div class="data-table-wrapper" id="studentTable">
                    <table class="data-table">
                        <thead><tr><th>ID</th><th>Name</th><th>Department</th><th>Present</th><th>Absent</th><th>%</th></tr></thead>
                        <tbody>
                            <?php foreach ($studentList as $s):
                                $stats = $db->fetchOne("SELECT COUNT(*) AS total, SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) AS present FROM attendance WHERE student_id = ?", [$s['id']]);
                                $t = $stats['total'] ?? 0; $p = $stats['present'] ?? 0; $pc = $t > 0 ? round(($p/$t)*100,1) : 0;
                            ?>
                            <tr class="searchable-item">
                                <td data-label="ID"><?php echo htmlspecialchars($s['student_id']); ?></td>
                                <td data-label="Name"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></td>
                                <td data-label="Dept"><?php echo htmlspecialchars($s['dept_name'] ?? 'N/A'); ?></td>
                                <td data-label="Present"><?php echo $p; ?></td>
                                <td data-label="Absent"><?php echo $t - $p; ?></td>
                                <td data-label="%">
                                    <div class="d-flex align-items-center gap-2">
                                        <div style="flex:1;height:6px;background:var(--bg-alt);border-radius:3px;overflow:hidden;">
                                            <div style="width:<?php echo $pc; ?>%;height:100%;background:<?php echo $pc >= 75 ? 'var(--success)' : ($pc >= 50 ? 'var(--warning)' : 'var(--error)'); ?>;border-radius:3px;transition:width 1s ease;"></div>
                                        </div>
                                        <span style="font-size:0.85rem;font-weight:600;"><?php echo $pc; ?>%</span>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-users"></i></div><h6>No students found</h6></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="monthly" role="tabpanel">
            <div class="glass-card p-4">
                <h5 class="font-bold mb-3"><i class="fas fa-calendar-alt me-2 text-primary"></i>Monthly Attendance Summary</h5>
                <?php
                $year = date('Y');
                $monthlyData = [];
                if ($role === 'admin') {
                    $monthlyData = $db->fetchAll(
                        "SELECT MONTH(date) AS m, YEAR(date) AS y, COUNT(*) AS total, SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) AS present FROM attendance WHERE YEAR(date) = ? GROUP BY y, m ORDER BY y, m",
                        [$year]
                    );
                } elseif ($role === 'faculty') {
                    $monthlyData = $db->fetchAll(
                        "SELECT MONTH(date) AS m, YEAR(date) AS y, COUNT(*) AS total, SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) AS present FROM attendance WHERE faculty_id = ? AND YEAR(date) = ? GROUP BY y, m ORDER BY y, m",
                        [$userId, $year]
                    );
                } else {
                    $monthlyData = $db->fetchAll(
                        "SELECT MONTH(date) AS m, YEAR(date) AS y, COUNT(*) AS total, SUM(CASE WHEN status='present' THEN 1 ELSE 0 END) AS present FROM attendance WHERE student_id = ? AND YEAR(date) = ? GROUP BY y, m ORDER BY y, m",
                        [$userId, $year]
                    );
                }
                ?>
                <?php if (!empty($monthlyData)): ?>
                <div class="data-table-wrapper">
                    <table class="data-table">
                        <thead><tr><th>Month</th><th>Year</th><th>Total</th><th>Present</th><th>Percentage</th><th>Bar</th></tr></thead>
                        <tbody>
                            <?php foreach ($monthlyData as $m):
                                $pct = $m['total'] > 0 ? round(($m['present']/$m['total'])*100,1) : 0;
                            ?>
                            <tr>
                                <td data-label="Month"><?php echo date('F', mktime(0,0,0,(int)$m['m'],1)); ?></td>
                                <td data-label="Year"><?php echo $m['y']; ?></td>
                                <td data-label="Total"><?php echo $m['total']; ?></td>
                                <td data-label="Present"><?php echo $m['present']; ?></td>
                                <td data-label="%"><?php echo $pct; ?>%</td>
                                <td data-label="Bar">
                                    <div style="width:150px;height:8px;background:var(--bg-alt);border-radius:4px;overflow:hidden;">
                                        <div style="width:<?php echo $pct; ?>%;height:100%;background:<?php echo $pct >= 75 ? 'var(--success)' : ($pct >= 50 ? 'var(--warning)' : 'var(--error)'); ?>;border-radius:4px;"></div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-chart-bar"></i></div><h6>No monthly data</h6></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="tab-pane fade" id="report" role="tabpanel">
            <div class="glass-card p-4">
                <h5 class="font-bold mb-3"><i class="fas fa-file-alt me-2 text-primary"></i>Attendance Report</h5>
                <p class="text-muted mb-4">Generate and download comprehensive attendance reports. Use the filters above to narrow results.</p>
                <div class="d-flex gap-3 flex-wrap">
                    <button class="btn btn-success" onclick="showToast('Report download started','success')"><i class="fas fa-file-pdf me-1"></i>Download PDF Report</button>
                    <button class="btn btn-primary" onclick="showToast('Excel export started','success')"><i class="fas fa-file-excel me-1"></i>Export to Excel</button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.nav-tabs .nav-link.active { color: var(--primary) !important; border-bottom-color: var(--primary) !important; }
.nav-tabs .nav-link:hover { border-bottom-color: var(--primary); }
</style>

<script>
function filterAttendance() {
    const dept = document.getElementById('deptFilter')?.value || '';
    const sem = document.getElementById('semFilter')?.value || '';
    const from = document.getElementById('dateFrom')?.value || '';
    const to = document.getElementById('dateTo')?.value || '';
    const params = new URLSearchParams();
    if (dept) params.set('department', dept);
    if (sem) params.set('semester', sem);
    if (from) params.set('date_from', from);
    if (to) params.set('date_to', to);
    window.location.search = params.toString();
}
function exportAttendance() {
    showToast('Report generation initiated. Your download will start shortly.', 'info');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
