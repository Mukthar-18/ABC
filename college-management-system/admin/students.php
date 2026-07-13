<?php
define('PAGE_TITLE', 'Student Management');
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
$sem_filter = intval($_GET['semester'] ?? 0);

$where = ['1=1']; $params = [];
if ($search) { $where[] = '(s.first_name LIKE ? OR s.last_name LIKE ? OR s.email LIKE ? OR s.student_id LIKE ?)'; $p = "%$search%"; array_push($params, $p, $p, $p, $p); }
if ($dept_filter > 0) { $where[] = 's.department_id = ?'; $params[] = $dept_filter; }
if ($sem_filter > 0) { $where[] = 's.semester = ?'; $params[] = $sem_filter; }
$whereClause = implode(' AND ', $where);

$totalQuery = $db->fetchOne("SELECT COUNT(*) as count FROM students s WHERE $whereClause", $params);
$totalRecords = $totalQuery['count'] ?? 0;
$totalPages = max(1, ceil($totalRecords / $limit));

$students = $db->fetchAll(
    "SELECT s.*, d.name as dept_name FROM students s LEFT JOIN departments d ON s.department_id = d.id WHERE $whereClause ORDER BY s.id DESC LIMIT $limit OFFSET $offset",
    $params
);
$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        if ($action === 'add' || $action === 'edit') {
            $first_name = trim($_POST['first_name'] ?? '');
            $last_name = trim($_POST['last_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $department_id = intval($_POST['department_id'] ?? 0);
            $semester = intval($_POST['semester'] ?? 1);
            $password = $_POST['password'] ?? '';
            $edit_id = intval($_POST['id'] ?? 0);

            if (!$first_name || !$last_name || !$email) $errors[] = 'Name and email are required.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';
            if ($phone && !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) $errors[] = 'Invalid phone number.';

            if (empty($errors)) {
                $imgPath = null;
                if (!empty($_FILES['profile_image']['name'])) {
                    $upl = uploadFile($_FILES['profile_image'], ['jpg','jpeg','png','gif','webp'], __DIR__ . '/../uploads/profiles');
                    if ($upl['success']) $imgPath = 'uploads/profiles/' . $upl['filename'];
                    else $errors[] = $upl['message'];
                }
                if (empty($errors)) {
                    if ($action === 'add') {
                        $code = $db->fetchOne("SELECT code FROM departments WHERE id = ?", [$department_id]);
                        $student_id = generateStudentId($code['code'] ?? 'GEN', date('y'));
                        $data = [
                            'student_id' => $student_id,
                            'first_name' => $first_name,
                            'last_name' => $last_name,
                            'email' => $email,
                            'phone' => $phone,
                            'department_id' => $department_id ?: null,
                            'semester' => $semester,
                            'password_hash' => $auth->hashPassword($password ?: 'student123'),
                            'status' => 'active',
                        ];
                        if ($imgPath) $data['profile_image'] = $imgPath;
                        if ($db->insert('students', $data)) {
                            logActivity($auth->getUserId(), "Added student: $first_name $last_name ($student_id)");
                            $success = "Student $student_id added successfully.";
                        } else $errors[] = 'Failed to add student.';
                    } else {
                        $data = ['first_name' => $first_name, 'last_name' => $last_name, 'email' => $email, 'phone' => $phone, 'department_id' => $department_id ?: null, 'semester' => $semester];
                        if ($password) $data['password_hash'] = $auth->hashPassword($password);
                        if ($imgPath) $data['profile_image'] = $imgPath;
                        if ($db->update('students', $data, 'id = ?', [$edit_id])) {
                            logActivity($auth->getUserId(), "Updated student ID: $edit_id");
                            $success = 'Student updated successfully.';
                        } else $errors[] = 'Failed to update student.';
                    }
                }
            }
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id && $db->delete('students', 'id = ?', [$id])) {
                logActivity($auth->getUserId(), "Deleted student ID: $id");
                $success = 'Student deleted successfully.';
            } else $errors[] = 'Failed to delete student.';
        } elseif ($action === 'bulk_delete') {
            $ids = array_map('intval', explode(',', $_POST['ids'] ?? ''));
            if (!empty($ids)) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $db->query("DELETE FROM students WHERE id IN ($placeholders)", $ids);
                logActivity($auth->getUserId(), 'Bulk deleted ' . count($ids) . ' students');
                $success = count($ids) . ' students deleted successfully.';
            } else $errors[] = 'No students selected.';
        } elseif ($action === 'export') {
            $all = $db->fetchAll("SELECT s.student_id, s.first_name, s.last_name, s.email, s.phone, d.name as dept_name, s.semester, s.status FROM students s LEFT JOIN departments d ON s.department_id = d.id ORDER BY s.id DESC");
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=students_export.csv');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Student ID', 'First Name', 'Last Name', 'Email', 'Phone', 'Department', 'Semester', 'Status']);
            foreach ($all as $r) fputcsv($out, [$r['student_id'], $r['first_name'], $r['last_name'], $r['email'], $r['phone'], $r['dept_name'], $r['semester'], $r['status']]);
            fclose($out);
            exit;
        } elseif ($action === 'import') {
            if (!empty($_FILES['import_file']['tmp_name']) && ($handle = fopen($_FILES['import_file']['tmp_name'], 'r')) !== false) {
                $header = fgetcsv($handle);
                $imported = 0;
                while (($row = fgetcsv($handle)) !== false) {
                    $data = array_combine($header, $row);
                    if (!empty($data['email'])) {
                        $exists = $db->fetchOne("SELECT id FROM students WHERE email = ?", [$data['email']]);
                        if (!$exists) {
                            $dept = $db->fetchOne("SELECT id, code FROM departments WHERE name = ?", [$data['Department'] ?? '']);
                            $sid = generateStudentId($dept['code'] ?? 'GEN', date('y'));
                            $db->insert('students', [
                                'student_id' => $data['Student ID'] ?? $sid,
                                'first_name' => $data['First Name'] ?? $data['first_name'] ?? '',
                                'last_name' => $data['Last Name'] ?? $data['last_name'] ?? '',
                                'email' => $data['email'],
                                'phone' => $data['Phone'] ?? '',
                                'department_id' => $dept['id'] ?? null,
                                'semester' => intval($data['Semester'] ?? 1),
                                'password_hash' => $auth->hashPassword('student123'),
                                'status' => 'active',
                            ]);
                            $imported++;
                        }
                    }
                }
                fclose($handle);
                logActivity($auth->getUserId(), "Imported $imported students from CSV");
                $success = "$imported students imported successfully.";
            } else $errors[] = 'Please upload a valid CSV file.';
        }
    }
}

$editStudent = null;
if (isset($_GET['edit'])) {
    $editStudent = $db->fetchOne("SELECT * FROM students WHERE id = ?", [intval($_GET['edit'])]);
}
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-user-graduate me-2"></i>Student Management</h1>
        <div class="page-actions">
            <button class="btn btn-primary btn-sm" onclick="openModal('addStudentModal')"><i class="fas fa-plus"></i> Add Student</button>
            <button class="btn btn-success btn-sm btn-export" data-table="studentsTable" data-filename="students_export"><i class="fas fa-download"></i> Export</button>
            <button class="btn btn-ghost btn-sm" onclick="document.getElementById('importCsv').click()"><i class="fas fa-upload"></i> Import</button>
            <input type="file" id="importCsv" accept=".csv" style="display:none" onchange="this.form.submit()">
            <button class="btn btn-error btn-sm" id="bulk-delete-btn" data-endpoint="students.php"><i class="fas fa-trash"></i> Bulk Delete</button>
        </div>
    </div>

    <?php if ($errors): ?>
    <div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
    <div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" id="importForm">
        <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
        <input type="hidden" name="action" value="import">
        <input type="file" name="import_file" id="importFileInput" accept=".csv" style="display:none" onchange="document.getElementById('importForm').submit()">
    </form>

    <div class="filter-bar glass-card">
        <div class="search-box">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="admin-search-input" placeholder="Search students..." value="<?php echo htmlspecialchars($search); ?>" data-target="studentsTable">
        </div>
        <select class="filter-select" onchange="window.location.href='?department='+this.value+'&semester=<?php echo $sem_filter; ?>&search=<?php echo htmlspecialchars($search); ?>'">
            <option value="">All Departments</option>
            <?php foreach ($departments as $d): ?>
            <option value="<?php echo $d['id']; ?>" <?php echo $dept_filter === $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <select class="filter-select" onchange="window.location.href='?semester='+this.value+'&department=<?php echo $dept_filter; ?>&search=<?php echo htmlspecialchars($search); ?>'">
            <option value="">All Semesters</option>
            <?php for ($i = 1; $i <= 8; $i++): ?>
            <option value="<?php echo $i; ?>" <?php echo $sem_filter === $i ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
            <?php endfor; ?>
        </select>
    </div>

    <div class="data-table-wrapper">
        <table class="data-table" id="studentsTable">
            <thead>
                <tr>
                    <th><input type="checkbox" id="select-all" class="bulk-checkbox-master"></th>
                    <th>Student ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Department</th>
                    <th>Semester</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($students)): ?>
                <?php foreach ($students as $s): ?>
                <tr class="searchable-item">
                    <td><input type="checkbox" class="bulk-checkbox" value="<?php echo $s['id']; ?>"></td>
                    <td><strong><?php echo htmlspecialchars($s['student_id']); ?></strong></td>
                    <td><?php echo htmlspecialchars($s['first_name'] . ' ' . $s['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($s['email']); ?></td>
                    <td><?php echo htmlspecialchars($s['phone'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($s['dept_name'] ?? 'N/A'); ?></td>
                    <td><?php echo 'Sem ' . htmlspecialchars($s['semester'] ?? 'N/A'); ?></td>
                    <td><span class="badge badge-<?php echo $s['status'] === 'active' ? 'success' : ($s['status'] === 'inactive' ? 'error' : 'warning'); ?>"><?php echo htmlspecialchars(ucfirst($s['status'])); ?></span></td>
                    <td>
                        <div class="table-actions">
                            <button class="edit-btn" onclick="editStudent(<?php echo $s['id']; ?>, '<?php echo htmlspecialchars(addslashes($s['first_name'])); ?>', '<?php echo htmlspecialchars(addslashes($s['last_name'])); ?>', '<?php echo htmlspecialchars(addslashes($s['email'])); ?>', '<?php echo htmlspecialchars(addslashes($s['phone'] ?? '')); ?>', <?php echo $s['department_id'] ?? 0; ?>, <?php echo $s['semester'] ?? 1; ?>)"><i class="fas fa-edit"></i></button>
                            <button class="delete-btn" onclick="deleteItem(<?php echo $s['id']; ?>, 'student')"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="9" class="text-center py-5 text-muted"><i class="fas fa-inbox fa-3x mb-3 d-block"></i>No students found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="d-flex justify-content-between align-items-center mt-3">
        <small class="text-muted">Showing <?php echo $offset + 1; ?>-<?php echo min($offset + $limit, $totalRecords); ?> of <?php echo $totalRecords; ?></small>
        <nav>
            <ul class="pagination" style="display:flex;gap:0.5rem;list-style:none">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li><a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&department=<?php echo $dept_filter; ?>&semester=<?php echo $sem_filter; ?>" style="padding:0.4rem 0.8rem;border-radius:8px;background:<?php echo $i === $page ? 'var(--primary)' : 'var(--bg-alt)'; ?>;color:<?php echo $i === $page ? '#fff' : 'var(--text)'; ?>;text-decoration:none"><?php echo $i; ?></a></li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="addStudentModal">
    <div class="modal glass-card">
        <div class="modal-header">
            <h2 id="modalTitle">Add Student</h2>
            <button class="close-btn" onclick="closeModal('addStudentModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="post" enctype="multipart/form-data" class="needs-validation">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" id="formAction" value="add">
            <input type="hidden" name="id" id="studentId" value="0">
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" id="sFirstName" class="form-input" required>
                </div>
                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" id="sLastName" class="form-input" required>
                </div>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" id="sEmail" class="form-input" required>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" id="sPhone" class="form-input" placeholder="+1-234-567-8900">
            </div>
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group">
                    <label>Department</label>
                    <select name="department_id" id="sDept" class="form-input">
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $d): ?>
                        <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Semester</label>
                    <select name="semester" id="sSemester" class="form-input">
                        <?php for ($i = 1; $i <= 8; $i++): ?>
                        <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Password <small>(leave blank to keep current on edit)</small></label>
                <input type="password" name="password" class="form-input" minlength="6">
            </div>
            <div class="form-group">
                <label>Profile Image</label>
                <input type="file" name="profile_image" class="form-input image-upload-input" accept="image/*" data-preview="sImagePreview">
                <div id="sImagePreview" class="d-flex gap-2 mt-2 flex-wrap"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('addStudentModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Student</button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="deleteModal">
    <div class="modal glass-card">
        <div class="modal-header">
            <h2>Confirm Delete</h2>
            <button class="close-btn" onclick="closeModal('deleteModal')"><i class="fas fa-times"></i></button>
        </div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteId" value="0">
            <p>Are you sure you want to delete this student? This action cannot be undone.</p>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('deleteModal')">Cancel</button>
                <button type="submit" class="btn btn-error">Delete</button>
            </div>
        </form>
    </div>
</div>

<form method="post" id="bulkDeleteForm">
    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
    <input type="hidden" name="action" value="bulk_delete">
    <input type="hidden" name="ids" id="bulkDeleteIds" value="">
</form>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function editStudent(id, fn, ln, email, phone, dept, sem) {
    document.getElementById('modalTitle').textContent = 'Edit Student';
    document.getElementById('formAction').value = 'edit';
    document.getElementById('studentId').value = id;
    document.getElementById('sFirstName').value = fn;
    document.getElementById('sLastName').value = ln;
    document.getElementById('sEmail').value = email;
    document.getElementById('sPhone').value = phone;
    document.getElementById('sDept').value = dept;
    document.getElementById('sSemester').value = sem;
    openModal('addStudentModal');
}
function deleteItem(id) {
    document.getElementById('deleteId').value = id;
    openModal('deleteModal');
}
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('bulk-delete-btn')?.addEventListener('click', function() {
        let checked = document.querySelectorAll('.bulk-checkbox:checked');
        if (!checked.length) { showToast('Select students to delete.', 'warning'); return; }
        let ids = Array.from(checked).map(cb => cb.value).join(',');
        document.getElementById('bulkDeleteIds').value = ids;
        document.getElementById('bulkDeleteForm').submit();
    });
    document.getElementById('select-all')?.addEventListener('change', function() {
        document.querySelectorAll('.bulk-checkbox').forEach(cb => cb.checked = this.checked);
    });
    document.querySelectorAll('.bulk-checkbox').forEach(cb => {
        cb.addEventListener('change', function() {
            let all = document.querySelectorAll('.bulk-checkbox');
            let checked = document.querySelectorAll('.bulk-checkbox:checked');
            document.getElementById('select-all').checked = all.length === checked.length;
        });
    });
    document.querySelectorAll('.btn-export').forEach(btn => {
        btn.addEventListener('click', function() {
            let form = document.createElement('form');
            form.method = 'post';
            form.innerHTML = '<input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="export">';
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        });
    });
    document.getElementById('importCsv')?.addEventListener('change', function() {
        if (this.files.length) document.getElementById('importFileInput').name = 'import_file';
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
