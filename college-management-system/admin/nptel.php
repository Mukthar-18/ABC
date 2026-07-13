<?php
define('PAGE_TITLE', 'NPTEL Courses');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();
$csrf = generateCSRF();
$errors = [];
$success = '';

$courses = $db->fetchAll("SELECT * FROM nptel_links ORDER BY created_at DESC LIMIT 100");
$categories = ['Programming', 'C Language', 'Python', 'Java', 'Data Structures', 'DBMS', 'Operating Systems', 'Computer Networks', 'Cloud Computing', 'AI', 'ML', 'Data Science', 'Cyber Security', 'Web Development'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        if ($action === 'add' || $action === 'edit') {
            $name = trim($_POST['course_name'] ?? '');
            $cat = $_POST['category'] ?? '';
            $desc = trim($_POST['description'] ?? '');
            $url = trim($_POST['url'] ?? '');
            $active = intval($_POST['is_active'] ?? 1);
            $eid = intval($_POST['id'] ?? 0);
            if (!$name || !$url) $errors[] = 'Course name and URL required.';
            if (!filter_var($url, FILTER_VALIDATE_URL)) $errors[] = 'Invalid URL.';
            if (empty($errors)) {
                $thumb = null;
                if (!empty($_FILES['thumbnail']['name'])) {
                    $u = uploadFile($_FILES['thumbnail'], ['jpg','jpeg','png','gif','webp'], __DIR__ . '/../uploads/nptel');
                    if ($u['success']) $thumb = 'uploads/nptel/' . $u['filename'];
                    else $errors[] = $u['message'];
                }
                if (empty($errors)) {
                    $d = ['course_name' => $name, 'category' => $cat, 'description' => $desc, 'url' => $url, 'is_active' => $active];
                    if ($thumb) $d['thumbnail'] = $thumb;
                    if ($action === 'add') $db->insert('nptel_links', $d);
                    else $db->update('nptel_links', $d, 'id = ?', [$eid]);
                    $success = 'Course saved.';
                }
            }
        } elseif ($action === 'toggle') {
            $id = intval($_POST['id'] ?? 0);
            $c = $db->fetchOne("SELECT is_active FROM nptel_links WHERE id = ?", [$id]);
            if ($c) { $db->update('nptel_links', ['is_active' => $c['is_active'] ? 0 : 1], 'id = ?', [$id]); $success = 'Status toggled.'; }
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id && $db->delete('nptel_links', 'id = ?', [$id])) $success = 'Course deleted.';
        } elseif ($action === 'bulk_toggle') {
            $ids = array_map('intval', explode(',', $_POST['ids'] ?? ''));
            $val = intval($_POST['set_active'] ?? 1);
            if (!empty($ids)) foreach ($ids as $id) $db->update('nptel_links', ['is_active' => $val], 'id = ?', [$id]);
            $success = 'Bulk update done.';
        }
    }
}
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-graduation-cap me-2"></i>NPTEL Courses</h1>
        <button class="btn btn-primary btn-sm" onclick="openModal('addNptelModal')"><i class="fas fa-plus"></i> Add Course</button>
    </div>
    <?php if ($errors): ?><div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="data-table-wrapper">
        <table class="data-table">
            <thead><tr><th><input type="checkbox" id="nptelSelectAll"></th><th>Course Name</th><th>Category</th><th>URL</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (!empty($courses)): ?>
                <?php foreach ($courses as $c): ?>
                <tr>
                    <td><input type="checkbox" class="nptel-bulk" value="<?php echo $c['id']; ?>"></td>
                    <td><strong><?php echo htmlspecialchars($c['course_name']); ?></strong></td>
                    <td><span class="badge badge-info"><?php echo htmlspecialchars($c['category'] ?? 'N/A'); ?></span></td>
                    <td><a href="<?php echo htmlspecialchars($c['url']); ?>" target="_blank" class="text-primary"><?php echo htmlspecialchars(substr($c['url'], 0, 50)) . '...'; ?></a></td>
                    <td><span class="badge badge-<?php echo $c['is_active'] ? 'success' : 'error'; ?>"><?php echo $c['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
                    <td>
                        <div class="table-actions">
                            <button class="edit-btn" onclick="editNptel(<?php echo $c['id']; ?>,'<?php echo htmlspecialchars(addslashes($c['course_name'])); ?>','<?php echo htmlspecialchars(addslashes($c['category'] ?? '')); ?>','<?php echo htmlspecialchars(addslashes($c['description'] ?? '')); ?>','<?php echo htmlspecialchars(addslashes($c['url'])); ?>',<?php echo $c['is_active']; ?>)"><i class="fas fa-edit"></i></button>
                            <form method="post" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?php echo $c['id']; ?>"><button type="submit" class="view-btn"><i class="fas fa-power-off"></i></button></form>
                            <form method="post" style="display:inline" onsubmit="return confirm('Delete?')"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $c['id']; ?>"><button type="submit" class="delete-btn"><i class="fas fa-trash"></i></button></form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fas fa-graduation-cap fa-3x mb-3 d-block"></i>No NPTEL courses added</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (!empty($courses)): ?>
    <div class="mt-2 d-flex gap-2">
        <button class="btn btn-sm btn-success" onclick="bulkNptel(1)"><i class="fas fa-check"></i> Activate Selected</button>
        <button class="btn btn-sm btn-error" onclick="bulkNptel(0)"><i class="fas fa-times"></i> Deactivate Selected</button>
    </div>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="addNptelModal">
    <div class="modal glass-card">
        <div class="modal-header"><h2 id="nptelModalTitle">Add NPTEL Course</h2><button class="close-btn" onclick="closeModal('addNptelModal')"><i class="fas fa-times"></i></button></div>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" id="nptelFormAction" value="add">
            <input type="hidden" name="id" id="nptelId" value="0">
            <div class="form-group"><label>Course Name</label><input type="text" name="course_name" id="nptelName" class="form-input" required></div>
            <div class="form-group"><label>Category</label><select name="category" id="nptelCat" class="form-input"><option value="">Select</option><?php foreach ($categories as $c): ?><option value="<?php echo $c; ?>"><?php echo $c; ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label>Description</label><textarea name="description" id="nptelDesc" class="form-input" rows="3"></textarea></div>
            <div class="form-group"><label>URL</label><input type="url" name="url" id="nptelUrl" class="form-input" required placeholder="https://nptel.ac.in/courses/..."></div>
            <div class="form-group"><label>Thumbnail</label><input type="file" name="thumbnail" class="form-input" accept="image/*"></div>
            <div class="form-group"><label>Active</label><select name="is_active" id="nptelActive" class="form-input"><option value="1">Active</option><option value="0">Inactive</option></select></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('addNptelModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<form method="post" id="bulkNptelForm"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="bulk_toggle"><input type="hidden" name="ids" id="bulkNptelIds"><input type="hidden" name="set_active" id="bulkNptelVal"></form>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function editNptel(id, name, cat, desc, url, active) {
    document.getElementById('nptelModalTitle').textContent = 'Edit Course';
    document.getElementById('nptelFormAction').value = 'edit';
    document.getElementById('nptelId').value = id;
    document.getElementById('nptelName').value = name;
    document.getElementById('nptelCat').value = cat;
    document.getElementById('nptelDesc').value = desc;
    document.getElementById('nptelUrl').value = url;
    document.getElementById('nptelActive').value = active;
    openModal('addNptelModal');
}
document.getElementById('nptelSelectAll')?.addEventListener('change', function() {
    document.querySelectorAll('.nptel-bulk').forEach(cb => cb.checked = this.checked);
});
function bulkNptel(val) {
    let checked = document.querySelectorAll('.nptel-bulk:checked');
    if (!checked.length) { showToast('Select courses.', 'warning'); return; }
    document.getElementById('bulkNptelIds').value = Array.from(checked).map(cb => cb.value).join(',');
    document.getElementById('bulkNptelVal').value = val;
    document.getElementById('bulkNptelForm').submit();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
