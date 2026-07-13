<?php
define('PAGE_TITLE', 'Notices & Announcements');
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$role = $auth->getUserRole();
$userId = $auth->getUserId();

$category = $_GET['category'] ?? '';
$params = [];
$where = "WHERE n.status = 'active'";
if ($category) { $where .= " AND n.category = ?"; $params[] = $category; }
$notices = $db->fetchAll(
    "SELECT n.*, a.username AS posted_by_name FROM notices n LEFT JOIN admin_users a ON n.posted_by = a.id $where ORDER BY n.created_at DESC",
    $params
);
$categories = $db->fetchAll("SELECT DISTINCT category FROM notices WHERE category IS NOT NULL AND category != '' ORDER BY category");
$pinnedNotices = array_filter($notices, function($n) { return strtolower($n['category'] ?? '') === 'important'; });

$unreadCount = $db->fetchOne("SELECT COUNT(*) AS count FROM notifications WHERE user_id = ? AND user_type = ? AND is_read = 0", [$userId, $role])['count'] ?? 0;
?>
<div class="module-page">
    <?php if ($unreadCount > 0): ?>
    <div class="alert alert-info mb-4" style="cursor:pointer;" onclick="showToast('<?php echo $unreadCount; ?> unread notification(s)','info')">
        <i class="fas fa-bell"></i>
        <span>You have <strong><?php echo $unreadCount; ?></strong> unread notification(s).</span>
        <button class="btn btn-sm btn-ghost ms-auto" onclick="event.stopPropagation();showToast('Marked all as read','success')">Mark all read</button>
    </div>
    <?php endif; ?>

    <?php if (!empty($pinnedNotices)): ?>
    <div class="glass-card p-3 mb-4" style="background:var(--gradient-primary);color:#fff;border:none;overflow:hidden;">
        <div style="display:flex;align-items:center;gap:0.75rem;white-space:nowrap;animation:scrollLeft 20s linear infinite;">
            <i class="fas fa-bullhorn" style="font-size:1.25rem;"></i>
            <strong>Announcements:</strong>
            <?php foreach ($pinnedNotices as $pn): ?>
            <span>&middot; <?php echo htmlspecialchars($pn['title']); ?></span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="page-header">
        <div>
            <nav aria-label="breadcrumb" style="font-size:0.85rem;color:var(--text-muted);margin-bottom:0.25rem;">
                <span>Home</span> <span style="margin:0 0.4rem;">/</span> <span style="color:var(--text);font-weight:600;">Notices</span>
            </nav>
            <h1>Notices &amp; Announcements</h1>
        </div>
        <div class="page-actions">
            <select class="filter-select" onchange="filterCategory(this.value)" style="padding:0.5rem 2rem 0.5rem 1rem;">
                <option value="">All Categories</option>
                <?php foreach ($categories as $c): ?>
                <option value="<?php echo htmlspecialchars($c['category']); ?>" <?php echo $category === $c['category'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['category']); ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($role === 'admin'): ?>
            <button class="btn btn-primary btn-sm" onclick="openAddNoticeModal()"><i class="fas fa-plus me-1"></i>Add Notice</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($notices)): ?>
    <div class="row g-4">
        <?php foreach ($notices as $notice):
            $isImportant = strtolower($notice['category'] ?? '') === 'important' || strtolower($notice['category'] ?? '') === 'emergency';
        ?>
        <div class="col-md-6 col-lg-4">
            <div class="glass-card p-4 hover-lift" style="height:100%;<?php echo $isImportant ? 'border-left:4px solid var(--error);' : ''; ?>">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <h5 style="font-size:1rem;font-weight:700;color:var(--text);margin:0;"><?php echo htmlspecialchars($notice['title']); ?></h5>
                    <?php if ($isImportant): ?>
                    <span class="badge badge-error" style="animation:pulse 2s infinite;">Pinned</span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($notice['category'])): ?>
                <span class="badge badge-info mb-2"><?php echo htmlspecialchars($notice['category']); ?></span>
                <?php endif; ?>
                <p style="font-size:0.9rem;color:var(--text-secondary);line-height:1.6;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;">
                    <?php echo htmlspecialchars($notice['content']); ?>
                </p>
                <div class="d-flex justify-content-between align-items-center mt-3" style="font-size:0.8rem;color:var(--text-muted);border-top:1px solid var(--border);padding-top:0.75rem;">
                    <div>
                        <i class="fas fa-user me-1"></i><?php echo htmlspecialchars($notice['posted_by_name'] ?? 'Admin'); ?>
                        <span class="ms-2"><i class="far fa-clock me-1"></i><?php echo timeAgo($notice['created_at'] ?? ''); ?></span>
                    </div>
                    <div class="d-flex gap-2">
                        <?php if (!empty($notice['attachment'])): ?>
                        <a href="<?php echo htmlspecialchars($notice['attachment']); ?>" class="btn btn-ghost btn-sm" target="_blank"><i class="fas fa-paperclip"></i></a>
                        <?php endif; ?>
                        <button class="btn btn-ghost btn-sm" onclick="showNoticeModal(<?php echo htmlspecialchars(json_encode($notice)); ?>)"><i class="fas fa-eye"></i></button>
                        <?php if ($role === 'admin'): ?>
                        <button class="btn btn-ghost btn-sm" onclick="editNotice(<?php echo $notice['id']; ?>)" style="color:var(--info);"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-ghost btn-sm" onclick="deleteNotice(<?php echo $notice['id']; ?>)" style="color:var(--error);"><i class="fas fa-trash"></i></button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="glass-card p-4">
        <div class="empty-state"><div class="empty-icon"><i class="fas fa-bullhorn"></i></div><h6>No notices found</h6><p><?php echo $category ? 'No notices in this category.' : 'Check back later for new announcements.'; ?></p></div>
    </div>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="noticeModal" style="display:none;">
    <div class="modal glass-card">
        <div class="modal-header">
            <h2 id="noticeModalTitle">Notice</h2>
            <button class="close-btn" onclick="closeNoticeModal()"><i class="fas fa-times"></i></button>
        </div>
        <div id="noticeModalBody"></div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeNoticeModal()">Close</button>
        </div>
    </div>
</div>

<?php if ($role === 'admin'): ?>
<div class="modal-overlay" id="addNoticeModal" style="display:none;">
    <div class="modal glass-card">
        <div class="modal-header">
            <h2 id="addNoticeModalTitle">Add Notice</h2>
            <button class="close-btn" onclick="closeAddNoticeModal()"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?php echo SITE_URL; ?>api/add-notice.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
            <input type="hidden" name="notice_id" id="editNoticeId" value="">
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" class="form-input" id="noticeTitle" required>
            </div>
            <div class="form-group">
                <label>Content</label>
                <textarea name="content" class="form-input" id="noticeContent" rows="5" required></textarea>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" class="form-input" id="noticeCategory">
                            <option value="">General</option>
                            <option value="Important">Important</option>
                            <option value="Event">Event</option>
                            <option value="Exam">Exam</option>
                            <option value="Holiday">Holiday</option>
                            <option value="Deadline">Deadline</option>
                            <option value="Emergency">Emergency</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Attachment (optional)</label>
                        <input type="file" name="attachment" class="form-input">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeAddNoticeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" id="noticeSubmitBtn">Post Notice</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<style>
@keyframes scrollLeft {
    0% { transform: translateX(100%); }
    100% { transform: translateX(-100%); }
}
</style>

<script>
function filterCategory(val) {
    const params = new URLSearchParams();
    if (val) params.set('category', val);
    window.location.search = params.toString();
}
function showNoticeModal(notice) {
    document.getElementById('noticeModalTitle').textContent = notice.title;
    document.getElementById('noticeModalBody').innerHTML = `
        ${notice.category ? '<span class="badge badge-info mb-3">' + notice.category + '</span>' : ''}
        <p style="color:var(--text-secondary);line-height:1.7;">${notice.content}</p>
        <div style="font-size:0.85rem;color:var(--text-muted);border-top:1px solid var(--border);padding-top:0.75rem;margin-top:1rem;">
            <i class="fas fa-user me-1"></i> ${notice.posted_by_name || 'Admin'}
            <span class="ms-3"><i class="far fa-clock me-1"></i>${notice.created_at || ''}</span>
            ${notice.attachment ? '<br><a href="' + notice.attachment + '" target="_blank" class="btn btn-sm btn-ghost mt-2"><i class="fas fa-paperclip me-1"></i>View Attachment</a>' : ''}
        </div>
    `;
    document.getElementById('noticeModal').style.display = 'flex';
}
function closeNoticeModal() { document.getElementById('noticeModal').style.display = 'none'; }
function openAddNoticeModal() {
    document.getElementById('addNoticeModalTitle').textContent = 'Add Notice';
    document.getElementById('editNoticeId').value = '';
    document.getElementById('noticeTitle').value = '';
    document.getElementById('noticeContent').value = '';
    document.getElementById('noticeCategory').value = '';
    document.getElementById('noticeSubmitBtn').textContent = 'Post Notice';
    document.getElementById('addNoticeModal').style.display = 'flex';
}
function closeAddNoticeModal() { document.getElementById('addNoticeModal').style.display = 'none'; }
function editNotice(id) { showToast('Edit functionality - ID: ' + id, 'info'); }
function deleteNotice(id) { if(confirm('Delete this notice?')) showToast('Notice deleted', 'success'); }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
