<?php
define('PAGE_TITLE', 'System Settings');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();
$csrf = generateCSRF();
$errors = [];
$success = '';

$sections = ['general', 'theme', 'homepage', 'footer', 'academic', 'downloads', 'quick_links', 'contact_info'];
$activeTab = $_GET['tab'] ?? 'general';
if (!in_array($activeTab, $sections)) $activeTab = 'general';

function getVal($key) {
    $db = Database::getInstance();
    $r = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = ?", [$key]);
    return $r ? $r['setting_value'] : '';
}
function saveVal($key, $val) {
    $db = Database::getInstance();
    $existing = $db->fetchOne("SELECT id FROM settings WHERE setting_key = ?", [$key]);
    if ($existing) $db->update('settings', ['setting_value' => $val], 'setting_key = ?', [$key]);
    else $db->insert('settings', ['setting_key' => $key, 'setting_value' => $val]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        $tab = $_POST['tab'] ?? 'general';
        foreach ($_POST as $key => $val) {
            if (in_array($key, ['csrf_token', 'action', 'tab'])) continue;
            if (is_array($val)) $val = json_encode($val);
            saveVal($key, $val);
        }
        if (!empty($_FILES)) {
            $uploadDirs = ['logo' => 'uploads/logo', 'banner_image' => 'uploads/banner', 'hero_images' => 'uploads/hero'];
            foreach ($_FILES as $fkey => $finfo) {
                if (!empty($finfo['name'][0]) && is_array($finfo['name'])) {
                    foreach ($finfo['name'] as $i => $name) {
                        if ($finfo['error'][$i] === UPLOAD_ERR_OK) {
                            $file = ['name' => $name, 'type' => $finfo['type'][$i], 'tmp_name' => $finfo['tmp_name'][$i], 'error' => $finfo['error'][$i], 'size' => $finfo['size'][$i]];
                            $dir = $uploadDirs[$fkey] ?? 'uploads/misc';
                            $u = uploadFile($file, ['jpg','jpeg','png','gif','webp','svg'], __DIR__ . '/../' . $dir);
                            if ($u['success']) {
                                $existing = getVal($fkey);
                                $paths = $existing ? json_decode($existing, true) : [];
                                if (!is_array($paths)) $paths = [];
                                $paths[] = $dir . '/' . $u['filename'];
                                saveVal($fkey, json_encode($paths));
                            }
                        }
                    }
                } elseif (!empty($finfo['name'])) {
                    $file = $finfo;
                    $dir = $uploadDirs[$fkey] ?? 'uploads/misc';
                    $u = uploadFile($file, ['jpg','jpeg','png','gif','webp','svg'], __DIR__ . '/../' . $dir);
                    if ($u['success']) saveVal($fkey, $dir . '/' . $u['filename']);
                }
            }
        }
        if ($_POST['action'] ?? '' === 'delete_file') {
            $key = $_POST['file_key'] ?? '';
            $idx = intval($_POST['file_index'] ?? -1);
            if ($key && $idx >= 0) {
                $existing = getVal($key);
                $paths = $existing ? json_decode($existing, true) : [];
                if (isset($paths[$idx])) {
                    deleteFile(__DIR__ . '/../' . $paths[$idx]);
                    array_splice($paths, $idx, 1);
                    saveVal($key, json_encode($paths));
                }
            }
        }
        $success = 'Settings saved successfully.';
        logActivity($auth->getUserId(), "Updated settings tab: $tab");
    }
}

$tabs = [
    'general' => ['icon' => 'fa-cog', 'label' => 'General'],
    'theme' => ['icon' => 'fa-palette', 'label' => 'Theme'],
    'homepage' => ['icon' => 'fa-home', 'label' => 'Homepage'],
    'footer' => ['icon' => 'fa-shoe-prints', 'label' => 'Footer'],
    'academic' => ['icon' => 'fa-graduation-cap', 'label' => 'Academic'],
    'downloads' => ['icon' => 'fa-download', 'label' => 'Downloads'],
    'quick_links' => ['icon' => 'fa-link', 'label' => 'Quick Links'],
    'contact_info' => ['icon' => 'fa-address-book', 'label' => 'Contact Info'],
];
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-cogs me-2"></i>System Settings</h1>
    </div>
    <?php if ($errors): ?><div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

    <div class="glass-card" style="padding:0;overflow:hidden">
        <div style="display:flex;flex-wrap:wrap;border-bottom:1px solid var(--border);background:var(--bg-alt)">
            <?php foreach ($tabs as $key => $t): ?>
            <a href="?tab=<?php echo $key; ?>" style="padding:0.85rem 1.5rem;font-weight:600;font-size:0.9rem;color:<?php echo $activeTab === $key ? 'var(--primary)' : 'var(--text-secondary)'; ?>;border-bottom:2px solid <?php echo $activeTab === $key ? 'var(--primary)' : 'transparent'; ?>;transition:all 0.2s;text-decoration:none">
                <i class="fas <?php echo $t['icon']; ?> me-2"></i><?php echo $t['label']; ?>
            </a>
            <?php endforeach; ?>
        </div>

        <div style="padding:2rem">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
                <input type="hidden" name="tab" value="<?php echo $activeTab; ?>">

                <?php if ($activeTab === 'general'): ?>
                <h4 class="mb-4"><i class="fas fa-cog me-2"></i>General Settings</h4>
                <div class="form-group"><label>College Name</label><input type="text" name="site_name" class="form-input" value="<?php echo htmlspecialchars(getVal('site_name')); ?>"></div>
                <div class="form-group"><label>College Logo</label><input type="file" name="logo" class="form-input" accept="image/*"><?php $logo = getVal('logo'); if ($logo): ?><div class="mt-2"><img src="<?php echo SITE_URL . htmlspecialchars($logo); ?>" style="max-height:60px" alt="Logo"></div><?php endif; ?></div>
                <div class="form-group"><label>Website URL</label><input type="url" name="website_url" class="form-input" value="<?php echo htmlspecialchars(getVal('website_url')); ?>"></div>
                <div class="form-group"><label>Contact Email</label><input type="email" name="college_email" class="form-input" value="<?php echo htmlspecialchars(getVal('college_email')); ?>"></div>
                <div class="form-group"><label>Contact Phone</label><input type="text" name="college_phone" class="form-input" value="<?php echo htmlspecialchars(getVal('college_phone')); ?>"></div>
                <div class="form-group"><label>Address</label><textarea name="college_address" class="form-input" rows="3"><?php echo htmlspecialchars(getVal('college_address')); ?></textarea></div>

                <?php elseif ($activeTab === 'theme'): ?>
                <h4 class="mb-4"><i class="fas fa-palette me-2"></i>Theme Settings</h4>
                <div class="row" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.5rem">
                    <div class="form-group"><label>Primary Color</label><input type="color" name="primary_color" class="form-input color-picker-input" value="<?php echo htmlspecialchars(getVal('primary_color') ?: '#2563EB'); ?>" data-preview="primaryPreview"><div id="primaryPreview" style="height:30px;border-radius:8px;margin-top:0.5rem;background:<?php echo htmlspecialchars(getVal('primary_color') ?: '#2563EB'); ?>"></div></div>
                    <div class="form-group"><label>Secondary Color</label><input type="color" name="secondary_color" class="form-input color-picker-input" value="<?php echo htmlspecialchars(getVal('secondary_color') ?: '#06B6D4'); ?>" data-preview="secondaryPreview"><div id="secondaryPreview" style="height:30px;border-radius:8px;margin-top:0.5rem;background:<?php echo htmlspecialchars(getVal('secondary_color') ?: '#06B6D4'); ?>"></div></div>
                    <div class="form-group"><label>Accent Color</label><input type="color" name="accent_color" class="form-input color-picker-input" value="<?php echo htmlspecialchars(getVal('accent_color') ?: '#10B981'); ?>" data-preview="accentPreview"><div id="accentPreview" style="height:30px;border-radius:8px;margin-top:0.5rem;background:<?php echo htmlspecialchars(getVal('accent_color') ?: '#10B981'); ?>"></div></div>
                </div>
                <div class="form-group"><label>Dark Mode Default</label><select name="dark_mode_default" class="form-input"><option value="0" <?php echo getVal('dark_mode_default') === '0' ? 'selected' : ''; ?>>Light</option><option value="1" <?php echo getVal('dark_mode_default') === '1' ? 'selected' : ''; ?>>Dark</option></select></div>
                <div class="form-group"><label>Animations</label><select name="animations_enabled" class="form-input"><option value="1" <?php echo getVal('animations_enabled') !== '0' ? 'selected' : ''; ?>>On</option><option value="0" <?php echo getVal('animations_enabled') === '0' ? 'selected' : ''; ?>>Off</option></select></div>

                <?php elseif ($activeTab === 'homepage'): ?>
                <h4 class="mb-4"><i class="fas fa-home me-2"></i>Homepage Settings</h4>
                <div class="form-group"><label>Banner Title</label><input type="text" name="banner_title" class="form-input" value="<?php echo htmlspecialchars(getVal('banner_title')); ?>"></div>
                <div class="form-group"><label>Banner Subtitle</label><input type="text" name="banner_subtitle" class="form-input" value="<?php echo htmlspecialchars(getVal('banner_subtitle')); ?>"></div>
                <div class="form-group"><label>Banner Image</label><input type="file" name="banner_image" class="form-input" accept="image/*"><?php $bi = getVal('banner_image'); if ($bi): ?><div class="mt-2"><img src="<?php echo SITE_URL . htmlspecialchars($bi); ?>" style="max-height:80px" alt="Banner"></div><?php endif; ?></div>
                <div class="form-group"><label>Hero Images (multiple)</label><input type="file" name="hero_images[]" class="form-input" accept="image/*" multiple><?php $hero = getVal('hero_images'); if ($hero): $heroes = json_decode($hero, true); if (is_array($heroes)): foreach ($heroes as $i => $h): ?><div class="d-flex align-items-center gap-2 mt-2"><img src="<?php echo SITE_URL . htmlspecialchars($h); ?>" style="max-height:50px"> <button type="submit" name="action" value="delete_file" class="btn btn-error btn-sm" onclick="this.form.file_key.value='hero_images';this.form.file_index.value=<?php echo $i; ?>"><i class="fas fa-times"></i></button></div><?php endforeach; endif; endif; ?></div>
                <div class="form-group"><label>Featured Sections</label><div class="d-flex gap-3 flex-wrap"><?php $fs = ['about' => 'About Us', 'stats' => 'Statistics', 'features' => 'Features', 'testimonials' => 'Testimonials', 'contact' => 'Contact']; $enabled = json_decode(getVal('featured_sections'), true) ?: array_keys($fs); foreach ($fs as $k => $l): ?><label class="checkbox-group"><input type="checkbox" name="featured_sections[]" value="<?php echo $k; ?>" <?php echo in_array($k, $enabled) ? 'checked' : ''; ?>><span class="checkmark"></span><span class="checkbox-label"><?php echo $l; ?></span></label><?php endforeach; ?></div></div>

                <?php elseif ($activeTab === 'footer'): ?>
                <h4 class="mb-4"><i class="fas fa-shoe-prints me-2"></i>Footer Settings</h4>
                <div class="form-group"><label>Footer Text</label><input type="text" name="footer_text" class="form-input" value="<?php echo htmlspecialchars(getVal('footer_text')); ?>"></div>
                <div class="form-group"><label>Copyright Text</label><input type="text" name="copyright_text" class="form-input" value="<?php echo htmlspecialchars(getVal('copyright_text')); ?>"></div>
                <div class="form-group"><label>About Text</label><textarea name="about_text" class="form-input" rows="4"><?php echo htmlspecialchars(getVal('about_text')); ?></textarea></div>
                <div class="form-group"><label>Quick Links (JSON: [{"title":"...","url":"..."}])</label><textarea name="footer_quick_links" class="form-input" rows="4"><?php echo htmlspecialchars(getVal('footer_quick_links')); ?></textarea></div>

                <?php elseif ($activeTab === 'academic'): ?>
                <h4 class="mb-4"><i class="fas fa-graduation-cap me-2"></i>Academic Settings</h4>
                <div class="form-group"><label>Current Academic Year</label><input type="text" name="academic_year" class="form-input" value="<?php echo htmlspecialchars(getVal('academic_year') ?: date('Y') . '-' . (date('Y') + 1)); ?>"></div>
                <div class="form-group"><label>Current Semester</label><select name="current_semester" class="form-input"><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?php echo $i; ?>" <?php echo getVal('current_semester') == $i ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option><?php endfor; ?></select></div>
                <div class="form-group"><label>Semester Start Date</label><input type="date" name="semester_start_date" class="form-input" value="<?php echo htmlspecialchars(getVal('semester_start_date')); ?>"></div>
                <div class="form-group"><label>Exam Types (comma separated)</label><input type="text" name="exam_types" class="form-input" value="<?php echo htmlspecialchars(getVal('exam_types') ?: 'Midterm, Final, Quiz, Assignment'); ?>" placeholder="Midterm, Final, Quiz, Assignment"></div>
                <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                    <div class="form-group"><label>Passing Marks</label><input type="number" name="passing_marks" class="form-input" value="<?php echo htmlspecialchars(getVal('passing_marks') ?: '40'); ?>"></div>
                    <div class="form-group"><label>Grade A Minimum (%)</label><input type="number" name="exam_grade_a_min" class="form-input" value="<?php echo htmlspecialchars(getVal('exam_grade_a_min') ?: '90'); ?>"></div>
                </div>

                <?php elseif ($activeTab === 'downloads'): ?>
                <h4 class="mb-4"><i class="fas fa-download me-2"></i>Downloads Management</h4>
                <div class="form-group"><label>Add Downloadable File</label><input type="file" name="download_file" class="form-input"> <input type="text" name="download_title" class="form-input mt-2" placeholder="File title / description"></div>
                <p class="text-muted small">Uploaded files appear on the downloads page.</p>

                <?php elseif ($activeTab === 'quick_links'): ?>
                <h4 class="mb-4"><i class="fas fa-link me-2"></i>Quick Links</h4>
                <p class="text-muted mb-3">Add title/URL pairs for the footer quick links section.</p>
                <?php $ql = json_decode(getVal('quick_links_data'), true) ?: []; ?>
                <div id="quickLinksContainer">
                    <?php foreach ($ql as $i => $link): ?>
                    <div class="row mb-2" style="display:grid;grid-template-columns:1fr 1fr auto;gap:0.5rem">
                        <input type="text" name="quick_links_title_<?php echo $i; ?>" class="form-input" placeholder="Title" value="<?php echo htmlspecialchars($link['title'] ?? ''); ?>">
                        <input type="url" name="quick_links_url_<?php echo $i; ?>" class="form-input" placeholder="URL" value="<?php echo htmlspecialchars($link['url'] ?? ''); ?>">
                        <button type="button" class="btn btn-error btn-sm" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                    </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-ghost btn-sm mt-2" onclick="addQuickLink()"><i class="fas fa-plus"></i> Add Link</button>
                <input type="hidden" name="quick_links_count" id="quickLinksCount" value="<?php echo count($ql); ?>">

                <?php elseif ($activeTab === 'contact_info'): ?>
                <h4 class="mb-4"><i class="fas fa-address-book me-2"></i>Contact Information</h4>
                <div class="form-group"><label>Contact Email</label><input type="email" name="contact_email" class="form-input" value="<?php echo htmlspecialchars(getVal('contact_email')); ?>"></div>
                <div class="form-group"><label>Contact Phone</label><input type="text" name="contact_phone" class="form-input" value="<?php echo htmlspecialchars(getVal('contact_phone')); ?>"></div>
                <div class="form-group"><label>Address</label><textarea name="contact_address" class="form-input" rows="3"><?php echo htmlspecialchars(getVal('contact_address')); ?></textarea></div>
                <div class="form-group"><label>Google Maps Embed URL</label><input type="url" name="map_embed_url" class="form-input" value="<?php echo htmlspecialchars(getVal('map_embed_url')); ?>" placeholder="https://www.google.com/maps/embed?pb=..."></div>
                <?php endif; ?>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Settings</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function addQuickLink() {
    const container = document.getElementById('quickLinksContainer');
    const count = parseInt(document.getElementById('quickLinksCount').value) || container.children.length;
    const div = document.createElement('div');
    div.className = 'row mb-2';
    div.style.cssText = 'display:grid;grid-template-columns:1fr 1fr auto;gap:0.5rem';
    div.innerHTML = '<input type="text" name="quick_links_title_' + count + '" class="form-input" placeholder="Title"><input type="url" name="quick_links_url_' + count + '" class="form-input" placeholder="URL"><button type="button" class="btn btn-error btn-sm" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>';
    container.appendChild(div);
    document.getElementById('quickLinksCount').value = count + 1;
}
document.querySelectorAll('.color-picker-input').forEach(input => {
    input.addEventListener('input', function() {
        const preview = document.getElementById(this.dataset.preview);
        if (preview) preview.style.backgroundColor = this.value;
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
