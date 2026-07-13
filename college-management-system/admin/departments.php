<?php
define('PAGE_TITLE', 'Department Management');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();
$csrf = generateCSRF();
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        if ($action === 'add' || $action === 'edit') {
            $name = trim($_POST['name'] ?? '');
            $code = strtoupper(trim($_POST['code'] ?? ''));
            $desc = trim($_POST['description'] ?? '');
            $eid = intval($_POST['id'] ?? 0);
            if (!$name || !$code) $errors[] = 'Name and code are required.';
            if (empty($errors)) {
                if ($action === 'add') {
                    $existing = $db->fetchOne("SELECT id FROM departments WHERE code = ?", [$code]);
                    if ($existing) $errors[] = 'Department code already exists.';
                    else {
                        $db->insert('departments', ['name' => $name, 'code' => $code, 'description' => $desc]);
                        logActivity($auth->getUserId(), "Added department: $name ($code)");
                        $success = 'Department added successfully.';
                    }
                } else {
                    $db->update('departments', ['name' => $name, 'code' => $code, 'description' => $desc], 'id = ?', [$eid]);
                    logActivity($auth->getUserId(), "Updated department ID: $eid");
                    $success = 'Department updated successfully.';
                }
            }
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            $studentCount = $db->fetchOne("SELECT COUNT(*) as c FROM students WHERE department_id = ?", [$id])['c'] ?? 0;
            $facultyCount = $db->fetchOne("SELECT COUNT(*) as c FROM faculty WHERE department_id = ?", [$id])['c'] ?? 0;
            if ($studentCount > 0 || $facultyCount > 0) {
                $errors[] = "Cannot delete: $studentCount student(s) and $facultyCount faculty member(s) are associated with this department.";
            } else {
                $db->delete('departments', 'id = ?', [$id]);
                logActivity($auth->getUserId(), "Deleted department ID: $id");
                $success = 'Department deleted successfully.';
            }
        }
    }
}

$departments = $db->fetchAll("SELECT d.*, (SELECT COUNT(*) FROM students WHERE department_id = d.id) as student_count, (SELECT COUNT(*) FROM faculty WHERE department_id = d.id) as faculty_count FROM departments d ORDER BY d.name ASC");
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-building me-2"></i>Department Management</h1>
        <button class="btn btn-primary btn-sm" onclick="openModal('addDeptModal')"><i class="fas fa-plus"></i> Add Department</button>
    </div>
    <?php if ($errors): ?><div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="data-table-wrapper">
        <table class="data-table">
            <thead><tr><th>Department Name</th><th>Code</th><th>Description</th><th>Students</th><th>Faculty</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (!empty($departments)): ?>
                <?php foreach ($departments as $d): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($d['name']); ?></strong></td>
                    <td><span class="badge badge-primary"><?php echo htmlspecialchars($d['code']); ?></span></td>
                    <td><?php echo htmlspecialchars($d['description'] ?? 'N/A'); ?></td>
                    <td><span class="badge badge-info"><?php echo $d['student_count']; ?></span></td>
                    <td><span class="badge badge-info"><?php echo $d['faculty_count']; ?></span></td>
                    <td>
                        <div class="table-actions">
                            <button class="edit-btn" onclick="editDept(<?php echo $d['id']; ?>,'<?php echo htmlspecialchars(addslashes($d['name'])); ?>','<?php echo htmlspecialchars(addslashes($d['code'])); ?>','<?php echo htmlspecialchars(addslashes($d['description'] ?? '')); ?>')"><i class="fas fa-edit"></i></button>
                            <button class="delete-btn" onclick="deleteDept(<?php echo $d['id']; ?>)"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fas fa-building fa-3x mb-3 d-block"></i>No departments found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="addDeptModal">
    <div class="modal glass-card">
        <div class="modal-header"><h2 id="deptModalTitle">Add Department</h2><button class="close-btn" onclick="closeModal('addDeptModal')"><i class="fas fa-times"></i></button></div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" id="deptFormAction" value="add">
            <input type="hidden" name="id" id="deptId" value="0">
            <div class="form-group"><label>Department Name</label><input type="text" name="name" id="deptName" class="form-input" required></div>
            <div class="form-group"><label>Department Code</label><input type="text" name="code" id="deptCode" class="form-input" required style="text-transform:uppercase" placeholder="CSE"></div>
            <div class="form-group"><label>Description</label><textarea name="description" id="deptDesc" class="form-input" rows="3"></textarea></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('addDeptModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Department</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="deleteModal">
    <div class="modal glass-card">
        <div class="modal-header"><h2>Confirm Delete</h2><button class="close-btn" onclick="closeModal('deleteModal')"><i class="fas fa-times"></i></button></div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteId" value="0">
            <p class="text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Deleting a department with associated students or faculty is not allowed.</p>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('deleteModal')">Cancel</button>
                <button type="submit" class="btn btn-error">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function editDept(id, name, code, desc) {
    document.getElementById('deptModalTitle').textContent = 'Edit Department';
    document.getElementById('deptFormAction').value = 'edit';
    document.getElementById('deptId').value = id;
    document.getElementById('deptName').value = name;
    document.getElementById('deptCode').value = code;
    document.getElementById('deptDesc').value = desc;
    openModal('addDeptModal');
}
function deleteDept(id) { document.getElementById('deleteId').value = id; openModal('deleteModal'); }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
