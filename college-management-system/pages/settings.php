<?php
define('PAGE_TITLE', 'Settings');
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$role = $auth->getUserRole();
$userId = $auth->getUserId();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRF($token)) {
        $error = 'Invalid security token.';
    } else {
        if ($_POST['action'] === 'change_password') {
            $oldPw = $_POST['current_password'] ?? '';
            $newPw = $_POST['new_password'] ?? '';
            $confirmPw = $_POST['confirm_password'] ?? '';
            if ($newPw !== $confirmPw) {
                $error = 'Passwords do not match.';
            } elseif (strlen($newPw) < 6) {
                $error = 'Password must be at least 6 characters.';
            } else {
                $table = $role === 'admin' ? 'admin_users' : ($role === 'faculty' ? 'faculty' : 'students');
                $userData = $db->fetchOne("SELECT password_hash FROM $table WHERE id = ?", [$userId]);
                $hashField = 'password_hash';
                if ($userData && password_verify($oldPw, $userData[$hashField] ?? '')) {
                    $newHash = password_hash($newPw, PASSWORD_DEFAULT);
                    $db->update($table, [$hashField => $newHash], 'id = ?', [$userId]);
                    $success = 'Password changed successfully.';
                } else {
                    $error = 'Current password is incorrect.';
                }
            }
        } elseif ($_POST['action'] === 'save_settings') {
            $emailNotif = $_POST['email_notifications'] ?? '0';
            $smsAlerts = $_POST['sms_alerts'] ?? '0';
            $darkMode = $_POST['dark_mode'] ?? '0';
            $sidebarCollapsed = $_POST['sidebar_collapsed'] ?? '0';
            $profileVisibility = $_POST['profile_visibility'] ?? '1';

            $settings = [
                'email_notifications' => $emailNotif,
                'sms_alerts' => $smsAlerts,
                'dark_mode' => $darkMode,
                'sidebar_collapsed' => $sidebarCollapsed,
                'profile_visibility' => $profileVisibility,
            ];
            foreach ($settings as $key => $value) {
                $existing = $db->fetchOne("SELECT id FROM settings WHERE setting_key = ?", [$key]);
                if ($existing) {
                    $db->update('settings', ['setting_value' => $value], 'setting_key = ?', [$key]);
                } else {
                    $db->insert('settings', ['setting_key' => $key, 'setting_value' => $value]);
                }
            }
            $success = 'Settings saved successfully.';
        }
    }
}

function getSettingValue($key) {
    $db = Database::getInstance();
    $s = $db->fetchOne("SELECT setting_value FROM settings WHERE setting_key = ?", [$key]);
    return $s['setting_value'] ?? null;
}

$emailNotif = getSettingValue('email_notifications');
$smsAlerts = getSettingValue('sms_alerts');
$darkMode = getSettingValue('dark_mode');
$sidebarCollapsed = getSettingValue('sidebar_collapsed');
$profileVisibility = getSettingValue('profile_visibility');
?>
<div class="module-page">
    <div class="page-header">
        <div>
            <nav aria-label="breadcrumb" style="font-size:0.85rem;color:var(--text-muted);margin-bottom:0.25rem;">
                <span>Home</span> <span style="margin:0 0.4rem;">/</span> <span style="color:var(--text);font-weight:600;">Settings</span>
            </nav>
            <h1>Settings</h1>
        </div>
    </div>

    <?php if (isset($success)): ?>
    <div class="alert alert-success mb-4"><i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
    <div class="alert alert-error mb-4"><i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="glass-card p-4 mb-4">
                <h5 class="font-bold mb-3"><i class="fas fa-lock me-2 text-primary"></i>Account Settings</h5>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
                    <input type="hidden" name="action" value="change_password">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Current Password</label>
                                <input type="password" name="current_password" class="form-input" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>New Password</label>
                                <input type="password" name="new_password" class="form-input" required minlength="6">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-input" required minlength="6">
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-2"><i class="fas fa-key me-1"></i>Change Password</button>
                </form>
            </div>

            <div class="glass-card p-4 mb-4">
                <h5 class="font-bold mb-3"><i class="fas fa-bell me-2 text-primary"></i>Notification Preferences</h5>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
                    <input type="hidden" name="action" value="save_settings">
                    <div class="d-flex justify-content-between align-items-center py-3" style="border-bottom:1px solid var(--border);">
                        <div>
                            <div style="font-weight:600;color:var(--text);">Email Notifications</div>
                            <div style="font-size:0.85rem;color:var(--text-muted);">Receive updates via email</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="hidden" name="email_notifications" value="0">
                            <input type="checkbox" name="email_notifications" value="1" <?php echo $emailNotif === '1' ? 'checked' : ''; ?>>
                            <span class="toggle-track"></span>
                        </label>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-3" style="border-bottom:1px solid var(--border);">
                        <div>
                            <div style="font-weight:600;color:var(--text);">SMS Alerts</div>
                            <div style="font-size:0.85rem;color:var(--text-muted);">Get SMS for important updates</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="hidden" name="sms_alerts" value="0">
                            <input type="checkbox" name="sms_alerts" value="1" <?php echo $smsAlerts === '1' ? 'checked' : ''; ?>>
                            <span class="toggle-track"></span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-save me-1"></i>Save Notification Settings</button>
                </form>
            </div>

            <div class="glass-card p-4 mb-4">
                <h5 class="font-bold mb-3"><i class="fas fa-paint-brush me-2 text-primary"></i>Display Settings</h5>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
                    <input type="hidden" name="action" value="save_settings">
                    <div class="d-flex justify-content-between align-items-center py-3" style="border-bottom:1px solid var(--border);">
                        <div>
                            <div style="font-weight:600;color:var(--text);">Dark Mode</div>
                            <div style="font-size:0.85rem;color:var(--text-muted);">Toggle dark/light theme</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="hidden" name="dark_mode" value="0">
                            <input type="checkbox" name="dark_mode" value="1" <?php echo $darkMode === '1' ? 'checked' : ''; ?>>
                            <span class="toggle-track"></span>
                        </label>
                    </div>
                    <div class="d-flex justify-content-between align-items-center py-3" style="border-bottom:1px solid var(--border);">
                        <div>
                            <div style="font-weight:600;color:var(--text);">Collapsed Sidebar</div>
                            <div style="font-size:0.85rem;color:var(--text-muted);">Minimize sidebar by default</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="hidden" name="sidebar_collapsed" value="0">
                            <input type="checkbox" name="sidebar_collapsed" value="1" <?php echo $sidebarCollapsed === '1' ? 'checked' : ''; ?>>
                            <span class="toggle-track"></span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-save me-1"></i>Save Display Settings</button>
                </form>
            </div>

            <div class="glass-card p-4 mb-4">
                <h5 class="font-bold mb-3"><i class="fas fa-shield-alt me-2 text-primary"></i>Privacy Settings</h5>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
                    <input type="hidden" name="action" value="save_settings">
                    <div class="d-flex justify-content-between align-items-center py-3">
                        <div>
                            <div style="font-weight:600;color:var(--text);">Profile Visibility</div>
                            <div style="font-size:0.85rem;color:var(--text-muted);">Make your profile visible to others</div>
                        </div>
                        <label class="toggle-switch">
                            <input type="hidden" name="profile_visibility" value="0">
                            <input type="checkbox" name="profile_visibility" value="1" <?php echo $profileVisibility === '1' ? 'checked' : ''; ?>>
                            <span class="toggle-track"></span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-save me-1"></i>Save Privacy Settings</button>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="glass-card p-4">
                <h5 class="font-bold mb-3"><i class="fas fa-info-circle me-2 text-primary"></i>Account Info</h5>
                <div style="text-align:center;padding:1rem 0;">
                    <div style="width:64px;height:64px;border-radius:50%;background:var(--gradient-primary);display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:1.5rem;font-weight:700;margin-bottom:1rem;">
                        <?php echo strtoupper(substr($auth->getUserName() ?? 'U', 0, 1)); ?>
                    </div>
                    <h6 style="font-weight:700;color:var(--text);"><?php echo htmlspecialchars($auth->getUserName() ?? 'User'); ?></h6>
                    <p style="font-size:0.85rem;color:var(--text-muted);"><?php echo htmlspecialchars($auth->getUserEmail() ?? ''); ?></p>
                    <span class="badge badge-primary"><?php echo htmlspecialchars(ucfirst($role)); ?></span>
                </div>
                <hr style="border-color:var(--border);">
                <div style="font-size:0.85rem;color:var(--text-muted);">
                    <p><i class="fas fa-shield-alt me-2"></i>Your data is encrypted and secure.</p>
                    <p><i class="fas fa-sync me-2"></i>Changes are saved immediately.</p>
                    <p><i class="fas fa-clock me-2"></i>Last updated: <?php echo date('d M Y'); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.toggle-switch { position:relative; display:inline-flex; align-items:center; gap:0.5rem; cursor:pointer; }
.toggle-switch input { display:none; }
.toggle-switch .toggle-track { width:44px; height:24px; background:var(--bg-alt); border:1px solid var(--border); border-radius:9999px; transition:all 0.3s; position:relative; }
.toggle-switch .toggle-track::after { content:''; position:absolute; top:2px; left:2px; width:18px; height:18px; background:white; border-radius:50%; transition:transform 0.3s; box-shadow:0 1px 3px rgba(0,0,0,0.12); }
.toggle-switch input:checked ~ .toggle-track { background:var(--primary); border-color:var(--primary); }
.toggle-switch input:checked ~ .toggle-track::after { transform:translateX(20px); }
</style>

<script>
document.querySelectorAll('.toggle-switch input[type="checkbox"]').forEach(function(cb) {
    cb.addEventListener('change', function() {
        const label = this.closest('.d-flex')?.querySelector('div:first-child div:first-child');
        if (label) {
            showToast(label.textContent.trim() + ' updated', 'success');
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
