<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/Master.php');
require_once(__DIR__ . '/EnrollmentWorkflow.php');
require_once __DIR__.'/StudentId.php';
class Ajax extends Master {
    private $settings;
    public function __construct(){
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }
    
    /*
     * Get dashboard statistics for real-time updates
     */
    public function get_dashboard_stats() {
        $resp = array();
        $user_type = $this->settings->userdata('type');
        
        // Only allow authenticated users
        if (!$this->settings->userdata('id')) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Unauthorized access.';
            return json_encode($resp);
        }
        
        $data = array();
        
        // Get pending grade approvals (verified but not approved)
        $pending_grades = $this->conn->query("SELECT COALESCE(SUM((prelim_verification_status = 'submitted') + (midterm_verification_status = 'submitted') + (finals_verification_status = 'submitted')), 0) as cnt FROM `subjects_history`")->fetch_assoc()['cnt'] ?? 0;
        $data['pending_grades'] = $pending_grades;
        
        // Get pending enrollment (enrollment requests pending review)
        $pending_enrollment = $this->conn->query("SELECT COUNT(*) as cnt FROM `enrollment_requests` WHERE status IN ('Submitted','Under Review')")->fetch_assoc()['cnt'] ?? 0;
        $data['pending_enrollment'] = $pending_enrollment;
        
        // Get active deadlines
        $active_deadlines = $this->conn->query("SELECT COUNT(*) as cnt FROM `grade_submission_deadlines` WHERE status = 'Open'")->fetch_assoc()['cnt'] ?? 0;
        $data['active_deadlines'] = $active_deadlines;
        
        // Get total faculty
        $total_faculty = $this->conn->query("SELECT COUNT(*) as cnt FROM `users` WHERE type = 4 AND status = 1")->fetch_assoc()['cnt'] ?? 0;
        $data['total_faculty'] = $total_faculty;
        
        // Get total students
        $total_students = $this->conn->query("SELECT COUNT(*) as cnt FROM `student_list`")->fetch_assoc()['cnt'] ?? 0;
        $data['total_students'] = $total_students;
        
        $resp['status'] = 'success';
        $resp['data'] = $data;
        
        return json_encode($resp);
    }
    
    /**
     * Get notifications for current user
     */
    public function get_notifications() {
        $resp = array();
        $user_id = $this->settings->userdata('id');
        
        if (!$user_id) {
            $resp['status'] = 'failed';
            return json_encode($resp);
        }
        
        $notifications = array();
        $qry = $this->conn->query("SELECT * FROM `user_notifications` WHERE user_id = '{$user_id}' AND is_read = 0 ORDER BY date_created DESC");
        while($row = $qry->fetch_assoc()) {
            $notifications[] = $row;
        }
        
        $resp['status'] = 'success';
        $resp['data'] = $notifications;
        $resp['count'] = count($notifications);
        
        return json_encode($resp);
    }
    
    /**
     * Mark notification as read
     */
    public function mark_notification_read() {
        if (($error = $this->request_error(array('id'))) !== null) return $error;
        $resp = array();
        $id = $_POST['id'] ?? '';
        
        if (empty($id)) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Invalid notification.';
            return json_encode($resp);
        }
        
        $update = $this->conn->query("UPDATE `user_notifications` SET is_read = 1 WHERE id = '{$id}' AND user_id = '{$this->settings->userdata('id')}'");
        
        if ($update) {
            $resp['status'] = 'success';
        } else {
            $resp['status'] = 'failed';
            $resp['err'] = $this->conn->error;
        }
        
        return json_encode($resp);
    }
    
    /**
     * Get student status for synchronization
     */
    public function get_student_status() {
        if (($error = $this->request_error(array(), array(), $_GET)) !== null) return $error;
        $resp = array();
        $student_id = $_GET['id'] ?? '';
        
        if (empty($student_id)) {
            $resp['status'] = 'failed';
            return json_encode($resp);
        }
        
        $student = $this->conn->query("SELECT * FROM `student_list` WHERE id = '{$student_id}'")->fetch_assoc();
        
        if ($student) {
            $resp['status'] = 'success';
            $resp['data'] = $student;
        } else {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Student not found.';
        }
        
        return json_encode($resp);
    }

    /**
     * Get all grade submission deadlines with live status
     */
    public function get_deadlines() {
        $resp = array();
        $user_type = $this->settings->userdata('type');
        
        if (!$this->settings->userdata('id')) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Unauthorized access.';
            return json_encode($resp);
        }
        
        // Evaluate automatic grading transitions before returning deadline list
        $this->evaluateGradingStatus();
        
        $deadlines = array();
        $qry = $this->conn->query("SELECT * FROM `grade_submission_deadlines` ORDER BY FIELD(grading_period,'Prelim','Midterm','Final'), academic_year DESC, semester DESC");
        while($row = $qry->fetch_assoc()){
            $row['computed_status'] = $this->compute_deadline_status($row['start_date'], $row['deadline']);
            $row['deadline_ts'] = strtotime($row['deadline']);
            $row['start_date_ts'] = strtotime($row['start_date']);
            $deadlines[] = $row;
        }
        
        // Get grading restrictions
        $gr_qry = $this->conn->query("SELECT * FROM `grading_restriction` LIMIT 1");
        $grading_restriction = $gr_qry->fetch_assoc();
        
        $resp['status'] = 'success';
        $resp['data'] = $deadlines;
        $resp['grading_restriction'] = $grading_restriction;
        // Anchor the client countdown to the server clock (single time source).
        $resp['server_now_ts'] = time();
        
        return json_encode($resp);
    }
    
    /**
     * Get current active deadline for a specific grading period
     */
    public function get_current_deadline() {
        if (($error = $this->request_error(array(), array(), $_GET)) !== null) return $error;
        $resp = array();
        $academic_year = $_GET['academic_year'] ?? '';
        $semester = $_GET['semester'] ?? '';
        $grading_period = $_GET['grading_period'] ?? '';
        
        if (empty($academic_year) || empty($semester) || empty($grading_period)) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Missing parameters.';
            return json_encode($resp);
        }
        
        $deadline = $this->get_deadline($academic_year, $semester, $grading_period);
        if (!$deadline) {
            $resp['status'] = 'success';
            $resp['data'] = null;
            $resp['allowed'] = false;
            $resp['msg'] = 'No deadline set for this period. The Registrar has not yet set the submission deadline.';
            return json_encode($resp);
        }
        
        $status = $this->compute_deadline_status($deadline['start_date'], $deadline['deadline']);
        $allowed = ($status === 'Open');
        
        $resp['status'] = 'success';
        $resp['data'] = $deadline;
        $resp['computed_status'] = $status;
        $resp['allowed'] = $allowed;
        $resp['deadline_ts'] = strtotime($deadline['deadline']);
        $resp['start_date_ts'] = strtotime($deadline['start_date']);
        // Anchor the client countdown to the server clock (single time source).
        $resp['server_now_ts'] = time();
        
        if ($status === 'Upcoming') {
            $resp['msg'] = ucfirst($grading_period) . ' grade submission has not yet started.';
        } elseif ($status === 'Closed') {
            $resp['msg'] = ucfirst($grading_period) . ' grade submission deadline has passed.';
        } else {
            $resp['msg'] = ucfirst($grading_period) . ' grade submission is open.';
        }
        
        return json_encode($resp);
    }

    /**
     * Get enrollment requests for admin dashboard (real-time)
     */
    public function get_enrollment_requests() {
        if (($error = $this->request_error(array(), array(), $_GET)) !== null) return $error;
        $resp = array();
        $user_type = $this->settings->userdata('type');
        
        if (!$this->settings->userdata('id') || ($user_type != 1 && $user_type != 2)) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Unauthorized access.';
            return json_encode($resp);
        }
        
        $status_filter = $_GET['status'] ?? 'all';
        $statuses_filter = $_GET['statuses'] ?? '';
        
        $where = "WHERE 1=1";
        if($status_filter != 'all'){
            $where .= " AND er.status = '{$this->conn->real_escape_string($status_filter)}'";
        }
        if($statuses_filter != ''){
            $statuses_arr = array_map('trim', explode(',', $statuses_filter));
            $statuses_esc = array_map(function (string $status): string {
                return $this->conn->real_escape_string($status);
            }, $statuses_arr);
            $where .= " AND er.status IN ('" . implode("','", $statuses_esc) . "')";
        }
        
        $requests = array();
        $qry = $this->conn->query("SELECT er.*, 
                                   CONCAT(st.lastname,', ',st.firstname) as student_name,
                                   st.student_id,
                                   st.course,
                                   st.year,
                                   u.username as portal_username,
                                   CASE 
                                     WHEN u.status IS NULL THEN 'Not Created'
                                     WHEN u.status = 0 THEN 'Pending'
                                     WHEN u.status = 1 THEN 'Active'
                                     ELSE 'Unknown'
                                   END as account_status,
                                   CONCAT(rv.firstname,' ',rv.lastname) as reviewer_name
                                   FROM `enrollment_requests` er
                                   INNER JOIN `student_list` st ON er.student_id = st.id
                                   LEFT JOIN `users` u ON u.student_list_id = st.id AND u.type = 5
                                   LEFT JOIN `users` rv ON er.reviewed_by = rv.id
                                   {$where}
                                   ORDER BY er.date_created DESC");
        while($row = $qry->fetch_assoc()){
            $requests[] = $row;
        }
        
        // Get counts
        $counts = array();
        $counts['all'] = $this->conn->query("SELECT COUNT(*) as cnt FROM `enrollment_requests`")->fetch_assoc()['cnt'];
        $counts['Submitted'] = $this->conn->query("SELECT COUNT(*) as cnt FROM `enrollment_requests` WHERE status = 'Submitted'")->fetch_assoc()['cnt'];
        $counts['Under Review'] = $this->conn->query("SELECT COUNT(*) as cnt FROM `enrollment_requests` WHERE status = 'Under Review'")->fetch_assoc()['cnt'];
        $counts['Approved'] = $this->conn->query("SELECT COUNT(*) as cnt FROM `enrollment_requests` WHERE status = 'Approved'")->fetch_assoc()['cnt'];
        $counts['Rejected'] = $this->conn->query("SELECT COUNT(*) as cnt FROM `enrollment_requests` WHERE status = 'Rejected'")->fetch_assoc()['cnt'];
        $counts['pending_total'] = $this->conn->query("SELECT COUNT(*) as cnt FROM `enrollment_requests` WHERE status IN ('Submitted','Under Review')")->fetch_assoc()['cnt'];
        $counts['history_total'] = $this->conn->query("SELECT COUNT(*) as cnt FROM `enrollment_requests` WHERE status IN ('Approved','Rejected')")->fetch_assoc()['cnt'];
        
        $resp['status'] = 'success';
        $resp['data'] = $requests;
        $resp['counts'] = $counts;
        
        return json_encode($resp);
    }

    /**
     * Lightweight data-version fingerprints for automatic UI synchronization.
     * Returns a hash per data domain so pages can detect backend changes
     * and refresh only the affected content without a full page reload.
     */
    public function get_data_versions() {
        $resp = array();

        if (!$this->settings->userdata('id')) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Unauthorized access.';
            return json_encode($resp);
        }

        $versions = array();

        // Students
        $r = $this->conn->query("SELECT COUNT(*) AS cnt, MAX(date_updated) AS last_update FROM `student_list`")->fetch_assoc();
        $versions['students'] = md5(($r['cnt'] ?? 0) . '|' . ($r['last_update'] ?? ''));

        // Student year-level progression snapshots
        $r = $this->conn->query("SELECT COUNT(*) AS cnt, MAX(date_updated) AS last_update, MAX(date_processed) AS last_processed FROM `student_progression`")->fetch_assoc();
        $versions['progression'] = md5(($r['cnt'] ?? 0) . '|' . ($r['last_update'] ?? '') . '|' . ($r['last_processed'] ?? ''));

        // Enrollment requests
        $r = $this->conn->query("SELECT COUNT(*) AS cnt, MAX(date_reviewed) AS last_review, MAX(date_created) AS last_created FROM `enrollment_requests`")->fetch_assoc();
        $versions['enrollment'] = md5(($r['cnt'] ?? 0) . '|' . ($r['last_review'] ?? '') . '|' . ($r['last_created'] ?? ''));

        // Grades (subjects_history) â€” count, latest row, and number of graded rows
        $r = $this->conn->query("SELECT COUNT(*) AS cnt, MAX(id) AS max_id, SUM(final_grade_1 <> '') AS graded,
            SUM(final_approval_status = 'approved') AS approved,
            SUM(prelim_verification_status = 'submitted') + SUM(midterm_verification_status = 'submitted') + SUM(finals_verification_status = 'submitted') AS submitted,
			MAX(final_approved_at) AS last_approval,
			SUM(CRC32(CONCAT_WS('|', id, prelim_grade, midterm_grade, initial_grade, final_grade_1, prelim_verification_status, midterm_verification_status, finals_verification_status, final_approval_status))) AS state_checksum
            FROM `subjects_history`")->fetch_assoc();
        $versions['grades'] = md5(($r['cnt'] ?? 0) . '|' . ($r['max_id'] ?? 0) . '|' . ($r['graded'] ?? 0) . '|' . ($r['approved'] ?? 0) . '|' . ($r['submitted'] ?? 0) . '|' . ($r['last_approval'] ?? '') . '|' . ($r['state_checksum'] ?? 0));

        // Faculty subject assignments
        $r = $this->conn->query("SELECT COUNT(*) AS cnt, MAX(id) AS max_id FROM `faculty_subject`")->fetch_assoc();
        $versions['faculty_subjects'] = md5(($r['cnt'] ?? 0) . '|' . ($r['max_id'] ?? 0));

        // Grade submission deadlines
        $r = $this->conn->query("SELECT COUNT(*) AS cnt, MAX(id) AS max_id, GROUP_CONCAT(CONCAT_WS(':', id, status, deadline) ORDER BY id SEPARATOR ';') AS state FROM `grade_submission_deadlines`")->fetch_assoc();
        $versions['deadlines'] = md5(($r['cnt'] ?? 0) . '|' . ($r['state'] ?? ''));

        // Unread notifications for the current user
        $uid = $this->settings->userdata('id');
        $r = $this->conn->query("SELECT COUNT(*) AS cnt FROM `user_notifications` WHERE user_id = '{$uid}' AND is_read = 0")->fetch_assoc();
        $versions['notifications'] = md5($r['cnt'] ?? 0);

        $resp['status'] = 'success';
        $resp['versions'] = $versions;
        return json_encode($resp);
    }

    /**
     * Get new student notifications for real-time dashboard updates.
     * Accepts an optional 'since' timestamp to return only notifications
     * created after that time.
     */
    public function get_student_notifications(): string|false {
        if (($error = $this->request_error(array(), array(), $_GET)) !== null) return $error;
        $resp = array();
        $student_id = $this->settings->userdata('id');
        $student_list_id = $this->settings->userdata('student_list_id');

        if (!$student_id || $this->settings->userdata('login_type') != 5) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Unauthorized access.';
            return json_encode($resp);
        }

        $since = $_GET['since'] ?? '';
        $where = '';
        if (!empty($since)) {
            $since_esc = $this->conn->real_escape_string($since);
            $where = "AND date_created > '{$since_esc}'";
        }

        $notifications = array();
        $qry = $this->conn->query("SELECT id, title, message, type, date_created FROM `student_notifications` WHERE student_id = '{$student_list_id}' {$where} ORDER BY date_created DESC LIMIT 10");
        while($row = $qry->fetch_assoc()) {
            $notifications[] = $row;
        }

        $total = $this->conn->query("SELECT COUNT(*) as cnt FROM `student_notifications` WHERE student_id = '{$student_list_id}'")->fetch_assoc()['cnt'];

        $resp['status'] = 'success';
        $resp['notifications'] = $notifications;
        $resp['total'] = (int)$total;
        $resp['new'] = count($notifications);

        return json_encode($resp);
    }

    /**
     * Get student enrollment status for real-time dashboard updates
     */
    public function get_student_enrollment_status() {
        $resp = array();
        $student_id = $this->settings->userdata('id');
        $student_list_id = $this->settings->userdata('student_list_id');

        if (!$student_id || $this->settings->userdata('login_type') != 5) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Unauthorized access.';
            return json_encode($resp);
        }

        $approved = $this->conn->query("SELECT COUNT(*) as cnt FROM `enrollment_requests` WHERE student_id = '{$student_list_id}' AND status = 'Approved'")->fetch_assoc()['cnt'];
        $pending = $this->conn->query("SELECT COUNT(*) as cnt FROM `enrollment_requests` WHERE student_id = '{$student_list_id}' AND status IN ('Submitted','Under Review')")->fetch_assoc()['cnt'];

        $requests = array();
        $qry = $this->conn->query("SELECT id, status FROM `enrollment_requests` WHERE student_id = '{$student_list_id}' ORDER BY id DESC");
        while($row = $qry->fetch_assoc()) {
            $requests[$row['id']] = $row['status'];
        }

        $resp['status'] = 'success';
        $resp['approved'] = (int)$approved;
        $resp['pending'] = (int)$pending;
        $resp['requests'] = $requests;

        return json_encode($resp);
    }

    /**
     * Get sections for a course and year level (for enrollment forms)
     */
    public function get_sections_for_enrollment() {
        if (($error = $this->request_error(array(), array(), $_GET)) !== null) return $error;
        $resp = array();
        
        $course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;
        $year_id = isset($_GET['year_id']) ? intval($_GET['year_id']) : 0;
        
        if(empty($course_id) || empty($year_id)) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Course and year level are required.';
            return json_encode($resp);
        }
        
        $sections = $this->get_sections_for_course_year($course_id, $year_id);
        
        $resp['status'] = 'success';
        $resp['data'] = $sections;
        
        return json_encode($resp);
    }

    public function get_sections_for_course_year($course_id, $year_id) {
        $course_id = (int)$course_id;
        $year_id = (int)$year_id;
        $sections = array();
        $qry = $this->conn->query("SELECT * FROM `section_list` WHERE course_id = '{$course_id}' AND year_id = '{$year_id}' ORDER BY id");
        while($row = $qry->fetch_assoc()){
            $sections[] = $row;
        }
        return $sections;
    }

    public function approve_enrollment() {
        if (($error = $this->request_error(array(), array('subject_ids'))) !== null) return $error;
        $user_type = (int)$this->settings->userdata('type');
        if (!$this->settings->userdata('id') || !in_array($user_type, array(1, 2), true)) {
            return json_encode(array('status' => 'failed', 'msg' => 'Access denied. Only Registrar or Enrollment Coordinator can approve enrollment.'));
        }
        $request_id = (int)($_POST['request_id'] ?? 0);
        // Student grouping is course and year level.
        $remarks = trim($_POST['remarks'] ?? '');
        if($request_id <= 0){
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid enrollment request.'));
        }


        $postedSubjects = $_POST['subject_ids'] ?? array();
        if (!is_array($postedSubjects)) {
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid subject selection.'));
        }
        $subjectIds = array();
        foreach ($postedSubjects as $postedSubject) {
            $value = trim((string)$postedSubject);
            if ($value === '' || !ctype_digit($value) || (int)$value <= 0) {
                return json_encode(array('status' => 'failed', 'msg' => 'Invalid subject selection.'));
            }
            $subjectIds[(int)$value] = (int)$value;
        }
        $subjectIds = array_values($subjectIds);
        $user_id = (int)$this->settings->userdata('id');
        $this->conn->begin_transaction();
        try {
            $requestStmt = $this->conn->prepare("SELECT er.student_id, er.student_type, er.status, er.academic_year, er.semester, er.enrollment_source, st.student_id AS student_number, st.year AS year_level, st.course, st.status AS master_academic_status
                FROM enrollment_requests er
                INNER JOIN student_list st ON st.id = er.student_id AND st.delete_flag = 0
                WHERE er.id = ? LIMIT 1 FOR UPDATE");
            if (!$requestStmt) throw new Exception('Enrollment request could not be checked.');
            $requestStmt->bind_param('i', $request_id);
            if (!$requestStmt->execute()) throw new Exception('Enrollment request could not be checked.');
            $request = $requestStmt->get_result()->fetch_assoc();
            $requestStmt->close();
            if (!$request) throw new Exception('Enrollment request was not found.');
            if (!EnrollmentWorkflow::canApprove($user_type, $request['student_type'], $request['status'])) {
                throw new Exception('This request is not at a stage your role can approve.');
            }

            if (empty($subjectIds)) throw new Exception('Select at least one eligible subject before approval.');
            $allowedSubjects = array();
            if ($request['student_type'] === EnrollmentWorkflow::TRANSFEREE) {
                $subjectStmt = $this->conn->prepare("SELECT subject_code FROM enrollment_request_subjects WHERE request_id = ? AND selection_stage = 'evaluation' AND selection_status = 'eligible'");
                $subjectStmt->bind_param('i', $request_id);
                $subjectStmt->execute();
                $subjectResult = $subjectStmt->get_result();
                while ($subject = $subjectResult->fetch_assoc()) $allowedSubjects[(int)$subject['subject_code']] = true;
                $subjectStmt->close();
            } else {
                $courseEsc = $this->conn->real_escape_string((string)$request['course']);
                $yearEsc = $this->conn->real_escape_string((string)$request['year_level']);
                $semesterEsc = $this->conn->real_escape_string((string)$request['semester']);
                $eligibleQry = $this->conn->query("SELECT sl.id FROM subject_list sl INNER JOIN course_list cl ON cl.id=sl.course_id WHERE cl.name='{$courseEsc}' AND sl.year_level='{$yearEsc}' AND sl.semester='{$semesterEsc}' AND sl.status=1");
                if (!$eligibleQry) throw new Exception('Applicable curriculum subjects could not be checked.');
                while ($subject = $eligibleQry->fetch_assoc()) $allowedSubjects[(int)$subject['id']] = true;
            }
            foreach ($subjectIds as $subjectId) {
                if (!isset($allowedSubjects[$subjectId])) {
                    throw new Exception('One or more selected subjects are outside the authorized subject set.');
                }
            }

            $context = array(
                'year_level' => $request['year_level'],
                'semester' => $request['semester'],
                'academic_year' => $request['academic_year'],
                'enrollment_request_id' => $request_id
            );
            $checker = new PrerequisiteService($this->conn);
            $violations = $checker->validateSubjects((int)$request['student_id'], $subjectIds, $context);
            if (!empty($violations)) {
                throw new Exception('Cannot approve enrollment. '.$violations[0]['subject'].': '.$violations[0]['message']);
            }

            $duplicateStmt = $this->conn->prepare("SELECT id FROM enrollment_requests
                WHERE student_id = ? AND academic_year = ? AND semester = ? AND status = 'Approved' AND id <> ? LIMIT 1");
            if (!$duplicateStmt) throw new Exception('Duplicate enrollment could not be checked.');
            $duplicateStmt->bind_param('issi', $request['student_id'], $request['academic_year'], $request['semester'], $request_id);
            if (!$duplicateStmt->execute()) throw new Exception('Duplicate enrollment could not be checked.');
            $duplicate = $duplicateStmt->get_result()->fetch_assoc();
            $duplicateStmt->close();
            if ($duplicate) throw new Exception('An approved enrollment already exists for this academic year and semester.');

            // New public applicants receive their permanent ID only at approval.
            // The academic-year advisory lock keeps concurrent approvals from
            // generating the same numeric suffix. Existing IDs are never changed.
            $assignedStudentNumber = trim((string)($request['student_number'] ?? ''));
            $studentIdLock = '';
            if ($request['enrollment_source'] === 'NEW_STUDENT_PORTAL' && $assignedStudentNumber === '') {
                $studentIdLock = StudentId::acquire($this->conn, (string)$request['academic_year']);
                $assignedStudentNumber = StudentId::next($this->conn, (string)$request['academic_year']);
                $assignedEsc = $this->conn->real_escape_string($assignedStudentNumber);
                if (!$this->conn->query("UPDATE student_list SET student_id='{$assignedEsc}' WHERE id='".(int)$request['student_id']."' AND (student_id IS NULL OR TRIM(student_id)='')") || $this->conn->affected_rows !== 1) {
                    throw new Exception('The permanent student ID could not be assigned.');
                }
            }

            $ayEsc = $this->conn->real_escape_string((string)$request['academic_year']);
            $periodSemesterEsc = $this->conn->real_escape_string((string)$request['semester']);
            // Admission type does not determine an existing student's academic
            // standing. Preserve Regular/Irregular and other established states;
            // retain the existing first-approval transition only for New students.
            $studentStanding = (int)$request['master_academic_status'];
            if ($studentStanding === 0) {
                $studentStanding = $request['student_type'] === EnrollmentWorkflow::TRANSFEREE ? 4 : 1;
            }
            if (!$this->conn->query("UPDATE student_list SET status='{$studentStanding}', remarks='Enrolled', date_updated=NOW() WHERE id='".(int)$request['student_id']."'")) throw new Exception('The official student record could not be synchronized.');

            $totalUnits = 0;
            if (!empty($subjectIds)) {
                $idList = implode(',', array_map('intval', $subjectIds));
                if ($request['student_type'] === EnrollmentWorkflow::TRANSFEREE) {
                    if (!$this->conn->query("UPDATE enrollment_request_subjects SET selection_status=IF(subject_code IN ({$idList}),'confirmed','removed'), date_updated=NOW() WHERE request_id='{$request_id}' AND selection_stage='evaluation'")) throw new Exception('The confirmed subject list could not be saved.');
                } else {
                    if (!$this->conn->query("DELETE FROM enrollment_request_subjects WHERE request_id='{$request_id}'")) throw new Exception('The confirmed subject list could not be saved.');
                    foreach ($subjectIds as $subjectId) {
                        if (!$this->conn->query("INSERT INTO enrollment_request_subjects (request_id,subject_code,selection_stage,selection_status,selected_by,date_created) VALUES ('{$request_id}','".(int)$subjectId."','approval','confirmed','{$user_id}',NOW())")) throw new Exception('The confirmed subject list could not be saved.');
                    }
                }

                $unitQry = $this->conn->query("SELECT COALESCE(SUM(unit), 0) AS total_units FROM subject_list WHERE id IN ({$idList})");
                if (!$unitQry) throw new Exception('Enrollment units could not be calculated.');
                $totalUnits = (int)($unitQry->fetch_assoc()['total_units'] ?? 0);
            }

            // ================================================================
            // SYNCHRONIZATION: Persist the approved (checked) subjects into the
            // authoritative enrollment ledger (subject_for_report).
            //
            // Both the Student Portal "My Subjects" page (student/subjects.php)
            // and the Student Lists "Subject History" page
            // (admin/students/view_student.php) query subject_for_report
            // directly.  Without this step the approved subjects remain only
            // in enrollment_request_subjects and never appear in either view.
            //
            // This runs INSIDE the transaction, BEFORE the request status is
            // changed to 'Approved', so any failure rolls back the entire
            // approval — the request stays in its pre-approval status and no
            // partial enrollment is left behind.
            // ================================================================
            $syncStudentId = (int)$request['student_id'];
            $syncSemester  = $this->conn->real_escape_string((string)($request['semester'] ?? ''));
            $syncYearLevel = $this->conn->real_escape_string((string)($request['year_level'] ?? ''));
            $syncAcadYear  = $this->conn->real_escape_string((string)($request['academic_year'] ?? ''));
            foreach ($subjectIds as $subjectId) {
                $subjectId = (int)$subjectId;

                // Idempotency / duplicate prevention: skip subjects already
                // in the enrollment ledger for this student + period.  This
                // also prevents double-click duplication on the backend.
                $dupCheck = $this->conn->query(
                    "SELECT 1 FROM `subject_for_report`
                     WHERE student_id = {$syncStudentId}
                       AND subject_code = {$subjectId}
                       AND semester = '{$syncSemester}'
                       AND year_level = '{$syncYearLevel}'
                       AND academic_year = '{$syncAcadYear}'
                     LIMIT 1"
                );
                if ($dupCheck && $dupCheck->num_rows > 0) {

                    continue;
                }

            if (!$this->conn->query(
                "INSERT INTO `subject_for_report`
                 (student_id, section_id, subject_code, semester, year_level, academic_year)
                 VALUES ({$syncStudentId}, NULL, {$subjectId}, '{$syncSemester}', '{$syncYearLevel}', '{$syncAcadYear}')"
            )) {
                    throw new Exception('Approved subject records could not be saved for this student.');
                }
            }

            // Keep a semester snapshot even for enrollments without subjects.
            // Re-approval never rewrites an existing period's standing.
            $history = $this->conn->prepare("INSERT INTO academic_history
                (student_id,dor,course,semester,year,school_year,status,end_status)
                SELECT ?,CURDATE(),?,?,?,?,?,0 WHERE NOT EXISTS (SELECT 1 FROM academic_history
                    WHERE student_id=? AND REPLACE(REPLACE(REPLACE(school_year,' ',''),CHAR(10),''),CHAR(13),'')=? AND semester=?)");
            $normalizedAy = preg_replace('/\s+/', '', (string)$request['academic_year']);
            $history->bind_param('issssiiss', $syncStudentId, $request['course'], $request['semester'], $request['year_level'], $request['academic_year'], $studentStanding, $syncStudentId, $normalizedAy, $request['semester']);
            $history->execute(); $history->close();
            $remarks_esc = $this->conn->real_escape_string($remarks);
            $expectedStatusEsc = $this->conn->real_escape_string($request['status']);
            if (!$this->conn->query("UPDATE enrollment_requests SET total_units = '{$totalUnits}', status = 'Approved', reviewed_by = '{$user_id}', date_reviewed = NOW(), remarks = '{$remarks_esc}', date_updated = NOW() WHERE id = '{$request_id}' AND status = '{$expectedStatusEsc}'")
                || $this->conn->affected_rows !== 1) {
                throw new Exception('Enrollment request could not be finalized.');
            }
            if (!$this->conn->query("UPDATE users SET status = 1 WHERE type = 5 AND student_list_id = '".(int)$request['student_id']."'")) {
                throw new Exception('Student portal access could not be activated.');
            }
            $approvalMessage = 'Your enrollment request has been approved.' . ($assignedStudentNumber !== '' ? ' Your Student ID is '.$assignedStudentNumber.'.' : '');
            $approvalMessageEsc = $this->conn->real_escape_string($approvalMessage);
            if (!$this->conn->query("INSERT INTO student_notifications (student_id, title, message, type, reference_id, date_created)
                VALUES ('".(int)$request['student_id']."', 'Enrollment Approved', '{$approvalMessageEsc}', 'enrollment', '{$request_id}', NOW())")) {
                throw new Exception('The enrollment notification could not be created.');
            }
            $this->conn->commit();
            if ($studentIdLock !== '') $this->conn->query("SELECT RELEASE_LOCK('".$this->conn->real_escape_string($studentIdLock)."')");
            return json_encode(array('status' => 'success', 'msg' => 'Enrollment request has been approved.'.($assignedStudentNumber !== ''?' Student ID: '.$assignedStudentNumber:''), 'student_id' => $assignedStudentNumber));
        } catch(Throwable $e){
            $this->conn->rollback();
            if (!empty($studentIdLock)) $this->conn->query("SELECT RELEASE_LOCK('".$this->conn->real_escape_string($studentIdLock)."')");
            error_log('Enrollment approval failed: '.$e->getMessage());
            return json_encode(array('status' => 'failed', 'msg' => $e->getMessage()));
        }
    }

    public function reject_enrollment() {
        if (($error = $this->request_error(array(), array('subject_ids'))) !== null) return $error;
        $resp = array();
        $request_id = (int)($_POST['request_id'] ?? 0);
        $remarks = trim($_POST['remarks'] ?? '');
        if($request_id <= 0){
            $resp['status'] = 'failed';
            $resp['msg'] = 'Invalid enrollment request.';
            return json_encode($resp);
        }
        if($remarks === ''){
            $resp['status'] = 'failed';
            $resp['msg'] = 'Please enter remarks for rejection.';
            return json_encode($resp);
        }
        $user_id = (int)$this->settings->userdata('id');
        $user_type = (int)$this->settings->userdata('type');
        if (!$user_id || !in_array($user_type, array(1,2), true)) return json_encode(array('status'=>'failed','msg'=>'Access denied.'));
        $current = $this->conn->query("SELECT student_type,status FROM enrollment_requests WHERE id='{$request_id}' LIMIT 1")->fetch_assoc();
        if (!$current || !EnrollmentWorkflow::canApprove($user_type, $current['student_type'], $current['status'])) return json_encode(array('status'=>'failed','msg'=>'This request is not at a stage your role can reject.'));
        $remarks_esc = $this->conn->real_escape_string($remarks);
        $update = $this->conn->query("UPDATE `enrollment_requests` SET status = 'Rejected', reviewed_by = '{$user_id}', date_reviewed = NOW(), remarks = '{$remarks_esc}', date_updated = NOW() WHERE id = '{$request_id}'");
        if($update){
            $this->conn->query("INSERT INTO `student_notifications` (student_id, title, message, type, date_created) SELECT student_id, 'Enrollment Rejected', 'Your enrollment request has been rejected. Remarks: {$remarks_esc}', 'enrollment', NOW() FROM `enrollment_requests` WHERE id = '{$request_id}'");
            $resp['status'] = 'success';
            $resp['msg'] = 'Enrollment request has been rejected.';
        }else{
            $resp['status'] = 'failed';
            $resp['msg'] = 'An error occurred.';
            $resp['err'] = $this->conn->error;
        }
        return json_encode($resp);
    }

    public function set_under_review() {
        $resp = array();
        $request_id = (int)($_POST['request_id'] ?? 0);
        if($request_id <= 0){
            $resp['status'] = 'failed';
            $resp['msg'] = 'Invalid enrollment request.';
            return json_encode($resp);
        }
        $user_id = (int)$this->settings->userdata('id');
        $user_type = (int)$this->settings->userdata('type');
        if (!$user_id || !in_array($user_type,array(1,2),true)) return json_encode(array('status'=>'failed','msg'=>'Access denied.'));
        $update = $this->conn->query("UPDATE `enrollment_requests` SET status = 'Under Review', reviewed_by = '{$user_id}', date_reviewed = NOW(), date_updated = NOW() WHERE id = '{$request_id}' AND student_type='regular' AND status IN ('Pending Review','Submitted')");
        if ($update && $this->conn->affected_rows !== 1) return json_encode(array('status'=>'failed','msg'=>'This request cannot enter staff review from its current stage.'));
        if($update){
            $resp['status'] = 'success';
            $resp['msg'] = 'Enrollment request is now under review.';
        }else{
            $resp['status'] = 'failed';
            $resp['msg'] = 'An error occurred.';
            $resp['err'] = $this->conn->error;
        }
        return json_encode($resp);
    }

    public function save_enrollment_evaluation() {
        if (($error = $this->request_error(array(), array('subject_ids'))) !== null) return $error;
        $actor = (int)$this->settings->userdata('id');
        $role = (int)$this->settings->userdata('type');
        $requestId = (int)($_POST['request_id'] ?? 0);
        $action = trim((string)($_POST['evaluation_action'] ?? 'save'));
        $remarks = trim((string)($_POST['remarks'] ?? ''));
        $posted = $_POST['subject_ids'] ?? array();
        if (!$actor || $role !== 3) return json_encode(array('status'=>'failed','msg'=>'Access denied. Only evaluators may perform this action.'));
        if ($requestId <= 0 || !is_array($posted) || !in_array($action,array('start','save','complete'),true)) return json_encode(array('status'=>'failed','msg'=>'Invalid evaluation request.'));
        $subjectIds = array();
        foreach ($posted as $value) {
            $value = (string)$value;
            if (!ctype_digit($value) || (int)$value <= 0) return json_encode(array('status'=>'failed','msg'=>'Invalid subject selection.'));
            $subjectIds[(int)$value] = (int)$value;
        }
        $subjectIds = array_values($subjectIds);
        if ($action === 'complete' && empty($subjectIds)) return json_encode(array('status'=>'failed','msg'=>'Select at least one eligible subject before completing the evaluation.'));

        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare("SELECT er.student_type,er.status,er.academic_year,er.semester,st.course,st.year FROM enrollment_requests er INNER JOIN student_list st ON st.id=er.student_id WHERE er.id=? FOR UPDATE");
            $stmt->bind_param('i',$requestId); $stmt->execute(); $request=$stmt->get_result()->fetch_assoc(); $stmt->close();
            if (!$request || !EnrollmentWorkflow::canEvaluate($role,$request['student_type'],$request['status'])) throw new Exception('This transferee request is not available for evaluation.');
            $course=$this->conn->real_escape_string($request['course']); $year=$this->conn->real_escape_string($request['year']); $sem=$this->conn->real_escape_string($request['semester']);
            $allowed=array(); $q=$this->conn->query("SELECT sl.id FROM subject_list sl INNER JOIN course_list cl ON cl.id=sl.course_id WHERE cl.name='{$course}' AND sl.year_level='{$year}' AND sl.semester='{$sem}' AND sl.status=1");
            if(!$q) throw new Exception('Applicable curriculum subjects could not be loaded.');
            while($row=$q->fetch_assoc()) $allowed[(int)$row['id']]=true;
            foreach($subjectIds as $subjectId) if(!isset($allowed[$subjectId])) throw new Exception('One or more subjects are outside the applicable curriculum.');

            if ($action !== 'start') {
                if(!$this->conn->query("DELETE FROM enrollment_request_subjects WHERE request_id='{$requestId}' AND selection_stage='evaluation'")) throw new Exception('Previous evaluation selections could not be updated.');
                foreach($subjectIds as $subjectId) {
                    if(!$this->conn->query("INSERT INTO enrollment_request_subjects (request_id,subject_code,selection_stage,selection_status,selected_by,date_created) VALUES ('{$requestId}','{$subjectId}','evaluation','eligible','{$actor}',NOW())")) throw new Exception('Eligible subjects could not be saved.');
                }
            }
            $from=$request['status'];
            $to=$action==='complete' ? 'Forwarded to Enrollment Coordinator' : 'Evaluation in Progress';
            $remarksEsc=$this->conn->real_escape_string($remarks); $fromEsc=$this->conn->real_escape_string($from); $toEsc=$this->conn->real_escape_string($to);
            if(!$this->conn->query("UPDATE enrollment_requests SET status='{$toEsc}',remarks='{$remarksEsc}',reviewed_by='{$actor}',date_reviewed=NOW(),date_updated=NOW() WHERE id='{$requestId}' AND status='{$fromEsc}'")) throw new Exception('Evaluation status could not be saved.');
            $event=$action==='complete'?'completed_and_forwarded':$action;
            if(!$this->conn->query("INSERT INTO enrollment_evaluation_events (request_id,event_type,from_status,to_status,remarks,actor_id,date_created) VALUES ('{$requestId}','{$event}','{$fromEsc}','{$toEsc}','{$remarksEsc}','{$actor}',NOW())")) throw new Exception('Evaluation history could not be saved.');
            $evaluationEventId = (int)$this->conn->insert_id;
            foreach($subjectIds as $subjectId) {
                if(!$this->conn->query("INSERT INTO enrollment_evaluation_subjects (event_id,subject_id,date_created) VALUES ('{$evaluationEventId}','".(int)$subjectId."',NOW())")) throw new Exception('The evaluation subject snapshot could not be saved.');
            }
            $this->conn->commit();
            return json_encode(array('status'=>'success','msg'=>$action==='complete'?'Evaluation completed and forwarded to the Enrollment Coordinator.':'Evaluation progress saved.'));
        } catch(Throwable $e) { $this->conn->rollback(); return json_encode(array('status'=>'failed','msg'=>$e->getMessage())); }
    }

    public function return_to_evaluator() {
        if (($error = $this->request_error(array(), array('subject_ids'))) !== null) return $error;
        $actor=(int)$this->settings->userdata('id'); $role=(int)$this->settings->userdata('type');
        $requestId=(int)($_POST['request_id']??0); $reason=trim((string)($_POST['remarks']??''));
        if(!$actor || $role!==2) return json_encode(array('status'=>'failed','msg'=>'Only the Enrollment Coordinator may return an evaluation.'));
        if($requestId<=0 || $reason==='') return json_encode(array('status'=>'failed','msg'=>'A return reason is required.'));
        $this->conn->begin_transaction();
        try {
            $q=$this->conn->query("SELECT student_type,status FROM enrollment_requests WHERE id='{$requestId}' FOR UPDATE"); $r=$q?$q->fetch_assoc():null;
            if(!$r || !EnrollmentWorkflow::canReturnToEvaluator($role,$r['student_type'],$r['status'])) throw new Exception('This request cannot be returned from its current stage.');
            $reasonEsc=$this->conn->real_escape_string($reason); $fromEsc=$this->conn->real_escape_string($r['status']);
            if(!$this->conn->query("UPDATE enrollment_requests SET status='Returned to Evaluator',remarks='{$reasonEsc}',reviewed_by='{$actor}',date_reviewed=NOW(),date_updated=NOW() WHERE id='{$requestId}' AND status='{$fromEsc}'")) throw new Exception('The request could not be returned.');
            if(!$this->conn->query("INSERT INTO enrollment_evaluation_events (request_id,event_type,from_status,to_status,remarks,actor_id,date_created) VALUES ('{$requestId}','returned','{$fromEsc}','Returned to Evaluator','{$reasonEsc}','{$actor}',NOW())")) throw new Exception('Return history could not be saved.');
            $returnEventId=(int)$this->conn->insert_id;
            if(!$this->conn->query("INSERT INTO enrollment_evaluation_subjects (event_id,subject_id,date_created) SELECT '{$returnEventId}',subject_code,NOW() FROM enrollment_request_subjects WHERE request_id='{$requestId}' AND selection_stage='evaluation' AND selection_status IN ('eligible','confirmed')")) throw new Exception('The returned evaluation snapshot could not be saved.');
            $this->conn->commit(); return json_encode(array('status'=>'success','msg'=>'Request returned to the evaluator.'));
        } catch(Throwable $e){$this->conn->rollback();return json_encode(array('status'=>'failed','msg'=>$e->getMessage()));}
    }

    /**
     * Update an enrollment status from the synchronized report.
     * Modern and legacy records deliberately use separate allowlists because
     * they represent different authoritative workflows.
     */
    public function update_report_enrollment_status() {
        if (($error = $this->request_error(array(), array('subject_ids'))) !== null) return $error;
        $user_id = (int)$this->settings->userdata('id');
        $user_type = (int)$this->settings->userdata('type');
        if ($user_id <= 0 || !in_array($user_type, array(1, 2), true)) {
            return json_encode(array('status' => 'failed', 'msg' => 'Access denied. Only the Registrar or Enrollment Coordinator can edit enrollment status.'));
        }

        $source_id = (int)($_POST['source_id'] ?? 0);
        $source_kind = trim((string)($_POST['source_kind'] ?? ''));
        $status = trim((string)($_POST['status'] ?? ''));
        $modern = array('Submitted', 'Under Review', 'Approved', 'Rejected');
        $legacy = array('Enrolled' => 0, 'Completed' => 1, 'Dropout' => 2, 'Failed' => 3, 'Transferred Out' => 4, 'Graduated' => 5);

        if ($source_id <= 0 || !in_array($source_kind, array('request', 'history'), true)) {
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid enrollment report record.'));
        }
        if (($source_kind === 'request' && !in_array($status, $modern, true))
            || ($source_kind === 'history' && !array_key_exists($status, $legacy))) {
            return json_encode(array('status' => 'failed', 'msg' => 'The selected enrollment status is not valid for this record.'));
        }
        if ($source_kind === 'request') {
            return json_encode(array('status' => 'failed', 'msg' => 'Workflow enrollment statuses must be changed from the enrollment review page.'));
        }

        $this->conn->begin_transaction();
        try {
            if ($source_kind === 'history') {
                $select = $this->conn->prepare('SELECT end_status FROM academic_history WHERE id = ? LIMIT 1 FOR UPDATE');
                if (!$select) throw new Exception('Legacy enrollment record could not be checked.');
                $select->bind_param('i', $source_id);
                if (!$select->execute()) throw new Exception('Legacy enrollment record could not be checked.');
                $record = $select->get_result()->fetch_assoc();
                $select->close();
                if (!$record) throw new Exception('Legacy enrollment record was not found.');

                $end_status = (int)$legacy[$status];
                if ((int)$record['end_status'] !== $end_status) {
                    $update = $this->conn->prepare('UPDATE academic_history SET end_status = ? WHERE id = ?');
                    if (!$update) throw new Exception('Legacy enrollment status could not be saved.');
                    $update->bind_param('ii', $end_status, $source_id);
                    if (!$update->execute() || $update->affected_rows !== 1) throw new Exception('Legacy enrollment status could not be saved.');
                    $update->close();
                }

                $this->conn->commit();
                $this->log_action('Enrollment Report', 'Legacy enrollment status updated', "Academic history #{$source_id}: {$status}", (string)$source_id);
                return json_encode(array('status' => 'success', 'msg' => 'Enrollment status updated to ' . $status . '.', 'display_status' => $status));
            }

            $select = $this->conn->prepare('SELECT er.student_id, er.status, er.academic_year, er.semester, st.year AS year_level
                FROM enrollment_requests er
                INNER JOIN student_list st ON st.id = er.student_id AND st.delete_flag = 0
                WHERE er.id = ? LIMIT 1 FOR UPDATE');
            if (!$select) throw new Exception('Enrollment request could not be checked.');
            $select->bind_param('i', $source_id);
            if (!$select->execute()) throw new Exception('Enrollment request could not be checked.');
            $request = $select->get_result()->fetch_assoc();
            $select->close();
            if (!$request) throw new Exception('Enrollment request was not found.');
            if ($request['status'] === 'Draft') throw new Exception('Draft requests cannot be changed from the report. Submit the request first.');

            if ($request['status'] === $status) {
                $this->conn->commit();
                return json_encode(array('status' => 'success', 'msg' => 'Enrollment status is already ' . $status . '.', 'display_status' => $status));
            }

            if ($status === 'Approved') {
                $subject_ids = array();
                $subject_stmt = $this->conn->prepare('SELECT subject_code FROM enrollment_request_subjects WHERE request_id = ?');
                if (!$subject_stmt) throw new Exception('Enrollment subjects could not be checked.');
                $subject_stmt->bind_param('i', $source_id);
                if (!$subject_stmt->execute()) throw new Exception('Enrollment subjects could not be checked.');
                $subject_result = $subject_stmt->get_result();
                while ($subject = $subject_result->fetch_assoc()) $subject_ids[] = (int)$subject['subject_code'];
                $subject_stmt->close();

                if (!empty($subject_ids)) {
                    $violations = $this->prerequisite_checker()->validateSubjects((int)$request['student_id'], $subject_ids, array(
                        'year_level' => $request['year_level'],
                        'semester' => $request['semester'],
                        'academic_year' => $request['academic_year'],
                        'enrollment_request_id' => $source_id
                    ));
                    if (!empty($violations)) {
                        throw new Exception('Cannot approve enrollment. ' . $violations[0]['subject'] . ': ' . $violations[0]['message']);
                    }
                }
            }

            $update = $this->conn->prepare('UPDATE enrollment_requests SET status = ?, reviewed_by = ?, date_reviewed = NOW(), date_updated = NOW() WHERE id = ?');
            if (!$update) throw new Exception('Enrollment status could not be saved.');
            $update->bind_param('sii', $status, $user_id, $source_id);
            if (!$update->execute() || $update->affected_rows !== 1) throw new Exception('Enrollment status could not be saved.');
            $update->close();

            if ($status === 'Approved') {
                $activate = $this->conn->prepare('UPDATE users SET status = 1 WHERE type = 5 AND student_list_id = ?');
                if (!$activate) throw new Exception('Student portal access could not be activated.');
                $activate->bind_param('i', $request['student_id']);
                if (!$activate->execute()) throw new Exception('Student portal access could not be activated.');
                $activate->close();
            }

            $notification_titles = array(
                'Submitted' => 'Enrollment Submitted',
                'Under Review' => 'Enrollment Under Review',
                'Approved' => 'Enrollment Approved',
                'Rejected' => 'Enrollment Rejected'
            );
            $notification_messages = array(
                'Submitted' => 'Your enrollment request status has been updated to Submitted.',
                'Under Review' => 'Your enrollment request is now under review.',
                'Approved' => 'Your enrollment request has been approved.',
                'Rejected' => 'Your enrollment request has been rejected.'
            );
            $title = $notification_titles[$status];
            $message = $notification_messages[$status];
            $notify = $this->conn->prepare("INSERT INTO student_notifications (student_id, title, message, type, reference_id, date_created) VALUES (?, ?, ?, 'enrollment', ?, NOW())");
            if (!$notify) throw new Exception('The student notification could not be created.');
            $notify->bind_param('issi', $request['student_id'], $title, $message, $source_id);
            if (!$notify->execute()) throw new Exception('The student notification could not be created.');
            $notify->close();

            $this->conn->commit();
            $this->log_action('Enrollment Report', 'Enrollment request status updated', "Request #{$source_id}: {$request['status']} to {$status}", (string)$source_id);
            return json_encode(array('status' => 'success', 'msg' => 'Enrollment status updated to ' . $status . '.', 'display_status' => $status));
        } catch (Exception $e) {
            $this->conn->rollback();
            error_log('Report enrollment status update failed: ' . $e->getMessage());
            return json_encode(array('status' => 'failed', 'msg' => $e->getMessage()));
        }
    }

    /** Update only the progression classification represented by the report. */
    public function update_report_promotion_status() {
        if (($error = $this->request_error(array(), array('subject_ids'))) !== null) return $error;
        $user_id = (int)$this->settings->userdata('id');
        $user_type = (int)$this->settings->userdata('type');
        if ($user_id <= 0 || $user_type !== 1) {
            return json_encode(array('status' => 'failed', 'msg' => 'Access denied. Only the Registrar can edit promotion status.'));
        }

        $source_id = (int)($_POST['source_id'] ?? 0);
        $status = trim((string)($_POST['status'] ?? ''));
        $course_id = (int)($_POST['course_id'] ?? 0);
        $academic_year = preg_replace('/\s+/', '', trim((string)($_POST['academic_year'] ?? '')));
        $semester = trim((string)($_POST['semester'] ?? ''));
        $eligibility_map = array(
            'Eligible' => 'eligible',
            'Cannot Progress' => 'not_eligible',
            'Already Processed' => 'already_processed',
            'Excluded' => 'excluded',
            'Final Year' => 'final_year'
        );
        if ($source_id <= 0 || $course_id <= 0 || $academic_year === '' || $semester === ''
            || ($status !== 'Promoted' && !isset($eligibility_map[$status]))) {
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid promotion report status or report context.'));
        }

        $this->conn->begin_transaction();
        try {
            $sp_ay = "REPLACE(REPLACE(REPLACE(sp.academic_year, ' ', ''), CHAR(10), ''), CHAR(13), '')";
            $sql = "SELECT sp.student_id, sp.academic_year, sp.semester, sp.course, sp.from_year_level,
                           sp.to_year_level, sp.eligibility, sp.processed, sp.date_processed,
                           st.year AS current_year, st.course AS current_course
                    FROM student_progression sp
                    LEFT JOIN student_list st ON st.id = sp.student_id
                    WHERE sp.id = ? AND {$sp_ay} = ? AND sp.semester = ?
                      AND EXISTS (SELECT 1 FROM course_list c WHERE c.id = ? AND c.name = sp.course)
                    LIMIT 1 FOR UPDATE";
            $select = $this->conn->prepare($sql);
            if (!$select) throw new Exception('Promotion record could not be checked.');
            $select->bind_param('issi', $source_id, $academic_year, $semester, $course_id);
            if (!$select->execute()) throw new Exception('Promotion record could not be checked.');
            $record = $select->get_result()->fetch_assoc();
            $select->close();
            if (!$record) throw new Exception('Promotion record was not found in the displayed report context. Refresh the report and try again.');

            $old_display = ($record['eligibility'] === 'eligible' && (int)$record['processed'] === 1)
                ? 'Promoted'
                : array_search($record['eligibility'], $eligibility_map, true);
            if ($old_display === false) $old_display = ucwords(str_replace('_', ' ', (string)$record['eligibility']));

            if ($status === 'Promoted') {
                if ((int)$record['processed'] !== 1) {
                    $target_year = trim((string)$record['to_year_level']);
                    $history_applied = false;
                    if ($target_year !== '') {
                        $ah_ay = "REPLACE(REPLACE(REPLACE(school_year, ' ', ''), CHAR(10), ''), CHAR(13), '')";
                        $evidence_sql = "SELECT id FROM academic_history
                                         WHERE student_id = ? AND {$ah_ay} = ? AND semester = ?
                                           AND TRIM(course) = TRIM(?) AND TRIM(year) = TRIM(?) LIMIT 1";
                        $evidence = $this->conn->prepare($evidence_sql);
                        if (!$evidence) throw new Exception('Applied progression evidence could not be checked.');
                        $evidence->bind_param('issss', $record['student_id'], $academic_year, $semester, $record['course'], $target_year);
                        if (!$evidence->execute()) throw new Exception('Applied progression evidence could not be checked.');
                        $history_applied = (bool)$evidence->get_result()->fetch_assoc();
                        $evidence->close();
                    }
                    $current_year_applied = $target_year !== ''
                        && trim((string)$record['current_year']) === $target_year
                        && trim((string)$record['current_course']) === trim((string)$record['course']);
                    if (!$history_applied && !$current_year_applied) {
                        throw new Exception('This student has not been promoted yet. Apply Student Progression first, then refresh this report.');
                    }

                    $update = $this->conn->prepare("UPDATE student_progression SET eligibility = 'eligible', processed = 1, date_processed = COALESCE(date_processed, NOW()) WHERE id = ?");
                    if (!$update) throw new Exception('Promotion status could not be saved.');
                    $update->bind_param('i', $source_id);
                } else {
                    $update = $this->conn->prepare("UPDATE student_progression SET eligibility = 'eligible' WHERE id = ?");
                    if (!$update) throw new Exception('Promotion status could not be saved.');
                    $update->bind_param('i', $source_id);
                }
            } else {
                $eligibility = $eligibility_map[$status];
                $update = $this->conn->prepare('UPDATE student_progression SET eligibility = ? WHERE id = ?');
                if (!$update) throw new Exception('Promotion status could not be saved.');
                $update->bind_param('si', $eligibility, $source_id);
            }

            if (!$update->execute()) throw new Exception('Promotion status could not be saved.');
            $update->close();

            $result = $this->conn->prepare('SELECT eligibility, processed FROM student_progression WHERE id = ? LIMIT 1');
            if (!$result) throw new Exception('Updated promotion status could not be verified.');
            $result->bind_param('i', $source_id);
            if (!$result->execute()) throw new Exception('Updated promotion status could not be verified.');
            $saved = $result->get_result()->fetch_assoc();
            $result->close();
            $display_status = ($saved['eligibility'] === 'eligible' && (int)$saved['processed'] === 1)
                ? 'Promoted'
                : array_search($saved['eligibility'], $eligibility_map, true);
            if ($display_status === false) $display_status = ucwords(str_replace('_', ' ', (string)$saved['eligibility']));

            $this->conn->commit();
            $this->log_action('Promotional Report', 'Promotion status updated', "Progression #{$source_id}: {$old_display} to {$display_status}", (string)$source_id);
            $message = $display_status === $status
                ? 'Promotion status updated to ' . $display_status . '.'
                : 'Eligibility was updated, but the applied progression remains recorded as Promoted.';
            return json_encode(array('status' => 'success', 'msg' => $message, 'display_status' => $display_status));
        } catch (Exception $e) {
            $this->conn->rollback();
            error_log('Report promotion status update failed: ' . $e->getMessage());
            return json_encode(array('status' => 'failed', 'msg' => $e->getMessage()));
        }
    }

}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
$ajax = new Ajax();
$action = isset($_GET['f']) && is_string($_GET['f']) ? strtolower($_GET['f']) : 'none';
switch ($action) {
    case 'get_dashboard_stats':
        echo $ajax->get_dashboard_stats();
        break;
    case 'get_notifications':
        echo $ajax->get_notifications();
        break;
    case 'mark_notification_read':
        echo $ajax->mark_notification_read();
        break;
    case 'get_student_status':
        echo $ajax->get_student_status();
        break;
    case 'get_deadlines':
        echo $ajax->get_deadlines();
        break;
    case 'get_current_deadline':
        echo $ajax->get_current_deadline();
        break;
    case 'evaluate_grading_status':
        $state = $ajax->evaluateGradingStatus();
        $resp = array('status'=>'success', 'data'=>$state);
        if ($state['deadline_info'] && isset($state['deadline_info']['deadline'])) {
            $resp['deadline_ts'] = strtotime($state['deadline_info']['deadline']);
        }
        $resp['server_now_ts'] = time();
        echo json_encode($resp);
        break;
    case 'get_enrollment_requests':
        echo $ajax->get_enrollment_requests();
        break;
    case 'get_data_versions':
        echo $ajax->get_data_versions();
    break;
    case 'approve_enrollment':
        echo $ajax->approve_enrollment();
        break;
    case 'reject_enrollment':
        echo $ajax->reject_enrollment();
        break;
    case 'set_under_review':
        echo $ajax->set_under_review();
        break;
    case 'save_enrollment_evaluation':
        echo $ajax->save_enrollment_evaluation();
        break;
    case 'return_to_evaluator':
        echo $ajax->return_to_evaluator();
        break;
    case 'update_report_enrollment_status':
        echo $ajax->update_report_enrollment_status();
        break;
    case 'update_report_promotion_status':
        echo $ajax->update_report_promotion_status();
        break;
    case 'get_student_enrollment_status':
        echo $ajax->get_student_enrollment_status();
        break;
    case 'get_student_notifications':
        echo $ajax->get_student_notifications();
        break;
    case 'get_sections_for_enrollment':
        echo $ajax->get_sections_for_enrollment();
        break;
    default:
        echo json_encode(['status' => 'failed', 'msg' => 'Invalid action.']);
        break;
}
}
?>
