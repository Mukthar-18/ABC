<?php
define('PAGE_TITLE', 'Results Management');
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$role = $auth->getUserRole();
$userId = $auth->getUserId();
$search = $_GET['search'] ?? '';

if ($role === 'admin' || $role === 'faculty') {
    $departments = $db->fetchAll("SELECT * FROM departments ORDER BY name");
    $subjects = $db->fetchAll("SELECT DISTINCT subject FROM results WHERE subject IS NOT NULL AND subject != '' ORDER BY subject");
}
if ($role === 'faculty') {
    $fac = $db->fetchOne("SELECT department_id FROM faculty WHERE id = ?", [$userId]);
    $deptId = $fac['department_id'] ?? 0;
    $students = $db->fetchAll("SELECT s.id, s.first_name, s.last_name, s.student_id, s.semester FROM students s WHERE s.department_id = ? AND s.status = 'active' ORDER BY s.first_name", [$deptId]);
} elseif ($role === 'admin') {
    $students = $db->fetchAll("SELECT s.id, s.first_name, s.last_name, s.student_id, s.semester, d.name AS dept_name FROM students s LEFT JOIN departments d ON s.department_id = d.id WHERE s.status = 'active' ORDER BY s.first_name");
} else {
    $semesters = $db->fetchAll("SELECT DISTINCT semester FROM results WHERE student_id = ? AND semester IS NOT NULL ORDER BY semester", [$userId]);
    $cgpa = 0;
    $totalCredits = 0; $totalPoints = 0;
    foreach ($semesters as $sem) {
        $semData = $db->fetchAll("SELECT * FROM results WHERE student_id = ? AND semester = ?", [$userId, $sem['semester']]);
        $semGpa = 0; $semCount = 0;
        foreach ($semData as $r) { if ($r['gpa']) { $semGpa += (float)$r['gpa']; $semCount++; } }
        $sem['gpa'] = $semCount > 0 ? round($semGpa / $semCount, 2) : 0;
        $sem['credits'] = $semCount * 3;
        $totalCredits += $sem['credits'];
        $totalPoints += $sem['gpa'] * $sem['credits'];
    }
    $cgpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0;
}
?>
<div class="module-page">
    <div class="page-header">
        <div>
            <nav aria-label="breadcrumb" style="font-size:0.85rem;color:var(--text-muted);margin-bottom:0.25rem;">
                <span>Home</span> <span style="margin:0 0.4rem;">/</span> <span style="color:var(--text);font-weight:600;">Results</span>
            </nav>
            <h1>Results Management</h1>
        </div>
        <div class="page-actions">
            <?php if ($role === 'admin'): ?>
            <button class="btn btn-success btn-sm" onclick="showToast('Export started','success')"><i class="fas fa-file-excel me-1"></i>Export</button>
            <?php endif; ?>
        </div>
    </div>

    <ul class="nav nav-tabs mb-4" id="resultsTabs" role="tablist" style="border-bottom:1px solid var(--border);">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="semester-tab" data-bs-toggle="tab" data-bs-target="#semester" type="button" role="tab" style="color:var(--text);font-weight:600;border:none;border-bottom:2px solid transparent;background:transparent;padding:0.75rem 1.25rem;">
                <i class="fas fa-layer-group me-1"></i> Semester Results
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="gpa-tab" data-bs-toggle="tab" data-bs-target="#gpa" type="button" role="tab" style="color:var(--text);font-weight:600;border:none;border-bottom:2px solid transparent;background:transparent;padding:0.75rem 1.25rem;">
                <i class="fas fa-chart-line me-1"></i> GPA / CGPA
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="memo-tab" data-bs-toggle="tab" data-bs-target="#memo" type="button" role="tab" style="color:var(--text);font-weight:600;border:none;border-bottom:2px solid transparent;background:transparent;padding:0.75rem 1.25rem;">
                <i class="fas fa-file-alt me-1"></i> Marks Memo
            </button>
        </li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="semester" role="tabpanel">
            <?php if ($role === 'student'): ?>
            <?php foreach ($semesters as $sem):
                $results = $db->fetchAll("SELECT * FROM results WHERE student_id = ? AND semester = ? ORDER BY subject", [$userId, $sem['semester']]);
            ?>
            <div class="glass-card p-4 mb-4">
                <h5 class="font-bold mb-3">Semester <?php echo $sem['semester']; ?>  <span class="badge badge-primary ms-2">GPA: <?php echo $sem['gpa']; ?></span></h5>
                <?php if (!empty($results)): ?>
                <div class="data-table-wrapper">
                    <table class="data-table">
                        <thead><tr><th>Subject</th><th>Marks Obtained</th><th>Total Marks</th><th>Grade</th><th>GPA</th></tr></thead>
                        <tbody>
                            <?php foreach ($results as $r): ?>
                            <tr>
                                <td data-label="Subject"><?php echo htmlspecialchars($r['subject']); ?></td>
                                <td data-label="Marks"><?php echo htmlspecialchars($r['marks_obtained']); ?></td>
                                <td data-label="Total"><?php echo htmlspecialchars($r['total_marks']); ?></td>
                                <td data-label="Grade"><span class="badge badge-primary"><?php echo htmlspecialchars($r['grade'] ?? 'N/A'); ?></span></td>
                                <td data-label="GPA"><strong><?php echo htmlspecialchars($r['gpa'] ?? 'N/A'); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-file-alt"></i></div><h6>No results for this semester</h6></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
            <?php elseif ($role === 'faculty'): ?>
            <div class="glass-card p-4">
                <h5 class="font-bold mb-3"><i class="fas fa-edit me-2 text-primary"></i>Add / Update Results</h5>
                <form method="POST" action="<?php echo SITE_URL; ?>api/add-results.php" class="needs-validation" novalidate>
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
                            <label class="form-label">Semester</label>
                            <select name="semester" class="form-input" required>
                                <option value="">Select Semester</option>
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Total Marks</label>
                            <input type="number" name="total_marks" class="form-input" value="100" required>
                        </div>
                    </div>
                    <?php if (!empty($students)): ?>
                    <div class="data-table-wrapper">
                        <table class="data-table">
                            <thead><tr><th>Student ID</th><th>Name</th><th>Marks Obtained</th></tr></thead>
                            <tbody>
                                <?php foreach ($students as $s): ?>
                                <tr>
                                    <td data-label="ID"><?php echo htmlspecialchars($s['student_id']); ?></td>
                                    <td data-label="Name"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></td>
                                    <td data-label="Marks"><input type="number" name="marks[<?php echo $s['id']; ?>]" class="form-input" style="width:120px;padding:0.4rem 0.75rem;" placeholder="Marks" min="0" max="100" step="0.01"></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-save me-1"></i>Submit Results</button>
                    <?php else: ?>
                    <div class="empty-state"><div class="empty-icon"><i class="fas fa-users"></i></div><h6>No students found</h6></div>
                    <?php endif; ?>
                </form>
            </div>
            <?php elseif ($role === 'admin'): ?>
            <div class="filter-bar glass-card mb-4">
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" class="search-input" placeholder="Search by name or ID..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <select class="filter-select">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $d): ?>
                    <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <select class="filter-select">
                    <option value="">All Semesters</option>
                    <?php for ($i = 1; $i <= 8; $i++): ?>
                    <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="glass-card p-4">
                <h5 class="font-bold mb-3"><i class="fas fa-users me-2 text-primary"></i>All Students Results</h5>
                <?php if (!empty($students)): ?>
                <div class="data-table-wrapper">
                    <table class="data-table">
                        <thead><tr><th>ID</th><th>Name</th><th>Dept</th><th>Semester</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($students as $s): ?>
                            <tr class="searchable-item">
                                <td data-label="ID"><?php echo htmlspecialchars($s['student_id']); ?></td>
                                <td data-label="Name"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></td>
                                <td data-label="Dept"><?php echo htmlspecialchars($s['dept_name'] ?? 'N/A'); ?></td>
                                <td data-label="Sem"><?php echo htmlspecialchars($s['semester'] ?? 'N/A'); ?></td>
                                <td data-label="Actions">
                                    <div class="table-actions">
                                        <button class="view-btn" onclick="showToast('Viewing results','info')"><i class="fas fa-eye"></i></button>
                                        <button class="edit-btn" onclick="showToast('Edit results','info')"><i class="fas fa-edit"></i></button>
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

        <div class="tab-pane fade" id="gpa" role="tabpanel">
            <?php if ($role === 'student'): ?>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="glass-card p-4 text-center">
                        <h6 class="text-muted mb-2">Cumulative GPA</h6>
                        <div style="width:100px;height:100px;border-radius:50%;background:var(--gradient-primary);display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:2rem;font-weight:800;margin:1rem auto;"><?php echo $cgpa; ?></div>
                        <p class="text-muted text-sm">Based on <?php echo count($semesters); ?> semesters</p>
                    </div>
                </div>
                <div class="col-md-8">
                    <div class="glass-card p-4">
                        <h5 class="font-bold mb-3"><i class="fas fa-chart-bar me-2 text-primary"></i>Semester-wise GPA</h5>
                        <?php if (!empty($semesters)): ?>
                        <?php foreach ($semesters as $sem): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <span style="font-size:0.9rem;font-weight:600;">Semester <?php echo $sem['semester']; ?></span>
                                <span style="font-size:0.9rem;font-weight:700;color:var(--primary);"><?php echo $sem['gpa']; ?> / 10</span>
                            </div>
                            <div style="height:10px;background:var(--bg-alt);border-radius:5px;overflow:hidden;">
                                <?php $gpaPct = $sem['gpa'] > 0 ? ($sem['gpa'] / 10) * 100 : 0; ?>
                                <div style="width:0;height:100%;background:var(--gradient-primary);border-radius:5px;animation:progressFill 1.5s ease forwards;" data-width="<?php echo $gpaPct; ?>"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <div class="empty-state"><div class="empty-icon"><i class="fas fa-chart-line"></i></div><h6>No GPA data available</h6></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php elseif ($role === 'faculty' || $role === 'admin'): ?>
            <div class="glass-card p-4">
                <h5 class="font-bold mb-3"><i class="fas fa-chart-bar me-2 text-primary"></i>GPA Overview</h5>
                <p class="text-muted">View and analyze student GPA data. Select a student to view detailed GPA breakdown.</p>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-chart-line"></i></div><h6>Select a student to view GPA</h6></div>
            </div>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="memo" role="tabpanel">
            <div class="glass-card p-4">
                <h5 class="font-bold mb-3"><i class="fas fa-file-alt me-2 text-primary"></i>Marks Memo</h5>
                <?php if ($role === 'student'): ?>
                <p class="text-muted mb-4">Your official marks memo for all completed semesters.</p>
                <div class="d-flex gap-3 flex-wrap">
                    <button class="btn btn-primary" onclick="showToast('Generating PDF...','info')"><i class="fas fa-file-pdf me-1"></i>Download Result PDF</button>
                </div>
                <?php if (!empty($semesters)): ?>
                <div class="mt-4">
                    <?php foreach ($semesters as $sem):
                        $results = $db->fetchAll("SELECT * FROM results WHERE student_id = ? AND semester = ? ORDER BY subject", [$userId, $sem['semester']]);
                    ?>
                    <div class="mb-3 p-3" style="background:var(--bg-alt);border-radius:var(--radius-md);">
                        <h6 class="font-bold">Semester <?php echo $sem['semester']; ?>  <span class="badge badge-primary">GPA: <?php echo $sem['gpa']; ?></span></h6>
                        <div style="font-size:0.85rem;color:var(--text-muted);">
                            <?php foreach ($results as $r): ?>
                            <div class="d-flex justify-content-between py-1" style="border-bottom:1px solid var(--border);">
                                <span><?php echo htmlspecialchars($r['subject']); ?></span>
                                <span><?php echo htmlspecialchars($r['marks_obtained']); ?>/<?php echo htmlspecialchars($r['total_marks']); ?>  <strong><?php echo htmlspecialchars($r['grade'] ?? ''); ?></strong></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php else: ?>
                <p class="text-muted">Marks memo generation is available for students. Use the semester results tab to view data.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
.nav-tabs .nav-link.active { color: var(--primary) !important; border-bottom-color: var(--primary) !important; }
@keyframes progressFill { to { width: var(--width, 0%); } }
[data-width] { --width: attr(data-width percentage); }
</style>

<script>
document.querySelectorAll('[data-width]').forEach(el => {
    const w = el.getAttribute('data-width');
    if (w) el.style.width = w + '%';
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
