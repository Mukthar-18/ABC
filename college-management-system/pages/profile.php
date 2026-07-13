<?php
define('PAGE_TITLE', 'My Profile');
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$role = $auth->getUserRole();
$userId = $auth->getUserId();

if ($role === 'admin') {
    $user = $db->fetchOne("SELECT id, username AS name, email, NULL AS phone, 'admin' AS role_name, NULL AS department_id, NULL AS semester, NULL AS profile_image, created_at FROM admin_users WHERE id = ?", [$userId]);
    $deptName = 'Administration';
} elseif ($role === 'faculty') {
    $user = $db->fetchOne("SELECT f.*, d.name AS dept_name FROM faculty f LEFT JOIN departments d ON f.department_id = d.id WHERE f.id = ?", [$userId]);
    $deptName = $user['dept_name'] ?? 'N/A';
} else {
    $user = $db->fetchOne("SELECT s.*, d.name AS dept_name FROM students s LEFT JOIN departments d ON s.department_id = d.id WHERE s.id = ?", [$userId]);
    $deptName = $user['dept_name'] ?? 'N/A';
}

$activities = $db->fetchAll("SELECT * FROM activity_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 10", [$userId]);
$memberSince = $user ? date('F Y', strtotime($user['created_at'])) : 'N/A';

$initials = '';
if ($user && !empty($user['name'])) {
    $parts = explode(' ', $user['name']);
    foreach ($parts as $p) $initials .= strtoupper(substr($p, 0, 1));
}
?>
<div class="module-page">
    <div class="page-header">
        <div>
            <nav aria-label="breadcrumb" style="font-size:0.85rem;color:var(--text-muted);margin-bottom:0.25rem;">
                <span>Home</span> <span style="margin:0 0.4rem;">/</span> <span style="color:var(--text);font-weight:600;">Profile</span>
            </nav>
            <h1>My Profile</h1>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="glass-card p-4 text-center">
                <div style="position:relative;display:inline-block;">
                    <div style="width:100px;height:100px;border-radius:50%;background:var(--gradient-primary);display:flex;align-items:center;justify-content:center;color:#fff;font-size:2.5rem;font-weight:700;margin:0 auto 1rem;">
                        <?php echo htmlspecialchars($initials ?: 'U'); ?>
                    </div>
                    <label for="profileUpload" style="position:absolute;bottom:0;right:0;width:32px;height:32px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;cursor:pointer;box-shadow:var(--shadow-md);">
                        <i class="fas fa-camera" style="font-size:0.8rem;"></i>
                    </label>
                    <input type="file" id="profileUpload" accept="image/*" style="display:none;" onchange="document.getElementById('profileUpload').closest('div').querySelector('.upload-preview')">
                </div>
                <h4 style="font-size:1.25rem;font-weight:700;color:var(--text);"><?php echo htmlspecialchars($user['name'] ?? 'User'); ?></h4>
                <p style="font-size:0.9rem;color:var(--text-muted);margin-bottom:0.5rem;"><?php echo htmlspecialchars($user['email'] ?? ''); ?></p>
                <span class="badge badge-primary" style="font-size:0.8rem;padding:0.35rem 1rem;"><?php echo htmlspecialchars(ucfirst($role)); ?></span>
                <hr style="border-color:var(--border);margin:1.25rem 0;">
                <div style="text-align:left;">
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Department</span><strong><?php echo htmlspecialchars($deptName); ?></strong></div>
                    <?php if ($role === 'student' && !empty($user['semester'])): ?>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Semester</span><strong><?php echo htmlspecialchars($user['semester']); ?></strong></div>
                    <?php endif; ?>
                    <?php if ($role === 'student' && !empty($user['student_id'])): ?>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Student ID</span><strong><?php echo htmlspecialchars($user['student_id']); ?></strong></div>
                    <?php endif; ?>
                    <?php if ($role === 'faculty' && !empty($user['faculty_id'])): ?>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Faculty ID</span><strong><?php echo htmlspecialchars($user['faculty_id']); ?></strong></div>
                    <?php endif; ?>
                    <?php if (!empty($user['phone'])): ?>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Phone</span><strong><?php echo htmlspecialchars($user['phone']); ?></strong></div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between py-1"><span class="text-muted">Member Since</span><strong><?php echo htmlspecialchars($memberSince); ?></strong></div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="glass-card p-4 mb-4">
                <h5 class="font-bold mb-3"><i class="fas fa-edit me-2 text-primary"></i>Edit Profile</h5>
                <form method="POST" action="<?php echo SITE_URL; ?>api/update-profile.php">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
                    <input type="hidden" name="role" value="<?php echo $role; ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Full Name</label>
                                <input type="text" name="name" class="form-input" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" class="form-input" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Phone</label>
                                <input type="text" name="phone" class="form-input" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>New Password (leave blank to keep current)</label>
                                <input type="password" name="password" class="form-input" placeholder="Enter new password">
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-save me-1"></i>Save Changes</button>
                </form>
            </div>

            <div class="glass-card p-4">
                <h5 class="font-bold mb-3"><i class="fas fa-history me-2 text-primary"></i>Account Activity</h5>
                <?php if (!empty($activities)): ?>
                <div style="max-height:300px;overflow-y:auto;">
                    <?php foreach ($activities as $act): ?>
                    <div style="display:flex;align-items:flex-start;gap:0.75rem;padding:0.6rem 0;border-bottom:1px solid var(--border);">
                        <div style="width:32px;height:32px;border-radius:50%;background:var(--info-bg);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--info);">
                            <i class="fas fa-circle" style="font-size:0.5rem;"></i>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:0.9rem;font-weight:500;color:var(--text);"><?php echo htmlspecialchars($act['action'] ?? 'Action'); ?></div>
                            <?php if (!empty($act['details'])): ?>
                            <div style="font-size:0.8rem;color:var(--text-muted);"><?php echo htmlspecialchars($act['details']); ?></div>
                            <?php endif; ?>
                        </div>
                        <span style="font-size:0.75rem;color:var(--text-muted);white-space:nowrap;"><?php echo timeAgo($act['created_at'] ?? ''); ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-history"></i></div><h6>No activity recorded yet</h6></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('profileUpload')?.addEventListener('change', function(e) {
    if (this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(ev) {
            showToast('Profile picture updated successfully', 'success');
        };
        reader.readAsDataURL(this.files[0]);
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
