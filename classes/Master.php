<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/PrerequisiteService.php');
require_once __DIR__.'/StudentSubjectContext.php';
require_once __DIR__.'/ProgressionSubjectEnrollment.php';
require_once(__DIR__ . '/FacultySubjectStudents.php');
require_once(__DIR__ . '/FacultyEmailNotifier.php');
Class Master extends DBConnection {
	private $settings;
	private $prerequisiteChecker;
	public function __construct(){
		global $_settings;
		$this->settings = $_settings;
		parent::__construct();
	}
	public function __destruct(){
		parent::__destruct();
	}
	/*
	function capture_err(){
		if(!$this->conn->error)
			return false;
		else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
			return json_encode($resp);
			//exit;
		}
	}*/
	function capture_err(){
        $resp = array();
        if ($this->conn->error) {
        $resp['status'] = 'failed';
        $resp['error'] = $this->conn->error;
        echo json_encode($resp);
        exit; // Make sure to exit after outputting the response
    }
    return false;
}

	/** Re-authenticate the current staff member immediately before a deletion. */
	public function confirm_delete_password(){
		if (($error = $this->request_error(array('password'))) !== null) return $error;
		$userId = (int)$this->settings->userdata('id');
		$userType = (int)$this->settings->userdata('type');
		$password = (string)($_POST['password'] ?? '');
		if($userId <= 0 || !in_array($userType, array(1,2,3,4), true)) return json_encode(array('status'=>'failed','msg'=>'Your session is not authorized to delete records.'));
		if($password === '') return json_encode(array('status'=>'failed','msg'=>'Enter your password to confirm deletion.'));
		$now = time();
		$attempts = $_SESSION['delete_password_attempts'] ?? array('count'=>0,'at'=>$now);
		if($now - (int)$attempts['at'] > 300) $attempts = array('count'=>0,'at'=>$now);
		if((int)$attempts['count'] >= 5) return json_encode(array('status'=>'failed','msg'=>'Too many password attempts. Please wait five minutes and try again.'));
		$stmt = $this->conn->prepare('SELECT password, status FROM users WHERE id = ? LIMIT 1');
		$stmt->bind_param('i', $userId); $stmt->execute(); $user = $stmt->get_result()->fetch_assoc(); $stmt->close();
		if(!$user || (int)$user['status'] !== 1 || !hash_equals((string)$user['password'], md5($password))){
			$_SESSION['delete_password_attempts'] = array('count'=>(int)$attempts['count'] + 1,'at'=>$now);
			return json_encode(array('status'=>'failed','msg'=>'Password is incorrect. The record was not changed.'));
		}
		unset($_SESSION['delete_password_attempts']);
		$_SESSION['delete_password_confirmed_until'] = $now + 120;
		$_SESSION['delete_password_confirmed_user'] = $userId;
		return json_encode(array('status'=>'success','msg'=>'Password confirmed.'));
	}

	public function require_delete_password_confirmation(){
		$userId = (int)$this->settings->userdata('id');
		$valid = $userId > 0 && (int)($_SESSION['delete_password_confirmed_user'] ?? 0) === $userId
			&& (int)($_SESSION['delete_password_confirmed_until'] ?? 0) >= time();
		unset($_SESSION['delete_password_confirmed_user'], $_SESSION['delete_password_confirmed_until']);
		return $valid ? null : json_encode(array('status'=>'failed','msg'=>'Confirm deletion with your current account password before continuing.'));
	}

	protected function notify_faculty_grade_approval($historyId, $approvalLabel){
		$historyId = (int)$historyId;
		$approvalLabel = strtolower(trim($approvalLabel));
		$disapprove = str_contains($approvalLabel, 'disapprove') || str_contains($approvalLabel, 'reject');
		$status = $disapprove ? 'disapproved' : $approvalLabel;
		$q = $this->conn->query("SELECT u.email, CONCAT(u.firstname, ' ', u.lastname) AS faculty_name, s.code, s.title
			FROM subjects_history sh INNER JOIN subject_for_report sfr ON sfr.student_id = sh.student_id AND sfr.subject_code = sh.subject_code AND sfr.academic_year = sh.academic_year AND sfr.semester = sh.semester
			INNER JOIN faculty_student_subject fs ON fs.subject_id = sh.subject_code AND fs.student_id=sh.student_id AND fs.academic_year=sh.academic_year AND fs.semester=sh.semester INNER JOIN users u ON u.id = fs.faculty_id AND u.type = 4 AND u.status = 1
			LEFT JOIN subject_list s ON s.id = sh.subject_code WHERE sh.id = '{$historyId}' AND u.email IS NOT NULL AND TRIM(u.email) <> '' LIMIT 1");
		$row = $q ? $q->fetch_assoc() : null;
		if(!$row) return;
		$subject = trim(($row['code'] ?? 'Subject').' - '.($row['title'] ?? ''));
		FacultyEmailNotifier::send($row['email'], $row['faculty_name'], 'ERMIS: Grade approval update', $approvalLabel.' for '.$subject.'. Sign in to ERMIS to view the current grade status.');
	}

	function save_department(){
		if (($error = $this->request_error(array('name'))) !== null) return $error;
		$id = $_POST['id'] ?? '';
		extract($_POST);
		$resp = array();
		$data = "";
		foreach($_POST as $k =>$v){
			if(!in_array($k,array('id'))){
				if(!is_numeric($v))
					$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=",";
				$data .= " `{$k}`='{$v}' ";
			}
		}
		if(empty($id)){
			$sql = "INSERT INTO `department_list` set {$data} ";
		}else{
			$sql = "UPDATE `department_list` set {$data} where id = '{$id}' ";
		}
		$check = $this->conn->query("SELECT * FROM `department_list` where `name` = '{$name}' ".(is_numeric($id) && $id > 0 ? " and id != '{$id}'" : "")." ")->num_rows;
		if($check > 0){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Department Name already exists.';
			
		}else{
			$save = $this->conn->query($sql);
			if($save){
				$rid = !empty($id) ? $id : $this->conn->insert_id;
				$resp['id'] = $rid;
				$resp['status'] = 'success';
				if(empty($id))
					$resp['msg'] = "Department has successfully added.";
				else
					$resp['msg'] = "Department details has been updated successfully.";
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occured.";
				$resp['err'] = $this->conn->error."[{$sql}]";
			}
		}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}
	function delete_department(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		extract($_POST);
		$resp = array();
		$id=(int)$id;$row=$this->conn->query("SELECT name FROM department_list WHERE id='{$id}' LIMIT 1")->fetch_assoc();
		$del = $this->conn->query("UPDATE `department_list` set delete_flag = 1 where id = '{$id}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success',"Department has been archived successfully.");
			$this->log_action('Maintenance','Department archived',"Archived department '".($row['name']??('#'.$id))."'.",$row['name']??null,array('related_type'=>'department','related_id'=>$id,'status'=>'Archived'));
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function save_course(){
		if (($error = $this->request_error(array('name', 'department_id'))) !== null) return $error;
		$id = $_POST['id'] ?? '';
		extract($_POST);
		$resp = array();
		$data = "";
		foreach($_POST as $k =>$v){
			if(!in_array($k,array('id'))){
				if(!is_numeric($v))
					$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=",";
				$data .= " `{$k}`='{$v}' ";
			}
		}
		if(empty($id)){
			$sql = "INSERT INTO `course_list` set {$data} ";
		}else{
			$sql = "UPDATE `course_list` set {$data} where id = '{$id}' ";
		}
		$check = $this->conn->query("SELECT * FROM `course_list` where `name` = '{$name}' and `department_id` = '{$department_id}' ".(is_numeric($id) && $id > 0 ? " and id != '{$id}'" : "")." ")->num_rows;
		/*
		if($check > 0){
			$resp['status'] = 'failed';
			$resp['msg'] = ' Course Name already exists on the selected Department.';
			
		}else{ */
			$save = $this->conn->query($sql);
			if($save){
				$rid = !empty($id) ? $id : $this->conn->insert_id;
				$resp['id'] = $rid;
				$resp['status'] = 'success';
				if(empty($id))
					$resp['msg'] = " Course has successfully added.";
				else
					$resp['msg'] = " Course details has been updated successfully.";
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occured.";
				$resp['err'] = $this->conn->error."[{$sql}]";
			}
		//}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}
	function delete_course(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		extract($_POST);
		$resp = array();
		$id=(int)$id;$row=$this->conn->query("SELECT name FROM course_list WHERE id='{$id}' LIMIT 1")->fetch_assoc();
		$del = $this->conn->query("UPDATE `course_list` set delete_flag = 1 where id = '{$id}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success',"Course has been archived successfully.");
			$this->log_action('Maintenance','Course archived',"Archived course '".($row['name']??('#'.$id))."' while preserving linked records.",$row['name']??null,array('related_type'=>'course','related_id'=>$id,'status'=>'Archived'));
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function save_year(){
		if (($error = $this->request_error(array('year', 'course_id'))) !== null) return $error;
		$id = $_POST['id'] ?? '';
		extract($_POST);
		$resp = array();
		$data = "";
		foreach($_POST as $k =>$v){
			if(!in_array($k,array('id'))){
				if(!is_numeric($v))
					$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=",";
				$data .= " `{$k}`='{$v}' ";
			}
		}
		if(empty($id)){
			$sql = "INSERT INTO `year_level` set {$data} ";
		}else{
			$sql = "UPDATE `year_level` set {$data} where id = '{$id}' ";
		}
		$check = $this->conn->query("SELECT * FROM `year_level` where `year` = '{$year}' and `course_id` = '{$course_id}' ".(is_numeric($id) && $id > 0 ? " and id != '{$id}'" : "")." ")->num_rows;
			$save = $this->conn->query($sql);
			if($save){
				$rid = !empty($id) ? $id : $this->conn->insert_id;
				$resp['id'] = $rid;
				$resp['status'] = 'success';
				if(empty($id))
					$resp['msg'] = " Year Level has successfully added.";
				else
					$resp['msg'] = " Year Level details has been updated successfully.";
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occured.";
				$resp['err'] = $this->conn->error."[{$sql}]";
			}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}
	function delete_year(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		extract($_POST);
		$resp = array();
		$id=(int)$id;$row=$this->conn->query("SELECT year,alt FROM year_level WHERE id='{$id}' LIMIT 1")->fetch_assoc();
		$del = $this->conn->query("UPDATE `year_level` SET delete_flag=1 WHERE id='{$id}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success',"Year level has been archived successfully.");
			$label=$row['alt']??($row['year']??('#'.$id));
			$this->log_action('Maintenance','Year level archived',"Archived year level '{$label}'.",$label,array('related_type'=>'year_level','related_id'=>$id,'status'=>'Archived'));
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	//Save Student Function
	function save_student(){
		if (($error = $this->request_error(array('firstname', 'lastname', 'course', 'year'))) !== null) return $error;
		$id = (int)($_POST['id'] ?? 0);
		if ($id < 0) return json_encode(['status'=>'failed','msg'=>'Invalid student record.']);
		require_once __DIR__.'/EnrollmentFields.php';
		if ($id === 0) {
			try { EnrollmentFields::validate($_POST); }
			catch (InvalidArgumentException $e) { return json_encode(['status'=>'failed','msg'=>$e->getMessage()]); }
			if (!in_array((int)$this->settings->userdata('type'), [1,2], true)) return json_encode(['status'=>'failed','msg'=>'Access denied.']);
			$courseValue=$this->conn->real_escape_string($_POST['course']);
			$yearValue=$this->conn->real_escape_string($_POST['year']);
			if (!$this->conn->query("SELECT id FROM course_list WHERE name='{$courseValue}' AND status=1 AND delete_flag=0")->num_rows || !$this->conn->query("SELECT id FROM year_level WHERE year='{$yearValue}' AND delete_flag=0")->num_rows) return json_encode(['status'=>'failed','msg'=>'Select a valid course and year level.']);
		} elseif (empty($_POST['guardian_na']) && !empty($_POST['guardian_number']) && $_POST['guardian_number'] !== 'N/A' && !valid_enrollment_mobile($_POST['guardian_number'])) {
			return json_encode(['status'=>'failed','msg'=>'Guardian contact number must contain exactly 11 digits and start with 09.']);
		}
		if (!valid_enrollment_mobile($_POST['contact'] ?? '')) {
			return json_encode(['status' => 'failed', 'msg' => 'Mobile number must contain exactly 11 digits and start with 09.']);
		}
		try { $addressValues=StudentAddress::validate($_POST); }
		catch (InvalidArgumentException $e) { return json_encode(['status'=>'failed','msg'=>$e->getMessage()]); }
		$_POST=array_merge($_POST,$addressValues);
		unset($_POST['same_as_present']);
		$_POST['id'] = $id;
		extract($_POST);
// ---- N/A handling for Parents/Guardian Information ----
		// If a parent/guardian group is marked as not applicable, store the
		// standardized "N/A" value instead of requiring fake or missing details.
		foreach (['father', 'mother', 'guardian'] as $pg) {
			if (!empty($_POST[$pg . '_na'])) {
				$_POST[$pg . '_name']       = 'N/A';
				$_POST[$pg . '_address'] = 'N/A';
				$_POST[$pg . '_number']     = 'N/A';
			}
		}
		if (!empty($_POST['middle_na'])) $_POST['middlename'] = 'N/A';
if (!empty($_POST['vocational_na'])) {
            $_POST['vocational_name'] = 'N/A';
            $_POST['vocational_address'] = 'N/A';
            $_POST['vocational_year'] = 'N/A';
        }
        if (!empty($_POST['college_na'])) {
            $_POST['college_name'] = 'N/A';
            $_POST['college_address'] = 'N/A';
            $_POST['college_year'] = 'N/A';
        }
if (!empty($_POST['course_na'])) $_POST['course_name'] = 'N/A';
if (!empty($_POST['guardian_na'])) $_POST['guardian_relationship'] = 'N/A';
		$resp = array();
		$data = "";
		// Normalize only enrollment descriptive fields.
		foreach (enrollment_text_fields() as $field) {
			if (isset($_POST[$field])) {
				$_POST[$field] = normalize_enrollment_text($_POST[$field]);
			}
		}
		require_once __DIR__.'/StudentId.php';
		$studentIdLock = '';
		try {
		if ($id > 0) {
			$existing = $this->conn->query("SELECT student_id FROM student_list WHERE id='{$id}'")->fetch_assoc();
			if (!$existing) return json_encode(['status'=>'failed','msg'=>'Student record was not found.']);
			// A crafted POST cannot replace a permanent student number.
			$student_id = $_POST['student_id'] = $existing['student_id'];
		} else {
			$period = $this->conn->query('SELECT school_year, semester FROM acad_info ORDER BY id DESC LIMIT 1')->fetch_assoc();
			$studentIdLock = StudentId::acquire($this->conn, (string)($period['school_year'] ?? ''));
			$student_id = $_POST['student_id'] = StudentId::next($this->conn, $period['school_year']);
			$identity = $this->conn->prepare('SELECT id FROM student_list WHERE LOWER(TRIM(firstname))=LOWER(TRIM(?)) AND LOWER(TRIM(lastname))=LOWER(TRIM(?)) AND dob=? LIMIT 1');
			$identity->bind_param('sss', $_POST['firstname'], $_POST['lastname'], $_POST['dob']);
			$identity->execute(); $duplicateIdentity = $identity->get_result()->num_rows > 0; $identity->close();
			if ($duplicateIdentity) return json_encode(['status'=>'failed','msg'=>'This student already exists. Use the existing student record to enroll in another academic year.']);
		}
		$this->conn->begin_transaction();
		foreach($_POST as $k =>$v){
			// Section is controlled exclusively by the Section -> Enter Students
			// workflow.  Ignore crafted section fields on both create and edit.
			if(!in_array($k,['id','section_id','section','father_na','mother_na','guardian_na','middle_na','vocational_na','college_na','course_na'])){
				if(!is_numeric($v))
					$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=",";
				$data .= " `{$k}`='{$v}' ";
			}
		}
		if(empty($id)){
			$sql = "INSERT INTO `student_list` set {$data} ";
		}else{
			$sql = "UPDATE `student_list` set {$data} where id = '{$id}' ";
		}
		/*
		$check = $this->conn->query("SELECT * FROM `student_list` where roll = '{$roll}' ".(!empty($id) ? " and id != '{$id}' " : "")." ")->num_rows;
		if($check > 0){
			$resp['status'] = 'failed';
			$resp['msg'] = "An error occured.";
		}else{
*/		
		$numberEsc = $this->conn->real_escape_string((string)$student_id);
		$check = $this->conn->query("SELECT id FROM student_list WHERE student_id IS NOT NULL AND TRIM(student_id) <> '' AND student_id='{$numberEsc}'".($id > 0 ? " AND id <> '{$id}'" : ''))->num_rows;
		
		if($check > 0){
			$resp['status'] = 'failed';
			$resp['msg'] = ' Student ID already exist.';
		}else{	
			$save = $this->conn->query($sql);
			if($save){
				$sid = !empty($id) ? $id : $this->conn->insert_id;
				if (empty($id)) {
					$snapshot = $this->conn->prepare('INSERT INTO academic_history (student_id,dor,course,semester,year,school_year,status,end_status) VALUES (?,CURDATE(),?,?,?,?,?,0)');
					$standing = (int)($_POST['status'] ?? 0);
					$snapshot->bind_param('issssi', $sid, $_POST['course'], $period['semester'], $_POST['year'], $period['school_year'], $standing);
					$snapshot->execute(); $snapshot->close();
				}
				$this->conn->commit();
				$resp['sid'] = $sid;
				$resp['status'] = 'success';
				if(empty($id))
					$resp['msg']= " Student Information successfully saved.";
				else
					$resp['msg']= " Student Information successfully updated.";

				$student_label = trim(($lastname ?? '').', '.($firstname ?? ''), ', ');
				if($student_label === '') $student_label = 'Student #'.$sid;
				$this->log_action(
					'Students',
					empty($id) ? 'Student record created' : 'Student record updated',
					(empty($id) ? 'Created' : 'Updated').' the student record of '.$student_label
						.' (Student ID: '.(($student_id ?? '') !== '' ? $student_id : 'N/A').', Course: '.(($course ?? '') !== '' ? $course : 'N/A')
						.', Year Level: '.(($year ?? '') !== '' ? $year : 'N/A').').',
					$student_label,
					array('related_type' => 'student', 'related_id' => $sid)
				);
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occured.";
				$resp['err'] = $this->conn->error."[{$sql}]";
			}
		}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
		} catch (Throwable $e) {
			$this->conn->rollback();
			error_log('Student save failed: '.$e->getMessage());
			return json_encode(['status'=>'failed','msg'=>'Student details could not be saved. '.$e->getMessage()]);
		} finally {
			if (isset($resp['status']) && $resp['status'] !== 'success') $this->conn->rollback();
			StudentId::release($this->conn, $studentIdLock);
		}
	}		

	/* ==========================================================
	 * SAFER DELETION FOR CRITICAL ACADEMIC RECORDS
	 * ----------------------------------------------------------
	 * Student records, enrollment records, grades, evaluation
	 * records and academic history must not be physically deleted
	 * when they are still referenced. Those records are archived
	 * (soft deleted / deactivated) instead so academic history and
	 * the database relationships stay intact.
	 * ========================================================== */

	/**
	 * Tables that reference a student record.
	 */
	function student_reference_tables(){
		return array(
			'users' => 'student_list_id',
			'enrollment_requests' => 'student_id',
			'academic_history' => 'student_id',
			'subjects_history' => 'student_id',
			'student_subject_history' => 'student_id',
			'student_section_assignments' => 'student_id',
			'faculty_student_subject' => 'student_id',
			'student_requirements' => 'student_id',
			'subject_for_report' => 'student_id',
			'credited_units' => 'student_id',
			'transfer_history' => 'student_id',
			'student_progression' => 'student_id',
			'add_drop_requests' => 'student_id',
		);
	}

	/**
	 * Collect the references that would be broken by deleting a student.
	 */
	function student_references($student_id){
		$student_id = (int)$student_id;
		$found = array();
		if($student_id <= 0) return $found;
		foreach($this->student_reference_tables() as $table => $column){
			if ($table === 'add_drop_requests' && !$this->has_optional_add_drop_table()) continue;
			$qry = $this->conn->query("SELECT COUNT(*) AS c FROM `{$table}` WHERE `{$column}` = '{$student_id}'");
			if (!$qry) throw new RuntimeException('Student references could not be checked. Deletion is blocked.');
			if($qry && ($row = $qry->fetch_assoc()) && (int)$row['c'] > 0){
				$found[$table] = (int)$row['c'];
			}
		}
		return $found;
	}

	private function has_optional_add_drop_table(){
		$result = $this->conn->query("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'add_drop_requests'");
		if (!$result) throw new RuntimeException('Optional table metadata could not be checked. Deletion is blocked.');
		return $result->num_rows > 0;
	}

	/**
	 * Archive (soft delete) a student and deactivate the linked portal account.
	 */
	function archive_student($student_id, $reason = 'manual'){
		$student_id = (int)$student_id;
		$resp = array();
		$qry = $this->conn->query("SELECT student_id, firstname, lastname FROM `student_list` WHERE id = '{$student_id}' LIMIT 1");
		if(!$qry || $qry->num_rows <= 0){
			return json_encode(array('status' => 'failed', 'msg' => 'Student record was not found.'));
		}
		$student = $qry->fetch_assoc();
		$student_name = trim($student['lastname'].', '.$student['firstname']);

		$archived = $this->conn->query("UPDATE `student_list` SET `delete_flag` = 1, `date_updated` = NOW() WHERE id = '{$student_id}'");
		if(!$archived){
			return json_encode(array('status' => 'failed', 'msg' => 'The student record could not be archived.', 'error' => $this->conn->error));
		}
		// Deactivate the student portal account so the archived record cannot
		// be used to sign in.
		$this->conn->query("UPDATE `users` SET `status` = 0, `date_updated` = NOW() WHERE `student_list_id` = '{$student_id}' AND `type` = 5");

		$resp['status'] = 'success';
		$resp['archived'] = 1;
		$resp['msg'] = 'The student has academic or enrollment records, so the record was archived instead of being permanently deleted.';
		$this->settings->set_flashdata('success', $resp['msg']);
		$this->log_action(
			'Students',
			'Student record archived',
			'Archived the student record of '.$student_name.' (Student ID: '.($student['student_id'] ?: 'N/A').'). Reason: '.$reason.'. The linked student portal account was deactivated.',
			$student_name,
			array('related_type' => 'student', 'related_id' => $student_id, 'status' => 'Archived')
		);
		return json_encode($resp);
	}

	function delete_student(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		extract($_POST);
		$resp = array();
		$student_id = (int)$id;

		$qry = $this->conn->query("SELECT student_id, firstname, lastname FROM `student_list` WHERE id = '{$student_id}' LIMIT 1");
		if(!$qry || $qry->num_rows <= 0){
			return json_encode(array('status' => 'failed', 'msg' => 'Student record was not found.'));
		}
		$student = $qry->fetch_assoc();
		$student_name = trim($student['lastname'].', '.$student['firstname']);

		$references = $this->student_references($student_id);
		if(!empty($references)){
			// Critical academic data - archive instead of destroying history.
			return $this->archive_student($student_id, 'delete request with existing academic records');
		}

		$del = $this->conn->query("DELETE FROM `student_list` where id = '{$student_id}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success'," Student has been deleted successfully.");
			$this->log_action(
				'Students',
				'Student record deleted',
				'Deleted the student record of '.$student_name.' (Student ID: '.($student['student_id'] ?: 'N/A').').',
				$student_name,
				array('related_type' => 'student', 'related_id' => $student_id, 'status' => 'Deleted')
			);
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	/* ================= Section Assignment Workflow ================= */
	function can_manage_sections(){
		$t = $this->settings->userdata('type');
		return in_array((int)$t, array(1, 2), true);
	}

	protected function active_section_period(){
		$qry = $this->conn->query("SELECT school_year, semester FROM `acad_info` ORDER BY id DESC LIMIT 1");
		$row = $qry ? $qry->fetch_assoc() : null;
		return array(
			'academic_year' => trim((string)($row['school_year'] ?? '')),
			'semester' => trim((string)($row['semester'] ?? ''))
		);
	}

	protected function validate_section_period($academic_year, $semester){
		$academic_year = trim((string)$academic_year);
		$semester = trim((string)$semester);
		$active = $this->active_section_period();
		if($academic_year === '' || $semester === '') return 'Academic Year and Semester are required.';
		if($active['academic_year'] === '' || $active['semester'] === '') return 'No active enrollment period is configured.';
		if($academic_year !== $active['academic_year'] || $semester !== $active['semester']){
			return 'Section assignments may only be changed for the active enrollment period.';
		}
		$sem = $this->conn->real_escape_string($semester);
		$qry = $this->conn->query("SELECT id FROM `semester` WHERE semester = '{$sem}' LIMIT 1");
		return ($qry && $qry->num_rows > 0) ? '' : 'Invalid Semester selected.';
	}

	function get_section_students(){
        return json_encode(['status'=>'failed','msg'=>'Student grouping now uses Course and Year Level.']);
		$resp = array();
		if(!$this->can_manage_sections()){
			$resp['status'] = 'failed';
			$resp['msg'] = 'You are not authorized to manage section assignments.';
			return json_encode($resp);
		}
		$section_id = (int)($_POST['section_id'] ?? 0);
		$academic_year = trim((string)($_POST['academic_year'] ?? ''));
		$semester = trim((string)($_POST['semester'] ?? ''));
		$period_error = $this->validate_section_period($academic_year, $semester);
		if($period_error !== '') return json_encode(array('status' => 'failed', 'msg' => $period_error));
		if($section_id <= 0){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Invalid section selected.';
			return json_encode($resp);
		}
		$sec_qry = $this->conn->query("SELECT sl.id, sl.section_name, cl.id AS course_id, cl.name AS course_name, yl.id AS year_id, yl.year AS year_level FROM `section_list` sl INNER JOIN `course_list` cl ON sl.course_id = cl.id INNER JOIN `year_level` yl ON sl.year_id = yl.id WHERE sl.id = '{$section_id}'");
		if(!$sec_qry || $sec_qry->num_rows <= 0){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Section not found.';
			return json_encode($resp);
		}
		$section = $sec_qry->fetch_assoc();
		$course_name_esc = $this->conn->real_escape_string($section['course_name']);
		$year_esc = $this->conn->real_escape_string($section['year_level']);
		$search = trim((string)($_POST['search'] ?? ''));
		$search_cond = '';
		if($search !== ''){
			$s = $this->conn->real_escape_string($search);
			$search_cond = " AND (st.student_id LIKE '%{$s}%' OR st.lastname LIKE '%{$s}%' OR st.firstname LIKE '%{$s}%' OR CONCAT(st.firstname,' ',st.lastname) LIKE '%{$s}%' OR CONCAT(st.lastname,', ',st.firstname) LIKE '%{$s}%')";
		}
		// Eligible students: same Course/Program and Year Level as the section,
		// existing records only. Assigned students are returned with a flag so
		// the UI can pre-check them without creating duplicates on re-save.
		$ay = $this->conn->real_escape_string($academic_year);
		$sem = $this->conn->real_escape_string($semester);
		$qry = $this->conn->query("SELECT st.id, st.student_id,
			CONCAT(st.firstname,' ',IF(TRIM(COALESCE(st.middlename,'')) = '', '', CONCAT(st.middlename,' ')),st.lastname) AS fullname,
			st.course, st.`year`, ssa.section_id AS assigned_section_id,
			CONCAT(cl2.description,' ',yl2.alt, IF(sl2.section_name IS NOT NULL AND sl2.section_name <> '', CONCAT(' - ', sl2.section_name), '')) AS assigned_section_name
			FROM `student_list` st
			LEFT JOIN `student_section_assignments` ssa ON ssa.student_id = st.id AND ssa.academic_year = '{$ay}' AND ssa.semester = '{$sem}'
			LEFT JOIN `section_list` sl2 ON sl2.id = ssa.section_id
			LEFT JOIN `course_list` cl2 ON cl2.id = sl2.course_id
			LEFT JOIN `year_level` yl2 ON yl2.id = sl2.year_id
			WHERE st.delete_flag = 0 AND st.course = '{$course_name_esc}' AND st.`year` = '{$year_esc}' {$search_cond}
			ORDER BY (ssa.section_id IS NULL) DESC, st.lastname ASC, st.firstname ASC LIMIT 200");
		$students = array();
		if(!$qry){
			return json_encode(array('status' => 'failed', 'msg' => 'Section assignment storage is unavailable. Run the section assignment migration first.'));
		}else{
			while($row = $qry->fetch_assoc()){
				$current_section_id = (int)($row['assigned_section_id'] ?? 0);
				$row['assigned'] = ($current_section_id === $section_id);
				$row['in_other_section'] = ($current_section_id !== 0 && $current_section_id !== $section_id);
				$row['section_name'] = trim((string)($row['assigned_section_name'] ?? ''));
				$students[] = $row;
			}
		}
		$resp['status'] = 'success';
		$resp['section'] = $section;
		$resp['students'] = $students;
		return json_encode($resp);
	}

	function assign_section_students(){
        return json_encode(['status'=>'failed','msg'=>'Student grouping now uses Course and Year Level.']);
		$resp = array();
		if(!$this->can_manage_sections()){
			return json_encode(array('status' => 'failed', 'msg' => 'You are not authorized to assign sections.'));
		}
		$section_id = (int)($_POST['section_id'] ?? 0);
		$academic_year = trim((string)($_POST['academic_year'] ?? ''));
		$semester = trim((string)($_POST['semester'] ?? ''));
		$allow_reassign = !empty($_POST['allow_reassign']);
		$student_ids = (array)($_POST['student_ids'] ?? array());
		$student_ids = array_values(array_unique(array_filter(array_map('intval', $student_ids))));
		$period_error = $this->validate_section_period($academic_year, $semester);
		if($period_error !== '') return json_encode(array('status' => 'failed', 'msg' => $period_error));
		if($section_id <= 0){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Invalid section selected.';
			return json_encode($resp);
		}
		if(empty($student_ids)){
			$resp['status'] = 'failed';
			$resp['msg'] = 'No students were selected.';
			return json_encode($resp);
		}
		$sec_qry = $this->conn->query("SELECT sl.id, sl.section_name, cl.id AS course_id, cl.name AS course_name, yl.id AS year_id, yl.year AS year_level, CONCAT(cl.description,' ',yl.alt, IF(sl.section_name IS NOT NULL AND sl.section_name <> '', CONCAT(' - ', sl.section_name), '')) AS class_name FROM `section_list` sl INNER JOIN `course_list` cl ON sl.course_id = cl.id INNER JOIN `year_level` yl ON sl.year_id = yl.id WHERE sl.id = '{$section_id}'");
		if(!$sec_qry || $sec_qry->num_rows <= 0){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Section not found.';
			return json_encode($resp);
		}
		$section = $sec_qry->fetch_assoc();
		$assigned = 0; $reassigned = 0; $skipped = 0;
		$failures = array();
		$students = array();
		$ay = $this->conn->real_escape_string($academic_year);
		$sem = $this->conn->real_escape_string($semester);
		$this->conn->begin_transaction();
		foreach($student_ids as $sid){
			$st = $this->conn->query("SELECT id, student_id, CONCAT(firstname,' ',lastname) AS fullname, course, `year` FROM `student_list` WHERE id = '{$sid}' AND delete_flag = 0 FOR UPDATE");
			if(!$st || $st->num_rows <= 0){
				$failures[] = "Student #{$sid}: record not found.";
				continue;
			}
			$s = $st->fetch_assoc();
			$name = $s['student_id'] ? $s['student_id'].' - '.$s['fullname'] : $s['fullname'];
			// Program compatibility (BSCS student -> BSCS section only)
			if($s['course'] !== $section['course_name']){
				$failures[] = "{$name}: student's program does not match the selected section.";
				continue;
			}
			// Year-level compatibility
			if($s['year'] !== $section['year_level']){
				$failures[] = "{$name}: student's year level does not match the selected section.";
				continue;
			}
			// Already in this section -> idempotent skip (double-submission safe)
			$assignment_qry = $this->conn->query("SELECT id, section_id FROM `student_section_assignments` WHERE student_id = '{$sid}' AND academic_year = '{$ay}' AND semester = '{$sem}' LIMIT 1 FOR UPDATE");
			if(!$assignment_qry){
				$this->conn->rollback();
				return json_encode(array('status' => 'failed', 'msg' => 'Section assignment storage is unavailable. Run the section assignment migration first.'));
			}
			$assignment = $assignment_qry->fetch_assoc();
			if($assignment && (int)$assignment['section_id'] === $section_id){
				$skipped++;
				continue;
			}
			// Conflicting active assignment in another section
			if($assignment){
				if(!$allow_reassign){
					$other = $this->conn->query("SELECT CONCAT(cl.description,' ',yl.alt, IF(sl.section_name IS NOT NULL AND sl.section_name <> '', CONCAT(' - ', sl.section_name), '')) AS cname FROM `section_list` sl INNER JOIN `course_list` cl ON sl.course_id = cl.id INNER JOIN `year_level` yl ON sl.year_id = yl.id WHERE sl.id = '".(int)$assignment['section_id']."'");
					$other_name = ($other && $other->num_rows > 0) ? $other->fetch_assoc()['cname'] : ('Section #'.(int)$assignment['section_id']);
					$failures[] = "{$name}: already assigned to {$other_name} for this enrollment period.";
					continue;
				}
			}
			$students[] = array('id' => $sid, 'assignment' => $assignment);
		}
		if(!empty($failures)){
			$this->conn->rollback();
			return json_encode(array('status' => 'failed', 'msg' => 'No assignments were saved. '.implode(' | ', array_slice($failures, 0, 5)).(count($failures) > 5 ? ' (+'.(count($failures) - 5).' more)' : ''), 'failures' => $failures));
		}
		$assigned_by = (int)$this->settings->userdata('id');
		try{
			foreach($students as $entry){
				$sid = (int)$entry['id'];
				if($entry['assignment']){
					$sql = "UPDATE `student_section_assignments` SET section_id = '{$section_id}', assigned_by = '{$assigned_by}', date_updated = NOW() WHERE id = '".(int)$entry['assignment']['id']."'";
					$reassigned++;
				}else{
					$sql = "INSERT INTO `student_section_assignments` (student_id, section_id, academic_year, semester, assigned_by) VALUES ('{$sid}', '{$section_id}', '{$ay}', '{$sem}', '{$assigned_by}')";
					$assigned++;
				}
				if(!$this->conn->query($sql)) throw new Exception('Unable to save the period section assignment.');
				if(!$this->conn->query("UPDATE `student_list` SET section_id = '{$section_id}', date_updated = NOW() WHERE id = '{$sid}'")) throw new Exception('Unable to synchronize Student Records.');

				$request_subjects = $this->conn->query("SELECT DISTINCT ers.subject_code AS id
					FROM `enrollment_requests` er INNER JOIN `enrollment_request_subjects` ers ON ers.request_id = er.id
					WHERE er.student_id = '{$sid}' AND er.academic_year = '{$ay}' AND er.semester = '{$sem}' AND er.status = 'Approved'");
				if(!$request_subjects) throw new Exception('Unable to synchronize approved enrollment subjects.');
				while($subject = $request_subjects->fetch_assoc()){
					$this->insert_enrollment_subject($sid, $section_id, $subject, $semester, $section['year_level'], $academic_year);
				}
				if(!$this->conn->query("UPDATE `subject_for_report` SET section_id = '{$section_id}' WHERE student_id = '{$sid}' AND academic_year = '{$ay}' AND semester = '{$sem}'")) throw new Exception('Unable to synchronize Faculty and report records.');
			}
			$this->conn->commit();
		}catch(Throwable $e){
			$this->conn->rollback();
			error_log('Section assignment failed: '.$e->getMessage());
			return json_encode(array('status' => 'failed', 'msg' => 'An error occurred while saving section assignments. No changes were kept.'));
		}
		$resp['status'] = 'success';
		$resp['msg'] = "Students assigned successfully. New: {$assigned}." . ($reassigned > 0 ? " Reassigned: {$reassigned}." : '') . ($skipped > 0 ? " Already assigned: {$skipped}." : '');
		$this->log_action('Sections', 'Students assigned', "Section {$section['class_name']}; AY {$academic_year}; {$semester}; new {$assigned}; reassigned {$reassigned}; unchanged {$skipped}", (string)$section_id);
		return json_encode($resp);
	}

	function remove_section_student(){
        return json_encode(['status'=>'failed','msg'=>'Student grouping now uses Course and Year Level.']);
		if(!$this->can_manage_sections()){
			return json_encode(array('status' => 'failed', 'msg' => 'You are not authorized to manage section assignments.'));
		}
		return json_encode(array('status' => 'failed', 'msg' => 'Section history cannot be removed. Use authorized reassignment to correct the current period.'));
	}
	/* =============== End Section Assignment Workflow =============== */

	function save_academic(){
		if (($error = $this->request_error(array('student_id'))) !== null) return $error;
		if (empty($_POST['id'])) {
			$duplicate = $this->conn->prepare("SELECT id FROM academic_history WHERE student_id=?
				AND REPLACE(REPLACE(REPLACE(school_year,' ',''),CHAR(10),''),CHAR(13),'')=? AND semester=? LIMIT 1");
			$studentKey = (int)$_POST['student_id'];
			$periodYear = preg_replace('/\s+/', '', (string)($_POST['school_year'] ?? ''));
			$periodSemester = (string)($_POST['semester'] ?? '');
			$duplicate->bind_param('iss', $studentKey, $periodYear, $periodSemester); $duplicate->execute();
			$alreadyExists = $duplicate->get_result()->num_rows > 0; $duplicate->close();
			if ($alreadyExists) return json_encode(['status'=>'failed','msg'=>'An academic snapshot already exists for this student and period.']);
		}
		if (!empty($_POST['id'])) {
			$old = $this->conn->query('SELECT * FROM academic_history WHERE id='.(int)$_POST['id'])->fetch_assoc();
			if (!$old) return json_encode(['status'=>'failed','msg'=>'Academic record was not found.']);
			$current = $this->conn->query('SELECT school_year FROM acad_info ORDER BY id DESC LIMIT 1')->fetch_assoc();
			$isHistorical = preg_replace('/\s+/', '', $old['school_year']) !== preg_replace('/\s+/', '', (string)($current['school_year'] ?? ''));
			$protected = ['student_id','school_year','semester','course','year'];
			if ($isHistorical) $protected = array_merge($protected, ['status','end_status']);
			foreach ($protected as $field) {
				if (isset($_POST[$field]) && preg_replace('/\s+/', '', (string)$_POST[$field]) !== preg_replace('/\s+/', '', (string)$old[$field])) {
					return json_encode(['status'=>'failed','msg'=>'Existing academic snapshots retain their student, period, program and year level. Add a new period record for progression.']);
				}
			}
		}
		extract($_POST);
		$resp = array();
		$data = "";
		foreach($_POST as $k =>$v){
			if(!in_array($k,array('id'))){
				if(!is_numeric($v))
					$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=",";
				$data .= " `{$k}`='{$v}' ";
			}
		}
		if(empty($id)){
			$sql = "INSERT INTO `academic_history` set {$data} ";
		}else{
			$sql = "UPDATE `academic_history` set {$data} where id = '{$id}' ";
		}
		$save = $this->conn->query($sql);
		if($save){
			$resp['status'] = 'success';
			if(empty($id))
				$resp['msg'] = " Academic has successfully added.";
			else
				$resp['msg'] = " Academic details has been updated successfully.";

			$academic_id = !empty($id) ? (int)$id : $this->conn->insert_id;
			$student_label = 'Student #'.(int)($student_id ?? 0);
			$student_qry = $this->conn->query("SELECT CONCAT(lastname, ', ', firstname) AS student_name, student_id AS student_number FROM `student_list` WHERE id = '".(int)($student_id ?? 0)."' LIMIT 1");
			if($student_qry && $student_qry->num_rows > 0){
				$student_row = $student_qry->fetch_assoc();
				$student_label = $student_row['student_name'].' ('.($student_row['student_number'] ?: 'N/A').')';
			}
			$this->log_action(
				'Student Profile',
				empty($id) ? 'Academic record added' : 'Academic record updated',
				(empty($id) ? 'Added' : 'Updated').' the academic record of '.$student_label.' for '
					.(($school_year ?? '') !== '' ? $school_year : 'N/A').' | '.(($semester ?? '') !== '' ? $semester : 'N/A').'.',
				$student_label,
				array('related_type' => 'academic_history', 'related_id' => $academic_id)
			);
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = "An error occured.";
			$resp['err'] = $this->conn->error."[{$sql}]";
		}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}
	function delete_academic(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		extract($_POST);
		$resp = array();
		$id = (int)$id;
		$get = $this->conn->query("SELECT ah.*, CONCAT(sl.lastname, ', ', sl.firstname) AS student_name, sl.student_id AS student_number
			FROM `academic_history` ah
			LEFT JOIN `student_list` sl ON sl.id = ah.student_id
			WHERE ah.id = '{$id}' LIMIT 1");
		if(!$get || $get->num_rows <= 0){
			return json_encode(array('status' => 'failed', 'msg' => 'Academic record was not found.'));
		}
		$res = $get->fetch_assoc();
		$student_label = trim(($res['student_name'] ?? '').' ('.($res['student_number'] ?: 'N/A').')');
		$period_label = $res['school_year'].' | '.$res['semester'];

		// Academic history is critical: never destroy it while grades or
		// enrollment records still point at the same period.
		$grade_count = 0;
		$grade_qry = $this->conn->query("SELECT COUNT(*) AS c FROM `subjects_history`
			WHERE `student_id` = '".(int)$res['student_id']."'
			AND (`academic_year` = '".$this->conn->real_escape_string((string)$res['school_year'])."')
			AND (`semester` = '".$this->conn->real_escape_string((string)$res['semester'])."')");
		if (!$grade_qry) throw new RuntimeException('Academic references could not be checked. Deletion is blocked.');
		if($grade_qry && ($row = $grade_qry->fetch_assoc())){
			$grade_count = (int)$row['c'];
		}
		if($grade_count > 0){
			$resp['status'] = 'failed';
			$resp['msg'] = 'This academic record already has academic records ('.$grade_count.' subject record(s)) and cannot be permanently deleted. Update the enrollment status instead of deleting the history.';
			$this->log_action(
				'Enrollment Report',
				'Academic record deletion blocked',
				'Blocked deletion of the academic record of '.$student_label.' for '.$period_label.' because it still has '.$grade_count.' subject record(s).',
				$student_label,
				array('related_type' => 'academic_history', 'related_id' => $id, 'status' => 'Blocked')
			);
			return json_encode($resp);
		}

		$del = $this->conn->query("DELETE FROM `academic_history` where id = '{$id}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success'," Academic has been deleted successfully.");
			$this->log_action(
				'Enrollment Report',
				'Academic record deleted',
				'Deleted the academic record of '.$student_label.' for '.$period_label.' (no subject records were attached).',
				$student_label,
				array('related_type' => 'academic_history', 'related_id' => $id, 'status' => 'Deleted')
			);
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	function update_student_status(){
		if (($error = $this->request_error(array('id', 'status'))) !== null) return $error;
		$id = $_POST['id'];
		$status = $_POST['status'];
		$resp = array();

		$student_qry = $this->conn->query("SELECT CONCAT(lastname, ', ', firstname) AS student_name, student_id FROM `student_list` WHERE id = '".(int)$id."' LIMIT 1");
		$student_row = ($student_qry && $student_qry->num_rows > 0) ? $student_qry->fetch_assoc() : null;

		$update = $this->conn->query("UPDATE `student_list` set status = '{$status}' where id = '{$id}'");
		if($update){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success'," Student's Status has been updated successfully.");
			if($student_row){
				$status_labels = array(
					0 => 'New', 1 => 'Regular', 2 => 'Irregular', 3 => 'Returnee', 4 => 'Transferred-in',
					5 => 'Failed', 6 => 'Transferred-out', 7 => 'Drop out', 8 => 'Graduated',
				);
				$status_label = $status_labels[(int)$status] ?? (string)$status;
				$this->log_action(
					'Students',
					'Student status changed',
					"Changed the student status of {$student_row['student_name']} (Student ID: ".($student_row['student_id'] ?: 'N/A').") to {$status_label}.",
					$student_row['student_name'],
					array('related_type' => 'student', 'related_id' => (int)$id, 'status' => $status_label)
				);
			}
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function save_subject(){
		if (($error = $this->request_error(array('code', 'title'))) !== null) return $error;
		extract($_POST);
		$resp = array();
		$data = "";
		foreach($_POST as $k =>$v){
			if(!in_array($k,array('id'))){
				if(!is_numeric($v))
					$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=",";
				$data .= " `{$k}`='{$v}' ";
			}
		}
		if(empty($id)){
			$sql = "INSERT INTO `subject_list` set {$data} ";
		}else{
			$sql = "UPDATE `subject_list` set {$data} where id = '{$id}' ";
		}
		
			$save = $this->conn->query($sql);
			if($save){
				$rid = !empty($id) ? $id : $this->conn->insert_id;
				$resp['id'] = $rid;
				$resp['status'] = 'success';
				if(empty($id))
					$resp['msg'] = "Subject has successfully added.";
				else
					$resp['msg'] = "Subject details has been updated successfully.";

				$subject_label = trim((($code ?? '')).' - '.(($title ?? '')), ' -');
				if($subject_label === '') $subject_label = 'Subject #'.$rid;
				$this->log_action(
					'Subjects',
					empty($id) ? 'Subject added' : 'Subject updated',
					(empty($id) ? 'Added' : 'Updated').' the subject '.$subject_label.' in the curriculum.',
					$subject_label,
					array('related_type' => 'subject', 'related_id' => $rid)
				);
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occured.";
				$resp['err'] = $this->conn->error."[{$sql}]";
			}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}

	function delete_subject(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		extract($_POST);
		$resp = array();
		$subject_id = (int)$id;

		$qry = $this->conn->query("SELECT id, code, title FROM `subject_list` WHERE id = '{$subject_id}' LIMIT 1");
		if(!$qry || $qry->num_rows <= 0){
			return json_encode(array('status' => 'failed', 'msg' => 'Subject was not found.'));
		}
		$subject = $qry->fetch_assoc();
		$subject_name = trim($subject['code'].' - '.$subject['title'], ' -');

		// A subject that already carries academic records must never be
		// permanently deleted - archive it (deactivate) instead.
		$reference_tables = array(
			'subjects_history' => array('subject_code', 'grade records'),
			'subject_for_report' => array('subject_code', 'student subject records'),
			'student_subject_history' => array('subject_code', 'student subject history'),
			'faculty_subject' => array('subject_id', 'faculty assignments'),
			'credited_units' => array('subject_id', 'credited units'),
			'enrollment_request_subjects' => array('subject_code', 'enrollment requests'),
			'add_drop_requests' => array('subject_code', 'add/drop requests'),
		);
		$references = array();
		foreach($reference_tables as $table => $meta){
			list($column, $label) = $meta;
			if ($table === 'add_drop_requests' && !$this->has_optional_add_drop_table()) continue;
			$q = $this->conn->query("SELECT COUNT(*) AS c FROM `{$table}` WHERE `{$column}` = '{$subject_id}'");
			if (!$q) throw new RuntimeException('Subject references could not be checked. Deletion is blocked.');
			if($q && ($row = $q->fetch_assoc()) && (int)$row['c'] > 0){
				$references[] = $label;
			}
		}

		if(!empty($references)){
			$archived = $this->conn->query("UPDATE `subject_list` SET `status` = 0 WHERE id = '{$subject_id}'");
			if(!$archived){
				return json_encode(array('status' => 'failed', 'msg' => 'The subject could not be archived.', 'error' => $this->conn->error));
			}
			$resp['status'] = 'success';
			$resp['archived'] = 1;
			$resp['msg'] = 'This subject already has academic records ('.implode(', ', $references).') and cannot be permanently deleted. It has been archived (set to Inactive) instead.';
			$this->settings->set_flashdata('success', $resp['msg']);
			$this->log_action(
				'Subjects',
				'Subject archived',
				'Archived subject '.$subject_name.' instead of deleting it because it already has '.implode(', ', $references).'.',
				$subject_name,
				array('related_type' => 'subject', 'related_id' => $subject_id, 'status' => 'Archived')
			);
			return json_encode($resp);
		}

		$soft = $this->conn->query("UPDATE `subject_list` SET status=0 WHERE id = '{$subject_id}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success'," Subject has been deleted successfully.");
			$this->log_action(
				'Subjects',
				'Subject deleted',
				'Deleted the subject '.$subject_name.' (no academic records were attached).',
				$subject_name,
				array('related_type' => 'subject', 'related_id' => $subject_id, 'status' => 'Deleted')
			);
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function save_subjects_history(){
		if (($error = $this->request_error(array('student_id'))) !== null) return $error;
		if(!in_array((int)$this->settings->userdata('type'), [1,2], true)) return json_encode(['status'=>'failed','msg'=>'Access denied. Faculty must use their assigned subject grade workflow.']);
		extract($_POST);
		$resp = array();
		$data = "";
		foreach($_POST as $k =>$v){
			if(!in_array($k,array('id'))){
				if(!is_numeric($v))
					$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=",";
				$data .= " `{$k}`='{$v}' ";
			}
		}
		if(empty($id)){
			$sql = "INSERT INTO `subjects_history` set {$data} ";
		}else{
			$sql = "UPDATE `subjects_history` set {$data} where id = '{$id}' ";
		}
		
			$save = $this->conn->query($sql);
			if($save){
				$rid = !empty($id) ? $id : $this->conn->insert_id;
				$resp['id'] = $rid;
				$resp['status'] = 'success';
				if(empty($id))
					$resp['msg'] = "Subject has successfully added.";
				else
					$resp['msg'] = "Subject details has been updated successfully.";
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occured.";
				$resp['err'] = $this->conn->error."[{$sql}]";
			}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}
	function delete_subject_history(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		if(!in_array((int)$this->settings->userdata('type'), [1,2], true)) return json_encode(['status'=>'failed','msg'=>'Access denied.']);
		extract($_POST);
		$resp = array();
		$id = (int)$id;
		$get = $this->conn->query("SELECT sh.*, sl.code, sl.title
			FROM `subjects_history` sh
			LEFT JOIN `subject_list` sl ON sl.id = sh.subject_code
			WHERE sh.id = '{$id}' LIMIT 1");
		if(!$get || $get->num_rows <= 0){
			return json_encode(array('status' => 'failed', 'msg' => 'Subject record was not found.'));
		}
		$res = $get->fetch_assoc();
		$subject_label = trim(($res['code'] ?? '').' - '.($res['title'] ?? ''), ' -');
		if($subject_label === '') $subject_label = 'Subject record #'.$id;

		// Grades are critical academic data. A record that already carries
		// encoded grades is never physically deleted.
		$has_grades = false;
		foreach(array('prelim_grade', 'midterm_grade', 'initial_grade', 'final_grade_1', 'final_grade_2') as $grade_field){
			if(isset($res[$grade_field]) && trim((string)$res[$grade_field]) !== ''){
				$has_grades = true;
				break;
			}
		}
		if($has_grades || $res['verification_status'] !== 'pending' || $res['final_approval_status'] !== 'pending'){
			$resp['status'] = 'failed';
			$resp['msg'] = 'This subject already has academic records (encoded/verified grades) and cannot be permanently deleted. Use the grade management screen to correct the record instead.';
			$this->log_action(
				'Grades',
				'Grade record deletion blocked',
				'Blocked deletion of '.$subject_label.' (subjects_history #'.$id.') because grades are already encoded/verified.',
				$subject_label,
				array('related_type' => 'subjects_history', 'related_id' => $id, 'status' => 'Blocked')
			);
			return json_encode($resp);
		}

		$del = $this->conn->query("DELETE FROM `subjects_history` where id = '{$id}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success'," Subject has been deleted successfully.");
			$this->log_action(
				'Grades',
				'Grade record deleted',
				'Deleted the ungraded subject record '.$subject_label.' (subjects_history #'.$id.') from the student subject history.',
				$subject_label,
				array('related_type' => 'subjects_history', 'related_id' => $id, 'status' => 'Deleted')
			);
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	protected function prerequisite_checker(){
		if(!$this->prerequisiteChecker){
			$this->prerequisiteChecker = new PrerequisiteService($this->conn);
		}
		return $this->prerequisiteChecker;
	}

	protected function enrollment_role_allowed(){
		return in_array((int)$this->settings->userdata('type'), array(1, 2), true);
	}

	protected function get_student_section_id($student_id){ return null; }

	protected function enrollment_academic_year($student_id){
		$student_id = (int)$student_id;
		$qry = $this->conn->query("SELECT school_year FROM `academic_history` WHERE student_id = '{$student_id}' AND TRIM(school_year) <> '' ORDER BY id DESC LIMIT 1");
		$row = $qry ? $qry->fetch_assoc() : null;
		if($row && trim((string)$row['school_year']) !== '') return trim($row['school_year']);
		$qry = $this->conn->query("SELECT school_year FROM `acad_info` ORDER BY id DESC LIMIT 1");
		$row = $qry ? $qry->fetch_assoc() : null;
		return trim((string)($row['school_year'] ?? ''));
	}

	protected function insert_enrollment_subject($student_id, $section_id, array $subject, $semester, $year_level, $academic_year){
		$student_id = (int)$student_id;
		$section_id = (int)$section_id;
		$subject_id = (int)$subject['id'];
		$sem = $this->conn->real_escape_string($semester);
		$year = $this->conn->real_escape_string($year_level);
		$ay = $this->conn->real_escape_string($academic_year);

		$duplicate = $this->conn->query("SELECT id FROM `subject_for_report`
			WHERE student_id = '{$student_id}' AND subject_code = '{$subject_id}'
			AND ".StudentSubjectContext::semesterSql('semester')." = '".$this->conn->real_escape_string(StudentSubjectContext::semester($semester))."'
			AND ".AcademicHistory::ay('academic_year')." = '".$this->conn->real_escape_string(preg_replace('/\s+/', '', $academic_year))."' LIMIT 1");
		if($duplicate && $duplicate->num_rows > 0) return 'duplicate';

		if(!$this->conn->query("INSERT INTO `subject_for_report`
			(student_id, section_id, subject_code, semester, year_level, academic_year)
			VALUES ('{$student_id}', NULL, '{$subject_id}', '{$sem}', '{$year}', '{$ay}')")){
			throw new Exception('Unable to save the subject enrollment.');
		}

		$gradeRecord = $this->conn->query("SELECT id FROM `subjects_history`
			WHERE student_id = '{$student_id}' AND subject_code = '{$subject_id}'
			AND semester = '{$sem}' AND academic_year = '{$ay}' LIMIT 1");
		if(!$gradeRecord || $gradeRecord->num_rows === 0){
			if(!$this->conn->query("INSERT INTO `subjects_history`
				(student_id, subject_code, final_grade_1, final_grade_2, reenroll_1, reenroll_2, reenroll_3, reenroll_4,
				 semester, year_level, academic_year, input_semester, input_academic_year, completion_1, completion_2, remarks)
				VALUES ('{$student_id}', '{$subject_id}', '', '', '', '', '', '', '{$sem}', '{$year}', '{$ay}', '', '', '', '', '')")){
				throw new Exception('Unable to create the subject academic record.');
			}
		}
		return 'added';
	}

	function save_subject_for_report(){
		if (($error=$this->request_error(['student_id','semester','year_level'],['subject_code']))!==null) return $error;
		if (!$this->enrollment_role_allowed()) return json_encode(['status'=>'failed','msg'=>'Access denied.']);
		$studentId=(int)$_POST['student_id'];
		$ids=array_values(array_unique(array_filter(array_map('intval',$_POST['subject_code'] ?? []))));
		if (!$ids || $studentId<=0) return json_encode(['status'=>'failed','msg'=>'Select a student and at least one subject.']);
		$this->conn->begin_transaction();
		try {
			// Serialize writes for the identity, including concurrent duplicate submissions.
			$this->conn->query('SELECT id FROM student_list WHERE id='.$studentId.' FOR UPDATE');
			$context=StudentSubjectContext::resolve($this->conn,$studentId,(string)($_POST['academic_year'] ?? ''),(string)$_POST['semester']);
			if ($context['write_error']!=='') throw new RuntimeException($context['write_error']);
			if (trim($_POST['year_level'])!==trim($context['year_level'])) throw new RuntimeException('Year level does not match the selected academic snapshot.');
			$available=array_column(StudentSubjectContext::available($this->conn,$context),null,'id');
			$subjects=[]; $skipped=0; $checker=new PrerequisiteService($this->conn);
			foreach ($ids as $id) {
				$subject=$this->conn->query('SELECT * FROM subject_list WHERE id='.$id)->fetch_assoc();
				if (!$subject || (int)$subject['status']!==1 || (int)$subject['course_id']!==$context['course_id']
					|| trim($subject['year_level'])!==trim($context['year_level']) || StudentSubjectContext::semester($subject['semester'])!==$context['semester']) {
					throw new RuntimeException('A selected subject does not belong to this program, year level and semester.');
				}
				if (!isset($available[$id])) { $skipped++; continue; }
				$eligibility=$checker->check($studentId,$id,$context);
				if (!$eligibility['eligible']) throw new RuntimeException('Cannot enroll '.$subject['code'].'. '.$eligibility['message']);
				$subjects[]=$subject;
			}
			$added=0;
			foreach ($subjects as $subject) {
				$result=$this->insert_enrollment_subject($studentId,null,$subject,$context['semester'],$context['year_level'],$context['academic_year']);
				$result==='added' ? $added++ : $skipped++;
			}
			$this->conn->commit();
			$msg="Subject enrollment saved. Added: {$added}. Already assigned: {$skipped}.";
			$this->settings->set_flashdata('success',$msg);
			$this->log_action('Enrollment','Student subjects assigned',$msg.' AY '.$context['academic_year'].'; '.$context['semester'].'; '.$context['course'].'; '.$context['year_level'], 'Student #'.$studentId, ['related_type'=>'student','related_id'=>$studentId,'status'=>'Success']);
			return json_encode(['status'=>'success','msg'=>$msg,'added'=>$added,'skipped'=>$skipped]);
		} catch (Throwable $e) {
			$this->conn->rollback();
			return json_encode(['status'=>'failed','msg'=>$e->getMessage()]);
		}
	}
	function edit_subject_for_report(){
		if (($error = $this->request_error(array('id', 'student_id', 'semester', 'year_level'))) !== null) return $error;
		if(!$this->enrollment_role_allowed()) return json_encode(array('status' => 'failed', 'msg' => 'Access denied.'));
		$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
		$student_id = isset($_POST['student_id']) ? (int)$_POST['student_id'] : 0;
		$semester = trim((string)($_POST['semester'] ?? ''));
		$year_level = trim((string)($_POST['year_level'] ?? ''));
		if($id <= 0 || $student_id <= 0 || $semester === '' || $year_level === '') return json_encode(array('status' => 'failed', 'msg' => 'Invalid subject enrollment update.'));
		$sem = $this->conn->real_escape_string($semester);
		$year = $this->conn->real_escape_string($year_level);
		$save = $this->conn->query("UPDATE `subject_for_report` SET semester = '{$sem}', year_level = '{$year}' WHERE id = '{$id}' AND student_id = '{$student_id}'");
		return $save ? json_encode(array('status' => 'success', 'msg' => 'Subject enrollment updated.')) : json_encode(array('status' => 'failed', 'msg' => 'Subject enrollment could not be updated.'));
	}

	function delete_subject_for_report(){
		if(!$this->enrollment_role_allowed()) return json_encode(array('status' => 'failed', 'msg' => 'Access denied.'));
		$subject_report_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
		if($subject_report_id <= 0) return json_encode(array('status' => 'failed', 'msg' => 'Invalid subject enrollment.'));

		$info_qry = $this->conn->query("SELECT sfr.student_id, sfr.subject_code, sfr.semester, sfr.academic_year, sl.code, sl.title,
				CONCAT(st.lastname, ', ', st.firstname) AS student_name, st.student_id AS student_number
			FROM `subject_for_report` sfr
			LEFT JOIN `subject_list` sl ON sl.id = sfr.subject_code
			LEFT JOIN `student_list` st ON st.id = sfr.student_id
			WHERE sfr.id = '{$subject_report_id}' LIMIT 1");
		$info = ($info_qry && $info_qry->num_rows > 0) ? $info_qry->fetch_assoc() : null;

		$save = $this->conn->query("DELETE FROM `subject_for_report` WHERE id = '{$subject_report_id}'");
		if($save && $info){
			$student_label = ($info['student_name'] ?: 'Student #'.$info['student_id']).' ('.($info['student_number'] ?: 'N/A').')';
			$subject_label = trim(($info['code'] ?? '').' - '.($info['title'] ?? ''), ' -');
			$this->log_action(
				'Enrollment',
				'Subject dropped',
				'Dropped the subject '.$subject_label.' from '.$student_label.' for '.$info['semester'].', AY '.$info['academic_year'].'.',
				$student_label,
				array('related_type' => 'student', 'related_id' => (int)$info['student_id'], 'status' => 'Dropped')
			);
		}
		return $save ? json_encode(array('status' => 'success', 'msg' => 'Subject enrollment removed.')) : json_encode(array('status' => 'failed', 'msg' => 'Subject enrollment could not be removed.'));
	}

	function auto_enroll_subjects(){
		if (($error=$this->request_error(['student_id']))!==null) return $error;
		if (!$this->enrollment_role_allowed()) return json_encode(['status'=>'failed','msg'=>'Access denied.']);
		try {
			$context=StudentSubjectContext::resolve($this->conn,(int)$_POST['student_id'],(string)($_POST['academic_year'] ?? ''),(string)($_POST['semester'] ?? ''));
			if ($context['write_error']!=='') throw new RuntimeException($context['write_error']);
			$ids=[]; $blocked=[]; $checker=new PrerequisiteService($this->conn);
			foreach (StudentSubjectContext::available($this->conn,$context) as $subject) {
				$check=$checker->check($context['student_id'],(int)$subject['id'],$context);
				if ($check['eligible']) $ids[]=(int)$subject['id'];
				else $blocked[]=$subject['code'].' ('.$check['message'].')';
			}
			if (!$ids) return json_encode(['status'=>'success','msg'=>'No unassigned eligible subjects are available for this semester.','added'=>0,'skipped'=>0,'blocked'=>$blocked]);
			$original=$_POST;
			try {
				$_POST=['student_id'=>$context['student_id'],'academic_year'=>$context['academic_year'],'semester'=>$context['semester'],'year_level'=>$context['year_level'],'subject_code'=>$ids];
				$result=json_decode($this->save_subject_for_report(),true);
				$result['blocked']=$blocked;
				return json_encode($result);
			} finally { $_POST=$original; }
		} catch (Throwable $e) { return json_encode(['status'=>'failed','msg'=>$e->getMessage()]); }
	}
	function save_faculty_subject(){
        $role=(int)$this->settings->userdata('type');
        if(!in_array($role,[1,2,4],true))return json_encode(['status'=>'failed','msg'=>'Access denied.']);
        if($role===4)$_POST['faculty_id']=(int)$this->settings->userdata('id');
        if(!empty($_POST['id'])){return json_encode(['status'=>'failed','msg'=>'Remove and recreate an unused subject assignment instead.']);}
		foreach ($_POST as $value) {
			if (!is_scalar($value)) return json_encode(['status'=>'failed','msg'=>'Invalid assignment field.']);
		}
		foreach (array('faculty_id', 'subject_id') as $field) {
			if (!isset($_POST[$field]) || !ctype_digit((string)$_POST[$field]) || (int)$_POST[$field] < 1) return json_encode(['status'=>'failed','msg'=>'Select a Faculty member and subject.']);
		}
		$id = '';
		$faculty_id = $_POST['faculty_id'];
		$subject_id = $_POST['subject_id'];

		extract($_POST);
		$resp = array();
		$data = "";
	foreach($_POST as $k =>$v){
		if(!in_array($k,array('id'))){
			if(!is_numeric($v))
				$v = $this->conn->real_escape_string($v);
			if(!empty($data)) $data .=",";
			$data .= " `{$k}`='{$v}' ";
		}
	}
	if(empty($id)){
		$sql = "INSERT INTO `faculty_subject` set {$data} ";
	}else{
		$sql = "UPDATE `faculty_subject` set {$data} where id = '{$id}' ";
	}

	$check = $this->conn->query("SELECT * FROM `faculty_subject` where faculty_id = '{$faculty_id}' AND subject_id = '{$subject_id}' ".(is_string($id) && $id > 0 ? " and id != '{$id}'" : "")." ")->num_rows;
	if($check > 0){
		$resp['status'] = 'failed';
		$resp['msg'] = 'This Faculty already has this subject.';
	}else{	
		$save = $this->conn->query($sql);
		if($save){
			$rid = !empty($id) ? $id : $this->conn->insert_id;
			$resp['id'] = $rid;
			$resp['status'] = 'success';
			if(empty($id))
				$resp['msg'] = "Subject has successfully added.";
			else
				$resp['msg'] = "Subject details has been updated successfully.";

			$subject_label = 'Subject #'.(int)$subject_id;
			$subject_qry = $this->conn->query("SELECT sl.code, sl.title, f.firstname, f.lastname FROM `subject_list` sl
				LEFT JOIN `users` f ON f.id = '".(int)$faculty_id."'
				WHERE sl.id = '".(int)$subject_id."' LIMIT 1");
			if($subject_qry && $subject_qry->num_rows > 0){
				$subj = $subject_qry->fetch_assoc();
				$faculty_label = trim(($subj['firstname'] ?? '').' '.($subj['lastname'] ?? ''));
				$subject_label = trim(($subj['code'] ?? '').' - '.($subj['title'] ?? ''), ' -');
				if($faculty_label !== '') $subject_label .= ' (Faculty: '.$faculty_label.')';
			}
			$this->log_action(
				'Faculty Subjects',
				empty($id) ? 'Subject assigned to Faculty' : 'Faculty subject assignment updated',
				(empty($id) ? 'Assigned' : 'Updated').' the subject '.$subject_label.'.',
				$subject_label,
				array('related_type' => 'faculty_subject', 'related_id' => $rid)
			);
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = "An error occured.";
			$resp['err'] = $this->conn->error."[{$sql}]";
		}
	}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
}

	function delete_faculty_subject(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
        $role=(int)$this->settings->userdata('type');$key=(int)($_POST['id']??0);$uid=(int)$this->settings->userdata('id');
        if(!in_array($role,[1,2,4],true))return json_encode(['status'=>'failed','msg'=>'Access denied.']);
        if($role===4 && !$this->conn->query("SELECT id FROM faculty_subject WHERE id=$key AND faculty_id=$uid")->num_rows)return json_encode(['status'=>'failed','msg'=>'Access denied.']);
        if($this->conn->query("SELECT id FROM faculty_student_subject WHERE faculty_subject_id=$key LIMIT 1")->num_rows)return json_encode(['status'=>'failed','msg'=>'This subject has student assignments. Remove those assignments first.']);

		extract($_POST);
		$resp = array();
		$id = (int)$id;

		$info_qry = $this->conn->query("SELECT fs.id, fs.section_id, fs.faculty_id, sl.code, sl.title,
				CONCAT(u.firstname, ' ', u.lastname) AS faculty_name
			FROM `faculty_subject` fs
			LEFT JOIN `subject_list` sl ON sl.id = fs.subject_id
			LEFT JOIN `users` u ON u.id = fs.faculty_id
			WHERE fs.id = '{$id}' LIMIT 1");
		$info = ($info_qry && $info_qry->num_rows > 0) ? $info_qry->fetch_assoc() : null;

		$del = $this->conn->query("DELETE FROM `faculty_subject` where id = '{$id}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success'," Subject has been deleted successfully.");
			if($info){
				$subject_label = trim(($info['code'] ?? '').' - '.($info['title'] ?? ''), ' -');
				$faculty_label = trim((string)$info['faculty_name']);
				$this->log_action(
					'Faculty Subjects',
					'Faculty subject assignment removed',
					'Removed the subject '.$subject_label.' (section #'.(int)$info['section_id'].') from '
						.($faculty_label !== '' ? $faculty_label : 'faculty #'.(int)$info['faculty_id']).'.',
					$subject_label,
					array('related_type' => 'faculty_subject', 'related_id' => $id, 'status' => 'Deleted')
				);
			}
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	
	function save_section(){
		if (($error = $this->request_error(array('course_id', 'year_id'))) !== null) return $error;
		$id = $_POST['id'] ?? '';
		$section_name = $_POST['section_name'] ?? '';
		extract($_POST);
		$resp = array();
		$data = "";
		foreach($_POST as $k =>$v){
			if(!in_array($k,array('id'))){
				if(!is_numeric($v))
					$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=",";
				$data .= " `{$k}`='{$v}' ";
			}
		}
		if(empty($id)){
			$sql = "INSERT INTO `section_list` set {$data} ";
		}else{
			$sql = "UPDATE `section_list` set {$data} where id = '{$id}' ";
		}
		
	$check = $this->conn->query("SELECT * FROM `section_list` where course_id = '{$course_id}' AND year_id = '{$year_id}' AND TRIM(section_name) = '{$section_name}'".(is_string($id) && $id > 0 ? " and id != '{$id}'" : "")." ")->num_rows;
	if($check > 0){
		$resp['status'] = 'failed';
		$resp['msg'] = 'Class already exist.';
	}else{	
			$save = $this->conn->query($sql);
			if($save){
				$rid = !empty($id) ? $id : $this->conn->insert_id;
				$resp['id'] = $rid;
				$resp['status'] = 'success';
				if(empty($id))
					$resp['msg'] = "Section has successfully added.";
				else
					$resp['msg'] = "Section details has been updated successfully.";

				$section_label = 'Section #'.$rid;
				$section_qry = $this->conn->query("SELECT sl.section_name, c.name AS course_name, y.alt AS year_label
					FROM `section_list` sl
					LEFT JOIN `course_list` c ON c.id = sl.course_id
					LEFT JOIN `year_level` y ON y.id = sl.year_id
					WHERE sl.id = '{$rid}' LIMIT 1");
				if($section_qry && $section_qry->num_rows > 0){
					$sec = $section_qry->fetch_assoc();
					$section_label = trim(($sec['course_name'] ?? '').' '.($sec['year_label'] ?? '').' - '.($sec['section_name'] ?? ''), ' -');
				}
				$this->log_action(
					'Sections',
					empty($id) ? 'Section created' : 'Section updated',
					(empty($id) ? 'Created' : 'Updated').' the section '.$section_label.'.',
					$section_label,
					array('related_type' => 'section', 'related_id' => $rid)
				);
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occured.";
				$resp['err'] = $this->conn->error."[{$sql}]";
			}
		}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}

	function delete_section(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		extract($_POST);
		$resp = array();
		$section_id = (int)$id;

		$qry = $this->conn->query("SELECT sl.id, sl.section_name, c.name AS course_name FROM `section_list` sl LEFT JOIN `course_list` c ON c.id = sl.course_id WHERE sl.id = '{$section_id}' LIMIT 1");
		if(!$qry || $qry->num_rows <= 0){
			return json_encode(array('status' => 'failed', 'msg' => 'Section was not found.'));
		}
		$section = $qry->fetch_assoc();
		$section_label = trim($section['course_name'].' - '.$section['section_name'], ' -');

		// Check for academic references before destroying a section.
		$reference_tables = array(
			'student_section_assignments' => array('section_id', 'student section assignments'),
			'faculty_subject' => array('section_id', 'faculty subject assignments'),
			'subject_for_report' => array('section_id', 'student subject records'),
		);
		$references = array();
		foreach($reference_tables as $table => $meta){
			list($column, $label) = $meta;
			$q = $this->conn->query("SELECT COUNT(*) AS c FROM `{$table}` WHERE `{$column}` = '{$section_id}'");
			if (!$q) throw new RuntimeException('Section references could not be checked. Deletion is blocked.');
			if($q && ($row = $q->fetch_assoc()) && (int)$row['c'] > 0){
				$references[] = $label;
			}
		}
		$assigned = $this->conn->query("SELECT COUNT(*) AS c FROM `student_list` WHERE `section_id` = '{$section_id}' AND `delete_flag` = 0");
		if (!$assigned) throw new RuntimeException('Section assignments could not be checked. Deletion is blocked.');
		if($assigned && ($row = $assigned->fetch_assoc()) && (int)$row['c'] > 0){
			$references[] = $row['c'].' enrolled student(s)';
		}

		if(!empty($references)){
			$resp['status'] = 'failed';
			$resp['msg'] = 'This section still has '.implode(', ', $references).' and cannot be permanently deleted. Remove the students and subject assignments first.';
			$this->log_action(
				'Sections',
				'Section deletion blocked',
				'Blocked deletion of section '.$section_label.' because it still has '.implode(', ', $references).'.',
				$section_label,
				array('related_type' => 'section', 'related_id' => $section_id, 'status' => 'Blocked')
			);
			return json_encode($resp);
		}

		$del = $this->conn->query("DELETE FROM `section_list` where id = '{$section_id}'");
		if($del){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success'," Section has been deleted successfully.");
			$this->log_action(
				'Sections',
				'Section deleted',
				'Deleted the section '.$section_label.'.',
				$section_label,
				array('related_type' => 'section', 'related_id' => $section_id, 'status' => 'Deleted')
			);
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function save_student_classroom(){
        return json_encode(['status'=>'failed','msg'=>'Student grouping now uses Course and Year Level.']);
		extract($_POST);
		$resp = array();
		$data = "";
		foreach($_POST as $k =>$v){
			if(!in_array($k,array('id'))){
				if(!is_numeric($v))
					$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=",";
				$data .= " `{$k}`='{$v}' ";
			}
		}
		
			$sql = "UPDATE `student_list` set {$data} where id = '{$id}' ";
		
			$save = $this->conn->query($sql);
			if($save){
				$rid = !empty($id) ? $id : $this->conn->insert_id;
				$resp['id'] = $rid;
				$resp['status'] = 'success';
				if(empty($id))
					$resp['msg'] = "Student has successfully added.";
				else
					$resp['msg'] = "Student has successfully added.";

				$student_qry = $this->conn->query("SELECT CONCAT(lastname, ', ', firstname) AS student_name, student_id AS student_number, section_id
					FROM `student_list` WHERE id = '{$rid}' LIMIT 1");
				if($student_qry && $student_qry->num_rows > 0){
					$student_row = $student_qry->fetch_assoc();
					$student_label = $student_row['student_name'].' ('.($student_row['student_number'] ?: 'N/A').')';
					$section_label = 'Section #'.(int)$student_row['section_id'];
					$section_qry = $this->conn->query("SELECT sl.section_name, c.name AS course_name FROM `section_list` sl
						LEFT JOIN `course_list` c ON c.id = sl.course_id WHERE sl.id = '".(int)$student_row['section_id']."' LIMIT 1");
					if($section_qry && $section_qry->num_rows > 0){
						$sec = $section_qry->fetch_assoc();
						$section_label = trim(($sec['course_name'] ?? '').' - '.($sec['section_name'] ?? ''), ' -');
					}
					$this->log_action(
						'Sections',
						'Student section changed',
						'Assigned '.$student_label.' to '.$section_label.'.',
						$student_label,
						array('related_type' => 'student', 'related_id' => $rid, 'status' => 'Success')
					);
				}
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occured.";
				$resp['err'] = $this->conn->error."[{$sql}]";
			}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}

	function delete_student_classroom(){
        return json_encode(['status'=>'failed','msg'=>'Student grouping now uses Course and Year Level.']);
		extract($_POST);
		$resp = array();
		$data = "";
		foreach($_POST as $k =>$v){
			if(!in_array($k,array('id'))){
				if(!is_numeric($v))
					$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=",";
				$data .= " `{$k}`='{$v}' ";
			}
		}
		
			$sql = "UPDATE `student_list` set section_id = null where id = '{$id}' ";
		
			$save = $this->conn->query($sql);
			if($save){
				$rid = !empty($id) ? $id : $this->conn->insert_id;
				$resp['id'] = $rid;
				$resp['status'] = 'success';
				if(empty($id))
					$resp['msg'] = "Student has successfully removed.";
				else
					$resp['msg'] = "Student has successfully removed.";

				$student_qry = $this->conn->query("SELECT CONCAT(lastname, ', ', firstname) AS student_name, student_id AS student_number FROM `student_list` WHERE id = '{$rid}' LIMIT 1");
				if($student_qry && $student_qry->num_rows > 0){
					$student_row = $student_qry->fetch_assoc();
					$student_label = $student_row['student_name'].' ('.($student_row['student_number'] ?: 'N/A').')';
					$this->log_action(
						'Sections',
						'Student section cleared',
						'Removed '.$student_label.' from their section assignment.',
						$student_label,
						array('related_type' => 'student', 'related_id' => $rid, 'status' => 'Success')
					);
				}
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = "An error occured.";
				$resp['err'] = $this->conn->error."[{$sql}]";
			}
		if($resp['status'] =='success')
			$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}

	function _valid_period_grade($value){
		if(!is_scalar($value) || trim((string)$value) === '' || !is_numeric($value)) return false;
		$grade = (float)$value;
		return is_finite($grade) && (($grade >= 50 && $grade <= 100) || ($grade >= 1 && $grade <= 5));
	}

	function _calculated_final_grade($prelim, $midterm, $finals){
		if(!$this->_valid_period_grade($prelim) || !$this->_valid_period_grade($midterm) || !$this->_valid_period_grade($finals)) return null;
		return number_format(((float)$prelim + (float)$midterm + (float)$finals) / 3, 2, '.', '');
	}

	function _grade_period_config($period){
		if (!is_scalar($period)) return null;
		$period = strtolower(trim((string)$period));
		$config = array(
			'prelim' => array('label' => 'Prelim', 'grade' => 'prelim_grade', 'status' => 'prelim_verification_status', 'submitted_by' => 'prelim_submitted_by'),
			'midterm' => array('label' => 'Midterm', 'grade' => 'midterm_grade', 'status' => 'midterm_verification_status', 'submitted_by' => 'midterm_submitted_by'),
			'final' => array('label' => 'Finals', 'grade' => 'initial_grade', 'status' => 'finals_verification_status', 'submitted_by' => 'finals_submitted_by'),
			'finals' => array('label' => 'Finals', 'grade' => 'initial_grade', 'status' => 'finals_verification_status', 'submitted_by' => 'finals_submitted_by')
		);
		return $config[$period] ?? null;
	}

	function _legacy_grade_status($prelim_status, $midterm_status, $finals_status, $final_approval_status){
		if($final_approval_status === 'approved') return 'approved';
		if(in_array('submitted', array($prelim_status, $midterm_status, $finals_status), true)) return 'verified';
		if(in_array('verified', array($prelim_status, $midterm_status, $finals_status), true)) return 'verified';
		return 'pending';
	}

	function save_grade(){
		if (($error = $this->request_error(array())) !== null) return $error;
		$resp = array();
		$user_id = (int)$this->settings->userdata('id');
		$user_type = (int)$this->settings->userdata('type');
		$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
		if($user_id <= 0 || !in_array($user_type, array(1, 4), true) || $id <= 0){
			return json_encode(array('status' => 'failed', 'msg' => 'Invalid or unauthorized grade request.'));
		}

		$qry = $this->conn->query("SELECT sh.* FROM `subjects_history` sh JOIN `student_list` st ON st.id = sh.student_id WHERE sh.id = '{$id}' LIMIT 1");
		$old = $qry ? $qry->fetch_assoc() : null;
		if(!$old){
			return json_encode(array('status' => 'failed', 'msg' => 'Grade record was not found.'));
		}

		if($user_type === 4){
			$acad = $this->conn->query("SELECT school_year, semester FROM `acad_info` ORDER BY id DESC LIMIT 1")->fetch_assoc();
			$current_ay = trim((string)($acad['school_year'] ?? ''));
			$current_sem = trim((string)($acad['semester'] ?? ''));
			$authorized = (new FacultySubjectStudents($this->conn))->owns($user_id,(int)$old['student_id'],(int)$old['subject_code'],$current_ay,$current_sem);
			if(!$authorized || trim((string)$old['academic_year']) !== $current_ay || trim((string)$old['semester']) !== $current_sem){
				return json_encode(array('status' => 'failed', 'msg' => 'You are not authorized to update this student grade.'));
			}
		}

		$grade_fields = array('prelim_grade', 'midterm_grade', 'initial_grade');
		$values = array();
		$changed = array();
		foreach($grade_fields as $field){
			$value = array_key_exists($field, $_POST) ? trim((string)$_POST[$field]) : trim((string)($old[$field] ?? ''));
			if($value !== '' && !$this->_valid_period_grade($value)){
				return json_encode(array('status' => 'failed', 'msg' => 'Grades must be valid numbers from 50 to 100 or 1 to 5.'));
			}
			$values[$field] = $value;
			$changed[$field] = $value !== trim((string)($old[$field] ?? ''));
		}

		if($user_type === 4){
			$this->evaluateGradingStatus();
			$restrictions = $this->conn->query("SELECT * FROM grading_restriction ORDER BY id LIMIT 1")->fetch_assoc();
			foreach(array('Prelim'=>'prelim_grade','Midterm'=>'midterm_grade','Final'=>'initial_grade') as $label=>$field){
				if(!$changed[$field]) continue;
				$period = $this->_grade_period_config($label);
				$deadline = $this->get_deadline($current_ay,$current_sem,$label);
				if((int)($restrictions[strtolower($label)] ?? 0) !== 1 || !$deadline || $this->compute_deadline_status($deadline['start_date'],$deadline['deadline']) !== 'Open' || ($old[$period['status']] ?? 'pending') !== 'pending'){
					return json_encode(array('status'=>'failed','msg'=>$label.' grade entry is closed or this period has already been submitted/approved.'));
				}
			}
		}

		$grade_changed = $changed['prelim_grade'] || $changed['midterm_grade'] || $changed['initial_grade'];
		if(!$grade_changed && ($old['final_approval_status'] ?? 'pending') === 'approved'){
			$final_grade = trim((string)($old['final_grade_1'] ?? ''));
		}else{
			$final_grade = $this->_calculated_final_grade($values['prelim_grade'], $values['midterm_grade'], $values['initial_grade']);
			$final_grade = $final_grade === null ? '' : $final_grade;
		}
		$remarks = $user_type !== 4 && array_key_exists('remarks', $_POST) ? trim((string)$_POST['remarks']) : trim((string)($old['remarks'] ?? ''));
		if($final_grade !== '' && ($remarks === '' || in_array($remarks, array('Passed', 'Failed'), true))){
			$remarks = (((float)$final_grade <= 5 && (float)$final_grade <= 3) || (float)$final_grade >= 75) ? 'Passed' : 'Failed';
		}

		$prelim_status = $changed['prelim_grade'] ? 'pending' : ($old['prelim_verification_status'] ?? 'pending');
		$midterm_status = $changed['midterm_grade'] ? 'pending' : ($old['midterm_verification_status'] ?? 'pending');
		$finals_status = $changed['initial_grade'] ? 'pending' : ($old['finals_verification_status'] ?? 'pending');
		$final_approval_status = $grade_changed ? 'pending' : ($old['final_approval_status'] ?? 'pending');
		$legacy_status = $this->_legacy_grade_status($prelim_status, $midterm_status, $finals_status, $final_approval_status);

		$data = array(
			"prelim_grade = '".$this->conn->real_escape_string($values['prelim_grade'])."'",
			"midterm_grade = '".$this->conn->real_escape_string($values['midterm_grade'])."'",
			"initial_grade = '".$this->conn->real_escape_string($values['initial_grade'])."'",
			"final_grade_1 = '".$this->conn->real_escape_string($final_grade)."'",
			"remarks = '".$this->conn->real_escape_string($remarks)."'",
			"prelim_verification_status = '{$prelim_status}'",
			"prelim_submitted_by = ".($changed['prelim_grade'] ? 'NULL' : (!empty($old['prelim_submitted_by']) ? "'".(int)$old['prelim_submitted_by']."'" : 'NULL')),
			"midterm_verification_status = '{$midterm_status}'",
			"midterm_submitted_by = ".($changed['midterm_grade'] ? 'NULL' : (!empty($old['midterm_submitted_by']) ? "'".(int)$old['midterm_submitted_by']."'" : 'NULL')),
			"finals_verification_status = '{$finals_status}'",
			"finals_submitted_by = ".($changed['initial_grade'] ? 'NULL' : (!empty($old['finals_submitted_by']) ? "'".(int)$old['finals_submitted_by']."'" : 'NULL')),
			"final_approval_status = '{$final_approval_status}'",
			"verification_status = '{$legacy_status}'"
		);
		if($grade_changed){
			$data[] = "final_approved_by = NULL";
			$data[] = "final_approved_at = NULL";
		}
		// A later period save must never rewrite another period's approval from
		// an earlier read (including an approval made concurrently).
		foreach(array('Prelim'=>'prelim_grade','Midterm'=>'midterm_grade','Final'=>'initial_grade') as $label=>$field){
			if($changed[$field]) continue;
			$period=$this->_grade_period_config($label);
			$data=array_values(array_filter($data,static function($assignment) use($field,$period){
				foreach(array($field,$period['status'],$period['submitted_by']) as $column) if(strpos($assignment,$column.' = ')===0) return false;
				return true;
			}));
		}
		if(!$grade_changed && $user_type===4) return json_encode(array('status'=>'success','id'=>$id,'msg'=>'No period grades changed.','final_grade'=>$final_grade));
		$pending_guard='';
		if($user_type===4) foreach(array('Prelim'=>'prelim_grade','Midterm'=>'midterm_grade','Final'=>'initial_grade') as $label=>$field){if($changed[$field]){$period=$this->_grade_period_config($label);$pending_guard.=" AND `{$period['status']}`='pending'";}}
		$save = $this->conn->query("UPDATE `subjects_history` SET ".implode(', ', $data)." WHERE id = '{$id}' {$pending_guard}");
		if($save && $pending_guard!=='' && $this->conn->affected_rows===0) return json_encode(array('status'=>'failed','msg'=>'This period changed during editing. Reopen the grade record.'));
		if(!$save){
			return json_encode(array('status' => 'failed', 'msg' => 'An error occurred while saving the grade.', 'err' => $this->conn->error));
		}

		$resp['id'] = $id;
		$resp['status'] = 'success';
		$resp['msg'] = 'Grade has been updated successfully.';
		$resp['final_grade'] = $final_grade;
		$this->settings->set_flashdata('success',$resp['msg']);
		return json_encode($resp);
	}

	/* =====================================================================
	 * STUDENT YEAR-LEVEL PROGRESSION SYSTEM
	 * Only Registrar (type 1) and Enrollment Coordinator (type 2) allowed.
	 * ===================================================================== */

	function _progression_can_manage(){
		$type = $this->settings->userdata('type');
		return ($type == 1 || $type == 2);
	}

	function _find_destination_section($course_id, $next_year_alt, $section_name){
		if($course_id <= 0 || $next_year_alt <= 0) return 0;
		if($section_name !== ''){
			$scq = $this->conn->query("SELECT id FROM `section_list` WHERE course_id = '".(int)$course_id."' AND year_id = '".(int)$next_year_alt."' AND TRIM(`section_name`) = '".$this->conn->real_escape_string($section_name)."' LIMIT 1");
		} else {
			$scq = $this->conn->query("SELECT id FROM `section_list` WHERE course_id = '".(int)$course_id."' AND year_id = '".(int)$next_year_alt."' LIMIT 1");
		}
		if($scq && $scq->num_rows > 0) return (int)$scq->fetch_assoc()['id'];
		return 0;
	}

	function _year_alt($year_label){
		$q = $this->conn->query("SELECT alt FROM `year_level` WHERE year = '".$this->conn->real_escape_string(trim((string)$year_label))."' LIMIT 1");
		if($q && $q->num_rows > 0){
			$rv = $q->fetch_assoc();
			return (int)$rv['alt'];
		}
		return 0;
	}

	function _year_label_from_alt($alt){
		$q = $this->conn->query("SELECT year FROM `year_level` WHERE alt = '".(int)$alt."' LIMIT 1");
		if($q && $q->num_rows > 0){
			return $q->fetch_assoc()['year'];
		}
		return null;
	}

	function _course_id($course_name){
		$q = $this->conn->query("SELECT id FROM `course_list` WHERE name = '".$this->conn->real_escape_string($course_name)."' LIMIT 1");
		if($q && $q->num_rows > 0) return (int)$q->fetch_assoc()['id'];
		return 0;
	}

	function _course_max_year($course_name){
		$cid = $this->_course_id($course_name);
		if($cid <= 0) return 0;
		$max = 0;
		$q = $this->conn->query("SELECT DISTINCT year_level FROM `subject_list` WHERE course_id = '".(int)$cid."' AND status = 1");
		while($r = $q->fetch_assoc()){
			$alt = $this->_year_alt($r['year_level']);
			if($alt > $max) $max = $alt;
		}
		if($max <= 0){
			$g = $this->conn->query("SELECT MAX(alt) AS m FROM `year_level`")->fetch_assoc();
			$max = (int)($g['m'] ?? 0);
		}
		return $max;
	}

	function _subject_result($sh){
		if(($sh['final_approval_status'] ?? 'pending') !== 'approved') return 'nograde';
		$rm = trim((string)($sh['remarks'] ?? ''));
		$fg = trim((string)($sh['final_grade_1'] ?? ''));
		if($rm !== ''){
			$l = strtolower($rm);
			if($l === 'passed') return 'passed';
			if($l === 'failed') return 'failed';
		}
		if($fg !== ''){
			return ((float)$fg >= 75) ? 'passed' : 'failed';
		}
		return 'nograde';
	}

	function _subject_lookup($subject_id){
		$q = $this->conn->query("SELECT id, code, title FROM `subject_list` WHERE id = '".(int)$subject_id."' LIMIT 1");
		if($q && $q->num_rows > 0){
			$r = $q->fetch_assoc();
			return array('id' => $r['id'], 'code' => (string)$r['code'], 'title' => (string)$r['title']);
		}
		return array('id' => (int)$subject_id, 'code' => '', 'title' => '');
	}

	function _normalize_code($code){
		return strtoupper((string)preg_replace('/\s+/', ' ', trim((string)$code)));
	}

	function _student_failed_codes($student_id){
		$codes = array();
		$q = $this->conn->query("SELECT sh.subject_code, sh.remarks, sh.final_grade_1, sh.final_approval_status FROM `subjects_history` sh WHERE sh.student_id = '".(int)$student_id."'");
		while($r = $q->fetch_assoc()){
			$subj = $this->_subject_lookup($r['subject_code']);
			if($subj['code'] === '') continue;
			if($this->_subject_result($r) === 'failed'){
				$codes[] = $this->_normalize_code($subj['code']);
			}
		}
		return $codes;
	}

	function _evaluate_progression($student, $target_ay, $target_sem){
		$name = trim((string)($student['lastname'] ?? '').', '.($student['firstname'] ?? '').' '.($student['middlename'] ?? ''));
		$result = array(
			'id'      => (int)$student['id'],
			'student_id' => $student['student_id'] ?? '',
			'name'    => $name,
			'course'  => $student['course'] ?? '',
			'from_year_level' => $student['year'] ?? '',
			'to_year_level'   => null,
			'eligibility'     => 'not_eligible',
			'reasons'         => array(),
			'failed_subjects' => array(),
			'prereq_violations' => array(),
			'destination_section_id' => 0,
			'skip'            => false,
			'skip_category'   => null
		);

		$excluded_statuses = array(6, 7, 8);
		if(in_array((int)$student['status'], $excluded_statuses) || (int)$student['delete_flag'] == 1){
			$result['eligibility'] = 'excluded';
			$result['skip'] = true;
			$result['skip_category'] = 'excluded';
			return $result;
		}

		$ah = $this->conn->query("SELECT id FROM `academic_history` WHERE student_id = '".(int)$student['id']."' AND REPLACE(REPLACE(REPLACE(school_year, ' ', ''), CHAR(10), ''), CHAR(13), '') = '".$this->conn->real_escape_string(preg_replace('/\s+/', '', $target_ay))."' LIMIT 1");
		if($ah && $ah->num_rows > 0){
			$result['eligibility'] = 'already_processed';
			$result['skip'] = true;
			$result['skip_category'] = 'already_processed';
			return $result;
		}

		$cur_alt = $this->_year_alt($student['year']);
		if($cur_alt <= 0){
			$result['eligibility'] = 'not_eligible';
			$result['reasons'][] = 'ACADEMIC_RESTRICTION';
			return $result;
		}
		$max_year = $this->_course_max_year($student['course']);
		if($max_year > 0 && $cur_alt >= $max_year){
			$result['eligibility'] = 'final_year';
			$result['reasons'][] = 'ACADEMIC_RESTRICTION';
			$result['skip'] = true;
			$result['skip_category'] = 'final_year';
			return $result;
		}
		$next_alt = $cur_alt + 1;
		$next_label = $this->_year_label_from_alt($next_alt);
		if($next_label === null){
			$result['eligibility'] = 'not_eligible';
			$result['reasons'][] = 'ACADEMIC_RESTRICTION';
			return $result;
		}
		$result['to_year_level'] = $next_label;


		$failed = array();
		$sq = $this->conn->query("SELECT sh.* FROM `subjects_history` sh WHERE sh.student_id = '".(int)$student['id']."'");
		while($s = $sq->fetch_assoc()){
			if($this->_subject_result($s) === 'failed'){
				$subj = $this->_subject_lookup($s['subject_code']);
				$failed[] = array('id' => $s['subject_code'], 'code' => $subj['code'], 'title' => $subj['title'], 'grade' => $s['final_grade_1']);
			}
		}
		// Failed/missing prerequisites affect individual target subjects, not promotion.
		$result['failed_subjects'] = $failed;
		if($this->_course_id($student['course'])<=0){
			$result['reasons'][]='ACADEMIC_RESTRICTION';
		}else{
			$result['subject_enrollment']=(new ProgressionSubjectEnrollment($this->conn))->plan($student,$next_label,$target_ay,$target_sem);
			$result['prereq_violations']=$result['subject_enrollment']['blocked'];
		}

		if(empty($result['reasons'])) $result['eligibility'] = 'eligible';
		return $result;
	}

	function get_progression_config(){
		$resp = array();
		if(!$this->_progression_can_manage()){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Access denied. Only Registrar or Enrollment Coordinator can manage student promotion.';
			return json_encode($resp);
		}
		$courses = array();
		$q = $this->conn->query("SELECT id, name FROM `course_list` WHERE status = 1 AND delete_flag = 0 ORDER BY name");
		while($r = $q->fetch_assoc()) $courses[] = $r;
		$current = $this->conn->query("SELECT school_year, semester FROM `acad_info` ORDER BY id DESC LIMIT 1")->fetch_assoc();
		$current_ay = $current['school_year'] ?? '';
		$prev = $this->conn->query("SELECT school_year FROM `acad_info` ORDER BY id DESC LIMIT 1 OFFSET 1")->fetch_assoc();
		$source_ay = $prev['school_year'] ?? $current_ay;
		$target_ay = $current_ay;
		$resp['status'] = 'success';
		$resp['courses'] = $courses;
		$resp['source_academic_year'] = $source_ay;
		$resp['academic_years'] = array($target_ay);
		$resp['current_academic_year'] = $source_ay;
		$resp['current_semester'] = $current['semester'] ?? '';
		$resp['target_default'] = $target_ay;
		return json_encode($resp);
	}

	function _is_registrar_year($ay){
		if(trim($ay) === '') return false;
		$q = $this->conn->query("SELECT id FROM `acad_info` WHERE ".AcademicHistory::ay('school_year')." = '".$this->conn->real_escape_string(preg_replace('/\s+/', '', $ay))."' LIMIT 1");
		return ($q && $q->num_rows > 0);
	}

	function _reason_label($code){
		$map = array(
			'FAILING_GRADE' => 'Failing Grade',
			'INCOMPLETE_GRADE' => 'Incomplete Grade',
			'PREREQUISITE_NOT_SATISFIED' => 'Prerequisite Not Satisfied',
			'ACADEMIC_RESTRICTION' => 'Academic Restriction',
			'OTHER_ENROLLMENT_RESTRICTION' => 'Other Enrollment Restriction',
			'FINAL_YEAR' => 'Final Year - Cannot Progress Automatically',
			'DESTINATION_SECTION_NOT_FOUND' => 'Destination Section Not Found'
		);
		return $map[$code] ?? $code;
	}

	function progress_preview(){
		if (($error = $this->request_error(array('academic_year'))) !== null) return $error;
		$resp = array();
		if(!$this->_progression_can_manage()){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Access denied. Only Registrar or Enrollment Coordinator can manage student promotion.';
			return json_encode($resp);
		}
		$target_ay = trim($_POST['academic_year'] ?? '');
		if($target_ay === ''){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Target academic year is required.';
			return json_encode($resp);
		}
		$target_sem = StudentSubjectContext::semester(trim($_POST['semester'] ?? 'First Semester'));
		if($target_sem === '') $target_sem = 'First Semester';
		$course_scope = trim($_POST['course'] ?? '');

		$current = $this->conn->query("SELECT school_year, semester FROM `acad_info` ORDER BY id DESC LIMIT 1")->fetch_assoc();
		$source_ay = $current['school_year'] ?? '';
		$resp['source_academic_year'] = $source_ay;

		if(!$this->_is_registrar_year($target_ay)){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Target academic year has not been set by the Registrar.';
			return json_encode($resp);
		}
		if(strcasecmp($target_sem, 'Summer') === 0){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Summer is no longer available for student promotion.';
			return json_encode($resp);
		}
		if(!in_array($target_sem,['First Semester','Second Semester','Third Semester'],true)) return json_encode(['status'=>'failed','msg'=>'Select a valid progression semester.']);

		$where = "WHERE delete_flag = 0";
		if($course_scope !== ''){
			$where .= " AND course = '".$this->conn->real_escape_string($course_scope)."'";
		}
		$eligible = array(); $cannot = array(); $already = array(); $excluded = array(); $final_year = array();
		$q = $this->conn->query("SELECT * FROM `student_list` {$where} ORDER BY lastname, firstname");
		while($st = $q->fetch_assoc()){
			$res = $this->_evaluate_progression($st, $target_ay, $target_sem);
			if($res['skip']){
				if($res['skip_category'] === 'already_processed'){ $already[] = $res; }
				elseif($res['skip_category'] === 'final_year'){ $final_year[] = $res; }
				else { $excluded[] = $res; }
				continue;
			}
			if($res['eligibility'] === 'eligible'){ $eligible[] = $res; }
			else { $cannot[] = $res; }
		}
		$resp['status'] = 'success';
		$resp['academic_year'] = $target_ay;
		$resp['semester'] = $target_sem;
		$resp['course_scope'] = $course_scope;
		$resp['counts'] = array(
			'eligible' => count($eligible),
			'not_eligible' => count($cannot),
			'already_processed' => count($already),
			'excluded' => count($excluded),
			'final_year' => count($final_year),
			'total_evaluated' => count($eligible) + count($cannot) + count($already) + count($excluded) + count($final_year)
		);
		$resp['eligible'] = $eligible;
		$resp['cannot'] = $cannot;
		$resp['already'] = $already;
		$resp['excluded'] = $excluded;
		$resp['final_year'] = $final_year;
		return json_encode($resp);
	}

	function update_student_progression(){
		if (($error = $this->request_error(array('academic_year'))) !== null) return $error;
		$resp = array();
		if(!$this->_progression_can_manage()){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Access denied. Only Registrar or Enrollment Coordinator can manage student promotion.';
			return json_encode($resp);
		}
		$target_ay = trim($_POST['academic_year'] ?? '');
		if($target_ay === ''){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Target academic year is required.';
			return json_encode($resp);
		}
		$target_sem = StudentSubjectContext::semester(trim($_POST['semester'] ?? 'First Semester'));
		if($target_sem === '') $target_sem = 'First Semester';
		$course_scope = trim($_POST['course'] ?? '');

		if(!$this->_is_registrar_year($target_ay)){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Target academic year has not been set by the Registrar.';
			return json_encode($resp);
		}
		if(strcasecmp($target_sem, 'Summer') === 0){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Summer is no longer available for student promotion.';
			return json_encode($resp);
		}

		$where = "WHERE delete_flag = 0";
		if($course_scope !== ''){
			$where .= " AND course = '".$this->conn->real_escape_string($course_scope)."'";
		}

		if(!in_array($target_sem,['First Semester','Second Semester','Third Semester'],true)) return json_encode(['status'=>'failed','msg'=>'Select a valid progression semester.']);
		$this->conn->autocommit(false);
		$applied = 0; $skipped = 0; $already = 0; $excluded = 0; $final_year = 0; $not_eligible = 0;
		$subjects_added=0; $subjects_blocked=0; $subjects_existing=0; $subject_results=[];
		try {
			$q = $this->conn->query("SELECT * FROM `student_list` {$where} ORDER BY id FOR UPDATE");
			if(!$q){ throw new Exception('Failed to load students: '.$this->conn->error); }
			while($st = $q->fetch_assoc()){
				$res = $this->_evaluate_progression($st, $target_ay, $target_sem);

				// A repeat run must retain the original progression snapshot.
				if ($res['skip'] && $res['skip_category'] === 'already_processed') {
					$skipped++; $already++; continue;
				}
				$reasons_json = json_encode($res['reasons']);
				$subs_json = json_encode($res['failed_subjects']);
				$prq_json = json_encode($res['prereq_violations']);
				$elig = $res['eligibility'];
				$to_yl = ($res['to_year_level'] !== null) ? "'".$this->conn->real_escape_string($res['to_year_level'])."'" : 'NULL';
				$upsert = "INSERT INTO `student_progression`
					(student_id, academic_year, semester, course, from_year_level, to_year_level, eligibility, reasons, failed_subjects, prereq_violations, processed, date_processed)
					VALUES ('".(int)$st['id']."', '".$this->conn->real_escape_string($target_ay)."', '".$this->conn->real_escape_string($target_sem)."',
						'".$this->conn->real_escape_string($st['course'])."', '".$this->conn->real_escape_string($st['year'])."', {$to_yl},
						'".$this->conn->real_escape_string($elig)."', '".$this->conn->real_escape_string($reasons_json)."', '".$this->conn->real_escape_string($subs_json)."', '".$this->conn->real_escape_string($prq_json)."', 0, NULL)
					ON DUPLICATE KEY UPDATE
						semester = VALUES(semester), course = VALUES(course), from_year_level = VALUES(from_year_level),
						to_year_level = VALUES(to_year_level), eligibility = VALUES(eligibility), reasons = VALUES(reasons),
						failed_subjects = VALUES(failed_subjects), prereq_violations = VALUES(prereq_violations), date_processed = NULL";
				if(!$this->conn->query($upsert)){ throw new Exception('Failed to save progression record: '.$this->conn->error); }

				if($res['skip'] || $res['eligibility'] !== 'eligible'){
					$skipped++;
					if($res['skip_category'] === 'already_processed') $already++;
					elseif($res['skip_category'] === 'final_year') $final_year++;
					elseif($res['eligibility'] === 'not_eligible') $not_eligible++;
					else $excluded++;
					continue;
				}

				$ah = $this->conn->query("SELECT id FROM `academic_history` WHERE student_id = '".(int)$st['id']."' AND REPLACE(REPLACE(REPLACE(school_year, ' ', ''), CHAR(10), ''), CHAR(13), '') = '".$this->conn->real_escape_string(preg_replace('/\s+/', '', $target_ay))."' LIMIT 1");
				if($ah && $ah->num_rows > 0){ $skipped++; $already++; continue; }

				$next_label = $res['to_year_level'];
				if($next_label === null || $next_label === $st['year']){ $skipped++; continue; }


				if(!$this->conn->query("INSERT INTO `academic_history` (student_id, dor, course, semester, year, school_year, status, end_status, date_created)
					VALUES ('".(int)$st['id']."', NOW(), '".$this->conn->real_escape_string($st['course'])."', '".$this->conn->real_escape_string($target_sem)."', '".$this->conn->real_escape_string($next_label)."', '".$this->conn->real_escape_string($target_ay)."', '".(int)$st['status']."', 0, NOW())")){
					throw new Exception('Failed to create historical record: '.$this->conn->error);
				}

				if(!$this->conn->query("UPDATE `student_list` SET year = '".$this->conn->real_escape_string($next_label)."', date_updated = NOW() WHERE id = '".(int)$st['id']."'")){
					throw new Exception('Failed to update year level: '.$this->conn->error);
				}
				$plan=$res['subject_enrollment'];$added=[];$existing=$plan['existing'];
				foreach($plan['eligible'] as $subject){
					$result=$this->insert_enrollment_subject((int)$st['id'],null,$subject,$target_sem,$next_label,$target_ay);
					if($result==='added')$added[]=$subject;else $existing[]=$subject;
				}
				$subjects_added+=count($added);$subjects_existing+=count($existing);$subjects_blocked+=count($plan['blocked']);
				$outcome=['student_id'=>(int)$st['id'],'academic_year'=>$target_ay,'semester'=>$target_sem,
					'year_level'=>$next_label,'added'=>$added,'existing'=>$existing,'blocked'=>$plan['blocked']];
				$subject_results[]=$outcome;
				$this->log_action('Student Promotion','Progression subjects auto-enrolled',json_encode($outcome),'Student #'.(int)$st['id'],['related_type'=>'student','related_id'=>(int)$st['id'],'status'=>'Success']);

				if(!$this->conn->query("UPDATE `student_progression`
					SET processed = 1, to_year_level = '".$this->conn->real_escape_string($next_label)."', date_processed = NOW()
					WHERE student_id = '".(int)$st['id']."' AND academic_year = '".$this->conn->real_escape_string($target_ay)."'")){
					throw new Exception('Failed to finalize progression record: '.$this->conn->error);
				}

				$applied++;
			}
			$this->conn->commit();
		} catch(Throwable $e){
			$this->conn->rollback();
			$resp['status'] = 'failed';
			$resp['msg'] = $e->getMessage();
			error_log('Update student promotion rolled back: '.$e->getMessage());
			return json_encode($resp);
		} finally {
			$this->conn->autocommit(true);
		}

		$this->log_action('Student Promotion', 'Year-level progression applied', ($course_scope !== '' ? $course_scope : 'All Students'), $target_ay);
		$resp['status'] = 'success';
		$resp['msg'] = "Year-level progression completed for academic year {$target_ay}. {$applied} student(s) promoted. {$subjects_added} subject(s) auto-enrolled; {$subjects_blocked} blocked by prerequisites; {$subjects_existing} already enrolled.";
		$resp['subject_enrollment']=['added'=>$subjects_added,'blocked'=>$subjects_blocked,'existing'=>$subjects_existing,'students'=>$subject_results];
		$resp['applied'] = $applied;
		$resp['skipped'] = $skipped;
		$resp['counts'] = array(
			'eligible' => $applied,
			'not_eligible' => $not_eligible,
			'already_processed' => $already,
			'excluded' => $excluded,
			'final_year' => $final_year,
			'total' => $applied + $skipped
		);
		return json_encode($resp);
	}

	function get_progression_details(){
		if (($error = $this->request_error(array(), array(), $_GET)) !== null) return $error;
		$resp = array();
		if(!$this->_progression_can_manage()){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Access denied.';
			return json_encode($resp);
		}
		$student_id = (int)($_GET['student_id'] ?? 0);
		$target_ay = trim($_GET['academic_year'] ?? '');
		if($student_id <= 0){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Invalid student.';
			return json_encode($resp);
		}
		$st = $this->conn->query("SELECT * FROM `student_list` WHERE id = '".(int)$student_id."' LIMIT 1")->fetch_assoc();
		if(!$st){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Student not found.';
			return json_encode($resp);
		}
		$res = $this->_evaluate_progression($st, $target_ay, ($_GET['semester'] ?? 'First Semester'));
		$labels = array();
		foreach($res['reasons'] as $code) $labels[] = $this->_reason_label($code);
		$res['reason_labels'] = $labels;
		$res['max_year'] = $this->_course_max_year($st['course']);
		$progression = $this->conn->query("SELECT * FROM student_progression WHERE student_id='".(int)$student_id."' AND ".AcademicHistory::ay('academic_year')."='".$this->conn->real_escape_string(preg_replace('/\s+/', '', $target_ay))."' LIMIT 1");
		if($progression && ($row = $progression->fetch_assoc())){
			$res['progression_id'] = (int)$row['id'];
			$res['progression_processed'] = (int)$row['processed'];
			if((int)$row['processed']===1){
				foreach(['course','from_year_level','to_year_level'] as $field)$res[$field]=$row[$field];
				$res['prereq_violations']=json_decode($row['prereq_violations'] ?? '[]',true) ?: [];
				$res['failed_subjects']=json_decode($row['failed_subjects'] ?? '[]',true) ?: [];
			}
		}
		$resp['status'] = 'success';
		$resp['data'] = $res;
		return json_encode($resp);
	}

	/* ==========================================================
	 * ACTIVITY LOGS (user_actions)
	 * ----------------------------------------------------------
	 * Only meaningful system activities are recorded here. Page
	 * visits, mouse clicks and anything containing credentials,
	 * password hashes or session tokens must NEVER be logged.
	 * ========================================================== */

	/**
	 * Display label for a user role. The internal `type` / `login_type`
	 * mapping is untouched; the Registrar is the administrator of ERMIS
	 * and is therefore labelled "Registrar".
	 */
	function activity_role_label($type){
		$map = array(
			1 => 'Registrar',
			2 => 'Enrollment Coordinator',
			3 => 'Evaluator',
			4 => 'Faculty',
			5 => 'Student',
		);
		$type = (int)$type;
		return isset($map[$type]) ? $map[$type] : 'System';
	}

	/**
	 * Activity Logs organisation bucket: Students / Faculty / Staff / System.
	 */
	function activity_user_category($type){
		$type = (int)$type;
		if($type === 5) return 'student';
		if($type === 4) return 'faculty';
		if(in_array($type, array(1, 2, 3), true)) return 'staff';
		return 'system';
	}

	/**
	 * Record an activity log entry.
	 *
	 * Backwards compatible with the previous signature
	 * log_action($module, $action, $remarks, $affected_record).
	 *
	 * $options supports:
	 *   category     => student|faculty|staff|system (auto-detected by default)
	 *   role_label   => override the displayed role (e.g. automatic events)
	 *   related_type => machine readable related record type (student, subject, ...)
	 *   related_id   => machine readable related record id
	 *   status       => free text status such as Success / Failed / Closed
	 *
	 * @return bool
	 */
	function log_action($module, $action, $remarks='', $affected_record=null, $options=array()){
		$user_id = (int)$this->settings->userdata('id');
		$user_type = (int)$this->settings->userdata('type');
		if($user_id <= 0){
			$user_type = 0;
		}
		if(!is_array($options)) $options = array();

		$category = isset($options['category']) ? strtolower((string)$options['category']) : $this->activity_user_category($user_type);
		if(!in_array($category, array('student','faculty','staff','system'), true)){
			$category = $this->activity_user_category($user_type);
		}

		$role_label = isset($options['role_label'])
			? (string)$options['role_label']
			: $this->activity_role_label($user_type);

		$module = (string)$module;
		if($module === '') $module = 'General';
		$action = (string)$action;

		$module = $this->conn->real_escape_string($module);
		$action = $this->conn->real_escape_string($action);
		$remarks = $this->conn->real_escape_string((string)$remarks);
		$role_label = $this->conn->real_escape_string($role_label);
		$affected = ($affected_record !== null && $affected_record !== '')
			? "'".$this->conn->real_escape_string((string)$affected_record)."'"
			: 'NULL';
		$related_type = (isset($options['related_type']) && $options['related_type'] !== '')
			? "'".$this->conn->real_escape_string((string)$options['related_type'])."'"
			: 'NULL';
		$related_id = (isset($options['related_id']) && $options['related_id'] !== '' && $options['related_id'] !== null)
			? "'".$this->conn->real_escape_string((string)$options['related_id'])."'"
			: 'NULL';
		$status = (isset($options['status']) && $options['status'] !== '')
			? "'".$this->conn->real_escape_string((string)$options['status'])."'"
			: 'NULL';
		$ip = (isset($_SERVER['REMOTE_ADDR']) && $_SERVER['REMOTE_ADDR'] !== '')
			? "'".$this->conn->real_escape_string($_SERVER['REMOTE_ADDR'])."'"
			: 'NULL';

		$this->conn->query("INSERT INTO `user_actions`
			(user_id, role, role_label, user_category, module, action, remarks, affected_record, related_record_type, related_record_id, status, ip_address)
			VALUES
			('{$user_id}', '{$user_type}', '{$role_label}', '{$category}', '{$module}', '{$action}', '{$remarks}', {$affected}, {$related_type}, {$related_id}, {$status}, {$ip})");
		return true;
	}

	/**
	 * Log an automatic / system generated event (no acting user).
	 */
	function log_system_action($module, $action, $remarks='', $affected_record=null, $options=array()){
		if(!is_array($options)) $options = array();
		$options['category'] = 'system';
		if(!isset($options['role_label'])) $options['role_label'] = 'System';
		return $this->log_action($module, $action, $remarks, $affected_record, $options);
	}

	/* ==========================================================
	 * ANNOUNCEMENTS
	 * ----------------------------------------------------------
	 * The Registrar owns this module. Automatic announcements
	 * (grade submission deadlines for example) are linked through
	 * announcements.source_type / announcements.source_id so they
	 * are UPDATED instead of duplicated on every save.
	 * ========================================================== */

	function announcement_categories(){
		return array('General', 'Enrollment', 'Requirements', 'Grade Submission', 'Academic', 'Deadline', 'System Notice');
	}

	function announcement_audiences(){
		return array('All Users', 'Students', 'Faculty', 'Enrollment Coordinator', 'Evaluator', 'Staff');
	}

	/**
	 * Audiences a given role is allowed to see.
	 */
	function announcements_audience_for_role($type){
		$type = (int)$type;
		switch($type){
			case 5:
				return array('All Users', 'Students');
			case 4:
				return array('All Users', 'Faculty');
			case 3:
				return array('All Users', 'Staff', 'Evaluator');
			case 2:
				return array('All Users', 'Staff', 'Enrollment Coordinator');
			case 1:
				return array('All Users', 'Staff');
			default:
				return array('All Users');
		}
	}

	/**
	 * SQL fragment restricting announcements to the audiences of a role.
	 */
	function announcements_audience_sql($type, $alias = 'a'){
		$audiences = $this->announcements_audience_for_role($type);
		$escaped = array();
		foreach($audiences as $audience){
			$escaped[] = "'".$this->conn->real_escape_string($audience)."'";
		}
		return $alias.".audience IN (".implode(',', $escaped).")";
	}

	/**
	 * SQL fragment matching announcements that are currently visible:
	 * published, not archived and inside their publish / expiration window.
	 */
	function announcements_visible_sql($alias = 'a'){
		$today = date('Y-m-d');
		return "{$alias}.status = 1 AND {$alias}.archived = 0
			AND ({$alias}.publish_date IS NULL OR {$alias}.publish_date <= '{$today}')
			AND ({$alias}.expiration_date IS NULL OR {$alias}.expiration_date >= '{$today}')";
	}
/**
	 * Save (create or update) an announcement.
	 */
	function save_announcement(){
		if (($error = $this->request_error(array('title', 'content'))) !== null) return $error;
		if((int)$this->settings->userdata('login_type') !== 1){
			return json_encode(array('status' => 'failed', 'msg' => 'Only the Registrar may manage announcements.'));
		}
		extract($_POST);
		$resp = array();
		$id = isset($id) ? (int)$id : 0;
		$title = trim((string)($title ?? ''));
		$content = trim((string)($content ?? ''));
		$status = isset($status) ? (int)$status : 1;

		if($title === '' || $content === ''){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Title and content are required.';
			return json_encode($resp);
		}

		$category = (isset($category) && in_array($category, $this->announcement_categories(), true)) ? $category : 'General';
		$audience = (isset($audience) && in_array($audience, $this->announcement_audiences(), true)) ? $audience : 'All Users';
		$publish_date = !empty($publish_date) ? "'".$this->conn->real_escape_string($publish_date)."'" : 'NULL';
		$expiration_date = !empty($expiration_date) ? "'".$this->conn->real_escape_string($expiration_date)."'" : 'NULL';

		$data = "`title` = '".$this->conn->real_escape_string($title)."'
			, `content` = '".$this->conn->real_escape_string($content)."'
			, `category` = '".$this->conn->real_escape_string($category)."'
			, `audience` = '".$this->conn->real_escape_string($audience)."'
			, `publish_date` = {$publish_date}
			, `expiration_date` = {$expiration_date}
			, `status` = '{$status}'
			, `archived` = 0";

		if($id > 0){
			$link = $this->conn->query("SELECT source_type FROM `announcements` WHERE id = '{$id}' LIMIT 1");
			$link_row = $link ? $link->fetch_assoc() : null;
			if(!$link_row) return json_encode(array('status' => 'failed', 'msg' => 'Announcement not found.'));
			if(!empty($link_row['source_type'])){
				return json_encode(array('status' => 'failed', 'msg' => 'Automatic deadline announcements must be changed through Grade Submission Deadline.'));
			}
			$sql = "UPDATE `announcements` SET {$data}, `date_updated` = NOW() WHERE id = '{$id}'";
		}else{
			$sql = "INSERT INTO `announcements` SET {$data}, `posted_by` = '".(int)$this->settings->userdata('id')."', `date_created` = NOW()";
		}

		if($this->conn->query($sql)){
			$rid = $id > 0 ? $id : $this->conn->insert_id;
			$resp['status'] = 'success';
			$resp['id'] = $rid;
			$resp['msg'] = $id > 0 ? 'Announcement has been updated successfully.' : 'Announcement has been created successfully.';
			$this->settings->set_flashdata('success', $resp['msg']);
			$this->log_action(
				'Announcements',
				$id > 0 ? 'Announcement Updated' : 'Announcement Created',
				($id > 0 ? 'Updated' : 'Created')." the announcement \u{201C}{$title}\u{201D} (category: {$category}; audience: {$audience}).",
				$title,
				array('related_type' => 'announcement', 'related_id' => $rid)
			);
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred while saving the announcement.';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	/**
	 * Publish / unpublish an announcement.
	 */
	function toggle_announcement_status(){
		if (($error = $this->request_error(array('id', 'status'))) !== null) return $error;
		if((int)$this->settings->userdata('login_type') !== 1){
			return json_encode(array('status' => 'failed', 'msg' => 'Only the Registrar may manage announcements.'));
		}
		extract($_POST);
		$resp = array();
		$id = isset($id) ? (int)$id : 0;
		if($id <= 0){
			return json_encode(array('status' => 'failed', 'msg' => 'Invalid announcement.'));
		}
		$qry = $this->conn->query("SELECT title, status, source_type FROM `announcements` WHERE id = '{$id}'");
		$row = ($qry && $qry->num_rows > 0) ? $qry->fetch_assoc() : null;
		if(!$row) return json_encode(array('status' => 'failed', 'msg' => 'Announcement not found.'));
		if(!empty($row['source_type'])) return json_encode(array('status' => 'failed', 'msg' => 'Automatic deadline announcements are controlled by their deadline.'));
		$status = isset($status) ? (int)$status : ((int)$row['status'] === 1 ? 0 : 1);
		$status = $status === 1 ? 1 : 0;
		$update = $this->conn->query("UPDATE `announcements` SET `status` = '{$status}', `archived` = 0, `date_updated` = NOW() WHERE id = '{$id}'");
		if($update){
			$resp['status'] = 'success';
			$resp['msg'] = $status == 1 ? 'Announcement published successfully.' : 'Announcement unpublished successfully.';
			$this->settings->set_flashdata('success', $resp['msg']);
			if($row){
				$this->log_action(
					'Announcements',
					$status == 1 ? 'Announcement Published' : 'Announcement Unpublished',
					($status == 1 ? 'Published' : 'Unpublished')." the announcement \u{201C}{$row['title']}\u{201D}.",
					$row['title'],
					array('related_type' => 'announcement', 'related_id' => $id)
				);
			}
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred.';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	/**
	 * Delete an announcement. The UI enforces an explicit confirmation
	 * before this handler is reached.
	 */
	function delete_announcement(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		if((int)$this->settings->userdata('login_type') !== 1){
			return json_encode(array('status' => 'failed', 'msg' => 'Only the Registrar may manage announcements.'));
		}
		extract($_POST);
		$resp = array();
		$id = isset($id) ? (int)$id : 0;
		if($id <= 0){
			return json_encode(array('status' => 'failed', 'msg' => 'Invalid announcement.'));
		}
		$qry = $this->conn->query("SELECT title, source_type FROM `announcements` WHERE id = '{$id}'");
		if(!$qry || $qry->num_rows <= 0){
			return json_encode(array('status' => 'failed', 'msg' => 'Announcement not found.'));
		}
		$row = $qry->fetch_assoc();
		if(!empty($row['source_type'])){
			return json_encode(array('status' => 'failed', 'msg' => 'Automatic deadline announcements cannot be deleted directly. Delete or update the deadline instead.'));
		}

		$del = $this->conn->query("DELETE FROM `announcements` WHERE id = '{$id}'");
		if($del){
			$resp['status'] = 'success';
			$resp['msg'] = 'Announcement has been deleted successfully.';
			$this->settings->set_flashdata('success', $resp['msg']);
			$this->log_action(
				'Announcements',
				'Announcement Deleted',
				"Deleted the announcement \u{201C}{$row['title']}\u{201D}.",
				$row['title'],
				array('related_type' => 'announcement', 'related_id' => $id)
			);
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred.';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	/* ==========================================================
	 * AUTOMATIC DEADLINE ANNOUNCEMENTS
	 * ----------------------------------------------------------
	 * `grade_submission_deadlines` stays the official source of
	 * deadline information. The announcement is only a published
	 * mirror of it, updated in place instead of duplicated.
	 * ========================================================== */

	function deadline_announcement_title($grading_period){
		return $grading_period.' Grade Submission Deadline';
	}

	function deadline_announcement_message($grading_period, $semester, $academic_year, $deadline){
		return "Faculty members are reminded that {$grading_period} grade submission for {$semester}, AY {$academic_year} will close on "
			.date('F j, Y', strtotime($deadline))." at ".date('g:i A', strtotime($deadline)).".";
	}

	/**
	 * Create or update the automatic announcement linked to one deadline.
	 */
	function sync_deadline_announcement($deadline_row, $force = false){
		if(!is_array($deadline_row) || empty($deadline_row['id'])) return false;

		$id = (int)$deadline_row['id'];
		$period = (string)$deadline_row['grading_period'];
		$sem = (string)$deadline_row['semester'];
		$ay = (string)$deadline_row['academic_year'];
		$dl = (string)$deadline_row['deadline'];

		$title = $this->deadline_announcement_title($period);
		$message = $this->deadline_announcement_message($period, $sem, $ay, $dl);

		$live_status = $this->compute_deadline_status($deadline_row['start_date'], $dl);
		$expired = ($live_status === 'Closed');
		$status = $expired ? 0 : 1;
		$publish_date = date('Y-m-d', strtotime($deadline_row['start_date']));
		$expiration_date = date('Y-m-d', strtotime($dl));
		$archived = $expired ? 1 : 0;

		$title_esc = $this->conn->real_escape_string($title);
		$message_esc = $this->conn->real_escape_string($message);
		$existing = $this->conn->query("SELECT id, title, content, status, archived FROM `announcements` WHERE `source_type` = 'grade_deadline' AND `source_id` = '{$id}' LIMIT 1");

		if($existing && $existing->num_rows > 0){
			$row = $existing->fetch_assoc();
			$unchanged = ((string)$row['title'] === $title && (string)$row['content'] === $message
				&& (int)$row['status'] === $status && (int)$row['archived'] === $archived);
			if($unchanged && !$force){
				return (int)$row['id'];
			}
			$this->conn->query("UPDATE `announcements` SET
					`title` = '{$title_esc}',
					`content` = '{$message_esc}',
					`category` = 'Deadline',
					`audience` = 'Faculty',
					`publish_date` = '{$publish_date}',
					`expiration_date` = '{$expiration_date}',
					`status` = '{$status}',
					`archived` = '{$archived}',
					`date_updated` = NOW()
				WHERE id = '".(int)$row['id']."'");
			return (int)$row['id'];
		}

		$posted_by = (int)$this->settings->userdata('id');
		$this->conn->query("INSERT INTO `announcements`
				(`title`, `content`, `category`, `audience`, `publish_date`, `expiration_date`, `posted_by`, `status`, `source_type`, `source_id`, `archived`, `date_created`)
			VALUES
				('{$title_esc}', '{$message_esc}', 'Deadline', 'Faculty', '{$publish_date}', '{$expiration_date}', '{$posted_by}', '{$status}', 'grade_deadline', '{$id}', '{$archived}', NOW())");
		return (int)$this->conn->insert_id;
	}

	/**
	 * Archive the automatic announcement of a removed deadline.
	 */
	function archive_deadline_announcement($deadline_id, $reason = 'deleted'){
		$deadline_id = (int)$deadline_id;
		if($deadline_id <= 0) return false;
		$qry = $this->conn->query("SELECT id, title FROM `announcements` WHERE `source_type` = 'grade_deadline' AND `source_id` = '{$deadline_id}'");
		if(!$qry || $qry->num_rows <= 0) return false;
		$row = $qry->fetch_assoc();
		$this->conn->query("UPDATE `announcements` SET `status` = 0, `archived` = 1, `date_updated` = NOW() WHERE id = '".(int)$row['id']."'");
		$this->log_system_action(
			'Announcements',
			'Announcement Archived',
			"Automatic deadline announcement \u{201C}{$row['title']}\u{201D} was archived because the grade submission deadline was {$reason}.",
			$row['title'],
			array('related_type' => 'announcement', 'related_id' => $row['id'], 'status' => 'Archived')
		);
		return true;
	}

	/**
	 * Keep automatic announcements aligned with every existing deadline.
	 * Throttled because it is triggered from config.php on page loads.
	 */
	function sync_deadline_announcements($throttle_seconds = 120){
		$now = time();
		if(isset($_SESSION['_dl_announcement_sync']) && ($now - (int)$_SESSION['_dl_announcement_sync']) < $throttle_seconds){
			return true;
		}
		$_SESSION['_dl_announcement_sync'] = $now;

		$qry = $this->conn->query("SELECT * FROM `grade_submission_deadlines` ORDER BY academic_year DESC, semester DESC, FIELD(grading_period,'Prelim','Midterm','Final') LIMIT 24");
		if(!$qry) return false;
		while($row = $qry->fetch_assoc()){
			$this->sync_deadline_announcement($row);
		}
		return true;
	}

	function auto_update_deadline_statuses(){
		$now = date('Y-m-d H:i:s');

		// Detect deadlines that have just lapsed. `closed_notified` guarantees
		// the automatic closing is written to the Activity Logs exactly once
		// (System Activities) instead of on every page load.
		$just_closed = $this->conn->query("SELECT * FROM `grade_submission_deadlines`
			WHERE `status` != 'Closed' AND `closed_notified` = 0 AND `deadline` <= '{$now}' AND `start_date` <= '{$now}'");
		if($just_closed && $just_closed->num_rows > 0){
			while($row = $just_closed->fetch_assoc()){
				$row_id = (int)$row['id'];
				$this->conn->query("UPDATE `grade_submission_deadlines` SET `closed_notified` = 1 WHERE id = '{$row_id}'");
				$this->log_system_action(
					'Grade Submission Deadline',
					'Grade deadline automatically closed',
					"The {$row['grading_period']} grade submission deadline for {$row['semester']}, AY {$row['academic_year']} closed automatically on "
						.date('F j, Y', strtotime($row['deadline']))." at ".date('g:i A', strtotime($row['deadline'])).".",
					$row['academic_year'].' | '.$row['semester'].' | '.$row['grading_period'],
					array('related_type' => 'grade_deadline', 'related_id' => $row_id, 'status' => 'Closed')
				);
				$this->archive_deadline_announcement($row_id, 'automatically closed');
			}
		}

		$this->conn->query("UPDATE `grade_submission_deadlines` SET `status` = 'Closed' WHERE `status` != 'Closed' AND `deadline` <= '{$now}' AND `start_date` <= '{$now}'");
		$this->conn->query("UPDATE `grade_submission_deadlines` SET `status` = 'Open' WHERE `status` = 'Upcoming' AND `start_date` <= '{$now}' AND `deadline` >= '{$now}'");
		$this->conn->query("UPDATE `grade_submission_deadlines` SET `status` = 'Upcoming' WHERE `status` NOT IN ('Upcoming','Open','Closed') AND `start_date` > '{$now}'");

		// Keep the linked automatic announcements aligned with the deadlines
		// (and expire them once the deadline has lapsed).
		$this->sync_deadline_announcements();

		return true;
	}

	function compute_deadline_status($start, $deadline){
		if (!is_string($start) || !is_string($deadline) || trim($start) === '' || trim($deadline) === '') throw new InvalidArgumentException('Invalid stored grading deadline dates.');
		$now = time();
		$start_ts = strtotime($start);
		$deadline_ts = strtotime($deadline);
		if ($start_ts === false || $deadline_ts === false || $deadline_ts <= $start_ts) throw new InvalidArgumentException('Invalid stored grading deadline interval.');
		if ($now < $start_ts) return 'Upcoming';
		if ($now >= $deadline_ts) return 'Closed';
		return 'Open';
	}

	function get_deadline($academic_year, $semester, $grading_period){
		$ay = $this->conn->real_escape_string(trim((string)$academic_year));
		$sem = $this->conn->real_escape_string(trim((string)$semester));
		$pg = $this->conn->real_escape_string(trim((string)$grading_period));
		$q = $this->conn->query("SELECT * FROM `grade_submission_deadlines` WHERE academic_year = '{$ay}' AND semester = '{$sem}' AND grading_period = '{$pg}' LIMIT 1");
		if ($q && $q->num_rows > 0){
			return $q->fetch_assoc();
		}
		return false;
	}

	function evaluateGradingStatus(){
		$this->auto_update_deadline_statuses();
		$acad=$this->conn->query("SELECT school_year,semester FROM acad_info ORDER BY id DESC LIMIT 1")->fetch_assoc();
		$state=array('grading_period'=>null,'deadline_info'=>null,'deadline_status'=>'NotAvailable','submission_allowed'=>false,'deadline_ts'=>null,'periods'=>array());
		if(!$acad) return $state;
		$gr=$this->conn->query("SELECT * FROM grading_restriction ORDER BY id LIMIT 1")->fetch_assoc();
		if(!$gr) return $state;
		$order=array('Prelim','Midterm','Final');
		foreach($order as $index=>$label){
			$field=strtolower($label);
			$dl=$this->get_deadline($acad['school_year'],$acad['semester'],$label);
			$status=$dl ? $this->compute_deadline_status($dl['start_date'],$dl['deadline']) : 'NotAvailable';
			if((int)$gr[$field]===1 && $status==='Closed'){
				$this->conn->query("UPDATE grading_restriction SET `{$field}`=0 WHERE id=".(int)$gr['id']." AND `{$field}`=1");
				$transitioned=$this->conn->affected_rows>0;
				$gr[$field]=0;
				if($transitioned && isset($order[$index+1])){
					$next=$order[$index+1];$next_field=strtolower($next);
					$this->conn->query("UPDATE grading_restriction SET `{$next_field}`=1 WHERE id=".(int)$gr['id']);
					$gr[$next_field]=1;
					$this->log_system_action('Grade Submission Deadline','Next grading period automatically opened',"{$next} automatically opened after {$label} expired for {$acad['school_year']}, {$acad['semester']}.",$next,array('related_type'=>'grading_period','related_id'=>$next,'status'=>'Open'));
				}
			}
			$state['periods'][$label]=array('enabled'=>(int)$gr[$field]===1,'deadline_info'=>$dl ?: null,'deadline_status'=>$status,'submission_allowed'=>(int)$gr[$field]===1 && $status==='Open','deadline_ts'=>$dl ? strtotime($dl['deadline']) : null);
		}
		// Prefer an actually open window; an unrelated upcoming/missing window must not block it.
		foreach(array(true,false) as $openOnly){
			foreach($state['periods'] as $label=>$period){
				if($openOnly ? $period['submission_allowed'] : $period['enabled']){
					$state['grading_period']=$label;
					foreach(array('deadline_info','deadline_status','submission_allowed','deadline_ts') as $key) $state[$key]=$period[$key];
					return $state;
				}
			}
		}
		return $state;
	}

	function save_deadline(){
		if((int)$this->settings->userdata('login_type') !== 1){
			return json_encode(array('status' => 'failed', 'msg' => 'Only the Registrar may manage grade submission deadlines.'));
		}
		foreach (array('academic_year', 'semester', 'start_date', 'deadline') as $field) {
			if (!isset($_POST[$field]) || !is_string($_POST[$field]) || trim($_POST[$field]) === '') {
				return json_encode(array('status' => 'failed', 'msg' => 'Academic year, semester, start date and deadline are required.'));
			}
		}
		$id = $_POST['id'] ?? '';
		if (!is_scalar($id) || ($id !== '' && (!ctype_digit((string)$id) || (int)$id < 1))) {
			return json_encode(array('status' => 'failed', 'msg' => 'Invalid deadline ID.'));
		}
		$academic_year = trim($_POST['academic_year']);
		$semester = trim($_POST['semester']);
		$resp = array();
		$start_date = isset($_POST['start_date']) ? str_replace('T', ' ', $_POST['start_date']) : '';
		$deadline = isset($_POST['deadline']) ? str_replace('T', ' ', $_POST['deadline']) : '';

		if(empty($start_date) || empty($deadline)){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Start date and deadline are required.';
			return json_encode($resp);
		}

		if(strtotime($deadline) === false || strtotime($start_date) === false || strtotime($deadline) <= strtotime($start_date)){
			return json_encode(array('status' => 'failed', 'msg' => 'The deadline must be later than the opening date.'));
		}

		$periods = $_POST['grading_periods'] ?? array();
		if (!is_array($periods)) {
			return json_encode(array('status' => 'failed', 'msg' => 'Invalid grading period list.'));
		}
		foreach ($periods as $period) {
			if (!is_string($period) || !in_array($period, array('Prelim', 'Midterm', 'Final'), true)) {
				return json_encode(array('status' => 'failed', 'msg' => 'Invalid grading period.'));
			}
		}
		$periods = array_values(array_unique($periods));
		if($id!=='' && $id!==null && count($periods)!==1) return json_encode(array('status'=>'failed','msg'=>'Edit one deadline period at a time.'));
		if($id!=='' && $id!==null){
			$existing=$this->conn->query("SELECT academic_year,semester,grading_period FROM grade_submission_deadlines WHERE id=".(int)$id)->fetch_assoc();
			if(!$existing || $existing['academic_year']!==$academic_year || $existing['semester']!==$semester || $existing['grading_period']!==$periods[0]) return json_encode(array('status'=>'failed','msg'=>'Edit the existing deadline in its original academic year, semester and period. Use a new deadline for another period.'));
		}

		if(empty($periods)){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Please select at least one grading period.';
			return json_encode($resp);
		}

		$ay = $this->conn->real_escape_string($academic_year);
		$sem = $this->conn->real_escape_string($semester);
		$sd = $this->conn->real_escape_string($start_date);
		$dl = $this->conn->real_escape_string($deadline);

		$success_count = 0;
		foreach($periods as $period){
			if(!in_array($period, array('Prelim','Midterm','Final'), true)) continue;
			$pg = $this->conn->real_escape_string(trim($period));
			$live_status = $this->compute_deadline_status($start_date, $deadline);
			if(empty($id)){
				$sql = "INSERT INTO `grade_submission_deadlines` (academic_year, semester, grading_period, start_date, deadline, status, closed_notified) VALUES ('{$ay}', '{$sem}', '{$pg}', '{$sd}', '{$dl}', '{$live_status}', 0) ON DUPLICATE KEY UPDATE start_date=VALUES(start_date), deadline=VALUES(deadline), status=VALUES(status), closed_notified=0";
			}else{
				$sql = "UPDATE `grade_submission_deadlines` SET academic_year='{$ay}', semester='{$sem}', grading_period='{$pg}', start_date='{$sd}', deadline='{$dl}', status='{$live_status}', closed_notified=0 WHERE id='".(int)$id."'";
			}
			if($this->conn->query($sql)){
				$success_count++;
				$active=$this->conn->query("SELECT school_year,semester FROM acad_info ORDER BY id DESC LIMIT 1")->fetch_assoc();
				if($active && $active['school_year']===$academic_year && $active['semester']===$semester && $live_status!=='Closed'){
					$field=strtolower($period);
					$this->conn->query("UPDATE grading_restriction SET `{$field}`=1 ORDER BY id LIMIT 1");
				}
			}
		}

		if($success_count > 0){
			$resp['status'] = 'success';
			$resp['msg'] = 'Deadline saved successfully.';
			$resp['grading_restriction']=$this->conn->query("SELECT * FROM grading_restriction ORDER BY id LIMIT 1")->fetch_assoc();

			// Keep the automatic announcement in sync with the official
			// deadline record (update in place, never duplicate).
			$announcement_ids = array();
			foreach($periods as $period){
				$saved_row = $this->get_deadline($academic_year, $semester, $period);
				if($saved_row){
					$announcement_id = $this->sync_deadline_announcement($saved_row, true);
					if($announcement_id){
						$announcement_ids[] = (int)$announcement_id;
					}
				}
			}

			$this->log_action(
				'Grade Submission Deadline',
				empty($id) ? 'Deadline created' : 'Deadline updated',
				(empty($id) ? 'Created' : 'Updated').' the grade submission deadline for '
					.implode(', ', $periods).' ('.$semester.', AY '.$academic_year.'). '
					.'Opens: '.date('F j, Y g:i A', strtotime($start_date)).'; Closes: '.date('F j, Y g:i A', strtotime($deadline)).'.',
				$academic_year.' | '.$semester,
				array(
					'related_type' => 'grade_deadline',
					'related_id' => !empty($id) ? (int)$id : null,
					'status' => 'Saved'
				)
			);

			if(!empty($announcement_ids)){
				$this->log_action(
					'Announcements',
					empty($id) ? 'Deadline announcement created' : 'Deadline announcement updated',
					'The automatic deadline announcement for '.implode(', ', $periods).' ('.$semester.', AY '.$academic_year.') was '
						.(empty($id) ? 'created' : 'updated').' for the Faculty audience.',
					$academic_year.' | '.$semester,
					array('related_type' => 'announcement', 'related_id' => $announcement_ids[0])
				);
			}
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred.';
			$resp['err'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function delete_deadline(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		if((int)$this->settings->userdata('login_type') !== 1){
			return json_encode(array('status' => 'failed', 'msg' => 'Only the Registrar may manage grade submission deadlines.'));
		}
		extract($_POST);
		$resp = array();
		$id = (int)$id;
		$existing = $this->conn->query("SELECT * FROM `grade_submission_deadlines` WHERE id = '{$id}' LIMIT 1");
		$deadline_row = ($existing && $existing->num_rows > 0) ? $existing->fetch_assoc() : null;
		if(!$deadline_row){
			return json_encode(array('status' => 'failed', 'msg' => 'Deadline not found.'));
		}
		$del = $this->conn->query("DELETE FROM `grade_submission_deadlines` WHERE id = '{$id}'");
		if($del){
			$resp['status'] = 'success';
			$resp['msg'] = 'Deadline has been deleted successfully.';
			// The automatic announcement is archived (kept readable) instead
			// of being silently orphaned.
			$this->archive_deadline_announcement($id, 'deleted');
			$this->log_action(
				'Grade Submission Deadline',
				'Deadline deleted',
				'Deleted the '.$deadline_row['grading_period'].' grade submission deadline for '
					.$deadline_row['semester'].', AY '.$deadline_row['academic_year']
					.' (was due '.date('F j, Y g:i A', strtotime($deadline_row['deadline'])).').',
				$deadline_row['academic_year'].' | '.$deadline_row['semester'].' | '.$deadline_row['grading_period'],
				array('related_type' => 'grade_deadline', 'related_id' => $id, 'status' => 'Deleted')
			);
		}else{
			$resp['status'] = 'failed';
			$resp['error'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function submit_for_verification(){
		$resp = array();
		if((int)$this->settings->userdata('type') !== 4){
			return json_encode(array('status' => 'failed', 'msg' => 'Only the assigned Faculty member can submit grades for verification.'));
		}
		$fs_id = isset($_POST['subject_id']) ? (int)$_POST['subject_id'] : 0;
		$user_id = (int)$this->settings->userdata('id');
		$fs_qry = $this->conn->query("SELECT subject_id FROM `faculty_subject` WHERE id = '{$fs_id}' AND faculty_id = '{$user_id}' LIMIT 1");
		$fs = $fs_qry ? $fs_qry->fetch_assoc() : null;
		if(!$fs){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Invalid subject assignment.';
			return json_encode($resp);
		}
		$state = $this->evaluateGradingStatus();
		if(empty($state['submission_allowed']) || empty($state['grading_period'])){
			return json_encode(array('status' => 'failed', 'msg' => 'Grade submission is not currently open.'));
		}
		$period = $this->_grade_period_config($_POST['period'] ?? $state['grading_period']);
		$label=$period ? ($period['label']==='Finals' ? 'Final' : $period['label']) : '';
		if(!$period || empty($state['periods'][$label]['submission_allowed'])) return json_encode(array('status'=>'failed','msg'=>'The selected grading period is closed.'));
		if(!$period) return json_encode(array('status' => 'failed', 'msg' => 'Invalid grading period.'));
		$acad = $this->conn->query("SELECT school_year, semester FROM `acad_info` ORDER BY id DESC LIMIT 1")->fetch_assoc();
		$academic_year = $this->conn->real_escape_string(trim((string)($acad['school_year'] ?? '')));
		$semester = $this->conn->real_escape_string(trim((string)($acad['semester'] ?? '')));
		$subject_id_val = (int)$fs['subject_id'];
		
		$status_field = $period['status'];
		$grade_field = $period['grade'];
		$submitted_by_field = $period['submitted_by'];
		$sql = "UPDATE `subjects_history` sh
			JOIN `subject_for_report` sfr ON sfr.student_id = sh.student_id AND sfr.subject_code = sh.subject_code
				AND sfr.academic_year = sh.academic_year AND sfr.semester = sh.semester
			SET sh.`{$status_field}` = 'submitted', sh.`{$submitted_by_field}` = '{$user_id}', sh.verification_status = 'verified'
			WHERE sh.subject_code = '{$subject_id_val}' AND EXISTS (SELECT 1 FROM faculty_student_subject a WHERE a.faculty_id='{$user_id}' AND a.student_id=sh.student_id AND a.subject_id=sh.subject_code AND a.academic_year=sh.academic_year AND a.semester=sh.semester)
			AND sh.academic_year = '{$academic_year}' AND sh.semester = '{$semester}'
			AND sh.`{$status_field}` = 'pending'
			AND NULLIF(TRIM(sh.`{$grade_field}`), '') IS NOT NULL
			AND sh.`{$grade_field}` REGEXP '^[0-9]+(\\\\.[0-9]+)?$'
			AND (CAST(sh.`{$grade_field}` AS DECIMAL(6,2)) BETWEEN 50 AND 100 OR CAST(sh.`{$grade_field}` AS DECIMAL(6,2)) BETWEEN 1 AND 5)";
		$save = $this->conn->query($sql);
		if($save){
			$resp['status'] = 'success';
			$resp['msg'] = $this->conn->affected_rows > 0
				? $period['label'].' grades submitted for verification successfully.'
				: 'No new valid '.$period['label'].' grades were available to submit.';
			$this->log_action('Grade Verification', 'Submitted '.$period['label'].' grades for verification', "Subject ID: {$subject_id_val}, AY: {$academic_year}, Semester: {$semester}");
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred.';
			$resp['err'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function _release_approved_periods($ids){
		$ids = array_values(array_unique(array_filter(array_map('intval',$ids))));
		if(!$ids) return;
		$user_id = (int)$this->settings->userdata('id');
		$q = $this->conn->query("SELECT * FROM subjects_history WHERE id IN (".implode(',',$ids).") AND prelim_verification_status='verified' AND midterm_verification_status='verified' AND finals_verification_status='verified' AND final_approval_status='pending'");
		while($row=$q->fetch_assoc()){
			$grade=$this->_calculated_final_grade($row['prelim_grade'],$row['midterm_grade'],$row['initial_grade']);
			if($grade===null) continue;
			$passed=(float)$grade<=5 ? (float)$grade<=3 : (float)$grade>=75;
			$remarks=$passed ? 'Passed' : 'Failed';
			$this->conn->query("UPDATE subjects_history SET final_grade_1='{$grade}',remarks='{$remarks}',final_approval_status='approved',verification_status='approved',final_approved_by='{$user_id}',final_approved_at=NOW() WHERE id=".(int)$row['id']." AND prelim_verification_status='verified' AND midterm_verification_status='verified' AND finals_verification_status='verified' AND final_approval_status='pending'");
		}
	}

	function approve_grade($id, $action, $remarks = '') {
    $id = (int)$id;
    $action = strtolower(trim($action));
    $remarks = trim($remarks);
    
    // Authorization: allow Registrar (1) and Enrollment Coordinator (2)
    $userType = (int)$this->settings->userdata('type');
    if (!in_array($userType, array(1, 2), true)) {
        return json_encode(array('status' => 'failed', 'msg' => 'Your session is not authorized to approve/disapprove grades.'));
    }
    
    // Validate action
    if ($action !== 'approve' && $action !== 'disapprove') {
        return json_encode(array('status' => 'failed', 'msg' => 'Invalid action specified.'));
    }
    
    // Get the academic history record
    $qry = $this->conn->query("SELECT * FROM `academic_history` where id = '{$id}' LIMIT 1");
    if (!$qry || $qry->num_rows <= 0) {
        return json_encode(array('status' => 'failed', 'msg' => 'Grade record not found.'));
    }
    $res = $qry->fetch_array();
    
    // Determine the status based on action
    $status = ($action === 'disapprove') ? 'disapproved' : 'approved';
    
    // Update the subjects_history record
    if ($status === 'disapproved') {
        // For disapproval, update final_approval_status and remarks
        $update = $this->conn->query("UPDATE `subjects_history` SET 
            final_approval_status = 'disapproved', 
            remarks = CASE WHEN TRIM(remarks) = '' THEN '{$this->conn->real_escape_string($remarks)}' ELSE CONCAT(TRIM(remarks), ' | ', '{$this->conn->real_escape_string($remarks)}') 
            WHERE student_id = '{$res['student_id']}' AND subject_code = '{$res['subject_code']}' AND academic_year = '{$res['school_year']}' AND semester = '{$res['semester']}' LIMIT 1");
    } else {
        // For approval, just update the status
        $update = $this->conn->query("UPDATE `subjects_history` SET final_approval_status = 'approved' WHERE student_id = '{$res['student_id']}' AND subject_code = '{$res['subject_code']}' AND academic_year = '{$res['school_year']}' AND semester = '{$res['semester']}' LIMIT 1");
    }
    
    if ($update) {
        // Log the action
        $student_name = $res['student_name'] ?? 'N/A';
        $this->log_action(
            'Grade Approval',
            "{$action} grade for {$student_name}",
            "{$action} the grade of {$student_name} for {$res['school_year']} | {$res['semester']}",
            $id,
            array('related_type' => 'academic_history', 'related_id' => $id)
        );
        
        $resp = array('status' => 'success', 'msg' => "Grade {$action}d successfully", 'status_value' => $status);
        if (!empty($remarks)) {
            $resp['remarks'] = $remarks;
        }
        return json_encode($resp);
    } else {
        return json_encode(array('status' => 'failed', 'msg' => 'Failed to update grade status. ' . $this->conn->error));
}
	}
	function _verify_period_grade($id, $period) {
		$id = (int)$id;
		$row = $this->conn->query("SELECT * FROM subjects_history WHERE id = '$id' LIMIT 1")->fetch_assoc();
		if(!$row) return json_encode(array('status' => 'failed', 'msg' => 'Grade record not found.'));
		
		$status_field = $period['status'];
		$save = $this->conn->query("UPDATE \`subjects_history\` SET \`{$status_field}\` = 'verified', verification_status = 'verified' WHERE id = '$id' AND \`{$status_field}\` = 'submitted'");
		if(!$save) return json_encode(array('status' => 'failed', 'msg' => 'An error occurred.', 'err' => $this->conn->error));
		if($this->conn->affected_rows === 0){
			$current=$this->conn->query("SELECT \`{$status_field}\` FROM subjects_history WHERE id='$id'")->fetch_assoc();
			return ($current[$status_field] ?? '') === 'verified'
				? json_encode(array('status'=>'success','msg'=>$period['label'].' grade is already verified.'))
				: json_encode(array('status'=>'failed','msg'=>'This grading period changed. Reopen the grade record.'));
		}
		$this->_release_approved_periods(array($id));
		$this->log_action('Grade Verification', 'Approved '.$period['label'].' grade', "subjects_history ID: $id, Student: ".$row['student_id'].", Subject: ".$row['subject_code'].", Period: ".$period['label'].", AY: ".$row['academic_year'].", Semester: ".$row['semester']."");
		$this->notify_faculty_grade_approval($id, $period['label'].' grade was verified by the Registrar');
		return json_encode(array('status' => 'success', 'msg' => $period['label'].' grade has been verified.'));
	}

	function approve_subject(){
		if (($error = $this->request_error(array('subject_code', 'faculty_id', 'academic_year', 'semester'))) !== null) return $error;
		if((int)$this->settings->userdata('type') !== 1){
			return json_encode(array('status' => 'failed', 'msg' => 'Only the Registrar can verify grades.'));
		}
		$subject_code = isset($_POST['subject_code']) ? (int)$_POST['subject_code'] : 0;
		$faculty_id = (int)($_POST['faculty_id'] ?? 0);
		$academic_year = trim((string)($_POST['academic_year'] ?? ''));
		$semester = trim((string)($_POST['semester'] ?? ''));
		$period = $this->_grade_period_config($_POST['period'] ?? '');
		if($subject_code <= 0 || $faculty_id <= 0 || $academic_year === '' || $semester === '' || !$period){
			return json_encode(array('status' => 'failed', 'msg' => 'Invalid subject verification request.'));
		}
		$status_field = $period['status'];
		$grade_field = $period['grade'];
		$ay = $this->conn->real_escape_string($academic_year);
		$sem = $this->conn->real_escape_string($semester);
		$sql = "UPDATE `subjects_history` sh
			JOIN `subject_for_report` sfr ON sfr.student_id = sh.student_id AND sfr.subject_code = sh.subject_code
				AND sfr.academic_year = sh.academic_year AND sfr.semester = sh.semester
			SET sh.`{$status_field}` = 'verified', sh.verification_status = 'verified'
			WHERE sh.`{$period['submitted_by']}` = '{$faculty_id}' AND sh.subject_code = '{$subject_code}'
			AND sh.academic_year = '{$ay}' AND sh.semester = '{$sem}' AND sh.`{$status_field}` = 'submitted'
			AND sh.`{$grade_field}` REGEXP '^[0-9]+(\\\\.[0-9]+)?$'
			AND (CAST(sh.`{$grade_field}` AS DECIMAL(6,2)) BETWEEN 50 AND 100 OR CAST(sh.`{$grade_field}` AS DECIMAL(6,2)) BETWEEN 1 AND 5)";
		$approval_ids=array();
		$approval_rows=$this->conn->query("SELECT id FROM subjects_history WHERE subject_code={$subject_code} AND academic_year='{$ay}' AND semester='{$sem}' AND `{$period['submitted_by']}`={$faculty_id} AND `{$status_field}`='submitted'");
		while($r=$approval_rows->fetch_assoc()) $approval_ids[]=(int)$r['id'];
		$save = $this->conn->query($sql);
		if($save) $this->_release_approved_periods($approval_ids);
		if(!$save) return json_encode(array('status' => 'failed', 'msg' => 'An error occurred.', 'err' => $this->conn->error));
		$this->log_action('Grade Verification', 'Verified subject '.$period['label'].' grades', "Subject: {$subject_code}, Faculty: {$faculty_id}, AY: {$ay}, Semester: {$sem}");
		return json_encode(array('status' => 'success', 'msg' => 'Submitted '.$period['label'].' grades for this subject have been verified.'));
	}

	function approve_all_grades(){
		if((int)$this->settings->userdata('type') !== 1){
			return json_encode(array('status' => 'failed', 'msg' => 'Only the Registrar can verify grades.'));
		}
		$sql = "UPDATE `subjects_history` SET
			prelim_verification_status = IF(prelim_verification_status = 'submitted' AND prelim_grade REGEXP '^[0-9]+(\\\\.[0-9]+)?$' AND (CAST(prelim_grade AS DECIMAL(6,2)) BETWEEN 50 AND 100 OR CAST(prelim_grade AS DECIMAL(6,2)) BETWEEN 1 AND 5), 'verified', prelim_verification_status),
			midterm_verification_status = IF(midterm_verification_status = 'submitted' AND midterm_grade REGEXP '^[0-9]+(\\\\.[0-9]+)?$' AND (CAST(midterm_grade AS DECIMAL(6,2)) BETWEEN 50 AND 100 OR CAST(midterm_grade AS DECIMAL(6,2)) BETWEEN 1 AND 5), 'verified', midterm_verification_status),
			finals_verification_status = IF(finals_verification_status = 'submitted' AND initial_grade REGEXP '^[0-9]+(\\\\.[0-9]+)?$' AND (CAST(initial_grade AS DECIMAL(6,2)) BETWEEN 50 AND 100 OR CAST(initial_grade AS DECIMAL(6,2)) BETWEEN 1 AND 5), 'verified', finals_verification_status),
			verification_status = 'verified'
			WHERE prelim_verification_status = 'submitted' OR midterm_verification_status = 'submitted' OR finals_verification_status = 'submitted'";
		$approval_ids=array();
		$approval_rows=$this->conn->query("SELECT id FROM subjects_history WHERE prelim_verification_status='submitted' OR midterm_verification_status='submitted' OR finals_verification_status='submitted'");
		while($r=$approval_rows->fetch_assoc()) $approval_ids[]=(int)$r['id'];
		$save = $this->conn->query($sql);
		if($save) $this->_release_approved_periods($approval_ids);
		if(!$save) return json_encode(array('status' => 'failed', 'msg' => 'An error occurred.', 'err' => $this->conn->error));
		$this->log_action('Grade Verification', 'Verified all submitted grading periods', 'All submitted period grades');
		return json_encode(array('status' => 'success', 'msg' => 'All valid submitted grading-period grades have been verified.'));
	}

	function final_approve_grade(){
		return json_encode(array('status'=>'failed','msg'=>'Approve the submitted Prelim, Midterm or Final period instead. Calculated Final Grade has no separate approval step.'));
	}

	function save_grade_act(){
		$resp = array();
		if(!isset($_POST['id']) || !is_numeric($_POST['id']) || (int)$_POST['id'] <= 0){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Invalid grading restriction record.';
			return json_encode($resp);
		}
		if($this->settings->userdata('type') != 1){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Access denied. Only the Registrar can manage grade restrictions.';
			return json_encode($resp);
		}
		$id = (int)$_POST['id'];
		$changes=array();
		$acad=$this->conn->query("SELECT school_year,semester FROM acad_info ORDER BY id DESC LIMIT 1")->fetch_assoc();
		foreach(array('prelim'=>'Prelim','midterm'=>'Midterm','final'=>'Final') as $field=>$label){
			if(!array_key_exists($field,$_POST)) continue;
			if(!is_scalar($_POST[$field]) || !in_array((string)$_POST[$field],array('0','1'),true)) return json_encode(array('status'=>'failed','msg'=>'Invalid period state.'));
			$value=(int)$_POST[$field];
			$dl=$this->get_deadline($acad['school_year'],$acad['semester'],$label);
			if($value===1 && $dl && $this->compute_deadline_status($dl['start_date'],$dl['deadline'])==='Closed') return json_encode(array('status'=>'failed','msg'=>'Set a new valid '.$label.' deadline before reopening this expired period.'));
			$changes[]="`{$field}`={$value}";
		}
		if(!$changes) return json_encode(array('status'=>'failed','msg'=>'No grading period supplied.'));
		$sql="UPDATE grading_restriction SET ".implode(',',$changes)." WHERE id={$id}";
		$save = $this->conn->query($sql);
		if($save){
			$resp['status'] = 'success';
			$resp['msg'] = 'Grade restriction saved successfully.';
			$resp['grading_restriction']=$this->conn->query("SELECT * FROM grading_restriction ORDER BY id LIMIT 1")->fetch_assoc();
			$this->log_action('Grade Restriction', 'Updated grading restriction', "ID: {$id}, ".implode(', ',$changes));
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred.';
			$resp['err'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function save_acad_info(){
		if (($error = $this->request_error(array('school_year', 'semester'))) !== null) return $error;
		extract($_POST);
		$resp = array();
		$allowed_fields = array('school_year', 'semester');

		// Detect whether this save creates or activates a genuinely NEW academic year
		$is_new_ay = false;
		$new_ay = isset($school_year) ? trim($school_year) : '';
		if(empty($id)){
			$is_new_ay = true;
		} else {
			$id = (int)$id;
			$old = $this->conn->query("SELECT school_year FROM `acad_info` WHERE id = '{$id}' LIMIT 1")->fetch_assoc();
			if(!$old || trim($old['school_year']) !== $new_ay){
				$is_new_ay = true;
			}
		}

		$data = "";
		foreach($_POST as $k => $v){
			if(in_array($k, $allowed_fields)){
				if(!is_numeric($v))
					$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=",";
				$data .= " `{$k}`='{$v}' ";
			}
		}
		if(empty($id)){
			$sql = "INSERT INTO `acad_info` set {$data}";
		}else{
			$sql = "UPDATE `acad_info` set {$data} where id = '{$id}'";
		}
		// Capture the academic period that is active BEFORE this save so the
		// Activity Logs can describe the transition (year -> year, sem -> sem).
		$previous_period = $this->conn->query("SELECT `school_year`, `semester` FROM `acad_info` ORDER BY id DESC LIMIT 1");
		$previous_row = ($previous_period && $previous_period->num_rows > 0) ? $previous_period->fetch_assoc() : array();
		$previous_ay = isset($previous_row['school_year']) ? trim((string)$previous_row['school_year']) : '';
		$previous_sem = isset($previous_row['semester']) ? trim((string)$previous_row['semester']) : '';
		$save = $this->conn->query($sql);
		if($save){
			$resp['status'] = 'success';
			$resp['msg'] = 'Academic information saved successfully.';

			// Record the academic period change in the Activity Logs. The
			// previous values are read before the save so the description
			// can show the actual transition.
			$new_sem = isset($_POST['semester']) ? trim((string)$_POST['semester']) : $previous_sem;
			if($previous_ay !== '' && $previous_ay !== $new_ay){
				$this->log_action(
					'Academic Settings',
					'Academic year changed',
					'Changed the active academic year from '.$previous_ay.' to '.$new_ay.'.',
					$new_ay,
					array('related_type' => 'academic_year', 'related_id' => $new_ay, 'status' => $new_ay)
				);
			} elseif(empty($id) && $new_ay !== ''){
				$this->log_action(
					'Academic Settings',
					'Academic year created',
					'Created the academic year '.$new_ay.' ('.$new_sem.').',
					$new_ay,
					array('related_type' => 'academic_year', 'related_id' => $new_ay, 'status' => $new_ay)
				);
			}
			if($previous_sem !== '' && $new_sem !== '' && $previous_sem !== $new_sem){
				$this->log_action(
					'Academic Settings',
					'Semester changed',
					'Changed the active semester from '.$previous_sem.' to '.$new_sem.' for AY '.$new_ay.'.',
					$new_sem,
					array('related_type' => 'semester', 'related_id' => $new_sem, 'status' => $new_sem)
				);
			}

			if($is_new_ay){
				$this->conn->query("UPDATE `grading_restriction` SET `prelim` = 1, `midterm` = 0, `final` = 0, `finalgrade` = 0");
				$this->log_action('Academic Info', 'New academic year activated - grading initialized to Prelim', "AY: {$new_ay}");
			}
			$this->settings->set_flashdata('success',$resp['msg']);
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred.';
			$resp['err'] = $this->conn->error."[{$sql}]";
		}
		return json_encode($resp);
	}

	function save_academic_year_personnel(){
		if (($error = $this->request_error(array('academic_year', 'semester'))) !== null) return $error;
		extract($_POST);
		$resp = array();
		$fields = array('academic_year', 'semester', 'enrollment_coordinator_id', 'records_staff_id', 'enrollment_coordinator_designation', 'records_staff_designation');
		$data = "";
		foreach($fields as $k){
			if(isset($_POST[$k]) && $_POST[$k] !== ''){
				$v = $_POST[$k];
				if(!is_numeric($v))
					$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=",";
				$data .= " `{$k}`='{$v}' ";
			}
		}
		// Retain retired columns for history; new rows must not inherit the old designation default.
		$sql = "INSERT INTO `academic_year_personnel` SET {$data}, scholarship_coordinator_designation = NULL ON DUPLICATE KEY UPDATE enrollment_coordinator_id = VALUES(enrollment_coordinator_id), enrollment_coordinator_designation = VALUES(enrollment_coordinator_designation), records_staff_id = VALUES(records_staff_id), records_staff_designation = VALUES(records_staff_designation)";
		$save = $this->conn->query($sql);
		if($save){
			$resp['status'] = 'success';
			$resp['msg'] = 'Personnel assignments saved successfully.';
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred.';
			$resp['err'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function get_semesters_for_enrollment(){
		$resp = array('status' => 'success', 'data' => array());
		$qry = $this->conn->query("SELECT semester FROM `semester` WHERE id != 3 ORDER BY id");
		while($row = $qry->fetch_assoc()){
			$resp['data'][] = array('semester' => $row['semester']);
		}
		return json_encode($resp);
	}

	/**
	 * Public, read-only curriculum preview used by the new-student form.
	 * Section is intentionally not involved: it is assigned by staff later.
	 */
	function get_new_student_subjects(){
		if (($error = $this->request_error(array(), array(), $_GET)) !== null) return $error;
		$course = trim((string)($_GET['course'] ?? ''));
		$year = trim((string)($_GET['year'] ?? ''));
		$semester = trim((string)($_GET['semester'] ?? ''));
		if($course === '' || $year === '' || $semester === ''){
			return json_encode(array('status' => 'failed', 'msg' => 'Course, year level, and semester are required.'));
		}

		$courseEsc = $this->conn->real_escape_string($course);
		$yearEsc = $this->conn->real_escape_string($year);
		$semesterEsc = $this->conn->real_escape_string($semester);
		$courseRow = $this->conn->query("SELECT id FROM `course_list` WHERE name = '{$courseEsc}' AND delete_flag = 0 AND status = 1 LIMIT 1");
		$yearRow = $this->conn->query("SELECT id, alt FROM `year_level` WHERE `year` = '{$yearEsc}' AND delete_flag = 0 LIMIT 1");
		$courseData = $courseRow ? $courseRow->fetch_assoc() : null;
		$yearData = $yearRow ? $yearRow->fetch_assoc() : null;
		if(!$courseData || !$yearData){
			return json_encode(array('status' => 'failed', 'msg' => 'The selected course or year level is not available.'));
		}

		// Automatic loading is intentionally limited to new first-year applicants.
		if((int)$yearData['alt'] !== 1){
			return json_encode(array('status' => 'success', 'automatic' => false, 'data' => array(), 'total_units' => 0));
		}

		$subjects = array();
		$totalUnits = 0;
		$qry = $this->conn->query("SELECT id, code, title, unit, prerequisite FROM `subject_list`
			WHERE course_id = '".(int)$courseData['id']."' AND year_level = '{$yearEsc}'
			AND semester = '{$semesterEsc}' AND status = 1 ORDER BY id");
		if(!$qry){
			return json_encode(array('status' => 'failed', 'msg' => 'The curriculum could not be loaded.'));
		}
		while($row = $qry->fetch_assoc()){
			$row['id'] = (int)$row['id'];
			$row['unit'] = (int)$row['unit'];
			$totalUnits += $row['unit'];
			$subjects[] = $row;
		}
		return json_encode(array('status' => 'success', 'automatic' => true, 'data' => $subjects, 'total_units' => $totalUnits));
	}

	/* ==========================================================
	 * REQUIREMENTS
	 * ----------------------------------------------------------
	 * Owned by the Registrar and Enrollment Coordinator.
	 * Transferee documents may be VIEWED by the Evaluator but
	 * only staff roles 1 & 2 can manage, verify or delete them.
	 * ========================================================== */

	function requirement_allowed_extensions(){
		return array('pdf','doc','docx','xls','xlsx','jpg','jpeg','png','gif','zip','rar','txt','rtf','ppt','pptx');
	}

	function requirement_upload_dir(){
		$dir = base_app.'uploads'.DIRECTORY_SEPARATOR.'requirements';
		if (!is_dir($dir)) {
			if (!is_writable(dirname($dir)) || !mkdir($dir, 0777, true)) throw new RuntimeException('Unable to create requirement upload directory.');
		}
		if (!is_writable($dir)) throw new RuntimeException('Requirement upload directory is not writable.');
		return $dir.DIRECTORY_SEPARATOR;
	}

	function save_transferee_grade(){
		if (($error = $this->request_error(array('student_id', 'subject_id'))) !== null) return $error;
		$fail=function($message){return json_encode(array('status'=>'failed','msg'=>$message));};
		if((int)$this->settings->userdata('type')!==3 || (int)$this->settings->userdata('login_type')!==3 || !(int)$this->settings->userdata('id')) return $fail('Access denied.');
		foreach(array('student_id','subject_id','id','final_grade','credit_status','token') as $field) if(isset($_POST[$field]) && !is_scalar($_POST[$field])) return $fail('Invalid grade request.');
		if(empty($_SESSION['transferee_grade_token']) || !hash_equals($_SESSION['transferee_grade_token'],(string)($_POST['token'] ?? ''))) return $fail('Reopen the transferee grade form and try again.');
		$studentId=(int)($_POST['student_id'] ?? 0);$subjectId=(int)($_POST['subject_id'] ?? 0);$id=(int)($_POST['id'] ?? 0);
		$grade=trim((string)($_POST['final_grade'] ?? ''));$status=(string)($_POST['credit_status'] ?? '');
		if(!preg_match('/^\d{2,3}(?:\.\d{1,2})?$/D',$grade) || !$this->_valid_period_grade($grade)) return $fail('Enter a grade from 50 to 100, with at most two decimal places.');
		if(!in_array($status,array('Pending','Credited','Not Credited'),true)) return $fail('Invalid credit status.');
		if($status==='Credited' && (float)$grade<75) return $fail('Only a passing grade (75 or higher) can be credited.');
		$this->conn->begin_transaction();
		try {
			$student=$this->conn->query("SELECT id,student_type,course FROM student_list WHERE id={$studentId} AND delete_flag=0 FOR UPDATE")->fetch_assoc();
			if(!$student || $student['student_type']!=='transferee') throw new InvalidArgumentException('Only transferee evaluation grades may be edited.');
			$stmt=$this->conn->prepare('SELECT s.id FROM subject_list s JOIN course_list c ON c.id=s.course_id WHERE s.id=? AND c.name=?');
			$stmt->bind_param('is',$subjectId,$student['course']);$stmt->execute();
			if(!$stmt->get_result()->fetch_assoc()) throw new InvalidArgumentException('Select an equivalent subject in this studentâ€™s curriculum.');
			$before=null;
			if($id){$before=$this->conn->query("SELECT * FROM credited_units WHERE id={$id} AND student_id={$studentId} FOR UPDATE")->fetch_assoc();if(!$before) throw new InvalidArgumentException('Transferred credit record not found for this student.');}
			if($this->conn->query("SELECT id FROM credited_units WHERE student_id={$studentId} AND subject_id={$subjectId} AND id<>{$id} LIMIT 1")->num_rows) throw new InvalidArgumentException('This equivalent subject already has a transferred record. Edit that record instead.');
			$uid=(int)$this->settings->userdata('id');
			if($id){$stmt=$this->conn->prepare('UPDATE credited_units SET subject_id=?,final_grade=?,credit_status=?,updated_by=?,updated_at=NOW() WHERE id=? AND student_id=?');$stmt->bind_param('issiii',$subjectId,$grade,$status,$uid,$id,$studentId);}
			else{$stmt=$this->conn->prepare('INSERT INTO credited_units (student_id,subject_id,final_grade,credit_status,updated_by,updated_at) VALUES (?,?,?,?,?,NOW())');$stmt->bind_param('iissi',$studentId,$subjectId,$grade,$status,$uid);}
			$stmt->execute();if(!$id)$id=(int)$this->conn->insert_id;
			$this->log_action('Evaluation','Transferred grade saved',json_encode(array('student_id'=>$studentId,'before'=>$before,'after'=>array('subject_id'=>$subjectId,'final_grade'=>$grade,'credit_status'=>$status))), 'Student #'.$studentId, array('related_type'=>'credited_unit','related_id'=>$id,'status'=>$status));
			$this->conn->commit();return json_encode(array('status'=>'success','msg'=>'Transferred grade saved.'));
		} catch(Throwable $error){$this->conn->rollback();if($error instanceof InvalidArgumentException)return $fail($error->getMessage());error_log('Transferred grade save: '.$error->getMessage());return $fail('Unable to save the transferred grade.');}
	}

	function sync_requirement_deadline_announcement($requirement_type_id, $publish){
		$requirement_type_id = (int)$requirement_type_id;
		$q = $this->conn->query("SELECT * FROM requirement_types WHERE id='{$requirement_type_id}' LIMIT 1");
		$row = $q ? $q->fetch_assoc() : null;
		$existing = $this->conn->query("SELECT id FROM announcements WHERE source_type='requirement_deadline' AND source_id='{$requirement_type_id}' LIMIT 1");
		$announcement_id = ($existing && $existing->num_rows) ? (int)$existing->fetch_assoc()['id'] : 0;
		if(!$row || !$publish || empty($row['deadline']) || !empty($row['delete_flag'])){
			if($announcement_id) $this->conn->query("UPDATE announcements SET status=0,archived=1,date_updated=NOW() WHERE id='{$announcement_id}'");
			return $announcement_id;
		}
		$title = $row['name'].' Submission Deadline';
		$message = "Students are reminded to submit {$row['name']} on or before ".date('F j, Y', strtotime($row['deadline'])).'.';
		$title_esc=$this->conn->real_escape_string($title);$message_esc=$this->conn->real_escape_string($message);$date=$this->conn->real_escape_string($row['deadline']);
		$status = strtotime($row['deadline'].' 23:59:59') >= time() ? 1 : 0;$archived=$status?0:1;
		if($announcement_id){
			$this->conn->query("UPDATE announcements SET title='{$title_esc}',content='{$message_esc}',category='Requirements',audience='Students',expiration_date='{$date}',status='{$status}',archived='{$archived}',date_updated=NOW() WHERE id='{$announcement_id}'");
		}else{
			$uid=(int)$this->settings->userdata('id');
			$this->conn->query("INSERT INTO announcements SET title='{$title_esc}',content='{$message_esc}',category='Requirements',audience='Students',publish_date=CURDATE(),expiration_date='{$date}',posted_by='{$uid}',status='{$status}',source_type='requirement_deadline',source_id='{$requirement_type_id}',archived='{$archived}'");
			$announcement_id=(int)$this->conn->insert_id;
		}
		return $announcement_id;
	}

	function save_requirement_type(){
		if (($error = $this->request_error(array('name'))) !== null) return $error;
		$resp = array();
		// Only the Registrar and Enrollment Coordinator manage requirement types.
		if(!in_array((int)$this->settings->userdata('login_type'), array(1,2), true)){
			return json_encode(array('status' => 'failed', 'msg' => 'You are not allowed to manage requirement types.'));
		}
		$id = (int)($_POST['id'] ?? 0);
		$name = trim((string)($_POST['name'] ?? ''));
		if($name === ''){
			return json_encode(array('status' => 'failed', 'msg' => 'Requirement name is required.'));
		}
		$esc = function($value){ return $this->conn->real_escape_string((string)$value); };
		$applicable = (string)($_POST['applicable_student_type'] ?? 'All Students');
		if(!in_array($applicable, array('All Students','New Students','Regular Students','Transferees','Returning Students'), true)) $applicable = 'All Students';
		$semester_value = (string)($_POST['semester'] ?? '');
		if(!in_array($semester_value, array('','First Semester','Second Semester','Summer'), true)) $semester_value = '';
		$data = " name = '".$esc($name)."' ";
		$data .= " , description = '".$esc((string)($_POST['description'] ?? ''))."' ";
		$data .= " , applicable_student_type = '".$esc($applicable)."' ";
		$data .= " , is_required = '".(isset($_POST['is_required']) ? (int)$_POST['is_required'] : 1)."' ";
		$data .= " , academic_year_id = '".$esc((string)($_POST['academic_year_id'] ?? ''))."' ";
		$data .= " , semester = '".$esc($semester_value)."' ";
		$deadline = (string)($_POST['deadline'] ?? '');
		if($deadline !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) return json_encode(array('status'=>'failed','msg'=>'Invalid requirement deadline.'));
		$data .= " , deadline = ".($deadline !== '' ? "'".$esc($deadline)."'" : "NULL")." ";
		$data .= " , status = '".(isset($_POST['status']) ? (int)$_POST['status'] : 1)."' ";
		if($id > 0){
			$qry = $this->conn->query("UPDATE `requirement_types` SET {$data} WHERE id = '{$id}'");
			if($qry){
				$resp['status'] = 'success';
				$resp['msg'] = 'Requirement type successfully updated.';
				$this->settings->set_flashdata('success', $resp['msg']);
				$this->log_action('Requirements', 'Requirement type updated',
					"Updated the requirement type '{$name}'.", $name,
					array('related_type' => 'requirement_type', 'related_id' => $id, 'status' => 'Updated'));
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = 'An error occurred while updating the requirement type.';
				$resp['err'] = $this->conn->error;
			}
		}else{
			$qry = $this->conn->query("INSERT INTO `requirement_types` SET {$data}, created_by = '".(int)$this->settings->userdata('id')."'");
			if($qry){
				$id = $this->conn->insert_id;
				$resp['status'] = 'success';
				$resp['msg'] = 'Requirement type successfully saved.';
				$this->settings->set_flashdata('success', $resp['msg']);
				$this->log_action('Requirements', 'Requirement type created',
					"Created the requirement type '{$name}'.", $name,
					array('related_type' => 'requirement_type', 'related_id' => $id, 'status' => 'Created'));
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = 'An error occurred while saving the requirement type.';
				$resp['err'] = $this->conn->error;
			}
		}
		if(($resp['status'] ?? '') === 'success' && (int)$this->settings->userdata('login_type') === 1){
			$this->sync_requirement_deadline_announcement($id, !empty($_POST['publish_deadline_announcement']));
		}
		return json_encode($resp);
	}

	function delete_student_progression(){
		if((int)$this->settings->userdata('type') !== 1){ return json_encode(array('status'=>'failed','msg'=>'Only the Registrar can delete a progression record.')); }
		$id = (int)($_POST['id'] ?? 0);
		if($id <= 0) return json_encode(array('status'=>'failed','msg'=>'Invalid progression record.'));
		$row = $this->conn->query("SELECT sp.id, sp.processed, sp.academic_year, CONCAT(st.lastname, ', ', st.firstname) AS student_name FROM student_progression sp INNER JOIN student_list st ON st.id=sp.student_id WHERE sp.id='{$id}' LIMIT 1");
		$record = $row ? $row->fetch_assoc() : null;
		if(!$record) return json_encode(array('status'=>'failed','msg'=>'The progression record was not found.'));
		if((int)$record['processed'] === 1) return json_encode(array('status'=>'failed','msg'=>'Applied progression records cannot be deleted because their academic history must be preserved.'));
		if(!$this->conn->query("DELETE FROM student_progression WHERE id='{$id}' AND processed=0")) return json_encode(array('status'=>'failed','msg'=>'The progression record could not be deleted.'));
		$this->log_action('Student Promotion','Progression record deleted','Deleted the unprocessed progression record for '.$record['student_name'].' (AY '.$record['academic_year'].').',$record['student_name'],array('related_type'=>'student_progression','related_id'=>$id,'status'=>'Deleted'));
		return json_encode(array('status'=>'success','msg'=>'The unprocessed progression record was deleted.'));
	}

	function delete_requirement_type(){
		$resp = array();
		if(!in_array((int)$this->settings->userdata('login_type'), array(1,2), true)){
			return json_encode(array('status' => 'failed', 'msg' => 'You are not allowed to delete requirement types.'));
		}
		$id = (int)($_POST['id'] ?? 0);
		$row = $this->conn->query("SELECT name FROM `requirement_types` WHERE id = '{$id}'")->fetch_array();
		if(!$row){
			return json_encode(array('status' => 'failed', 'msg' => 'Requirement type not found.'));
		}
		$name = $row['name'];
		// Safer deletion: archive (soft delete) when the type is already referenced.
		$refs = (int)$this->conn->query("SELECT COUNT(*) c FROM `student_requirements` WHERE requirement_type_id = '{$id}'")->fetch_array()['c'];
		if($refs > 0){
			$qry = $this->conn->query("UPDATE `requirement_types` SET delete_flag = 1, status = 0 WHERE id = '{$id}'");
			$action = 'Requirement type archived';
			$desc = "Archived the requirement type '{$name}' because it already has student submissions.";
			$msg = 'Requirement type was archived because it is already in use.';
		}else{
			$qry = $this->conn->query("DELETE FROM `requirement_types` WHERE id = '{$id}'");
			$action = 'Requirement type deleted';
			$desc = "Deleted the requirement type '{$name}'.";
			$msg = 'Requirement type successfully deleted.';
		}
		if($qry){
			$this->sync_requirement_deadline_announcement($id, false);
			$resp['status'] = 'success';
			$resp['msg'] = $msg;
			$this->settings->set_flashdata('success', $msg);
			$this->log_action('Requirements', $action, $desc, $name,
				array('related_type' => 'requirement_type', 'related_id' => $id, 'status' => $refs > 0 ? 'Archived' : 'Deleted'));
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred while deleting the requirement type.';
			$resp['err'] = $this->conn->error;
		}
		return json_encode($resp);
	}


	function save_student_requirement_checklist(){
		if (($error = $this->request_error()) !== null) return $error;
		if (($error = $this->upload_error('file')) !== null) return json_encode(array('status'=>'failed','msg'=>$error));
		if(!in_array((int)$this->settings->userdata('type'), [1,2], true) || (int)$this->settings->userdata('login_type') !== (int)$this->settings->userdata('type')){
			return json_encode(array('status'=>'failed','msg'=>'Access denied.'));
		}
		if(empty($_SESSION['student_requirements_token']) || !hash_equals($_SESSION['student_requirements_token'], (string)($_POST['token'] ?? ''))){
			return json_encode(array('status'=>'failed','msg'=>'Please reopen the requirement form and try again.'));
		}
		require_once(__DIR__.'/StudentRequirements.php');
		$service = new StudentRequirements($this->conn);
		$studentId = (int)($_POST['student_id'] ?? 0);
		$typeId = (int)($_POST['requirement_type_id'] ?? 0);
		$batch = str_replace(' ', '', trim((string)($_POST['batch'] ?? '')));
		try { $service->validate($batch, $studentId, $typeId); }
		catch(InvalidArgumentException $error){ return json_encode(array('status'=>'failed','msg'=>$error->getMessage())); }
		$allowed = array('Not Submitted','Submitted','Under Review','Verified','Rejected','Needs Resubmission','Not Applicable');
		if(!in_array($_POST['status'] ?? '', $allowed, true)) return json_encode(array('status'=>'failed','msg'=>'Invalid requirement status.'));
		$hasFile = isset($_FILES['file']) && (int)$_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE;
		if($hasFile){
			// Keep the established size, extension, MIME, storage and ownership checks.
			$result = $this->upload_student_requirement();
			if((json_decode($result,true)['status'] ?? '') !== 'success') return $result;
			$_POST['status'] = 'Submitted';
		}
		$this->conn->begin_transaction();
		try {
			// Serialize checklist saves for this student and retain the existing unique pair.
			$this->conn->query("SELECT id FROM student_list WHERE id={$studentId} FOR UPDATE");
			$this->conn->query("INSERT INTO student_requirements (student_id,requirement_type_id) VALUES ({$studentId},{$typeId}) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");
			$row = $this->conn->query("SELECT id FROM student_requirements WHERE student_id={$studentId} AND requirement_type_id={$typeId}")->fetch_assoc();
			$_POST['id'] = (int)$row['id'];
			$this->conn->query("UPDATE student_requirements SET archived=0 WHERE id=".(int)$row['id']);
			$result = $this->update_student_requirement_status();
			if((json_decode($result,true)['status'] ?? '') !== 'success'){
				$this->conn->rollback(); return $result;
			}
			if($_POST['status'] === 'Submitted' || $_POST['status'] === 'Verified'){
				$this->conn->query("UPDATE student_requirements SET submitted_at=COALESCE(submitted_at,NOW()) WHERE id=".(int)$row['id']);
			}
			$this->conn->commit();
			return $result;
		} catch(Throwable $error){
			$this->conn->rollback();
			error_log('Student requirement save: '.$error->getMessage());
			return json_encode(array('status'=>'failed','msg'=>'Unable to save the requirement. Please try again.'));
		}
	}

	function upload_student_requirement(){
		if (($error = $this->upload_error('file')) !== null) return json_encode(array('status'=>'failed','msg'=>$error));
		$resp = array();
		// Only Registrar and Enrollment Coordinator may upload on behalf of students.
		if(!in_array((int)$this->settings->userdata('login_type'), array(1,2), true)){
			return json_encode(array('status' => 'failed', 'msg' => 'You are not allowed to upload requirement files.'));
		}
		$student_id = (int)($_POST['student_id'] ?? 0);
		$requirement_type_id = (int)($_POST['requirement_type_id'] ?? 0);
		if($student_id <= 0 || $requirement_type_id <= 0){
			return json_encode(array('status' => 'failed', 'msg' => 'Please select a student and a requirement.'));
		}
		if(!isset($_FILES['file']) || $_FILES['file']['error'] != 0){
			return json_encode(array('status' => 'failed', 'msg' => 'Please choose a valid file to upload.'));
		}
		if((int)$_FILES['file']['size'] <= 0 || (int)$_FILES['file']['size'] > 15 * 1024 * 1024){
			return json_encode(array('status' => 'failed', 'msg' => 'Requirement files must be no larger than 15 MB.'));
		}
		$student = $this->conn->query("SELECT concat(lastname, ', ', firstname) AS sname FROM `student_list` WHERE id = '{$student_id}' AND delete_flag = 0")->fetch_array();
		$type = $this->conn->query("SELECT name FROM `requirement_types` WHERE id = '{$requirement_type_id}' AND delete_flag = 0 AND status = 1")->fetch_array();
		if(!$student || !$type){
			return json_encode(array('status' => 'failed', 'msg' => 'The selected student or requirement type is unavailable.'));
		}
		$original = $_FILES['file']['name'];
		$ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
		if(!in_array($ext, $this->requirement_allowed_extensions())){
			return json_encode(array('status' => 'failed', 'msg' => 'This file type is not allowed. Allowed: '.implode(', ', $this->requirement_allowed_extensions())));
		}
		// Never store or execute anything that resembles a script / executable.
		if (!function_exists('mime_content_type')) return json_encode(array('status'=>'failed','msg'=>'File uploads require the PHP fileinfo extension.'));
		$mime = mime_content_type($_FILES['file']['tmp_name']);
		$allowed_mimes = array(
			'application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'application/vnd.ms-excel','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			'image/jpeg','image/png','image/gif','application/zip','application/x-zip-compressed',
			'application/x-rar-compressed','application/vnd.rar','text/plain','application/rtf','text/rtf',
			'application/vnd.ms-powerpoint','application/vnd.openxmlformats-officedocument.presentationml.presentation',
			'application/octet-stream'
		);
		if($mime !== '' && !in_array($mime, $allowed_mimes, true)){
			return json_encode(array('status' => 'failed', 'msg' => 'The uploaded file content does not match an allowed document format.'));
		}
		// Safe generated filename; the original name is kept only as metadata.
		$safe_name = 'req-'.date('YmdHis').'-'.substr(bin2hex(random_bytes(8)), 0, 10).'.'.$ext;
		$dir = $this->requirement_upload_dir();
		if(!move_uploaded_file($_FILES['file']['tmp_name'], $dir.$safe_name)){
			return json_encode(array('status' => 'failed', 'msg' => 'The file could not be saved.'));
		}
		if (PHP_OS_FAMILY !== 'Windows' && !chmod($dir.$safe_name, 0644)) throw new RuntimeException('Unable to set requirement file permissions.');
		$esc = function($value){ return $this->conn->real_escape_string((string)$value); };
		$file_path = 'uploads/requirements/'.$safe_name;
		$existing = $this->conn->query("SELECT id, file_path FROM `student_requirements` WHERE student_id = '{$student_id}' AND requirement_type_id = '{$requirement_type_id}'")->fetch_array();
		$old_file = $existing && !empty($existing['file_path']) ? base_app.$existing['file_path'] : null;
		$uid = (int)$this->settings->userdata('id');
		if($existing){
			$qry = $this->conn->query("UPDATE `student_requirements` SET
				file_path = '".$esc($file_path)."', original_filename = '".$esc($original)."',
				status = 'Submitted', archived = 0, submitted_at = NOW(), uploaded_by = '{$uid}', date_updated = NOW()
				WHERE id = '".(int)$existing['id']."'");
			$req_id = (int)$existing['id'];
		}else{
			$qry = $this->conn->query("INSERT INTO `student_requirements` SET
				student_id = '{$student_id}', requirement_type_id = '{$requirement_type_id}',
				file_path = '".$esc($file_path)."', original_filename = '".$esc($original)."',
				status = 'Submitted', submitted_at = NOW(), uploaded_by = '{$uid}'");
			$req_id = $this->conn->insert_id;
		}
		if($qry){
			if($old_file && is_file($old_file) && realpath($old_file) !== realpath($dir.$safe_name)) {
				if (!is_writable(dirname($old_file)) || (PHP_OS_FAMILY === 'Windows' && !is_writable($old_file)) || !unlink($old_file)) error_log('Requirement replacement saved, but the previous upload could not be removed.');
			}
			$sname = isset($student['sname']) ? $student['sname'] : 'Student #'.$student_id;
			$tname = isset($type['name']) ? $type['name'] : 'Requirement #'.$requirement_type_id;
			$resp['status'] = 'success';
			$resp['msg'] = 'Requirement file successfully uploaded.';
			$this->settings->set_flashdata('success', $resp['msg']);
			$this->log_action('Requirements', 'Requirement uploaded',
				"Uploaded '{$original}' for {$tname} of {$sname}.", $tname,
				array('related_type' => 'student_requirement', 'related_id' => $req_id, 'status' => 'Submitted'));
		}else{
			if (!unlink($dir.$safe_name)) error_log('Unable to remove an unrecorded requirement upload.');
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred while saving the requirement record.';
			$resp['err'] = $this->conn->error;
		}
		return json_encode($resp);
	}


	function update_student_requirement_status(){
		if (($error = $this->request_error(array('id', 'status'))) !== null) return $error;
		$resp = array();
		// Verification is a staff action; the Evaluator is read-only here.
		if(!in_array((int)$this->settings->userdata('login_type'), array(1,2), true)){
			return json_encode(array('status' => 'failed', 'msg' => 'You are not allowed to verify requirements.'));
		}
		$id = (int)($_POST['id'] ?? 0);
		$status = (string)($_POST['status'] ?? '');
		$allowed = array('Not Submitted','Submitted','Under Review','Verified','Rejected','Needs Resubmission','Not Applicable');
		if(!in_array($status, $allowed, true)){
			return json_encode(array('status' => 'failed', 'msg' => 'Invalid requirement status.'));
		}
		$row = $this->conn->query("SELECT sr.*, rt.name AS rname,
			concat(s.lastname, ', ', s.firstname) AS sname
			FROM `student_requirements` sr
			INNER JOIN `requirement_types` rt ON rt.id = sr.requirement_type_id
			INNER JOIN `student_list` s ON s.id = sr.student_id
			WHERE sr.id = '{$id}' AND sr.archived = 0")->fetch_array();
		if(!$row){
			return json_encode(array('status' => 'failed', 'msg' => 'Requirement record not found.'));
		}
		$esc = function($value){ return $this->conn->real_escape_string((string)$value); };
		$remarks = trim((string)($_POST['remarks'] ?? ''));
		$verifying = in_array($status, array('Verified','Rejected','Needs Resubmission'), true);
		$set = " status = '".$esc($status)."', remarks = '".$esc($remarks)."', date_updated = NOW() ";
		if($verifying){
			$set .= " , verified_by = '".(int)$this->settings->userdata('id')."', verified_at = NOW() ";
		}
		$qry = $this->conn->query("UPDATE `student_requirements` SET {$set} WHERE id = '{$id}'");
		if($qry){
			$resp['status'] = 'success';
			$resp['msg'] = 'Requirement status successfully updated.';
			$this->settings->set_flashdata('success', $resp['msg']);
			$this->log_action('Requirements', 'Requirement status updated',
				"Set '{$row['rname']}' of {$row['sname']} to {$status}".($remarks !== '' ? ". Remarks: {$remarks}" : '.'),
				$row['rname'],
				array('related_type' => 'student_requirement', 'related_id' => $id, 'status' => $status));
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred while updating the requirement status.';
			$resp['err'] = $this->conn->error;
		}
		return json_encode($resp);
	}

	function delete_student_requirement(){
		$resp = array();
		// Only Registrar and Enrollment Coordinator may delete submissions.
		if(!in_array((int)$this->settings->userdata('login_type'), array(1,2), true)){
			return json_encode(array('status' => 'failed', 'msg' => 'You are not allowed to delete requirement files.'));
		}
		$id = (int)($_POST['id'] ?? 0);
		$row = $this->conn->query("SELECT sr.*, rt.name AS rname,
			concat(s.lastname, ', ', s.firstname) AS sname
			FROM `student_requirements` sr
			INNER JOIN `requirement_types` rt ON rt.id = sr.requirement_type_id
			INNER JOIN `student_list` s ON s.id = sr.student_id
			WHERE sr.id = '{$id}' AND sr.archived = 0")->fetch_array();
		if(!$row){
			return json_encode(array('status' => 'failed', 'msg' => 'Requirement record not found.'));
		}
		// Submitted documents form part of the student's record. Archive the
		// submission instead of physically deleting its database row or file.
		$qry = $this->conn->query("UPDATE `student_requirements` SET archived = 1, date_updated = NOW() WHERE id = '{$id}'");
		if($qry){
			$resp['status'] = 'success';
			$resp['msg'] = 'Requirement submission successfully archived.';
			$this->settings->set_flashdata('success', $resp['msg']);
			$this->log_action('Requirements', 'Requirement archived',
				"Archived the '{$row['rname']}' submission of {$row['sname']}.", $row['rname'],
				array('related_type' => 'student_requirement', 'related_id' => $id, 'status' => 'Archived'));
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred while deleting the requirement submission.';
			$resp['err'] = $this->conn->error;
		}
		return json_encode($resp);
	}

 }

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
$Master = new Master();
$action = isset($_GET['f']) && is_string($_GET['f']) ? strtolower($_GET['f']) : 'none';
if(in_array($action,['save_student_classroom','delete_student_classroom','delete_classroom'],true)){
    http_response_code(403);
    echo json_encode(['status'=>'failed','msg'=>'The Class module is no longer available.']);
    exit;
}
if($action === 'confirm_delete_password'){
	echo $Master->confirm_delete_password();
	exit;
}
if(strpos($action, 'delete_') === 0){
	$deleteAuthFailure = $Master->require_delete_password_confirmation();
	if($deleteAuthFailure !== null){ echo $deleteAuthFailure; exit; }
}
switch ($action) {
	case 'save_transferee_grade':
		echo $Master->save_transferee_grade();
	break;
	case 'save_department':
		echo $Master->save_department();
	break;
	case 'delete_department':
		echo $Master->delete_department();
	break;
	case 'save_course':
		echo $Master->save_course();
	break;
	case 'delete_course':
		echo $Master->delete_course();
	break;
	case 'save_year':
		echo $Master->save_year();
	break;
	case 'delete_year':
		echo $Master->delete_year();
	break;
	case 'save_student':
		echo $Master->save_student();
	break;
	case 'delete_student':
		echo $Master->delete_student();
	break;
	case 'save_academic':
		echo $Master->save_academic();
	break;
	case 'delete_academic':
		echo $Master->delete_academic();
	break;
	case 'update_student_status':
		echo $Master->update_student_status();
	break;
	case 'save_subject':
		echo $Master->save_subject();
	break;
	case 'delete_subject':
		echo $Master->delete_subject();
	break;
	case 'save_subjects_history':
		echo $Master->save_subjects_history();
	break;
	case 'save_subject_for_report':
		echo $Master->save_subject_for_report();
	break;
	case 'edit_subject_for_report':
		echo $Master->edit_subject_for_report();
	break;
	case 'delete_subject_for_report':
		echo $Master->delete_subject_for_report();
	break;
	case 'auto_enroll_subjects':
		echo $Master->auto_enroll_subjects();
	break;
	case 'delete_subject_history':
		echo $Master->delete_subject_history();
	break;
	case 'save_faculty_subject':
		echo $Master->save_faculty_subject();
	break;
	case 'delete_faculty_subject':
		echo $Master->delete_faculty_subject();
	break;
	case 'save_section':
		echo $Master->save_section();
	break;
	case 'delete_section':
		echo $Master->delete_section();
	break;
	case 'get_section_students':
		echo $Master->get_section_students();
	break;
	case 'assign_section_students':
		echo $Master->assign_section_students();
	break;
	case 'remove_section_student':
		echo $Master->remove_section_student();
	break;
	case 'save_grade':
		echo $Master->save_grade();
	break;
	case 'save_grade_act':
		echo $Master->save_grade_act();
	break;
	case 'get_progression_config':
		echo $Master->get_progression_config();
	break;
	case 'progress_preview':
		echo $Master->progress_preview();
	break;
	case 'update_student_progression':
		echo $Master->update_student_progression();
	break;
	case 'get_progression_details':
		echo $Master->get_progression_details();
		break;
	case 'delete_student_progression':
		echo $Master->delete_student_progression();
		break;
	case 'save_deadline':
		echo $Master->save_deadline();
		break;
	case 'delete_deadline':
		echo $Master->delete_deadline();
		break;
	case 'save_announcement':
		echo $Master->save_announcement();
		break;
	case 'delete_announcement':
		echo $Master->delete_announcement();
		break;
	case 'toggle_announcement_status':
		echo $Master->toggle_announcement_status();
		break;
	case 'save_requirement_type':
		echo $Master->save_requirement_type();
		break;
	case 'delete_requirement_type':
		echo $Master->delete_requirement_type();
		break;
	case 'upload_student_requirement':
		echo $Master->upload_student_requirement();
	break;
	case 'save_student_requirement_checklist':
		echo $Master->save_student_requirement_checklist();
	break;
	case 'update_student_requirement_status':
		echo $Master->update_student_requirement_status();
		break;
	case 'delete_student_requirement':
		echo $Master->delete_student_requirement();
		break;
	case 'archive_student':
		echo $Master->archive_student($_POST['id'] ?? 0);
		break;
	case 'submit_for_verification':
		echo $Master->submit_for_verification();
		break;
	case 'approve_grade':
		echo $Master->approve_grade();
		break;
	case 'approve_subject':
		echo $Master->approve_subject();
		break;
	case 'approve_all_grades':
		echo $Master->approve_all_grades();
		break;
	case 'final_approve_grade':
		echo $Master->final_approve_grade();
		break;
	case 'save_acad_info':
		echo $Master->save_acad_info();
		break;
	case 'save_academic_year_personnel':
		echo $Master->save_academic_year_personnel();
		break;
	case 'get_semesters_for_enrollment':
		echo $Master->get_semesters_for_enrollment();
	break;
	case 'get_new_student_subjects':
		echo $Master->get_new_student_subjects();
	break;
	default:
		echo json_encode(['status' => 'failed','msg' => 'Invalid action.']);
		break;
	}
}
