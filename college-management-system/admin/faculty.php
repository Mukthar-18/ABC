<?php
define('PAGE_TITLE', 'Faculty Management');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();
$csrf = generateCSRF();
$errors = [];
$success = '';

$page = max(1, intval($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;
$search = trim($_GET['search'] ?? '');
$dept_filter = intval($_GET['department'] ?? 0);

$where = ['1=1']; $params = [];
if ($search) { $where[] = '(f.first_name LIKE ? OR f.last_name LIKE ? OR f.email LIKE ? OR f.faculty_id LIKE ?)'; $p = "%$search%"; array_push($params, $p, $p, $p, $p); }
if ($dept_filter > 0) { $where[] = 'f.department_id = ?'; $params[] = $dept_filter; }
$whereClause = implode(' AND ', $where);

$totalQuery = $db->fetchOne("SELECT COUNT(*) as count FROM faculty f WHERE $whereClause", $params);
$totalPages = max(1, ceil(($totalQuery['count'] ?? 0) / $limit));
$faculty = $db->fetchAll(
    "SELECT f.*, d.name as dept_name FROM faculty f LEFT JOIN departments d ON f.department_id = d.id WHERE $whereClause ORDER BY f.id DESC LIMIT $limit OFFSET $offset", $params
);
$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        if ($action === 'add' || $action === 'edit') {
            $fn = trim($_POST['first_name'] ?? ''); $ln = trim($_POST['last_name'] ?? '');
            $email = trim($_POST['email'] ?? ''); $phone = trim($_POST['phone'] ?? '');
            $dept = intval($_POST['department_id'] ?? 0); $qual = trim($_POST['qualification'] ?? '');
            $pass = $_POST['password'] ?? ''; $eid = intval($_POST['id'] ?? 0);
            if (!$fn || !$ln || !$email) $errors[] = 'Name and email required.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';
            if (empty($errors)) {
                $img = null;
                if (!empty($_FILES['profile_image']['name'])) {
                    $u = uploadFile($_FILES['profile_image'], ['jpg','jpeg','png','gif','webp'], __DIR__ . '/../uploads/profiles');
                    if ($u['success']) $img = 'uploads/profiles/' . $u['filename'];
                    else $errors[] = $u['message'];
                }
                if (empty($errors)) {
                    if ($action === 'add') {
                        $code = $db->fetchOne("SELECT code FROM departments WHERE id = ?", [$dept]);
                        $fid = strtoupper(substr($code['code'] ?? 'FAC', 0, 3)) . date('y') . str_pad(($db->fetchOne("SELECT COUNT(*) as c FROM faculty")['c'] ?? 0) + 1, 4, '0', STR_PAD_LEFT);
                        $data = ['faculty_id' => $fid, 'first_name' => $fn, 'last_name' => $ln, 'email' => $email, 'phone' => $phone, 'department_id' => $dept ?: null, 'qualification' => $qual, 'password_hash' => $auth->hashPassword($pass ?: 'faculty123'), 'status' => 'active'];
                        if ($img) $data['profile_image'] = $img;
                        if ($db->insert('faculty', $data)) { logActivity($auth->getUserId(), "Added faculty: $fn $ln ($fid)"); $success = "Faculty $fid added."; }
                        else $errors[] = 'Failed to add faculty.';
                    } else {
                        $data = ['first_name' => $fn, 'last_name' => $ln, 'email' => $email, 'phone' => $phone, 'department_id' => $dept ?: null, 'qualification' => $qual];
                        if ($pass) $data['password_hash'] = $auth->hashPassword($pass);
                        if ($img) $data['profile_image'] = $img;
                        if ($db->update('faculty', $data, 'id = ?', [$eid])) { logActivity($auth->getUserId(), "Updated faculty ID: $eid"); $success = 'Faculty updated.'; }
                        else $errors[] = 'Failed to update faculty.';
                    }
                }
            }
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id && $db->delete('faculty', 'id = ?', [$id])) { logActivity($auth->getUserId(), "Deleted faculty ID: $id"); $success = 'Faculty deleted.'; }
            else $errors[] = 'Failed to delete faculty.';
        } elseif ($action === 'export') {
            $all = $db->fetchAll("SELECT f.faculty_id, f.first_name, f.last_name, f.email, f.phone, d.name as dept, f.qualification, f.status FROM faculty f LEFT JOIN departments d ON f.department_id = d.id ORDER BY f.id");
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=faculty_export.csv');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Faculty ID', 'First Name', 'Last Name', 'Email', 'Phone', 'Department', 'Qualification', 'Status']);
            foreach ($all as $r) fputcsv($out, $r);
            fclose($out); exit;
        }
    }
}
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-chalkboard-teacher me-2"></i>Faculty Management</h1>
        <div class="page-actions">
            <button class="btn btn-primary btn-sm" onclick="openModal('addFacultyModal')"><i class="fas fa-plus"></i> Add Faculty</button>
            <button class="btn btn-success btn-sm" onclick="document.getElementById('exportForm').submit()"><i class="fas fa-download"></i> Export</button>
        </div>
    </div>
    <?php if ($errors): ?><div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <form id="exportForm" method="post" style="display:none"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="export"></form>

    <div class="filter-bar glass-card">
        <div class="search-box">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="admin-search-input" placeholder="Search faculty..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <select class="filter-select" onchange="window.location.href='?department='+this.value+'&search=<?php echo htmlspecialchars($search); ?>'">
            <option value="">All Departments</option>
            <?php foreach ($departments as $d): ?>
            <option value="<?php echo $d['id']; ?>" <?php echo $dept_filter === $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="data-table-wrapper">
        <table class="data-table" id="facultyTable">
            <thead><tr><th>Faculty ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Department</th><th>Qualification</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (!empty($faculty)): ?>
                <?php foreach ($faculty as $f): ?>
                <tr class="searchable-item">
                    <td><strong><?php echo htmlspecialchars($f['faculty_id']); ?></strong></td>
                    <td><?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($f['email']); ?></td>
                    <td><?php echo htmlspecialchars($f['phone'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($f['dept_name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($f['qualification'] ?? 'N/A'); ?></td>
                    <td><span class="badge badge-<?php echo $f['status'] === 'active' ? 'success' : 'warning'; ?>"><?php echo htmlspecialchars(ucfirst($f['status'])); ?></span></td>
                    <td>
                        <div class="table-actions">
                            <button class="edit-btn" onclick="editFaculty(<?php echo $f['id']; ?>,'<?php echo htmlspecialchars(addslashes($f['first_name'])); ?>','<?php echo htmlspecialchars(addslashes($f['last_name'])); ?>','<?php echo htmlspecialchars(addslashes($f['email'])); ?>','<?php echo htmlspecialchars(addslashes($f['phone'] ?? '')); ?>',<?php echo $f['department_id'] ?? 0; ?>,'<?php echo htmlspecialchars(addslashes($f['qualification'] ?? '')); ?>')"><i class="fas fa-edit"></i></button>
                            <button class="delete-btn" onclick="deleteFaculty(<?php echo $f['id']; ?>)"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="8" class="text-center py-5 text-muted"><i class="fas fa-inbox fa-3x mb-3 d-block"></i>No faculty found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="addFacultyModal">
    <div class="modal glass-card">
        <div class="modal-header"><h2 id="fModalTitle">Add Faculty</h2><button class="close-btn" onclick="closeModal('addFacultyModal')"><i class="fas fa-times"></i></button></div>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" id="fFormAction" value="add">
            <input type="hidden" name="id" id="fFacultyId" value="0">
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group"><label>First Name</label><input type="text" name="first_name" id="fFirstName" class="form-input" required></div>
                <div class="form-group"><label>Last Name</label><input type="text" name="last_name" id="fLastName" class="form-input" required></div>
            </div>
            <div class="form-group"><label>Email</label><input type="email" name="email" id="fEmail" class="form-input" required></div>
            <div class="form-group"><label>Phone</label><input type="text" name="phone" id="fPhone" class="form-input"></div>
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group"><label>Department</label><select name="department_id" id="fDept" class="form-input"><option value="">Select</option><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>Qualification</label><input type="text" name="qualification" id="fQual" class="form-input" placeholder="Ph.D., M.Tech"></div>
            </div>
            <div class="form-group"><label>Password <small>(leave blank to keep)</small></label><input type="password" name="password" class="form-input" minlength="6"></div>
            <div class="form-group"><label>Profile Image</label><input type="file" name="profile_image" class="form-input image-upload-input" accept="image/*"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('addFacultyModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Faculty</button>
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
            <p>Delete this faculty member? This cannot be undone.</p>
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
function editFaculty(id, fn, ln, email, phone, dept, qual) {
    document.getElementById('fModalTitle').textContent = 'Edit Faculty';
    document.getElementById('fFormAction').value = 'edit';
    document.getElementById('fFacultyId').value = id;
    document.getElementById('fFirstName').value = fn;
    document.getElementById('fLastName').value = ln;
    document.getElementById('fEmail').value = email;
    document.getElementById('fPhone').value = phone;
    document.getElementById('fDept').value = dept;
    document.getElementById('fQual').value = qual;
    openModal('addFacultyModal');
}
function deleteFaculty(id) { document.getElementById('deleteId').value = id; openModal('deleteModal'); }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
