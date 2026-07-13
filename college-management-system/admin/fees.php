<?php
define('PAGE_TITLE', 'Fees Management');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();
$csrf = generateCSRF();
$errors = [];
$success = '';

$dept_filter = intval($_GET['department'] ?? 0);
$sem_filter = intval($_GET['semester'] ?? 0);
$status_filter = trim($_GET['status'] ?? '');

$where = ['1=1']; $params = [];
if ($dept_filter > 0) { $where[] = 's.department_id = ?'; $params[] = $dept_filter; }
if ($sem_filter > 0) { $where[] = 'f.semester = ?'; $params[] = $sem_filter; }
if ($status_filter) { $where[] = 'f.status = ?'; $params[] = $status_filter; }
$whereClause = implode(' AND ', $where);

$fees = $db->fetchAll("SELECT f.*, s.first_name, s.last_name, s.student_id FROM fees f JOIN students s ON f.student_id = s.id WHERE $whereClause ORDER BY f.created_at DESC LIMIT 100", $params);
$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name");
$students = $db->fetchAll("SELECT s.*, d.name as dept_name FROM students s LEFT JOIN departments d ON s.department_id = d.id WHERE s.status = 'active' ORDER BY s.first_name ASC");

$totalCollected = $db->fetchOne("SELECT COALESCE(SUM(paid_amount), 0) as total FROM fees WHERE status = 'paid'")['total'] ?? 0;
$pendingAmount = $db->fetchOne("SELECT COALESCE(SUM(amount - paid_amount), 0) as total FROM fees WHERE status IN ('pending','partial')")['total'] ?? 0;
$totalFeeStudents = $db->fetchOne("SELECT COUNT(DISTINCT student_id) as count FROM fees")['count'] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        if ($action === 'add') {
            $sid = intval($_POST['student_id'] ?? 0);
            $amount = floatval($_POST['amount'] ?? 0);
            $due_date = $_POST['due_date'] ?? '';
            $semester = intval($_POST['semester'] ?? 1);
            if ($sid && $amount > 0 && $due_date) {
                $db->insert('fees', ['student_id' => $sid, 'amount' => $amount, 'due_date' => $due_date, 'status' => 'pending', 'semester' => $semester, 'academic_year' => date('Y') . '-' . (date('Y') + 1)]);
                logActivity($auth->getUserId(), "Added fee record for student ID: $sid, amount: $amount");
                $success = 'Fee record added successfully.';
            } else $errors[] = 'All fields are required.';
        } elseif ($action === 'mark_paid') {
            $id = intval($_POST['id'] ?? 0);
            $method = trim($_POST['payment_method'] ?? 'cash');
            if ($id) {
                $db->update('fees', ['status' => 'paid', 'paid_amount' => $db->fetchOne("SELECT amount FROM fees WHERE id = ?", [$id])['amount'] ?? 0, 'payment_date' => date('Y-m-d'), 'payment_method' => $method], 'id = ?', [$id]);
                $success = 'Fee marked as paid.';
            }
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id && $db->delete('fees', 'id = ?', [$id])) $success = 'Fee record deleted.';
        } elseif ($action === 'export') {
            $all = $db->fetchAll("SELECT s.student_id, s.first_name, s.last_name, f.amount, f.paid_amount, (f.amount - f.paid_amount) as pending, f.due_date, f.status, f.payment_date FROM fees f JOIN students s ON f.student_id = s.id ORDER BY f.id");
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=fees_export.csv');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Student ID', 'First Name', 'Last Name', 'Total Fee', 'Paid', 'Pending', 'Due Date', 'Status', 'Payment Date']);
            foreach ($all as $r) fputcsv($out, $r);
            fclose($out); exit;
        }
    }
}
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-money-bill-wave me-2"></i>Fees Management</h1>
        <div class="page-actions">
            <button class="btn btn-primary btn-sm" onclick="openModal('addFeeModal')"><i class="fas fa-plus"></i> Add Fee Record</button>
            <button class="btn btn-success btn-sm" onclick="document.getElementById('exportFeeForm').submit()"><i class="fas fa-download"></i> Export</button>
        </div>
    </div>
    <?php if ($errors): ?><div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
    <form id="exportFeeForm" method="post" style="display:none"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="export"></form>

    <div class="dashboard-grid mb-3">
        <div class="stat-card glass-card"><div class="stat-icon" style="background:var(--gradient-primary)"><i class="fas fa-rupee-sign"></i></div><div class="stat-content"><div class="stat-value"><?php echo number_format($totalCollected, 2); ?></div><div class="stat-label">Total Collected</div></div></div>
        <div class="stat-card glass-card"><div class="stat-icon" style="background:linear-gradient(135deg,#EF4444,#DC2626)"><i class="fas fa-exclamation-circle"></i></div><div class="stat-content"><div class="stat-value"><?php echo number_format($pendingAmount, 2); ?></div><div class="stat-label">Pending Amount</div></div></div>
        <div class="stat-card glass-card"><div class="stat-icon" style="background:linear-gradient(135deg,#8B5CF6,#6366F1)"><i class="fas fa-users"></i></div><div class="stat-content"><div class="stat-value"><?php echo $totalFeeStudents; ?></div><div class="stat-label">Total Fee Students</div></div></div>
    </div>

    <div class="filter-bar glass-card">
        <div class="search-box"><i class="fas fa-search search-icon"></i><input type="text" class="admin-search-input" placeholder="Search..."></div>
        <select class="filter-select" onchange="window.location.href='?department='+this.value+'&semester=<?php echo $sem_filter; ?>&status=<?php echo $status_filter; ?>'"><option value="">All Depts</option><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo $dept_filter === $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?></select>
        <select class="filter-select" onchange="window.location.href='?semester='+this.value+'&department=<?php echo $dept_filter; ?>&status=<?php echo $status_filter; ?>'"><option value="">Semester</option><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?php echo $i; ?>" <?php echo $sem_filter === $i ? 'selected' : ''; ?>>Sem <?php echo $i; ?></option><?php endfor; ?></select>
        <select class="filter-select" onchange="window.location.href='?status='+this.value+'&department=<?php echo $dept_filter; ?>&semester=<?php echo $sem_filter; ?>'"><option value="">All Status</option><option value="paid" <?php echo $status_filter === 'paid' ? 'selected' : ''; ?>>Paid</option><option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option><option value="partial" <?php echo $status_filter === 'partial' ? 'selected' : ''; ?>>Partial</option></select>
    </div>

    <div class="data-table-wrapper">
        <table class="data-table">
            <thead><tr><th>Student ID</th><th>Name</th><th>Total Fee</th><th>Paid</th><th>Pending</th><th>Due Date</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (!empty($fees)): ?>
                <?php foreach ($fees as $f): ?>
                <?php $pending = $f['amount'] - $f['paid_amount']; ?>
                <tr>
                    <td><?php echo htmlspecialchars($f['student_id']); ?></td>
                    <td><?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?></td>
                    <td><?php echo number_format($f['amount'], 2); ?></td>
                    <td><?php echo number_format($f['paid_amount'], 2); ?></td>
                    <td class="<?php echo $pending > 0 ? 'text-danger fw-bold' : ''; ?>"><?php echo number_format($pending, 2); ?></td>
                    <td><?php echo formatDate($f['due_date']); ?></td>
                    <td><span class="badge badge-<?php echo $f['status'] === 'paid' ? 'success' : ($f['status'] === 'partial' ? 'warning' : 'error'); ?>"><?php echo htmlspecialchars(ucfirst($f['status'])); ?></span></td>
                    <td>
                        <div class="table-actions">
                            <?php if ($f['status'] !== 'paid'): ?>
                            <button class="view-btn" onclick="markPaid(<?php echo $f['id']; ?>)"><i class="fas fa-check"></i></button>
                            <?php endif; ?>
                            <form method="post" style="display:inline" onsubmit="return confirm('Delete this fee record?')"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $f['id']; ?>"><button type="submit" class="delete-btn"><i class="fas fa-trash"></i></button></form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="8" class="text-center py-5 text-muted"><i class="fas fa-money-bill-wave fa-3x mb-3 d-block"></i>No fee records found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="addFeeModal">
    <div class="modal glass-card">
        <div class="modal-header"><h2>Add Fee Record</h2><button class="close-btn" onclick="closeModal('addFeeModal')"><i class="fas fa-times"></i></button></div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" value="add">
            <div class="form-group"><label>Student</label><select name="student_id" class="form-input" required><option value="">Select Student</option><?php foreach ($students as $s): ?><option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name'] . ' (' . $s['student_id'] . ')'); ?></option><?php endforeach; ?></select></div>
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group"><label>Amount</label><input type="number" name="amount" class="form-input" step="0.01" required></div>
                <div class="form-group"><label>Due Date</label><input type="date" name="due_date" class="form-input" required></div>
            </div>
            <div class="form-group"><label>Semester</label><select name="semester" class="form-input"><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?php echo $i; ?>">Sem <?php echo $i; ?></option><?php endfor; ?></select></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('addFeeModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="markPaidModal">
    <div class="modal glass-card">
        <div class="modal-header"><h2>Mark as Paid</h2><button class="close-btn" onclick="closeModal('markPaidModal')"><i class="fas fa-times"></i></button></div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" value="mark_paid">
            <input type="hidden" name="id" id="paidId" value="0">
            <div class="form-group"><label>Payment Method</label><select name="payment_method" class="form-input"><option value="cash">Cash</option><option value="card">Card</option><option value="bank_transfer">Bank Transfer</option><option value="online">Online</option><option value="cheque">Cheque</option></select></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('markPaidModal')">Cancel</button>
                <button type="submit" class="btn btn-success">Confirm Payment</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function markPaid(id) { document.getElementById('paidId').value = id; openModal('markPaidModal'); }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
