<?php
define('PAGE_TITLE', 'Timetable');
require_once __DIR__ . '/../includes/header.php';

$db = Database::getInstance();
$role = $auth->getUserRole();
$userId = $auth->getUserId();

$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$today = date('l');
$timeSlots = [];
for ($h = 8; $h <= 16; $h++) {
    $timeSlots[] = sprintf('%02d:00', $h) . ' - ' . sprintf('%02d:00', $h + 1);
}
$currentTime = date('H:i');

if ($role === 'student') {
    $stud = $db->fetchOne("SELECT department_id, semester FROM students WHERE id = ?", [$userId]);
    $deptId = $stud['department_id'] ?? 0;
    $semester = $stud['semester'] ?? 1;
    $timetable = $db->fetchAll(
        "SELECT t.*, f.first_name, f.last_name FROM timetable t LEFT JOIN faculty f ON t.faculty_id = f.id WHERE t.department_id = ? AND t.semester = ? ORDER BY FIELD(t.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), t.start_time",
        [$deptId, $semester]
    );
} elseif ($role === 'faculty') {
    $timetable = $db->fetchAll(
        "SELECT t.*, d.name AS dept_name FROM timetable t LEFT JOIN departments d ON t.department_id = d.id WHERE t.faculty_id = ? ORDER BY FIELD(t.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), t.start_time",
        [$userId]
    );
} else {
    $deptFilter = $_GET['department'] ?? '';
    $semFilter = $_GET['semester'] ?? '';
    $departments = $db->fetchAll("SELECT * FROM departments ORDER BY name");
    $where = "WHERE 1=1"; $params = [];
    if ($deptFilter) { $where .= " AND t.department_id = ?"; $params[] = (int)$deptFilter; }
    if ($semFilter) { $where .= " AND t.semester = ?"; $params[] = (int)$semFilter; }
    $timetable = $db->fetchAll(
        "SELECT t.*, d.name AS dept_name, f.first_name, f.last_name FROM timetable t LEFT JOIN departments d ON t.department_id = d.id LEFT JOIN faculty f ON t.faculty_id = f.id $where ORDER BY FIELD(t.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), t.start_time",
        $params
    );
}

$grid = [];
foreach ($days as $day) {
    $grid[$day] = [];
    foreach ($timetable as $entry) {
        if ($entry['day_of_week'] === $day) {
            $grid[$day][] = $entry;
        }
    }
}

function isCurrentClass($start, $end, $day) {
    $today = date('l');
    if ($day !== $today) return false;
    $now = date('H:i');
    return $now >= substr($start, 0, 5) && $now <= substr($end, 0, 5);
}

function timeSlotLabel($start, $end) {
    return date('h:i A', strtotime($start)) . ' - ' . date('h:i A', strtotime($end));
}
?>
<div class="module-page">
    <div class="page-header">
        <div>
            <nav aria-label="breadcrumb" style="font-size:0.85rem;color:var(--text-muted);margin-bottom:0.25rem;">
                <span>Home</span> <span style="margin:0 0.4rem;">/</span> <span style="color:var(--text);font-weight:600;">Timetable</span>
            </nav>
            <h1>Timetable</h1>
        </div>
        <div class="page-actions">
            <div class="btn-group" role="group">
                <button class="btn btn-primary btn-sm active" id="weekViewBtn"><i class="fas fa-calendar-week me-1"></i>Week</button>
                <button class="btn btn-ghost btn-sm" id="dayViewBtn"><i class="fas fa-calendar-day me-1"></i>Day</button>
            </div>
            <?php if ($role === 'admin'): ?>
            <button class="btn btn-primary btn-sm" onclick="showToast('Add timetable entry','info')"><i class="fas fa-plus me-1"></i>Add Entry</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($role === 'admin'): ?>
    <div class="filter-bar glass-card mb-4">
        <select class="filter-select" onchange="filterTimetable()" id="deptFilter">
            <option value="">All Departments</option>
            <?php foreach ($departments as $d): ?>
            <option value="<?php echo $d['id']; ?>" <?php echo ($deptFilter ?? '') == $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <select class="filter-select" onchange="filterTimetable()" id="semFilter">
            <option value="">All Semesters</option>
            <?php for ($i = 1; $i <= 8; $i++): ?>
            <option value="<?php echo $i; ?>" <?php echo ($semFilter ?? '') == $i ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option>
            <?php endfor; ?>
        </select>
        <a href="<?php echo SITE_URL; ?>pages/timetable.php" class="btn btn-ghost btn-sm"><i class="fas fa-redo me-1"></i>Reset</a>
    </div>
    <?php endif; ?>

    <div class="glass-card p-4" id="weekView">
        <div class="table-responsive">
            <table class="data-table" style="min-width:900px;">
                <thead>
                    <tr>
                        <th style="width:100px;">Time</th>
                        <?php foreach ($days as $day): ?>
                        <th class="text-center" style="<?php echo $day === $today ? 'color:var(--primary);' : ''; ?>">
                            <?php echo $day; ?>
                            <?php if ($day === $today): ?><br><span class="badge badge-primary mt-1">Today</span><?php endif; ?>
                        </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($h = 8; $h <= 16; $h++):
                        $slotStart = sprintf('%02d:00', $h);
                        $slotEnd = sprintf('%02d:00', $h + 1);
                    ?>
                    <tr>
                        <td data-label="Time" style="font-weight:600;color:var(--text-muted);font-size:0.8rem;"><?php echo date('h:i A', strtotime($slotStart)); ?></td>
                        <?php foreach ($days as $day):
                            $entry = null;
                            foreach ($grid[$day] as $e) {
                                if (substr($e['start_time'], 0, 5) === $slotStart) { $entry = $e; break; }
                            }
                            $current = isCurrentClass($slotStart, $slotEnd, $day);
                        ?>
                        <td data-label="<?php echo $day; ?>" class="text-center" style="padding:0.5rem;<?php echo $current ? 'background:var(--info-bg);box-shadow:var(--shadow-glow);border-radius:var(--radius-sm);' : ''; ?>">
                            <?php if ($entry): ?>
                            <div style="font-size:0.85rem;font-weight:600;color:var(--text);"><?php echo htmlspecialchars($entry['subject']); ?></div>
                            <div style="font-size:0.75rem;color:var(--text-muted);">
                                <?php if (!empty($entry['room'])): ?>Room <?php echo htmlspecialchars($entry['room']); ?><?php endif; ?>
                                <?php if (!empty($entry['first_name'])): ?><br><?php echo htmlspecialchars($entry['first_name'] . ' ' . ($entry['last_name'] ?? '')); ?><?php endif; ?>
                                <?php if (!empty($entry['dept_name'])): ?><br><span class="text-xs"><?php echo htmlspecialchars($entry['dept_name']); ?><?php if ($entry['semester']) echo ' - Sem ' . $entry['semester']; ?></span><?php endif; ?>
                            </div>
                            <?php if ($current): ?>
                            <span class="badge badge-primary mt-1" style="animation:pulse 2s infinite;font-size:0.7rem;">Live</span>
                            <?php endif; ?>
                            <?php if ($role === 'admin'): ?>
                            <div class="table-actions justify-content-center mt-1">
                                <button class="edit-btn" style="padding:0.2rem 0.5rem;font-size:0.7rem;" onclick="showToast('Edit entry','info')"><i class="fas fa-edit"></i></button>
                                <button class="delete-btn" style="padding:0.2rem 0.5rem;font-size:0.7rem;" onclick="if(confirm('Delete this entry?'))showToast('Entry deleted','success')"><i class="fas fa-trash"></i></button>
                            </div>
                            <?php endif; ?>
                            <?php else: ?>
                            <span style="font-size:0.8rem;color:var(--text-muted);">—</span>
                            <?php endif; ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="glass-card p-4" id="dayView" style="display:none;">
        <div class="mb-3">
            <select class="form-input" style="width:auto;display:inline-block;" id="daySelector" onchange="showDayView()">
                <?php foreach ($days as $day): ?>
                <option value="<?php echo $day; ?>" <?php echo $day === $today ? 'selected' : ''; ?>><?php echo $day; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div id="dayViewContent">
            <?php foreach ($days as $day): ?>
            <div class="day-classes" data-day="<?php echo $day; ?>" style="<?php echo $day !== $today ? 'display:none;' : ''; ?>">
                <?php if (!empty($grid[$day])): ?>
                <?php foreach ($grid[$day] as $entry):
                    $current = isCurrentClass($entry['start_time'], $entry['end_time'], $day);
                ?>
                <div style="display:flex;align-items:center;gap:1rem;padding:1rem;margin-bottom:0.75rem;background:<?php echo $current ? 'var(--info-bg)' : 'var(--bg-alt)'; ?>;border-radius:var(--radius-md);<?php echo $current ? 'box-shadow:var(--shadow-glow);' : ''; ?>">
                    <div style="width:80px;text-align:center;flex-shrink:0;">
                        <div style="font-size:1.25rem;font-weight:700;color:var(--primary);"><?php echo date('h:i A', strtotime($entry['start_time'])); ?></div>
                        <div style="font-size:0.75rem;color:var(--text-muted);"><?php echo date('h:i A', strtotime($entry['end_time'])); ?></div>
                    </div>
                    <div style="flex:1;">
                        <div style="font-weight:600;color:var(--text);"><?php echo htmlspecialchars($entry['subject']); ?></div>
                        <div style="font-size:0.85rem;color:var(--text-muted);">
                            <?php if (!empty($entry['room'])): ?><i class="fas fa-door-open me-1"></i>Room <?php echo htmlspecialchars($entry['room']); ?> &middot; <?php endif; ?>
                            <?php if (!empty($entry['first_name'])): ?><i class="fas fa-chalkboard-teacher me-1"></i><?php echo htmlspecialchars($entry['first_name'] . ' ' . ($entry['last_name'] ?? '')); ?><?php endif; ?>
                        </div>
                    </div>
                    <?php if ($current): ?>
                    <span class="badge badge-primary" style="animation:pulse 2s infinite;">Live Now</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                <div class="empty-state"><div class="empty-icon"><i class="fas fa-calendar-day"></i></div><h6>No classes on <?php echo $day; ?></h6></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
.table-responsive { overflow-x: auto; }
.data-table td { vertical-align: middle; }
</style>

<script>
document.getElementById('weekViewBtn').addEventListener('click', function() {
    document.getElementById('weekView').style.display = 'block';
    document.getElementById('dayView').style.display = 'none';
    this.classList.add('btn-primary'); this.classList.remove('btn-ghost');
    document.getElementById('dayViewBtn').classList.remove('btn-primary');
    document.getElementById('dayViewBtn').classList.add('btn-ghost');
});
document.getElementById('dayViewBtn').addEventListener('click', function() {
    document.getElementById('weekView').style.display = 'none';
    document.getElementById('dayView').style.display = 'block';
    this.classList.add('btn-primary'); this.classList.remove('btn-ghost');
    document.getElementById('weekViewBtn').classList.remove('btn-primary');
    document.getElementById('weekViewBtn').classList.add('btn-ghost');
});

function showDayView() {
    const selected = document.getElementById('daySelector').value;
    document.querySelectorAll('.day-classes').forEach(el => {
        el.style.display = el.dataset.day === selected ? 'block' : 'none';
    });
}

function filterTimetable() {
    const dept = document.getElementById('deptFilter')?.value || '';
    const sem = document.getElementById('semFilter')?.value || '';
    const params = new URLSearchParams();
    if (dept) params.set('department', dept);
    if (sem) params.set('semester', sem);
    window.location.search = params.toString();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
