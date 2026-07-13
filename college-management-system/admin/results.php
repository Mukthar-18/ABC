<?php
define('PAGE_TITLE', 'Results Management');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();
$csrf = generateCSRF();
$errors = [];
$success = '';

$dept_filter = intval($_GET['department'] ?? 0);
$sem_filter = intval($_GET['semester'] ?? 0);
$sub_filter = trim($_GET['subject'] ?? '');
$exam_filter = trim($_GET['exam_type'] ?? '');

$where = ['1=1']; $params = [];
if ($dept_filter > 0) { $where[] = 's.department_id = ?'; $params[] = $dept_filter; }
if ($sem_filter > 0) { $where[] = 'r.semester = ?'; $params[] = $sem_filter; }
if ($sub_filter) { $where[] = 'r.subject = ?'; $params[] = $sub_filter; }
if ($exam_filter) { $where[] = 'r.exam_type = ?'; $params[] = $exam_filter; }
$whereClause = implode(' AND ', $where);

$results = $db->fetchAll(
    "SELECT r.*, s.first_name, s.last_name, s.student_id FROM results r JOIN students s ON r.student_id = s.id WHERE $whereClause ORDER BY r.created_at DESC LIMIT 100", $params
);
$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name");
$subjects = $db->fetchAll("SELECT DISTINCT subject FROM results ORDER BY subject");
$examTypes = $db->fetchAll("SELECT DISTINCT exam_type FROM results WHERE exam_type IS NOT NULL ORDER BY exam_type");
$students = $db->fetchAll("SELECT * FROM students WHERE status = 'active' ORDER BY first_name ASC");

function autoGrade($marks, $total) {
    if ($total <= 0) return ['grade' => 'F', 'gpa' => 0.0];
    $pct = ($marks / $total) * 100;
    if ($pct >= 90) return ['grade' => 'A+', 'gpa' => 10.0];
    if ($pct >= 80) return ['grade' => 'A', 'gpa' => 9.0];
    if ($pct >= 70) return ['grade' => 'B+', 'gpa' => 8.0];
    if ($pct >= 60) return ['grade' => 'B', 'gpa' => 7.0];
    if ($pct >= 50) return ['grade' => 'C+', 'gpa' => 6.0];
    if ($pct >= 40) return ['grade' => 'C', 'gpa' => 5.0];
    if ($pct >= 33) return ['grade' => 'D', 'gpa' => 4.0];
    return ['grade' => 'F', 'gpa' => 0.0];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        if ($action === 'add') {
            $sid = intval($_POST['student_id'] ?? 0);
            $subject = trim($_POST['subject'] ?? '');
            $marks = floatval($_POST['marks_obtained'] ?? 0);
            $total = floatval($_POST['total_marks'] ?? 100);
            $semester = intval($_POST['semester'] ?? 1);
            $exam_type = trim($_POST['exam_type'] ?? '');
            $exam_date = $_POST['exam_date'] ?? null;
            if (!$sid || !$subject) $errors[] = 'Student and subject required.';
            if (empty($errors)) {
                $g = autoGrade($marks, $total);
                $db->insert('results', ['student_id' => $sid, 'subject' => $subject, 'semester' => $semester, 'marks_obtained' => $marks, 'total_marks' => $total, 'grade' => $g['grade'], 'gpa' => $g['gpa'], 'exam_type' => $exam_type, 'exam_date' => $exam_date]);
                logActivity($auth->getUserId(), "Added result for student ID: $sid, subject: $subject");
                $success = 'Result added successfully.';
            }
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id && $db->delete('results', 'id = ?', [$id])) $success = 'Result deleted.';
        } elseif ($action === 'export') {
            $all = $db->fetchAll("SELECT r.subject, r.semester, s.student_id, s.first_name, s.last_name, r.marks_obtained, r.total_marks, r.grade, r.gpa, r.exam_type, r.exam_date FROM results r JOIN students s ON r.student_id = s.id ORDER BY r.id");
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=results_export.csv');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Subject', 'Semester', 'Student ID', 'First Name', 'Last Name', 'Marks', 'Total', 'Grade', 'GPA', 'Exam Type', 'Exam Date']);
            foreach ($all as $r) fputcsv($out, $r);
            fclose($out); exit;
        } elseif ($action === 'import') {
            if (!empty($_FILES['import_file']['tmp_name']) && ($h = fopen($_FILES['import_file']['tmp_name'], 'r')) !== false) {
                $header = fgetcsv($h); $cnt = 0;
                while (($row = fgetcsv($h)) !== false) {
                    $d = array_combine($header, $row);
                    if (!empty($d['student_id']) && !empty($d['subject'])) {
                        $st = $db->fetchOne("SELECT id FROM students WHERE student_id = ?", [$d['student_id']]);
                        if ($st) {
                            $g = autoGrade(floatval($d['marks_obtained'] ?? 0), floatval($d['total_marks'] ?? 100));
                            $db->insert('results', ['student_id' => $st['id'], 'subject' => $d['subject'], 'semester' => intval($d['semester'] ?? 1), 'marks_obtained' => floatval($d['marks_obtained'] ?? 0), 'total_marks' => floatval($d['total_marks'] ?? 100), 'grade' => $g['grade'], 'gpa' => $g['gpa'], 'exam_type' => $d['exam_type'] ?? '', 'exam_date' => $d['exam_date'] ?? null]);
                            $cnt++;
                        }
                    }
                }
                fclose($h);
                $success = "$cnt results imported.";
            }
        }
    }
}
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-chart-bar me-2"></i>Results Management</h1>
        <div class="page-actions">
            <button class="btn btn-primary btn-sm" onclick="openModal('addResultModal')"><i class="fas fa-plus"></i> Add Result</button>
            <button class="btn btn-success btn-sm" onclick="document.getElementById('exportResForm').submit()"><i class="fas fa-download"></i> Export</button>
            <button class="btn btn-ghost btn-sm" onclick="document.getElementById('importResInput').click()"><i class="fas fa-upload"></i> Import CSV</button>
            <input type="file" id="importResInput" accept=".csv" style="display:none">
        </div>
    </div>
    <?php if ($errors): ?><div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
    <form id="exportResForm" method="post" style="display:none"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="export"></form>
    <form id="importResForm" method="post" enctype="multipart/form-data" style="display:none"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="import"><input type="file" name="import_file" id="importResFile"></form>

    <div class="filter-bar glass-card">
        <div class="search-box"><i class="fas fa-search search-icon"></i><input type="text" class="admin-search-input" placeholder="Search..."></div>
        <select class="filter-select" onchange="window.location.href='?department='+this.value+'&semester=<?php echo $sem_filter; ?>&subject=<?php echo urlencode($sub_filter); ?>&exam_type=<?php echo urlencode($exam_filter); ?>'"><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo $dept_filter === $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?></select>
        <select class="filter-select" onchange="window.location.href='?semester='+this.value+'&department=<?php echo $dept_filter; ?>'"><option value="">Semester</option><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?php echo $i; ?>" <?php echo $sem_filter === $i ? 'selected' : ''; ?>>Sem <?php echo $i; ?></option><?php endfor; ?></select>
        <select class="filter-select" onchange="window.location.href='?subject='+encodeURIComponent(this.value)+'&department=<?php echo $dept_filter; ?>'"><option value="">Subject</option><?php foreach ($subjects as $s): ?><option value="<?php echo htmlspecialchars($s['subject']); ?>" <?php echo $sub_filter === $s['subject'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['subject']); ?></option><?php endforeach; ?></select>
        <select class="filter-select" onchange="window.location.href='?exam_type='+encodeURIComponent(this.value)"><option value="">Exam Type</option><?php foreach ($examTypes as $e): ?><option value="<?php echo htmlspecialchars($e['exam_type']); ?>" <?php echo $exam_filter === $e['exam_type'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($e['exam_type']); ?></option><?php endforeach; ?></select>
    </div>

    <div class="data-table-wrapper">
        <table class="data-table">
            <thead><tr><th>Student ID</th><th>Name</th><th>Subject</th><th>Marks</th><th>Grade</th><th>GPA</th><th>Exam Date</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (!empty($results)): ?>
                <?php foreach ($results as $r): ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['student_id']); ?></td>
                    <td><?php echo htmlspecialchars($r['first_name'] . ' ' . $r['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($r['subject']); ?></td>
                    <td><?php echo htmlspecialchars($r['marks_obtained'] . '/' . $r['total_marks']); ?></td>
                    <td><span class="badge badge-<?php echo in_array($r['grade'], ['A+','A','B+']) ? 'success' : ($r['grade'] === 'F' ? 'error' : 'warning'); ?>"><?php echo htmlspecialchars($r['grade'] ?? 'N/A'); ?></span></td>
                    <td><?php echo htmlspecialchars(number_format($r['gpa'] ?? 0, 2)); ?></td>
                    <td><?php echo $r['exam_date'] ? formatDate($r['exam_date']) : 'N/A'; ?></td>
                    <td>
                        <div class="table-actions">
                            <form method="post" style="display:inline" onsubmit="return confirm('Delete this result?')"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $r['id']; ?>"><button type="submit" class="delete-btn"><i class="fas fa-trash"></i></button></form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="8" class="text-center py-5 text-muted"><i class="fas fa-chart-bar fa-3x mb-3 d-block"></i>No results found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="addResultModal">
    <div class="modal glass-card">
        <div class="modal-header"><h2>Add Result</h2><button class="close-btn" onclick="closeModal('addResultModal')"><i class="fas fa-times"></i></button></div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" value="add">
            <div class="form-group"><label>Student</label><select name="student_id" class="form-input" required><option value="">Select Student</option><?php foreach ($students as $s): ?><option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name'] . ' (' . $s['student_id'] . ')'); ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label>Subject</label><input type="text" name="subject" class="form-input" required></div>
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group"><label>Marks Obtained</label><input type="number" name="marks_obtained" class="form-input" step="0.01" required></div>
                <div class="form-group"><label>Total Marks</label><input type="number" name="total_marks" class="form-input" step="0.01" value="100" required></div>
            </div>
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group"><label>Semester</label><select name="semester" class="form-input"><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?php echo $i; ?>">Sem <?php echo $i; ?></option><?php endfor; ?></select></div>
                <div class="form-group"><label>Exam Type</label><input type="text" name="exam_type" class="form-input" placeholder="Midterm, Final..."></div>
            </div>
            <div class="form-group"><label>Exam Date</label><input type="date" name="exam_date" class="form-input"></div>
            <p class="text-muted small"><i class="fas fa-info-circle me-1"></i>Grade and GPA will be calculated automatically.</p>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('addResultModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Result</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
document.getElementById('importResInput')?.addEventListener('change', function() {
    if (this.files.length) {
        document.getElementById('importResFile').files = this.files;
        document.getElementById('importResForm').submit();
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
