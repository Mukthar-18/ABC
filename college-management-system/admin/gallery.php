<?php
define('PAGE_TITLE', 'Gallery Management');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();
$csrf = generateCSRF();
$errors = [];
$success = '';

$cat_filter = trim($_GET['category'] ?? '');
$where = $cat_filter ? "WHERE category = ?" : "";
$params = $cat_filter ? [$cat_filter] : [];
$images = $db->fetchAll("SELECT * FROM gallery $where ORDER BY created_at DESC LIMIT 100", $params);
$categories = ['Events', 'Campus', 'Sports', 'Cultural', 'Academic'];
$galleryPath = SITE_URL . 'uploads/gallery/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        if ($action === 'upload') {
            $title = trim($_POST['title'] ?? '');
            $category = $_POST['category'] ?? 'Events';
            if (!$title) $errors[] = 'Title required.';
            if (empty($errors) && !empty($_FILES['image']['name'])) {
                $u = uploadFile($_FILES['image'], ['jpg','jpeg','png','gif','webp'], __DIR__ . '/../uploads/gallery');
                if ($u['success']) {
                    $db->insert('gallery', ['title' => $title, 'image_path' => 'uploads/gallery/' . $u['filename'], 'category' => $category, 'uploaded_by' => $auth->getUserId()]);
                    $success = 'Image uploaded successfully.';
                } else $errors[] = $u['message'];
            } else $errors[] = 'Please select an image.';
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            $img = $db->fetchOne("SELECT image_path FROM gallery WHERE id = ?", [$id]);
            if ($img && $db->delete('gallery', 'id = ?', [$id])) {
                deleteFile(__DIR__ . '/../' . $img['image_path']);
                $success = 'Image deleted.';
            }
        }
    }
}
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-images me-2"></i>Gallery Management</h1>
        <button class="btn btn-primary btn-sm" onclick="openModal('uploadModal')"><i class="fas fa-upload"></i> Upload Image</button>
    </div>
    <?php if ($errors): ?><div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="filter-bar glass-card">
        <select class="filter-select" onchange="window.location.href='?category='+this.value"><option value="">All Categories</option><?php foreach ($categories as $c): ?><option value="<?php echo $c; ?>" <?php echo $cat_filter === $c ? 'selected' : ''; ?>><?php echo $c; ?></option><?php endforeach; ?></select>
        <span class="text-muted small"><?php echo count($images); ?> image(s)</span>
    </div>

    <?php if (!empty($images)): ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:1.5rem">
        <?php foreach ($images as $img): ?>
        <div class="glass-card" style="overflow:hidden;padding:0">
            <div style="position:relative;height:200px;overflow:hidden">
                <img src="<?php echo SITE_URL . htmlspecialchars($img['image_path']); ?>" alt="<?php echo htmlspecialchars($img['title']); ?>" style="width:100%;height:100%;object-fit:cover;transition:transform 0.3s" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
            </div>
            <div style="padding:1rem">
                <h5 class="fw-bold"><?php echo htmlspecialchars($img['title']); ?></h5>
                <span class="badge badge-info"><?php echo htmlspecialchars($img['category'] ?? 'Uncategorized'); ?></span>
                <small class="d-block text-muted mt-1"><?php echo formatDate($img['created_at']); ?></small>
                <form method="post" class="mt-2" onsubmit="return confirm('Delete this image?')">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $img['id']; ?>">
                    <button type="submit" class="btn btn-error btn-sm"><i class="fas fa-trash"></i> Delete</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="text-center py-5 text-muted glass-card"><i class="fas fa-images fa-4x mb-3 d-block"></i><h4>No images in gallery</h4><p class="mb-0">Upload your first image to get started.</p></div>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="uploadModal">
    <div class="modal glass-card">
        <div class="modal-header"><h2>Upload Image</h2><button class="close-btn" onclick="closeModal('uploadModal')"><i class="fas fa-times"></i></button></div>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" value="upload">
            <div class="form-group"><label>Title</label><input type="text" name="title" class="form-input" required></div>
            <div class="form-group"><label>Category</label><select name="category" class="form-input"><?php foreach ($categories as $c): ?><option value="<?php echo $c; ?>"><?php echo $c; ?></option><?php endforeach; ?></select></div>
            <div class="form-group">
                <label>Image</label>
                <div class="drag-drop-zone" style="border:2px dashed var(--border);border-radius:12px;padding:2rem;text-align:center;cursor:pointer;transition:all 0.3s">
                    <i class="fas fa-cloud-upload-alt fa-3x mb-2" style="color:var(--primary)"></i>
                    <p class="mb-2">Drag & drop image here or click to browse</p>
                    <input type="file" name="image" class="form-input image-upload-input" accept="image/*" required data-preview="uploadPreview" style="display:none">
                    <button type="button" class="btn btn-sm btn-ghost" onclick="document.querySelector('.drag-drop-zone input').click()">Browse Files</button>
                    <div id="uploadPreview" class="d-flex gap-2 mt-3 flex-wrap justify-content-center"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('uploadModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Upload</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
document.querySelector('.drag-drop-zone')?.addEventListener('dragover', function(e) { e.preventDefault(); this.style.borderColor = 'var(--primary)'; this.style.background = 'var(--bg-alt)'; });
document.querySelector('.drag-drop-zone')?.addEventListener('dragleave', function(e) { this.style.borderColor = ''; this.style.background = ''; });
document.querySelector('.drag-drop-zone')?.addEventListener('drop', function(e) {
    e.preventDefault(); this.style.borderColor = ''; this.style.background = '';
    const input = this.querySelector('input[type="file"]');
    if (input && e.dataTransfer.files.length) { input.files = e.dataTransfer.files; input.dispatchEvent(new Event('change')); }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
