<?php
define('PAGE_TITLE', 'NPTEL Courses');
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$role = $auth->getUserRole();
$userId = $auth->getUserId();

$category = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

$where = "WHERE n.is_active = 1";
$params = [];
if ($category) { $where .= " AND n.category = ?"; $params[] = $category; }
if ($search) { $where .= " AND (n.course_name LIKE ? OR n.description LIKE ?)"; $s = "%$search%"; $params[] = $s; $params[] = $s; }

$courses = $db->fetchAll("SELECT * FROM nptel_links n $where ORDER BY n.course_name ASC", $params);

$categories = [
    'Programming', 'C Language', 'Python', 'Java', 'Data Structures', 'DBMS',
    'Operating Systems', 'Computer Networks', 'Cloud Computing',
    'Artificial Intelligence', 'Machine Learning', 'Data Science',
    'Cyber Security', 'Web Development'
];
$usedCategories = $db->fetchAll("SELECT DISTINCT category FROM nptel_links WHERE category IS NOT NULL AND category != '' ORDER BY category");
?>
<div class="module-page">
    <div class="page-header">
        <div>
            <nav aria-label="breadcrumb" style="font-size:0.85rem;color:var(--text-muted);margin-bottom:0.25rem;">
                <span>Home</span> <span style="margin:0 0.4rem;">/</span> <span style="color:var(--text);font-weight:600;">NPTEL Courses</span>
            </nav>
            <h1>NPTEL Courses</h1>
        </div>
        <div class="page-actions">
            <?php if ($role === 'admin'): ?>
            <button class="btn btn-primary btn-sm" onclick="openCourseModal()"><i class="fas fa-plus me-1"></i>Add Course</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="filter-bar glass-card mb-4">
        <div class="search-box">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="search-input" placeholder="Search courses..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <select class="filter-select" onchange="filterCourses()" id="catFilter">
            <option value="">All Categories</option>
            <?php foreach ($usedCategories as $c): ?>
            <option value="<?php echo htmlspecialchars($c['category']); ?>" <?php echo $category === $c['category'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['category']); ?></option>
            <?php endforeach; ?>
        </select>
        <a href="<?php echo SITE_URL; ?>pages/nptel.php" class="btn btn-ghost btn-sm"><i class="fas fa-redo me-1"></i>Reset</a>
    </div>

    <?php if (!empty($courses)): ?>
    <div class="row g-4">
        <?php foreach ($courses as $course): ?>
        <div class="col-md-6 col-lg-4 col-xl-3">
            <div class="glass-card p-4 hover-lift searchable-item" style="height:100%;">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div style="width:48px;height:48px;border-radius:var(--radius-md);background:var(--gradient-primary);display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.25rem;flex-shrink:0;">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <h6 style="font-size:0.95rem;font-weight:700;color:var(--text);margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?php echo htmlspecialchars($course['course_name']); ?></h6>
                    </div>
                </div>
                <?php if (!empty($course['category'])): ?>
                <span class="badge badge-info mb-2"><?php echo htmlspecialchars($course['category']); ?></span>
                <?php endif; ?>
                <?php if (!empty($course['description'])): ?>
                <p style="font-size:0.85rem;color:var(--text-secondary);line-height:1.5;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;"><?php echo htmlspecialchars($course['description']); ?></p>
                <?php endif; ?>
                <div class="d-flex gap-2 mt-3" style="border-top:1px solid var(--border);padding-top:1rem;">
                    <a href="<?php echo htmlspecialchars($course['url']); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm flex-grow-1">
                        <i class="fas fa-external-link-alt me-1"></i>Visit Course
                    </a>
                    <?php if ($role === 'admin'): ?>
                    <button class="btn btn-ghost btn-sm" onclick="editCourse(<?php echo $course['id']; ?>)" data-tooltip="Edit"><i class="fas fa-edit"></i></button>
                    <button class="btn btn-error btn-sm" onclick="deleteCourse(<?php echo $course['id']; ?>)" data-tooltip="Delete"><i class="fas fa-trash"></i></button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="glass-card p-4">
        <div class="empty-state"><div class="empty-icon"><i class="fas fa-graduation-cap"></i></div>
            <h6>No courses found</h6>
            <p><?php echo $search ? 'No courses matching "' . htmlspecialchars($search) . '".' : 'No NPTEL courses available yet.'; ?></p>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if ($role === 'admin'): ?>
<div class="modal-overlay" id="courseModal" style="display:none;">
    <div class="modal glass-card">
        <div class="modal-header">
            <h2 id="courseModalTitle">Add NPTEL Course</h2>
            <button class="close-btn" onclick="closeCourseModal()"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?php echo SITE_URL; ?>api/add-nptel-course.php">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
            <input type="hidden" name="course_id" id="editCourseId" value="">
            <div class="form-group">
                <label>Course Name</label>
                <input type="text" name="course_name" class="form-input" id="courseName" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-input" id="courseDescription" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category" class="form-input" id="courseCategory">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?php echo htmlspecialchars($c); ?>"><?php echo htmlspecialchars($c); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Course URL</label>
                <input type="url" name="url" class="form-input" id="courseUrl" placeholder="https://nptel.ac.in/courses/..." required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeCourseModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" id="courseSubmitBtn">Add Course</button>
            </div>
        </form>
    </div>
</div>

<script>
function openCourseModal() {
    document.getElementById('courseModalTitle').textContent = 'Add NPTEL Course';
    document.getElementById('editCourseId').value = '';
    document.getElementById('courseName').value = '';
    document.getElementById('courseDescription').value = '';
    document.getElementById('courseCategory').value = '';
    document.getElementById('courseUrl').value = '';
    document.getElementById('courseSubmitBtn').textContent = 'Add Course';
    document.getElementById('courseModal').style.display = 'flex';
}
function closeCourseModal() { document.getElementById('courseModal').style.display = 'none'; }
function editCourse(id) {
    document.getElementById('courseModalTitle').textContent = 'Edit NPTEL Course';
    document.getElementById('editCourseId').value = id;
    document.getElementById('courseSubmitBtn').textContent = 'Update Course';
    showToast('Loading course data...', 'info');
    document.getElementById('courseModal').style.display = 'flex';
}
function deleteCourse(id) {
    if (confirm('Are you sure you want to delete this course?')) {
        showToast('Course deleted successfully', 'success');
    }
}
function filterCourses() {
    const cat = document.getElementById('catFilter')?.value || '';
    const params = new URLSearchParams();
    if (cat) params.set('category', cat);
    window.location.search = params.toString();
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
