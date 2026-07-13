<?php
define('PAGE_TITLE', 'Social Media Management');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();
$csrf = generateCSRF();
$errors = [];
$success = '';

$prefilledPlatforms = [
    ['platform' => 'Instagram', 'icon' => 'fab fa-instagram'],
    ['platform' => 'Facebook', 'icon' => 'fab fa-facebook-f'],
    ['platform' => 'LinkedIn', 'icon' => 'fab fa-linkedin-in'],
    ['platform' => 'YouTube', 'icon' => 'fab fa-youtube'],
    ['platform' => 'WhatsApp', 'icon' => 'fab fa-whatsapp'],
    ['platform' => 'Telegram', 'icon' => 'fab fa-telegram-plane'],
    ['platform' => 'GitHub', 'icon' => 'fab fa-github'],
    ['platform' => 'X (Twitter)', 'icon' => 'fab fa-x-twitter'],
];

$links = $db->fetchAll("SELECT * FROM social_media_links ORDER BY id ASC");

if (empty($links)) {
    foreach ($prefilledPlatforms as $p) {
        $db->insert('social_media_links', ['platform' => $p['platform'], 'url' => '#', 'icon' => $p['icon'], 'is_active' => 0]);
    }
    $links = $db->fetchAll("SELECT * FROM social_media_links ORDER BY id ASC");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        if ($action === 'edit') {
            $id = intval($_POST['id'] ?? 0);
            $url = trim($_POST['url'] ?? '');
            $platform = trim($_POST['platform'] ?? '');
            $icon = trim($_POST['icon'] ?? '');
            $active = intval($_POST['is_active'] ?? 0);
            if ($id && $url) {
                $d = ['platform' => $platform, 'url' => $url, 'icon' => $icon, 'is_active' => $active];
                $db->update('social_media_links', $d, 'id = ?', [$id]);
                $success = 'Social link updated.';
            } else $errors[] = 'URL required.';
        }
    }
}
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-share-alt me-2"></i>Social Media Links</h1>
    </div>
    <?php if ($errors): ?><div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="data-table-wrapper">
        <table class="data-table">
            <thead><tr><th>Platform</th><th>URL</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($links as $l): ?>
                <tr>
                    <td><i class="<?php echo htmlspecialchars($l['icon'] ?? 'fas fa-link'); ?> me-2" style="color:var(--primary)"></i><strong><?php echo htmlspecialchars($l['platform']); ?></strong></td>
                    <td><a href="<?php echo htmlspecialchars($l['url']); ?>" target="_blank" class="text-primary"><?php echo htmlspecialchars(substr($l['url'], 0, 60)); ?></a></td>
                    <td><span class="badge badge-<?php echo $l['is_active'] ? 'success' : 'error'; ?>"><?php echo $l['is_active'] ? 'Active' : 'Disabled'; ?></span></td>
                    <td>
                        <div class="table-actions">
                            <button class="edit-btn" onclick="editSocial(<?php echo $l['id']; ?>,'<?php echo htmlspecialchars(addslashes($l['platform'])); ?>','<?php echo htmlspecialchars(addslashes($l['url'])); ?>','<?php echo htmlspecialchars(addslashes($l['icon'] ?? '')); ?>',<?php echo $l['is_active']; ?>)"><i class="fas fa-edit"></i></button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal-overlay" id="editSocialModal">
    <div class="modal glass-card">
        <div class="modal-header"><h2>Edit Social Link</h2><button class="close-btn" onclick="closeModal('editSocialModal')"><i class="fas fa-times"></i></button></div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="socialId" value="0">
            <div class="form-group"><label>Platform Name</label><input type="text" name="platform" id="socialPlatform" class="form-input" required></div>
            <div class="form-group"><label>URL</label><input type="url" name="url" id="socialUrl" class="form-input" required placeholder="https://..."></div>
            <div class="form-group"><label>Icon Class</label><input type="text" name="icon" id="socialIcon" class="form-input" placeholder="fab fa-instagram"></div>
            <div class="form-group"><label>Active</label><select name="is_active" id="socialActive" class="form-input"><option value="1">Active</option><option value="0">Disabled</option></select></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('editSocialModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function editSocial(id, platform, url, icon, active) {
    document.getElementById('socialId').value = id;
    document.getElementById('socialPlatform').value = platform;
    document.getElementById('socialUrl').value = url;
    document.getElementById('socialIcon').value = icon;
    document.getElementById('socialActive').value = active;
    openModal('editSocialModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
