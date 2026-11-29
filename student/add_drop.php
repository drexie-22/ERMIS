<?php
require_once __DIR__ . '/_portal_data.php';

$student_list_id = (int)$_settings->userdata('student_list_id');
$user_id = (int)$_settings->userdata('id');

$msg = '';
$msg_type = '';

// Handle add or drop request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action_type = $_POST['action_type'] ?? '';
    $subject_id = (int)($_POST['subject_id'] ?? 0);

    if (!in_array($action_type, ['add', 'drop'])) {
        $msg = 'Invalid action.';
        $msg_type = 'danger';
    } elseif ($subject_id <= 0) {
        $msg = 'Please select a valid subject.';
        $msg_type = 'danger';
    } else {
        // Verify the student currently has an approved enrollment
        $latest_enr = $conn->query("SELECT * FROM enrollment_requests WHERE student_id = '{$student_list_id}' AND status = 'Approved' ORDER BY id DESC LIMIT 1")->fetch_assoc();
        if (!$latest_enr) {
            $msg = 'You must have an approved enrollment before adding or dropping subjects.';
            $msg_type = 'danger';
        } else {
            // Insert request into student_notifications as a tracking mechanism
            // (We use student_notifications with type 'add_drop' to track these requests)
            $subj = $conn->query("SELECT code, title FROM subject_list WHERE id = '{$subject_id}' LIMIT 1")->fetch_assoc();
            if (!$subj) {
                $msg = 'Selected subject does not exist.';
                $msg_type = 'danger';
            } else {
                $subj_code_esc = $conn->real_escape_string($subj['code']);
                $action_label = $action_type === 'add' ? 'Add' : 'Drop';
                $title = "Subject {$action_label} Request";
                $message = "Student {$student['firstname']} {$student['lastname']} (ID: " . ($student['student_id'] ?? 'N/A') . ") has requested to {$action_label} subject: {$subj['code']} - {$subj['title']} for {$latest_enr['academic_year']} {$latest_enr['semester']}.";

                // Notify all registrar/enrollment staff
                $staff = $conn->query("SELECT id FROM users WHERE type IN (1, 2) AND status = 1");
                $notified = 0;
                while ($s = $staff->fetch_assoc()) {
                    $sid = (int)$s['id'];
                    $title_esc = $conn->real_escape_string($title);
                    $message_esc = $conn->real_escape_string($message);
                    $ref_id = $subject_id;
                    $ins = $conn->query("INSERT INTO user_notifications (user_id, title, message, type, reference_id, date_created) VALUES ('{$sid}', '{$title_esc}', '{$message_esc}', 'add_drop_request', '{$ref_id}', NOW())");
                    if ($ins) $notified++;
                }

                // Also create a student notification for the student
                $stu_msg = "Your {$action_label} request for {$subj['code']} - {$subj['title']} has been submitted and is awaiting staff action.";
                $stu_msg_esc = $conn->real_escape_string($stu_msg);
                $stu_title_esc = $conn->real_escape_string("Subject {$action_label} Request Submitted");
                $conn->query("INSERT INTO student_notifications (student_id, title, message, type, reference_id, date_created) VALUES ('{$student_list_id}', '{$stu_title_esc}', '{$stu_msg_esc}', 'add_drop', '{$subject_id}', NOW())");

                $msg = "Your {$action_label} request has been submitted. Notified {$notified} staff member(s).";
                $msg_type = 'success';
            }
        }
    }
}

// Get currently enrolled subjects (for drop)
$enrolled = $conn->query("SELECT s.id as subject_id, s.code, s.title, s.unit, sfr.semester, sfr.academic_year
                          FROM subject_for_report sfr
                          INNER JOIN subject_list s ON sfr.subject_code = s.id
                          WHERE sfr.student_id = '{$student_list_id}'
                          ORDER BY sfr.academic_year DESC, sfr.semester DESC, s.code ASC");

// Get available subjects to add (based on student's course, year, semester)
$course = $student['course'] ?? '';
$year = $student['year'] ?? '';
$latest_enr = $conn->query("SELECT academic_year, semester FROM enrollment_requests WHERE student_id = '{$student_list_id}' AND status = 'Approved' ORDER BY id DESC LIMIT 1")->fetch_assoc();
$add_sem = $latest_enr['semester'] ?? $current_sem;

$available_add = [];
if (!empty($course) && !empty($year)) {
    $course_esc = $conn->real_escape_string($course);
    $year_esc = $conn->real_escape_string($year);
    $sem_esc = $conn->real_escape_string($add_sem);
    $course_id_q = $conn->query("SELECT id FROM course_list WHERE name = '{$course_esc}' LIMIT 1")->fetch_assoc();
    $course_id = $course_id_q ? (int)$course_id_q['id'] : 0;
    if ($course_id > 0) {
        $rs = $conn->query("SELECT id, code, title, unit FROM subject_list WHERE course_id = '{$course_id}' AND year_level = '{$year_esc}' AND semester = '{$sem_esc}' AND status = 1 ORDER BY code ASC");
        if ($rs) {
            while ($r = $rs->fetch_assoc()) $available_add[] = $r;
        }
    }
}

// Get recent add/drop notifications for this student
$req_history = $conn->query("SELECT * FROM student_notifications WHERE student_id = '{$student_list_id}' AND type = 'add_drop' ORDER BY date_created DESC LIMIT 20");
?>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type ?>" style="border-radius: 8px;">
        <?= htmlspecialchars($msg) ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-6">
        <div class="sp-card">
            <div class="sp-card-header">
                <span><i class="fas fa-plus-circle" style="color: #28a745;"></i> Request to Add Subject</span>
            </div>
            <div class="sp-card-body">
                <?php if (empty($available_add)): ?>
                    <p class="text-muted text-center py-3 mb-0">No available subjects to add for your course/year/semester.</p>
                <?php else: ?>
                    <form method="POST">
                        <input type="hidden" name="action_type" value="add">
                        <div class="form-group">
                            <label for="add_subject_id">Select Subject</label>
                            <select name="subject_id" id="add_subject_id" class="form-control" required>
                                <option value="">-- Select subject --</option>
                                <?php foreach($available_add as $subj): ?>
                                    <option value="<?= $subj['id'] ?>"><?= htmlspecialchars($subj['code']) ?> - <?= htmlspecialchars($subj['title']) ?> (<?= $subj['unit'] ?> units)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <p class="text-muted" style="font-size: 0.85rem;"><i class="fas fa-info-circle mr-1"></i>Showing subjects for <strong><?= htmlspecialchars($course) ?></strong>, <strong><?= htmlspecialchars($year) ?></strong>, <strong><?= htmlspecialchars($add_sem) ?></strong>.</p>
                        <button type="submit" class="sp-btn sp-btn-success"><i class="fas fa-paper-plane mr-1"></i>Submit Add Request</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="sp-card">
            <div class="sp-card-header">
                <span><i class="fas fa-minus-circle" style="color: #dc3545;"></i> Request to Drop Subject</span>
            </div>
            <div class="sp-card-body">
                <?php if (!$enrolled || $enrolled->num_rows === 0): ?>
                    <p class="text-muted text-center py-3 mb-0">You have no enrolled subjects to drop.</p>
                <?php else: ?>
                    <form method="POST">
                        <input type="hidden" name="action_type" value="drop">
                        <div class="form-group">
                            <label for="drop_subject_id">Select Subject</label>
                            <select name="subject_id" id="drop_subject_id" class="form-control" required>
                                <option value="">-- Select subject to drop --</option>
                                <?php
                                $enrolled->data_seek(0);
                                while($subj = $enrolled->fetch_assoc()):
                                ?>
                                    <option value="<?= $subj['subject_id'] ?>"><?= htmlspecialchars($subj['code']) ?> - <?= htmlspecialchars($subj['title']) ?> (<?= htmlspecialchars($subj['semester']) ?> <?= htmlspecialchars($subj['academic_year']) ?>)</option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <p class="text-muted" style="font-size: 0.85rem;"><i class="fas fa-info-circle mr-1"></i>Your drop request will be reviewed by the Registrar/Enrollment Coordinator before being processed.</p>
                        <button type="submit" class="sp-btn sp-btn-danger"><i class="fas fa-paper-plane mr-1"></i>Submit Drop Request</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="sp-card">
    <div class="sp-card-header">
        <span><i class="fas fa-history"></i> My Add / Drop Request History</span>
    </div>
    <div class="sp-card-body">
        <?php if ($req_history && $req_history->num_rows > 0): ?>
            <ul class="sp-list-group">
                <?php while($r = $req_history->fetch_assoc()): ?>
                    <li class="sp-list-group-item">
                        <div class="font-weight-bold"><?= htmlspecialchars($r['title']) ?></div>
                        <small class="text-muted"><?= htmlspecialchars($r['message']) ?></small>
                        <div class="text-right">
                            <small class="text-muted"><?= date('M d, Y h:i A', strtotime($r['date_created'])) ?></small>
                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php else: ?>
            <p class="text-muted text-center py-3 mb-0">No add/drop requests yet.</p>
        <?php endif; ?>
    </div>
</div>
