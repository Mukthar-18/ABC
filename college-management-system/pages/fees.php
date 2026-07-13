<?php
define('PAGE_TITLE', 'Fees Management');
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$role = $auth->getUserRole();
$userId = $auth->getUserId();

$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name");

if ($role === 'student') {
    $fees = $db->fetchAll("SELECT * FROM fees WHERE student_id = ? ORDER BY due_date DESC", [$userId]);
    $totalFees = $db->fetchOne("SELECT SUM(amount) AS total, SUM(paid_amount) AS paid FROM fees WHERE student_id = ?", [$userId]);
    $totalAmt = $totalFees['total'] ?? 0;
    $paidAmt = $totalFees['paid'] ?? 0;
    $pendingAmt = $totalAmt - $paidAmt;
    $feePct = $totalAmt > 0 ? round(($paidAmt / $totalAmt) * 100, 1) : 0;
    $nextDue = $db->fetchOne("SELECT * FROM fees WHERE student_id = ? AND status != 'paid' ORDER BY due_date ASC LIMIT 1", [$userId]);
} elseif ($role === 'faculty') {
    $fac = $db->fetchOne("SELECT department_id FROM faculty WHERE id = ?", [$userId]);
    $deptId = $fac['department_id'] ?? 0;
    $deptStudents = $db->fetchAll("SELECT s.id, s.first_name, s.last_name, s.student_id, s.semester FROM students s WHERE s.department_id = ? AND s.status = 'active' ORDER BY s.first_name", [$deptId]);
} else {
    $statusFilter = $_GET['status'] ?? '';
    $deptFilter = $_GET['department'] ?? '';
    $semFilter = $_GET['semester'] ?? '';
    $search = $_GET['search'] ?? '';

    $where = "WHERE 1=1"; $params = [];
    if ($statusFilter) { $where .= " AND f.status = ?"; $params[] = $statusFilter; }
    if ($deptFilter) { $where .= " AND s.department_id = ?"; $params[] = (int)$deptFilter; }
    if ($semFilter) { $where .= " AND s.semester = ?"; $params[] = (int)$semFilter; }
    if ($search) { $where .= " AND (s.first_name LIKE ? OR s.last_name LIKE ? OR s.student_id LIKE ?)"; $s = "%$search%"; $params[] = $s; $params[] = $s; $params[] = $s; }

    $transactions = $db->fetchAll(
        "SELECT f.*, s.first_name, s.last_name, s.student_id, d.name AS dept_name FROM fees f JOIN students s ON f.student_id = s.id LEFT JOIN departments d ON s.department_id = d.id $where ORDER BY f.created_at DESC",
        $params
    );
}
?>
<div class="module-page">
    <div class="page-header">
        <div>
            <nav aria-label="breadcrumb" style="font-size:0.85rem;color:var(--text-muted);margin-bottom:0.25rem;">
                <span>Home</span> <span style="margin:0 0.4rem;">/</span> <span style="color:var(--text);font-weight:600;">Fees</span>
            </nav>
            <h1>Fees Management</h1>
        </div>
        <div class="page-actions">
            <?php if ($role === 'admin'): ?>
            <button class="btn btn-success btn-sm" onclick="showToast('Exporting to Excel...','info')"><i class="fas fa-file-excel me-1"></i>Export to Excel</button>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addFeeModal"><i class="fas fa-plus me-1"></i>Add Fee Record</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($role === 'student'): ?>
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="glass-card p-4 text-center">
                <h6 class="text-muted mb-3">Fee Summary</h6>
                <div class="progress-ring-container d-inline-flex" style="width:120px;height:120px;">
                    <svg class="progress-ring" width="120" height="120">
                        <defs><linearGradient id="feeRingGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                            <stop offset="0%" stop-color="#10b981"/><stop offset="100%" stop-color="#3b82f6"/>
                        </linearGradient></defs>
                        <circle class="ring-bg" cx="60" cy="60" r="45" stroke-width="8"/>
                        <circle class="ring-fill" cx="60" cy="60" r="45" stroke-width="8" stroke="url(#feeRingGrad)"
                                style="stroke-dasharray:283;stroke-dashoffset:<?php echo 283 - ($feePct/100)*283; ?>;transition:stroke-dashoffset 1.5s ease;"/>
                    </svg>
                    <span class="ring-text" style="font-size:1.5rem;font-weight:800;"><?php echo $feePct; ?>%</span>
                </div>
                <div class="mt-3">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Total Fees:</span><strong>₹<?php echo number_format($totalAmt); ?></strong></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Paid:</span><strong style="color:var(--success);">₹<?php echo number_format($paidAmt); ?></strong></div>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Pending:</span><strong style="color:var(--error);">₹<?php echo number_format($pendingAmt); ?></strong></div>
                </div>
                <?php if ($nextDue): ?>
                <?php $daysLeft = $nextDue['due_date'] ? floor((strtotime($nextDue['due_date']) - time()) / 86400) : 0; ?>
                <div class="mt-3 p-2" style="background:<?php echo $daysLeft <= 7 ? 'var(--error-bg)' : 'var(--warning-bg)'; ?>;border-radius:var(--radius-sm);">
                    <span style="font-size:0.85rem;font-weight:600;color:<?php echo $daysLeft <= 7 ? 'var(--error)' : 'var(--warning)'; ?>;">
                        <i class="fas fa-clock me-1"></i><?php echo $daysLeft > 0 ? "$daysLeft days until due" : "Overdue"; ?>
                    </span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-8">
            <div class="glass-card p-4 mb-4">
                <h5 class="font-bold mb-3"><i class="fas fa-credit-card me-2 text-primary"></i>Make Payment</h5>
                <button class="btn btn-primary btn-lg" onclick="showToast('Redirecting to payment gateway...','info')" style="width:100%;">
                    <i class="fas fa-external-link-alt me-2"></i>Pay Online
                </button>
                <p class="text-muted text-sm mt-2 mb-0">Secure payment via our partners. UPI, cards, and net banking accepted.</p>
            </div>
            <div class="glass-card p-4">
                <h5 class="font-bold mb-3"><i class="fas fa-history me-2 text-primary"></i>Payment History</h5>
                <?php if (!empty($fees)): ?>
                <div class="data-table-wrapper" style="border:none;box-shadow:none;background:transparent;">
                    <table class="data-table">
                        <thead><tr><th>Academic Year</th><th>Semester</th><th>Amount</th><th>Paid</th><th>Status</th><th>Due Date</th></tr></thead>
                        <tbody>
                            <?php foreach ($fees as $f):
                                $statusMap = ['paid'=>'badge-success','pending'=>'badge-error','partial'=>'badge-warning'];
                            ?>
                            <tr>
                                <td data-label="Year"><?php echo htmlspecialchars($f['academic_year'] ?? 'N/A'); ?></td>
                                <td data-label="Sem"><?php echo htmlspecialchars(getSemesterName($f['semester'] ?? 0)); ?></td>
                                <td data-label="Amount">₹<?php echo number_format($f['amount'], 2); ?></td>
                                <td data-label="Paid">₹<?php echo number_format($f['paid_amount'], 2); ?></td>
                                <td data-label="Status"><span class="badge <?php echo $statusMap[$f['status']] ?? 'badge-primary'; ?>"><?php echo htmlspecialchars(ucfirst($f['status'])); ?></span></td>
                                <td data-label="Due"><?php echo formatDate($f['due_date']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-receipt"></i></div><h6>No fee records found</h6></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php elseif ($role === 'faculty'): ?>
    <div class="glass-card p-4">
        <h5 class="font-bold mb-3"><i class="fas fa-users me-2 text-primary"></i>Department Students - Fee Status</h5>
        <p class="text-muted mb-4">Read-only view of your department students' fee status.</p>
        <?php if (!empty($deptStudents)): ?>
        <div class="data-table-wrapper">
            <table class="data-table">
                <thead><tr><th>ID</th><th>Name</th><th>Semester</th><th>Total Fees</th><th>Paid</th><th>Pending</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($deptStudents as $s):
                        $f = $db->fetchOne("SELECT SUM(amount) AS total, SUM(paid_amount) AS paid FROM fees WHERE student_id = ?", [$s['id']]);
                        $ft = $f['total'] ?? 0; $fp = $f['paid'] ?? 0; $fPending = $ft - $fp;
                        $overall = $ft > 0 ? ($fp >= $ft ? 'paid' : ($fp > 0 ? 'partial' : 'pending')) : 'pending';
                        $sm = ['paid'=>'badge-success','pending'=>'badge-error','partial'=>'badge-warning'];
                    ?>
                    <tr>
                        <td data-label="ID"><?php echo htmlspecialchars($s['student_id']); ?></td>
                        <td data-label="Name"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></td>
                        <td data-label="Sem"><?php echo htmlspecialchars($s['semester'] ?? 'N/A'); ?></td>
                        <td data-label="Total">₹<?php echo number_format($ft, 2); ?></td>
                        <td data-label="Paid">₹<?php echo number_format($fp, 2); ?></td>
                        <td data-label="Pending">₹<?php echo number_format($fPending, 2); ?></td>
                        <td data-label="Status"><span class="badge <?php echo $sm[$overall]; ?>"><?php echo htmlspecialchars(ucfirst($overall)); ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state"><div class="empty-icon"><i class="fas fa-users"></i></div><h6>No students found</h6></div>
        <?php endif; ?>
    </div>

    <?php elseif ($role === 'admin'): ?>
    <div class="filter-bar glass-card mb-4">
        <div class="search-box">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="search-input" placeholder="Search by name or ID..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
        </div>
        <select class="filter-select" onchange="filterFees()" id="statusFilter">
            <option value="">All Status</option>
            <option value="paid" <?php echo ($statusFilter ?? '') === 'paid' ? 'selected' : ''; ?>>Paid</option>
            <option value="pending" <?php echo ($statusFilter ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option>
            <option value="partial" <?php echo ($statusFilter ?? '') === 'partial' ? 'selected' : ''; ?>>Partial</option>
        </select>
        <select class="filter-select" onchange="filterFees()" id="deptFilter">
            <option value="">All Departments</option>
            <?php foreach ($departments as $d): ?>
            <option value="<?php echo $d['id']; ?>" <?php echo ($deptFilter ?? '') == $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <select class="filter-select" onchange="filterFees()" id="semFilter">
            <option value="">All Semesters</option>
            <?php for ($i = 1; $i <= 8; $i++): ?>
            <option value="<?php echo $i; ?>" <?php echo ($semFilter ?? '') == $i ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
            <?php endfor; ?>
        </select>
        <a href="<?php echo SITE_URL; ?>pages/fees.php" class="btn btn-ghost btn-sm"><i class="fas fa-redo me-1"></i>Reset</a>
    </div>

    <div class="glass-card p-4">
        <h5 class="font-bold mb-3"><i class="fas fa-exchange-alt me-2 text-primary"></i>All Transactions</h5>
        <?php if (!empty($transactions)): ?>
        <div class="data-table-wrapper">
            <table class="data-table">
                <thead><tr><th>Student</th><th>Dept</th><th>Amount</th><th>Paid</th><th>Due Date</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($transactions as $t):
                        $sm = ['paid'=>'badge-success','pending'=>'badge-error','partial'=>'badge-warning'];
                    ?>
                    <tr>
                        <td data-label="Student"><?php echo htmlspecialchars($t['first_name'] . ' ' . $t['last_name']); ?><br><small style="color:var(--text-muted);"><?php echo htmlspecialchars($t['student_id']); ?></small></td>
                        <td data-label="Dept"><?php echo htmlspecialchars($t['dept_name'] ?? 'N/A'); ?></td>
                        <td data-label="Amount">₹<?php echo number_format($t['amount'], 2); ?></td>
                        <td data-label="Paid">₹<?php echo number_format($t['paid_amount'], 2); ?></td>
                        <td data-label="Due"><?php echo formatDate($t['due_date']); ?></td>
                        <td data-label="Status"><span class="badge <?php echo $sm[$t['status']] ?? 'badge-primary'; ?>"><?php echo htmlspecialchars(ucfirst($t['status'])); ?></span></td>
                        <td data-label="Actions">
                            <div class="table-actions">
                                <button class="edit-btn" onclick="showToast('Edit fee record','info')"><i class="fas fa-edit"></i></button>
                                <button class="view-btn" onclick="showToast('View details','info')"><i class="fas fa-eye"></i></button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state"><div class="empty-icon"><i class="fas fa-receipt"></i></div><h6>No transactions found</h6><p>Try adjusting the filters or add a new fee record.</p></div>
        <?php endif; ?>
    </div>

    <div class="modal-overlay" id="addFeeModal" style="display:none;">
        <div class="modal glass-card">
            <div class="modal-header">
                <h2>Add Fee Record</h2>
                <button class="close-btn" onclick="document.getElementById('addFeeModal').style.display='none'"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" action="<?php echo SITE_URL; ?>api/add-fee.php">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
                <div class="form-group">
                    <label>Student ID</label>
                    <input type="text" name="student_id" class="form-input" placeholder="Enter Student ID" required>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Amount (₹)</label>
                            <input type="number" name="amount" class="form-input" step="0.01" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Paid Amount (₹)</label>
                            <input type="number" name="paid_amount" class="form-input" step="0.01" value="0">
                        </div>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Due Date</label>
                            <input type="date" name="due_date" class="form-input" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Payment Status</label>
                            <select name="status" class="form-input">
                                <option value="pending">Pending</option>
                                <option value="paid">Paid</option>
                                <option value="partial">Partial</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Semester</label>
                            <select name="semester" class="form-input">
                                <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Academic Year</label>
                            <input type="text" name="academic_year" class="form-input" value="<?php echo date('Y') . '-' . (date('y')+1); ?>">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-ghost" onclick="document.getElementById('addFeeModal').style.display='none'">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Record</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    document.querySelector('.close-btn')?.addEventListener('click', function() {
        document.getElementById('addFeeModal').style.display = 'none';
    });
    </script>
    <?php endif; ?>
</div>

<style>
.nav-tabs .nav-link.active { color: var(--primary) !important; border-bottom-color: var(--primary) !important; }
</style>

<script>
function filterFees() {
    const status = document.getElementById('statusFilter')?.value || '';
    const dept = document.getElementById('deptFilter')?.value || '';
    const sem = document.getElementById('semFilter')?.value || '';
    const params = new URLSearchParams(window.location.search);
    if (status) params.set('status', status); else params.delete('status');
    if (dept) params.set('department', dept); else params.delete('department');
    if (sem) params.set('semester', sem); else params.delete('semester');
    window.location.search = params.toString();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
