<?php
define('PAGE_TITLE', 'Study Materials');
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$role = $auth->getUserRole();
$userId = $auth->getUserId();

$semFilter = $_GET['semester'] ?? '';
$subjFilter = $_GET['subject'] ?? '';
$typeFilter = $_GET['type'] ?? '';
$search = $_GET['search'] ?? '';

$where = "WHERE 1=1"; $params = [];
if ($semFilter) { $where .= " AND m.semester = ?"; $params[] = (int)$semFilter; }
if ($subjFilter) { $where .= " AND m.subject = ?"; $params[] = $subjFilter; }
if ($typeFilter) { $where .= " AND m.file_type = ?"; $params[] = $typeFilter; }
if ($search) { $where .= " AND (m.title LIKE ? OR m.description LIKE ?)"; $s = "%$search%"; $params[] = $s; $params[] = $s; }

$materials = $db->fetchAll(
    "SELECT m.*, d.name AS dept_name FROM study_materials m LEFT JOIN departments d ON m.department_id = d.id $where ORDER BY m.created_at DESC",
    $params
);
$subjects = $db->fetchAll("SELECT DISTINCT subject FROM study_materials WHERE subject IS NOT NULL AND subject != '' ORDER BY subject");
$fileTypes = $db->fetchAll("SELECT DISTINCT file_type FROM study_materials WHERE file_type IS NOT NULL AND file_type != '' ORDER BY file_type");

$iconMap = [
    'pdf' => 'fa-file-pdf', 'doc' => 'fa-file-word', 'docx' => 'fa-file-word',
    'xls' => 'fa-file-excel', 'xlsx' => 'fa-file-excel', 'ppt' => 'fa-file-powerpoint',
    'pptx' => 'fa-file-powerpoint', 'jpg' => 'fa-file-image', 'jpeg' => 'fa-file-image',
    'png' => 'fa-file-image', 'gif' => 'fa-file-image', 'mp4' => 'fa-file-video',
    'zip' => 'fa-file-archive', 'txt' => 'fa-file-alt',
];
?>
<div class="module-page">
    <div class="page-header">
        <div>
            <nav aria-label="breadcrumb" style="font-size:0.85rem;color:var(--text-muted);margin-bottom:0.25rem;">
                <span>Home</span> <span style="margin:0 0.4rem;">/</span> <span style="color:var(--text);font-weight:600;">Study Materials</span>
            </nav>
            <h1>Study Materials</h1>
        </div>
        <div class="page-actions">
            <?php if ($role === 'faculty' || $role === 'admin'): ?>
            <button class="btn btn-primary btn-sm" onclick="openUploadModal()"><i class="fas fa-upload me-1"></i>Upload Material</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="filter-bar glass-card mb-4">
        <div class="search-box">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="search-input" placeholder="Search materials..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <select class="filter-select" onchange="filterMaterials()" id="semFilter">
            <option value="">All Semesters</option>
            <?php for ($i = 1; $i <= 8; $i++): ?>
            <option value="<?php echo $i; ?>" <?php echo $semFilter == $i ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
            <?php endfor; ?>
        </select>
        <select class="filter-select" onchange="filterMaterials()" id="subjFilter">
            <option value="">All Subjects</option>
            <?php foreach ($subjects as $s): ?>
            <option value="<?php echo htmlspecialchars($s['subject']); ?>" <?php echo $subjFilter === $s['subject'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['subject']); ?></option>
            <?php endforeach; ?>
        </select>
        <select class="filter-select" onchange="filterMaterials()" id="typeFilter">
            <option value="">All Types</option>
            <option value="pdf" <?php echo $typeFilter === 'pdf' ? 'selected' : ''; ?>>PDF</option>
            <option value="doc" <?php echo $typeFilter === 'doc' ? 'selected' : ''; ?>>Word</option>
            <option value="docx" <?php echo $typeFilter === 'docx' ? 'selected' : ''; ?>>Word</option>
            <option value="ppt" <?php echo $typeFilter === 'ppt' ? 'selected' : ''; ?>>Presentation</option>
            <option value="pptx" <?php echo $typeFilter === 'pptx' ? 'selected' : ''; ?>>Presentation</option>
            <option value="xls" <?php echo $typeFilter === 'xls' || $typeFilter === 'xlsx' ? 'selected' : ''; ?>>Excel</option>
        </select>
        <a href="<?php echo SITE_URL; ?>pages/studymaterials.php" class="btn btn-ghost btn-sm"><i class="fas fa-redo me-1"></i>Reset</a>
    </div>

    <?php if (!empty($materials)): ?>
    <div class="row g-4">
        <?php foreach ($materials as $mat):
            $ext = strtolower(pathinfo($mat['file_path'], PATHINFO_EXTENSION));
            $icon = $iconMap[$ext] ?? 'fa-file';
        ?>
        <div class="col-md-6 col-lg-4 col-xl-3">
            <div class="glass-card p-4 hover-lift searchable-item" style="height:100%;">
                <div class="text-center mb-3">
                    <div style="width:56px;height:56px;border-radius:var(--radius-md);background:var(--gradient-primary);display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:1.5rem;">
                        <i class="fas <?php echo $icon; ?>"></i>
                    </div>
                </div>
                <h6 style="font-size:0.95rem;font-weight:700;color:var(--text);text-align:center;margin-bottom:0.5rem;"><?php echo htmlspecialchars($mat['title']); ?></h6>
                <?php if (!empty($mat['description'])): ?>
                <p style="font-size:0.85rem;color:var(--text-secondary);text-align:center;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?php echo htmlspecialchars($mat['description']); ?></p>
                <?php endif; ?>
                <div class="text-center mb-3">
                    <?php if (!empty($mat['subject'])): ?>
                    <span class="badge badge-info"><?php echo htmlspecialchars($mat['subject']); ?></span>
                    <?php endif; ?>
                    <?php if ($mat['semester']): ?>
                    <span class="badge badge-primary">Sem <?php echo $mat['semester']; ?></span>
                    <?php endif; ?>
                    <span class="badge badge-secondary"><?php echo strtoupper($ext); ?></span>
                </div>
                <div style="font-size:0.75rem;color:var(--text-muted);text-align:center;margin-bottom:1rem;">
                    <i class="far fa-calendar me-1"></i><?php echo formatDate($mat['created_at']); ?>
                </div>
                <div class="d-flex gap-2 justify-content-center">
                    <a href="<?php echo htmlspecialchars($mat['file_path']); ?>" class="btn btn-primary btn-sm" download><i class="fas fa-download me-1"></i>Download</a>
                    <?php if ($role === 'admin'): ?>
                    <button class="btn btn-ghost btn-sm" onclick="showToast('Edit material','info')"><i class="fas fa-edit"></i></button>
                    <button class="btn btn-error btn-sm" onclick="if(confirm('Delete this material?'))showToast('Deleted','success')"><i class="fas fa-trash"></i></button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="glass-card p-4">
        <div class="empty-state"><div class="empty-icon"><i class="fas fa-book"></i></div><h6>No study materials found</h6><p>Materials will appear here once uploaded.</p></div>
    </div>
    <?php endif; ?>
</div>

<?php if ($role === 'faculty' || $role === 'admin'): ?>
<div class="modal-overlay" id="uploadModal" style="display:none;">
    <div class="modal glass-card">
        <div class="modal-header">
            <h2>Upload Study Material</h2>
            <button class="close-btn" onclick="closeUploadModal()"><i class="fas fa-times"></i></button>
        </div>
        <form method="POST" action="<?php echo SITE_URL; ?>api/upload-material.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRF(); ?>">
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" class="form-input" required>
            </div>
            <div class="form-group">
                <label>Description (optional)</label>
                <textarea name="description" class="form-input" rows="3"></textarea>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" name="subject" class="form-input" placeholder="e.g. Mathematics">
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Semester</label>
                        <select name="semester" class="form-input">
                            <option value="">All Semesters</option>
                            <?php for ($i = 1; $i <= 8; $i++): ?>
                            <option value="<?php echo $i; ?>">Semester <?php echo $i; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label>Department</label>
                <select name="department_id" class="form-input">
                    <option value="">All Departments</option>
                    <?php $depts = $db->fetchAll("SELECT * FROM departments ORDER BY name"); ?>
                    <?php foreach ($depts as $d): ?>
                    <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>File</label>
                <div class="file-upload-area drag-drop-zone" id="uploadZone">
                    <div class="upload-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                    <div class="upload-text">Drag & drop file here or click to browse</div>
                    <div class="upload-hint">Supports PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, images, and video</div>
                    <input type="file" name="file" class="file-upload-input" id="fileInput" style="display:none;" required>
                    <div class="file-preview" id="filePreview" style="display:none;"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeUploadModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Upload</button>
            </div>
        </form>
    </div>
</div>

<style>
.drag-drop-zone { cursor: pointer; }
.drag-drop-zone:hover { border-color: var(--primary); background: rgba(37,99,235,0.04); }
</style>

<script>
function openUploadModal() { document.getElementById('uploadModal').style.display = 'flex'; }
function closeUploadModal() { document.getElementById('uploadModal').style.display = 'none'; }

document.getElementById('uploadZone')?.addEventListener('dragover', function(e) { e.preventDefault(); this.style.borderColor = 'var(--primary)'; });
document.getElementById('uploadZone')?.addEventListener('dragleave', function(e) { this.style.borderColor = ''; });
document.getElementById('uploadZone')?.addEventListener('drop', function(e) {
    e.preventDefault(); this.style.borderColor = '';
    const input = document.getElementById('fileInput');
    if (input && e.dataTransfer.files.length) { input.files = e.dataTransfer.files; showFilePreview(); }
});
document.getElementById('fileInput')?.addEventListener('change', showFilePreview);

function showFilePreview() {
    const input = document.getElementById('fileInput');
    const preview = document.getElementById('filePreview');
    if (!input || !preview || !input.files.length) return;
    preview.style.display = 'flex';
    preview.innerHTML = '<i class="fas fa-file me-2"></i>' + input.files[0].name + ' (' + (input.files[0].size / 1024).toFixed(1) + ' KB)';
}

function filterMaterials() {
    const sem = document.getElementById('semFilter')?.value || '';
    const subj = document.getElementById('subjFilter')?.value || '';
    const type = document.getElementById('typeFilter')?.value || '';
    const params = new URLSearchParams();
    if (sem) params.set('semester', sem);
    if (subj) params.set('subject', subj);
    if (type) params.set('type', type);
    window.location.search = params.toString();
}
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
