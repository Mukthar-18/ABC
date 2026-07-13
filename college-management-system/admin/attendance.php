<?php
define('PAGE_TITLE', 'Attendance Management');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();
$csrf = generateCSRF();
$errors = [];
$success = '';

$dept_filter = intval($_GET['department'] ?? 0);
$sem_filter = intval($_GET['semester'] ?? 0);
$subject_filter = trim($_GET['subject'] ?? '');
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$where = ['1=1']; $params = [];
if ($dept_filter > 0) { $where[] = 's.department_id = ?'; $params[] = $dept_filter; }
if ($sem_filter > 0) { $where[] = 'a.semester = ?'; $params[] = $sem_filter; }
if ($subject_filter) { $where[] = 'a.subject = ?'; $params[] = $subject_filter; }
if ($date_from) { $where[] = 'a.date >= ?'; $params[] = $date_from; }
if ($date_to) { $where[] = 'a.date <= ?'; $params[] = $date_to; }
$whereClause = implode(' AND ', $where);

$attendance = $db->fetchAll(
    "SELECT a.*, s.first_name, s.last_name, s.student_id FROM attendance a JOIN students s ON a.student_id = s.id WHERE $whereClause ORDER BY a.date DESC LIMIT 50", $params
);
$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name");
$subjects = $db->fetchAll("SELECT DISTINCT subject FROM attendance WHERE subject IS NOT NULL ORDER BY subject");
$students = $db->fetchAll("SELECT s.*, d.name as dept_name FROM students s LEFT JOIN departments d ON s.department_id = d.id WHERE s.status = 'active' ORDER BY s.first_name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        if ($action === 'add') {
            $att_date = $_POST['attendance_date'] ?? date('Y-m-d');
            $subject = trim($_POST['subject'] ?? '');
            $semester = intval($_POST['semester'] ?? 1);
            $student_ids = $_POST['student_ids'] ?? [];
            $statuses = $_POST['status'] ?? [];
            $added = 0;
            foreach ($student_ids as $sid) {
                $status = $statuses[$sid] ?? 'present';
                if (in_array($status, ['present','absent','late','leave'])) {
                    $existing = $db->fetchOne("SELECT id FROM attendance WHERE student_id = ? AND date = ? AND subject = ?", [$sid, $att_date, $subject]);
                    if (!$existing) {
                        $db->insert('attendance', ['student_id' => $sid, 'date' => $att_date, 'status' => $status, 'semester' => $semester, 'subject' => $subject]);
                        $added++;
                    }
                }
            }
            if ($added) { logActivity($auth->getUserId(), "Added $added attendance records for $subject on $att_date"); $success = "$added attendance records added."; }
            else $errors[] = 'No new records added (may already exist).';
        } elseif ($action === 'bulk_update') {
            $att_date = $_POST['attendance_date'] ?? '';
            $subject = trim($_POST['subject'] ?? '');
            $bulk_status = $_POST['bulk_status'] ?? 'present';
            $st_ids = explode(',', $_POST['student_ids_bulk'] ?? '');
            $updated = 0;
            foreach ($st_ids as $sid) {
                $sid = intval($sid);
                if ($sid > 0) {
                    $existing = $db->fetchOne("SELECT id FROM attendance WHERE student_id = ? AND date = ? AND subject = ?", [$sid, $att_date, $subject]);
                    if ($existing) { $db->update('attendance', ['status' => $bulk_status], 'id = ?', [$existing['id']]); }
                    else { $db->insert('attendance', ['student_id' => $sid, 'date' => $att_date, 'status' => $bulk_status, 'subject' => $subject]); }
                    $updated++;
                }
            }
            if ($updated) $success = "$updated records updated.";
        } elseif ($action === 'export') {
            $all = $db->fetchAll("SELECT a.date, s.student_id, s.first_name, s.last_name, a.subject, a.status FROM attendance a JOIN students s ON a.student_id = s.id ORDER BY a.date DESC");
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=attendance_export.csv');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Student ID', 'First Name', 'Last Name', 'Subject', 'Status']);
            foreach ($all as $r) fputcsv($out, $r);
            fclose($out); exit;
        }
    }
}
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-calendar-check me-2"></i>Attendance Management</h1>
        <div class="page-actions">
            <button class="btn btn-primary btn-sm" onclick="openModal('addAttendanceModal')"><i class="fas fa-plus"></i> Add Attendance</button>
            <button class="btn btn-success btn-sm" onclick="document.getElementById('exportAttForm').submit()"><i class="fas fa-download"></i> Export</button>
        </div>
    </div>
    <?php if ($errors): ?><div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
    <form id="exportAttForm" method="post" style="display:none"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="export"></form>

    <div class="filter-bar glass-card">
        <div class="search-box"><i class="fas fa-search search-icon"></i><input type="text" class="admin-search-input" placeholder="Search by name or ID..."></div>
        <select class="filter-select" onchange="window.location.href='?department='+this.value+'&semester=<?php echo $sem_filter; ?>&subject=<?php echo urlencode($subject_filter); ?>'">
            <option value="">All Departments</option>
            <?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo $dept_filter === $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?>
        </select>
        <select class="filter-select" onchange="window.location.href='?semester='+this.value+'&department=<?php echo $dept_filter; ?>'">
            <option value="">All Semesters</option><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?php echo $i; ?>" <?php echo $sem_filter === $i ? 'selected' : ''; ?>>Sem <?php echo $i; ?></option><?php endfor; ?>
        </select>
        <select class="filter-select" onchange="window.location.href='?subject='+encodeURIComponent(this.value)+'&department=<?php echo $dept_filter; ?>&semester=<?php echo $sem_filter; ?>'">
            <option value="">All Subjects</option>
            <?php foreach ($subjects as $sub): ?><option value="<?php echo htmlspecialchars($sub['subject']); ?>" <?php echo $subject_filter === $sub['subject'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($sub['subject']); ?></option><?php endforeach; ?>
        </select>
        <input type="date" class="filter-select" value="<?php echo htmlspecialchars($date_from); ?>" onchange="window.location.href='?date_from='+this.value+'&date_to=<?php echo $date_to; ?>'" placeholder="From">
        <input type="date" class="filter-select" value="<?php echo htmlspecialchars($date_to); ?>" onchange="window.location.href='?date_to='+this.value+'&date_from=<?php echo $date_from; ?>'" placeholder="To">
    </div>

    <div class="data-table-wrapper">
        <table class="data-table">
            <thead><tr><th>Date</th><th>Student ID</th><th>Name</th><th>Subject</th><th>Status</th></tr></thead>
            <tbody>
                <?php if (!empty($attendance)): ?>
                <?php foreach ($attendance as $a): ?>
                <tr>
                    <td><?php echo formatDate($a['date']); ?></td>
                    <td><?php echo htmlspecialchars($a['student_id']); ?></td>
                    <td><?php echo htmlspecialchars($a['first_name'] . ' ' . $a['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($a['subject'] ?? 'N/A'); ?></td>
                    <td><span class="badge badge-<?php echo $a['status'] === 'present' ? 'success' : ($a['status'] === 'absent' ? 'error' : ($a['status'] === 'late' ? 'warning' : 'info')); ?>"><?php echo htmlspecialchars(ucfirst($a['status'])); ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="5" class="text-center py-5 text-muted"><i class="fas fa-calendar-times fa-3x mb-3 d-block"></i>No attendance records found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (!empty($attendance)): ?>
    <div class="glass-card mt-3" style="padding:1.5rem">
        <h4><i class="fas fa-chart-bar me-2"></i>Attendance Statistics</h4>
        <?php
        $stats = $db->fetchAll("SELECT s.id, s.first_name, s.last_name, s.student_id, COUNT(a.id) as total, SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present FROM students s LEFT JOIN attendance a ON s.id = a.student_id WHERE $whereClause GROUP BY s.id ORDER BY s.first_name ASC LIMIT 10", $params);
        ?>
        <div class="data-table-wrapper mt-3">
            <table class="data-table">
                <thead><tr><th>Student</th><th>Total</th><th>Present</th><th>Percentage</th></tr></thead>
                <tbody>
                    <?php foreach ($stats as $st): ?>
                    <?php $pct = $st['total'] > 0 ? round(($st['present'] / $st['total']) * 100, 1) : 0; ?>
                    <tr>
                        <td><?php echo htmlspecialchars($st['first_name'] . ' ' . $st['last_name']); ?> <small class="text-muted">(<?php echo htmlspecialchars($st['student_id']); ?>)</small></td>
                        <td><?php echo $st['total']; ?></td>
                        <td><?php echo $st['present']; ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div style="flex:1;height:8px;background:var(--bg-alt);border-radius:4px;overflow:hidden"><div style="height:100%;width:<?php echo $pct; ?>%;background:<?php echo $pct >= 75 ? 'var(--success)' : ($pct >= 50 ? 'var(--warning)' : 'var(--error)'); ?>;border-radius:4px;transition:width 0.5s"></div></div>
                                <span class="badge badge-<?php echo $pct >= 75 ? 'success' : ($pct >= 50 ? 'warning' : 'error'); ?>"><?php echo $pct; ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="addAttendanceModal">
    <div class="modal glass-card" style="max-width:700px">
        <div class="modal-header"><h2>Add Attendance</h2><button class="close-btn" onclick="closeModal('addAttendanceModal')"><i class="fas fa-times"></i></button></div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" value="add">
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem">
                <div class="form-group"><label>Date</label><input type="date" name="attendance_date" class="form-input" value="<?php echo date('Y-m-d'); ?>" required></div>
                <div class="form-group"><label>Subject</label><input type="text" name="subject" class="form-input" required placeholder="e.g. Mathematics"></div>
                <div class="form-group"><label>Semester</label><select name="semester" class="form-input"><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?php echo $i; ?>">Sem <?php echo $i; ?></option><?php endfor; ?></select></div>
            </div>
            <div class="form-group"><label>Department</label><select name="department_id" id="attDeptFilter" class="form-input" onchange="filterStudents()"><option value="">All Departments</option><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?></select></div>
            <div style="max-height:300px;overflow-y:auto;border:1px solid var(--border);border-radius:8px;padding:0.5rem">
                <table class="data-table">
                    <thead><tr><th><input type="checkbox" id="attSelectAll"></th><th>Name</th><th>Status</th></tr></thead>
                    <tbody id="attStudentList">
                        <?php foreach ($students as $s): ?>
                        <tr class="att-student-row" data-dept="<?php echo $s['department_id'] ?? 0; ?>">
                            <td><input type="checkbox" name="student_ids[]" value="<?php echo $s['id']; ?>" checked class="att-student-cb"></td>
                            <td><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?> <small class="text-muted">(<?php echo htmlspecialchars($s['student_id']); ?>)</small></td>
                            <td><select name="status[<?php echo $s['id']; ?>]" class="form-input" style="padding:0.3rem 0.5rem;font-size:0.8rem"><option value="present">Present</option><option value="absent">Absent</option><option value="late">Late</option><option value="leave">Leave</option></select></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('addAttendanceModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Attendance</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
document.getElementById('attSelectAll')?.addEventListener('change', function() {
    document.querySelectorAll('.att-student-cb').forEach(cb => cb.checked = this.checked);
});
function filterStudents() {
    const dept = document.getElementById('attDeptFilter').value;
    document.querySelectorAll('.att-student-row').forEach(row => {
        row.style.display = (!dept || row.dataset.dept === dept) ? '' : 'none';
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
