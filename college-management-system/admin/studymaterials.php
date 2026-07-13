<?php
define('PAGE_TITLE', 'Study Materials');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();
$csrf = generateCSRF();
$errors = [];
$success = '';

$dept_filter = intval($_GET['department'] ?? 0);
$sem_filter = intval($_GET['semester'] ?? 0);
$type_filter = trim($_GET['type'] ?? '');
$search = trim($_GET['search'] ?? '');

$where = ['1=1']; $params = [];
if ($dept_filter > 0) { $where[] = 'm.department_id = ?'; $params[] = $dept_filter; }
if ($sem_filter > 0) { $where[] = 'm.semester = ?'; $params[] = $sem_filter; }
if ($type_filter) { $where[] = 'm.file_type = ?'; $params[] = $type_filter; }
if ($search) { $where[] = '(m.title LIKE ? OR m.description LIKE ?)'; $p = "%$search%"; array_push($params, $p, $p); }
$whereClause = implode(' AND ', $where);

$materials = $db->fetchAll("SELECT m.*, d.name as dept_name FROM study_materials m LEFT JOIN departments d ON m.department_id = d.id WHERE $whereClause ORDER BY m.created_at DESC LIMIT 100", $params);
$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name");
$types = ['notes', 'assignment', 'question_paper', 'ebook', 'other'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        if ($action === 'add' || $action === 'edit') {
            $title = trim($_POST['title'] ?? '');
            $desc = trim($_POST['description'] ?? '');
            $subject = trim($_POST['subject'] ?? '');
            $sem = intval($_POST['semester'] ?? 1);
            $dept = intval($_POST['department_id'] ?? 0);
            $type = $_POST['file_type'] ?? 'notes';
            $eid = intval($_POST['id'] ?? 0);
            if (!$title) $errors[] = 'Title required.';
            if (empty($errors)) {
                $file = null;
                if (!empty($_FILES['material_file']['name'])) {
                    $u = uploadFile($_FILES['material_file'], ['pdf','doc','docx','ppt','pptx','xls','xlsx','txt','zip'], __DIR__ . '/../uploads/materials');
                    if ($u['success']) $file = 'uploads/materials/' . $u['filename'];
                    else $errors[] = $u['message'];
                }
                if (empty($errors)) {
                    $d = ['title' => $title, 'description' => $desc, 'subject' => $subject, 'semester' => $sem, 'department_id' => $dept ?: null, 'file_type' => $type, 'uploaded_by' => $auth->getUserId()];
                    if ($file) $d['file_path'] = $file;
                    if ($action === 'add') {
                        if (!$file) $errors[] = 'File is required for new material.';
                        else { $db->insert('study_materials', $d); $success = 'Material uploaded.'; }
                    } else {
                        $db->update('study_materials', $d, 'id = ?', [$eid]);
                        $success = 'Material updated.';
                    }
                }
            }
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            $mat = $db->fetchOne("SELECT file_path FROM study_materials WHERE id = ?", [$id]);
            if ($mat && $db->delete('study_materials', 'id = ?', [$id])) {
                if ($mat['file_path']) deleteFile(__DIR__ . '/../' . $mat['file_path']);
                $success = 'Material deleted.';
            }
        }
    }
}
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-book me-2"></i>Study Materials</h1>
        <button class="btn btn-primary btn-sm" onclick="openModal('addMaterialModal')"><i class="fas fa-upload"></i> Upload Material</button>
    </div>
    <?php if ($errors): ?><div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="filter-bar glass-card">
        <div class="search-box"><i class="fas fa-search search-icon"></i><input type="text" class="admin-search-input" placeholder="Search by title..." value="<?php echo htmlspecialchars($search); ?>"></div>
        <select class="filter-select" onchange="window.location.href='?department='+this.value+'&semester=<?php echo $sem_filter; ?>&type=<?php echo $type_filter; ?>'"><option value="">All Depts</option><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo $dept_filter === $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?></select>
        <select class="filter-select" onchange="window.location.href='?semester='+this.value+'&department=<?php echo $dept_filter; ?>&type=<?php echo $type_filter; ?>'"><option value="">Semester</option><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?php echo $i; ?>" <?php echo $sem_filter === $i ? 'selected' : ''; ?>>Sem <?php echo $i; ?></option><?php endfor; ?></select>
        <select class="filter-select" onchange="window.location.href='?type='+this.value+'&department=<?php echo $dept_filter; ?>&semester=<?php echo $sem_filter; ?>'"><option value="">All Types</option><?php foreach ($types as $t): ?><option value="<?php echo $t; ?>" <?php echo $type_filter === $t ? 'selected' : ''; ?>><?php echo ucfirst(str_replace('_', ' ', $t)); ?></option><?php endforeach; ?></select>
    </div>

    <div class="data-table-wrapper">
        <table class="data-table">
            <thead><tr><th>Title</th><th>Subject</th><th>Type</th><th>Semester</th><th>Department</th><th>Uploaded</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (!empty($materials)): ?>
                <?php foreach ($materials as $m): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($m['title']); ?></strong></td>
                    <td><?php echo htmlspecialchars($m['subject'] ?? 'N/A'); ?></td>
                    <td><span class="badge badge-info"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $m['file_type'] ?? 'other'))); ?></span></td>
                    <td><?php echo $m['semester'] ? 'Sem ' . htmlspecialchars($m['semester']) : 'N/A'; ?></td>
                    <td><?php echo htmlspecialchars($m['dept_name'] ?? 'N/A'); ?></td>
                    <td><?php echo formatDate($m['created_at']); ?></td>
                    <td>
                        <div class="table-actions">
                            <?php if ($m['file_path']): ?><a href="<?php echo SITE_URL . htmlspecialchars($m['file_path']); ?>" class="view-btn" target="_blank"><i class="fas fa-download"></i></a><?php endif; ?>
                            <form method="post" style="display:inline" onsubmit="return confirm('Delete this material?')"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $m['id']; ?>"><button type="submit" class="delete-btn"><i class="fas fa-trash"></i></button></form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="7" class="text-center py-5 text-muted"><i class="fas fa-book fa-3x mb-3 d-block"></i>No study materials found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="addMaterialModal">
    <div class="modal glass-card" style="max-width:650px">
        <div class="modal-header"><h2>Upload Study Material</h2><button class="close-btn" onclick="closeModal('addMaterialModal')"><i class="fas fa-times"></i></button></div>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" value="add">
            <div class="form-group"><label>Title</label><input type="text" name="title" class="form-input" required></div>
            <div class="form-group"><label>Description</label><textarea name="description" class="form-input" rows="3"></textarea></div>
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group"><label>Subject</label><input type="text" name="subject" class="form-input"></div>
                <div class="form-group"><label>Type</label><select name="file_type" class="form-input"><?php foreach ($types as $t): ?><option value="<?php echo $t; ?>"><?php echo ucfirst(str_replace('_', ' ', $t)); ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group"><label>Semester</label><select name="semester" class="form-input"><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?php echo $i; ?>">Sem <?php echo $i; ?></option><?php endfor; ?></select></div>
                <div class="form-group"><label>Department</label><select name="department_id" class="form-input"><option value="">All</option><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="form-group"><label>File</label><input type="file" name="material_file" class="form-input" required accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('addMaterialModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Upload</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
