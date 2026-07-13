<?php
define('PAGE_TITLE', 'Timetable Management');
require_once __DIR__ . '/../includes/header.php';

$auth = new Auth();
$auth->requireRole('admin');
$db = Database::getInstance();
$csrf = generateCSRF();
$errors = [];
$success = '';

$dept_filter = intval($_GET['department'] ?? 0);
$sem_filter = intval($_GET['semester'] ?? 0);

$departments = $db->fetchAll("SELECT * FROM departments ORDER BY name");
$faculty = $db->fetchAll("SELECT * FROM faculty WHERE status = 'active' ORDER BY first_name ASC");
$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];

$entries = [];
if ($dept_filter > 0 && $sem_filter > 0) {
    $entries = $db->fetchAll("SELECT t.*, f.first_name as f_name, f.last_name as f_last FROM timetable t LEFT JOIN faculty f ON t.faculty_id = f.id WHERE t.department_id = ? AND t.semester = ? ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), start_time ASC", [$dept_filter, $sem_filter]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verifyCSRF($_POST['csrf_token'] ?? '')) { $errors[] = 'Invalid CSRF token.'; }
    else {
        if ($action === 'add' || $action === 'edit') {
            $day = $_POST['day_of_week'] ?? '';
            $start = $_POST['start_time'] ?? '';
            $end = $_POST['end_time'] ?? '';
            $subject = trim($_POST['subject'] ?? '');
            $fid = intval($_POST['faculty_id'] ?? 0);
            $room = trim($_POST['room'] ?? '');
            $dept = intval($_POST['department_id'] ?? 0);
            $sem = intval($_POST['semester'] ?? 1);
            $eid = intval($_POST['id'] ?? 0);
            if (!$day || !$start || !$end || !$subject) $errors[] = 'Required fields missing.';
            if (empty($errors)) {
                $d = ['day_of_week' => $day, 'start_time' => $start, 'end_time' => $end, 'subject' => $subject, 'faculty_id' => $fid ?: null, 'room' => $room, 'department_id' => $dept ?: null, 'semester' => $sem];
                if ($action === 'add') $db->insert('timetable', $d);
                else $db->update('timetable', $d, 'id = ?', [$eid]);
                $success = 'Timetable entry saved.';
            }
        } elseif ($action === 'delete') {
            $id = intval($_POST['id'] ?? 0);
            if ($id && $db->delete('timetable', 'id = ?', [$id])) $success = 'Entry deleted.';
        } elseif ($action === 'export') {
            $all = $db->fetchAll("SELECT t.day_of_week, t.start_time, t.end_time, t.subject, f.first_name, f.last_name, t.room FROM timetable t LEFT JOIN faculty f ON t.faculty_id = f.id WHERE t.department_id = ? AND t.semester = ? ORDER BY FIELD(day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), start_time", [$dept_filter, $sem_filter]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=timetable_export.csv');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Day', 'Start Time', 'End Time', 'Subject', 'Faculty', 'Room']);
            foreach ($all as $r) fputcsv($out, [$r['day_of_week'], $r['start_time'], $r['end_time'], $r['subject'], ($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''), $r['room'] ?? '']);
            fclose($out); exit;
        }
    }
}
?>
<div class="module-page admin-panel">
    <div class="page-header">
        <h1><i class="fas fa-table me-2"></i>Timetable Management</h1>
        <div class="page-actions">
            <button class="btn btn-primary btn-sm" onclick="openModal('addTtModal')"><i class="fas fa-plus"></i> Add Entry</button>
            <button class="btn btn-success btn-sm" onclick="document.getElementById('exportTtForm').submit()"><i class="fas fa-download"></i> Export</button>
        </div>
    </div>
    <?php if ($errors): ?><div class="alert alert-error mb-3"><?php echo implode('<br>', array_map('htmlspecialchars', $errors)); ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success mb-3"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
    <form id="exportTtForm" method="post" style="display:none"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="export"></form>

    <div class="filter-bar glass-card">
        <select class="filter-select" onchange="window.location.href='?department='+this.value+'&semester=<?php echo $sem_filter; ?>'"><option value="">Select Department</option><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>" <?php echo $dept_filter === $d['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?></select>
        <select class="filter-select" onchange="window.location.href='?semester='+this.value+'&department=<?php echo $dept_filter; ?>'"><option value="">Select Semester</option><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?php echo $i; ?>" <?php echo $sem_filter === $i ? 'selected' : ''; ?>>Semester <?php echo $i; ?></option><?php endfor; ?></select>
        <?php if ($dept_filter && $sem_filter): ?><span class="badge badge-success">Showing timetable for selected department & semester</span><?php endif; ?>
    </div>

    <?php if ($dept_filter && $sem_filter): ?>
    <div class="data-table-wrapper">
        <div style="overflow-x:auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="min-width:100px">Time</th>
                        <?php foreach ($days as $day): ?>
                        <th style="min-width:140px"><?php echo $day; ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $timeSlots = ['08:00:00','09:00:00','10:00:00','11:00:00','12:00:00','13:00:00','14:00:00','15:00:00','16:00:00'];
                    foreach ($timeSlots as $ts):
                    ?>
                    <tr>
                        <td><strong><?php echo date('h:i A', strtotime($ts)); ?></strong></td>
                        <?php foreach ($days as $day):
                        $match = null;
                        foreach ($entries as $e) {
                            if ($e['day_of_week'] === $day && $e['start_time'] <= $ts && $e['end_time'] > $ts) { $match = $e; break; }
                        }
                        ?>
                        <td>
                            <?php if ($match): ?>
                            <div class="glass-card" style="padding:0.5rem;text-align:center">
                                <strong><?php echo htmlspecialchars($match['subject']); ?></strong>
                                <br><small><?php echo htmlspecialchars(($match['f_name'] ?? '') . ' ' . ($match['f_last'] ?? '')); ?></small>
                                <br><small class="text-muted"><?php echo htmlspecialchars($match['room'] ?? ''); ?></small>
                                <div class="table-actions justify-content-center mt-1">
                                    <button class="edit-btn btn-sm" onclick="editTt(<?php echo $match['id']; ?>,'<?php echo $match['day_of_week']; ?>','<?php echo $match['start_time']; ?>','<?php echo $match['end_time']; ?>','<?php echo htmlspecialchars(addslashes($match['subject'])); ?>',<?php echo $match['faculty_id'] ?? 0; ?>,'<?php echo htmlspecialchars(addslashes($match['room'] ?? '')); ?>')"><i class="fas fa-edit"></i></button>
                                    <form method="post" style="display:inline" onsubmit="return confirm('Delete?')"><input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $match['id']; ?>"><button type="submit" class="delete-btn btn-sm"><i class="fas fa-trash"></i></button></form>
                                </div>
                            </div>
                            <?php endif; ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php else: ?>
    <div class="text-center py-5 text-muted glass-card"><i class="fas fa-table fa-4x mb-3 d-block"></i><h4>Select Department and Semester to view timetable</h4></div>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="addTtModal">
    <div class="modal glass-card">
        <div class="modal-header"><h2 id="ttModalTitle">Add Timetable Entry</h2><button class="close-btn" onclick="closeModal('addTtModal')"><i class="fas fa-times"></i></button></div>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
            <input type="hidden" name="action" id="ttFormAction" value="add">
            <input type="hidden" name="id" id="ttId" value="0">
            <div class="form-group"><label>Day</label><select name="day_of_week" id="ttDay" class="form-input" required><?php foreach ($days as $d): ?><option value="<?php echo $d; ?>"><?php echo $d; ?></option><?php endforeach; ?></select></div>
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group"><label>Start Time</label><input type="time" name="start_time" id="ttStart" class="form-input" required></div>
                <div class="form-group"><label>End Time</label><input type="time" name="end_time" id="ttEnd" class="form-input" required></div>
            </div>
            <div class="form-group"><label>Subject</label><input type="text" name="subject" id="ttSubject" class="form-input" required></div>
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group"><label>Faculty</label><select name="faculty_id" id="ttFaculty" class="form-input"><option value="">Select Faculty</option><?php foreach ($faculty as $f): ?><option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>Room</label><input type="text" name="room" id="ttRoom" class="form-input" placeholder="Room 101"></div>
            </div>
            <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
                <div class="form-group"><label>Department</label><select name="department_id" id="ttDept" class="form-input"><option value="">Select</option><?php foreach ($departments as $d): ?><option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>Semester</label><select name="semester" id="ttSem" class="form-input"><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?php echo $i; ?>">Sem <?php echo $i; ?></option><?php endfor; ?></select></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" onclick="closeModal('addTtModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(id) { document.getElementById(id).classList.add('active'); }
function closeModal(id) { document.getElementById(id).classList.remove('active'); }
function editTt(id, day, start, end, subject, fid, room) {
    document.getElementById('ttModalTitle').textContent = 'Edit Timetable Entry';
    document.getElementById('ttFormAction').value = 'edit';
    document.getElementById('ttId').value = id;
    document.getElementById('ttDay').value = day;
    document.getElementById('ttStart').value = start.substring(0,5);
    document.getElementById('ttEnd').value = end.substring(0,5);
    document.getElementById('ttSubject').value = subject;
    document.getElementById('ttFaculty').value = fid;
    document.getElementById('ttRoom').value = room;
    openModal('addTtModal');
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
