<?php
define('PAGE_TITLE', 'Notice Management');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();
$csrf = generateCSRF();
$errors = [];
$success = '';

$search = trim($_GET['search'] ?? '');
$cat_filter = trim($_GET['category'] ?? '');

$where = ['1=1']; $params = [];
if ($search) { $where[] = '(title LIKE ? OR content LIKE ?)'; $p = "%$search%"; array_push($params, $p, $p); }
if ($cat_filter) { $where[] = 'category = ?'; $params[] = $cat_filter; }
$whereClause = implode(' AND ', $where);

$notices = $db->fetchAll("SELECT n.*, a.username as posted_by_name FROM notices n LEFT JOIN admin_users a ON n.posted_by = a.id WHERE $whereClause ORDER BY n.created_at DESC LIMIT 100", $params);
$categories = ['Academic', 'Exam', 'Event', 'Holiday', 'General'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        if ($action === 'add' || $action === 'edit') {
            $title = trim($_POST['title'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $category = $_POST['category'] ?? 'General';
            $status = $_POST['status'] ?? 'active';
            $eid = intval($_POST['id'] ?? 0);
            if (!$title || !$content) $errors[] = 'Title and content required.';
            if (empty($errors)) {
                $att = null;
                if (!empty($_FILES['attachment']['name'])) {
                    $u = uploadFile($_FILES['attachment'], ['pdf','doc','docx','jpg','png','zip'], __DIR__ . '/../uploads/notices');
                    if ($u['success']) $att = 'uploads/notices/' . $u['filename'];
                    else $errors[] = $u['message'];
                }
                if (empty($errors)) {
                    if ($action === 'add') {
                        $d = ['title' => $title, 'content' => $content, 'category' => $category, 'posted_by' => $auth->getUserId(), 'status' => $status];
                        if ($att) $d['attachment'] = $att;
                        $db->insert('notices', $d);
                        $success = 'Notice posted successfully.';
                    } else {
                        $d = ['title' => $title, 'content' => $content, 'category' => $category, 'status' => $status];
                        if ($att) $d['attachment'] = $att;
                        $db->update('notices', $d, 'id = ?', [$eid]);
                        $success = 'Notice updated.';
                    }
                    logActivity($auth->getUserId(), "Notice $action: $title");
                }
            }
        } elseif ($action === 'toggle_pin') {
            $id = intval($_POST['id'] ?? 0);
            $notice = $db->fetchOne("SELECT * FROM notices WHERE id = ?", [$id]);
            if ($notice) {
                $newStatus = $notice['status'] === 'active' ? 'inactive' : 'active';
                $db->update('notices', ['status' => $newStatus], 'id = ?', [$id]);
                $success = 'Notice status toggled.';
            }
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id && $db->delete('notices', 'id = ?', [$id])) $success = 'Notice deleted.';
        }
    }
}
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-bullhorn me-2"></i>Notice Management</h1>
        <button class="btn btn-primary btn-sm" onclick="openModal('addNoticeModal')"><i class="fas fa-plus"></i> Post Notice</button>
    </div>
    <?php if ($errors): ?><div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="filter-bar glass-card">
        <div class="search-box"><i class="fas fa-search search-icon"></i><input type="text" class="admin-search-input" placeholder="Search by title..." value="<?php echo htmlspecialchars($search); ?>"></div>
        <select class="filter-select" onchange="window.location.href='?category='+this.value+'&search=<?php echo htmlspecialchars($search); ?>'"><option value="">All Categories</option><?php foreach ($categories as $c): ?><option value="<?php echo $c; ?>" <?php echo $cat_filter === $c ? 'selected' : ''; ?>><?php echo $c; ?></option><?php endforeach; ?></select>
    </div>

    <div class="data-table-wrapper">
        <table class="data-table">
            <thead><tr><th>Title</th><th>Category</th><th>Posted By</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php if (!empty($notices)): ?>
                <?php foreach ($notices as $n): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($n['title']); ?></strong></td>
                    <td><span class="badge badge-info"><?php echo htmlspecialchars($n['category'] ?? 'General'); ?></span></td>
                    <td><?php echo htmlspecialchars($n['posted_by_name'] ?? 'Admin'); ?></td>
                    <td><?php echo formatDateTime($n['created_at']); ?></td>
                    <td><span class="badge badge-<?php echo $n['status'] === 'active' ? 'success' : 'error'; ?>"><?php echo htmlspecialchars(ucfirst($n['status'])); ?></span></td>
                    <td>
                        <div class="table-actions">
                            <button class="edit-btn" onclick="editNotice(<?php echo $n['id']; ?>,'<?php echo htmlspecialchars(addslashes($n['title'])); ?>','<?php echo htmlspecialchars(addslashes($n['content'])); ?>','<?php echo htmlspecialchars(addslashes($n['category'] ?? 'General')); ?>','<?php echo $n['status']; ?>')"><i class="fas fa-edit"></i></button>
                            <form method="post" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="toggle_pin"><input type="hidden" name="id" value="<?php echo $n['id']; ?>"><button type="submit" class="view-btn" title="Toggle Status"><i class="fas fa-thumbtack"></i></button></form>
                            <form method="post" style="display:inline" onsubmit="return confirm('Delete this notice?')"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $n['id']; ?>"><button type="submit" class="delete-btn"><i class="fas fa-trash"></i></button></form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fas fa-bullhorn fa-3x mb-3 d-block"></i>No notices found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="addNoticeModal">
    <div class="modal glass-card" style="max-width:650px">
        <div class="modal-header"><h2 id="noticeModalTitle">Post Notice</h2><button class="close-btn" onclick="closeModal('addNoticeModal')"><i class="fas fa-times"></i></button></div>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" id="noticeFormAction" value="add">
            <input type="hidden" name="id" id="noticeId" value="0">
            <div class="form-group"><label>Title</label><input type="text" name="title" id="noticeTitle" class="form-input" required></div>
            <div class="form-group"><label>Content</label><textarea name="content" id="noticeContent" class="form-input" rows="5" required></textarea></div>
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group"><label>Category</label><select name="category" id="noticeCategory" class="form-input"><?php foreach ($categories as $c): ?><option value="<?php echo $c; ?>"><?php echo $c; ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>Status</label><select name="status" id="noticeStatus" class="form-input"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            </div>
            <div class="form-group"><label>Attachment (optional)</label><input type="file" name="attachment" class="form-input"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('addNoticeModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Notice</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function editNotice(id, title, content, category, status) {
    document.getElementById('noticeModalTitle').textContent = 'Edit Notice';
    document.getElementById('noticeFormAction').value = 'edit';
    document.getElementById('noticeId').value = id;
    document.getElementById('noticeTitle').value = title;
    document.getElementById('noticeContent').value = content;
    document.getElementById('noticeCategory').value = category;
    document.getElementById('noticeStatus').value = status;
    openModal('addNoticeModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
