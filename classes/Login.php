<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/PrerequisiteService.php';
class Login extends DBConnection {
	private $settings;
	public function __construct(){
		global $_settings;
		$this->settings = $_settings;

		parent::__construct();
	}
	public function __destruct(){
		parent::__destruct();
	}
	public function index(){
		echo "<h1>Access Denied</h1> <a href='".base_url."'>Go Back.</a>";
	}

	/**
	 * Write an authentication event to the Activity Logs.
	 *
	 * Only the login/logout EVENT is recorded. Passwords, password hashes,
	 * session tokens and any other credential are never stored.
	 */
	private function log_auth_event($action, $description, $role_label = null, $category = null, $status = null){
		$user_id = isset($_SESSION['userdata']['id']) ? (int)$_SESSION['userdata']['id'] : 0;
		$user_type = isset($_SESSION['userdata']['type']) ? (int)$_SESSION['userdata']['type'] : 0;
		if($user_id <= 0) $user_type = 0;

		if($role_label === null){
			$map = array(1 => 'Registrar', 2 => 'Enrollment Coordinator', 3 => 'Evaluator', 4 => 'Faculty', 5 => 'Student');
			$role_label = isset($map[$user_type]) ? $map[$user_type] : 'System';
		}
		if($category === null){
			if($user_type === 5) $category = 'student';
			elseif($user_type === 4) $category = 'faculty';
			elseif(in_array($user_type, array(1, 2, 3), true)) $category = 'staff';
			else $category = 'system';
		}
		if(!in_array($category, array('student','faculty','staff','system'), true)) $category = 'system';

		$action = $this->conn->real_escape_string($action);
		$description = $this->conn->real_escape_string($description);
		$role_label = $this->conn->real_escape_string($role_label);
		$status_val = $status !== null ? "'".$this->conn->real_escape_string($status)."'" : 'NULL';
		$ip = (isset($_SERVER['REMOTE_ADDR']) && $_SERVER['REMOTE_ADDR'] !== '')
			? "'".$this->conn->real_escape_string($_SERVER['REMOTE_ADDR'])."'"
			: 'NULL';

		$this->conn->query("INSERT INTO `user_actions`
			(user_id, role, role_label, user_category, module, action, remarks, affected_record, related_record_type, related_record_id, status, ip_address)
			VALUES
			('{$user_id}', '{$user_type}', '{$role_label}', '{$category}', 'Authentication', '{$action}', '{$description}', NULL, 'user', '{$user_id}', {$status_val}, {$ip})");
	}

	/**
	 * Resolve a readable name for a users row without exposing credentials.
	 */
	private function auth_display_name($row){
		$name = trim((string)($row['firstname'] ?? '').' '.(string)($row['lastname'] ?? ''));
		if($name === '') $name = trim((string)($row['username'] ?? ''));
		return $name;
	}

 	public function login(){
        if (!isset($_POST['username'], $_POST['password']) || !is_string($_POST['username']) || !is_string($_POST['password']) || $_POST['username'] === '' || $_POST['password'] === '') {
            return json_encode(array('status'=>'failed','msg'=>'Username and password are required.'));
        }
 		$username = $_POST['username'];
 		$password = $_POST['password'];
 		$stmt = $this->conn->prepare("SELECT * from users where username = ? and password = ? ");
 		$pw = md5($password);
 		$stmt->bind_param('ss',$username,$pw);
 		$stmt->execute();
 		$qry = $stmt->get_result();
 		if($qry->num_rows > 0){
 			$res = $qry->fetch_array();
 			if($res['status'] != 1){
 				return json_encode(array('status'=>'notverified'));
 			}
 			foreach($res as $k => $v){
 				if(!is_numeric($k) && $k != 'password'){
 					$this->settings->set_userdata($k,$v);
 				}
 			}
 			$this->settings->set_userdata('login_type', intval($res['type']));
 			// Track the sign in for the Active Users feature and the logs.
 			$this->conn->query("UPDATE `users` SET `last_login` = NOW(), `last_activity` = NOW() WHERE id = '".(int)$res['id']."'");
 			$this->log_auth_event(
 				'Login',
 				$this->auth_display_name($res).' signed in successfully.',
 				null,
 				null,
 				'Success'
 			);
 			return json_encode(array('status'=>'success', 'user_type'=>$res['type']));
 		}else{
 			// SECURITY: never write credentials to the error log or the
 			// activity logs. Only the fact of a failed attempt is recorded.
 			error_log('Login failed for username: '.substr((string)$username, 0, 64));
 			return json_encode(array('status'=>'incorrect','error'=>$this->conn->error));
 		}
 	}
 	public function student_login(){
        if (!isset($_POST['username'], $_POST['password']) || !is_string($_POST['username']) || !is_string($_POST['password']) || $_POST['username'] === '' || $_POST['password'] === '') {
            return json_encode(array('status'=>'failed','msg'=>'Username and password are required.'));
        }
 		$username = $_POST['username'];
 		$password = $_POST['password'];
 		$resp = array();
 		$stmt = $this->conn->prepare("SELECT * from users where username = ? and password = ? and type = 5");
 		$pw = md5($password);
 		$stmt->bind_param('ss',$username,$pw);
 		$stmt->execute();
 		$qry = $stmt->get_result();
 		if($qry->num_rows > 0){
 			$res = $qry->fetch_array();
 			if($res['status'] != 1){
 				$resp['status'] = 'failed';
 				$resp['msg'] = 'Your account is not active. Please contact the Registrar.';
 				return json_encode($resp);
 			}
 			foreach($res as $k => $v){
 				if(!is_numeric($k) && $k != 'password'){
 					$this->settings->set_userdata($k,$v);
 				}
 			}
 			$this->settings->set_userdata('login_type', 5);
 			$this->conn->query("UPDATE `users` SET `last_login` = NOW(), `last_activity` = NOW() WHERE id = '".(int)$res['id']."'");
 			$this->log_auth_event(
 				'Login',
 				$this->auth_display_name($res).' signed in to the Student Portal.',
 				'Student',
 				'student',
 				'Success'
 			);
 			$resp['status'] = 'success';
 			$resp['msg'] = 'Login successful';
 		}else{
 			$resp['status'] = 'failed';
 			$resp['msg'] = 'Invalid username or password.';
 			error_log('Student login failed for username: '.substr((string)$username, 0, 64));
 		}
 		return json_encode($resp);
 	}
  	public function register_student(){
        if (($error = $this->request_error()) !== null) return $error;
  		$resp = array();
  		$student_id = trim($_POST['student_id'] ?? '');
  		$dob = trim($_POST['dob'] ?? '');
  		$new_password = trim($_POST['new_password'] ?? '');
  		$confirm_password = trim($_POST['confirm_password'] ?? '');
  		
  		if(empty($student_id) || empty($dob) || empty($new_password) || empty($confirm_password)){
  			$resp['status'] = 'failed';
  			$resp['msg'] = 'All fields are required.';
  			return json_encode($resp);
  		}
  		
  		if($new_password !== $confirm_password){
  			$resp['status'] = 'failed';
  			$resp['msg'] = 'Passwords do not match.';
  			return json_encode($resp);
  		}
  		
  		if(strlen($new_password) < 6){
  			$resp['status'] = 'failed';
  			$resp['msg'] = 'Password must be at least 6 characters.';
  			return json_encode($resp);
  		}
  		
  		$student_id = $this->conn->real_escape_string($student_id);
  		$dob = $this->conn->real_escape_string($dob);
  		
  		$student = $this->conn->query("SELECT * FROM `student_list` WHERE student_id = '{$student_id}' AND dob = '{$dob}' AND delete_flag = 0")->fetch_assoc();
  		if(!$student){
  			$resp['status'] = 'failed';
  			$resp['msg'] = 'Student record not found. Please verify your Student ID and Date of Birth.';
  			return json_encode($resp);
  		}
  		
  		$existing_user = $this->conn->query("SELECT * FROM `users` WHERE student_list_id = '{$student['id']}' AND type = 5")->fetch_assoc();
  		if($existing_user){
  			$resp['status'] = 'failed';
  			$resp['msg'] = 'An account already exists for this student. Please use the login form instead.';
  			return json_encode($resp);
  		}
  		
  		$hashed_password = md5($new_password);
  		$fullname = $student['firstname'] . ' ' . ($student['middlename'] ?? '') . ' ' . $student['lastname'];
  		$ins = $this->conn->query("INSERT INTO `users` SET username = '{$student_id}', password = '{$hashed_password}', temporary_password = '{$hashed_password}', firstname = '{$this->conn->real_escape_string($student['firstname'])}', lastname = '{$this->conn->real_escape_string($student['lastname'])}', type = 5, status = 1, must_change_password = 1, student_list_id = '{$student['id']}'");
  		if($ins){
  			$user_account_id = $this->conn->insert_id;
  			$this->conn->query("INSERT INTO `student_notifications` (student_id, title, message, type, date_created) VALUES ('{$student['id']}', 'Account Created', 'Your student portal account has been created. You can now login with your Student ID and password.', 'system', NOW())");
  			$resp['status'] = 'success';
  			$resp['msg'] = 'Student portal account created successfully. You can now login with your Student ID and password.';
  			$resp['student_id'] = $student_id;
  		}else{
  			$resp['status'] = 'failed';
  			$resp['msg'] = 'Failed to create account: ' . $this->conn->error;
  		}
  		return json_encode($resp);
  	}
  public function submit_enrollment_application(){
    if (($error = $this->request_error(array(), array('subject_codes'))) !== null) return $error;
    $resp = array();
    $student_id = trim($_POST['student_id'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $academic_year = trim($_POST['academic_year'] ?? '');
    $semester = trim($_POST['semester'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $subject_codes = isset($_POST['subject_codes']) ? $_POST['subject_codes'] : array();
    
    if(empty($student_id) || empty($dob) || empty($academic_year) || empty($semester) || empty($username) || empty($new_password) || empty($confirm_password)){
      $resp['status'] = 'failed';
      $resp['msg'] = 'All required fields must be completed.';
      return json_encode($resp);
    }
    
    if($new_password !== $confirm_password){
      $resp['status'] = 'failed';
      $resp['msg'] = 'Passwords do not match.';
      return json_encode($resp);
    }
    
    if(strlen($new_password) < 6){
      $resp['status'] = 'failed';
      $resp['msg'] = 'Password must be at least 6 characters.';
      return json_encode($resp);
    }
    
    $student_id_esc = $this->conn->real_escape_string($student_id);
    $dob_esc = $this->conn->real_escape_string($dob);
    
    $student = $this->conn->query("SELECT * FROM `student_list` WHERE student_id = '{$student_id_esc}' AND dob = '{$dob_esc}' AND delete_flag = 0")->fetch_assoc();
    if(!$student){
      $resp['status'] = 'failed';
      $resp['msg'] = 'Student record not found. Please verify your Student ID and Date of Birth.';
      return json_encode($resp);
    }
    
    $existing_user = $this->conn->query("SELECT * FROM `users` WHERE student_list_id = '{$student['id']}' AND type = 5")->fetch_assoc();
    if($existing_user){
      $resp['status'] = 'failed';
      $resp['msg'] = 'An account already exists for this student. Please use the login form instead.';
      return json_encode($resp);
    }
    
    $existing_request = $this->conn->query("SELECT * FROM `enrollment_requests` WHERE student_id = '{$student['id']}' AND status IN ('Draft','Submitted','Under Review')")->fetch_assoc();
    if($existing_request){
      $resp['status'] = 'failed';
      $resp['msg'] = 'An enrollment application is already pending for this student. Current status: ' . $existing_request['status'];
      return json_encode($resp);
    }
    
    $username_esc = $this->conn->real_escape_string($username);
    $existing_username = $this->conn->query("SELECT * FROM `users` WHERE username = '{$username_esc}'")->fetch_assoc();
    if($existing_username){
      $resp['status'] = 'failed';
      $resp['msg'] = 'This username is already taken. Please choose a different username.';
      return json_encode($resp);
    }
    
    if(empty($subject_codes) || !is_array($subject_codes)){
      $resp['status'] = 'failed';
      $resp['msg'] = 'Please select at least one subject.';
      return json_encode($resp);
    }
    
    $academic_year_esc = $this->conn->real_escape_string($academic_year);
    $semester_esc = $this->conn->real_escape_string($semester);
    
    $valid_subject_ids = array();
    foreach($subject_codes as $subj_id){
      $subj_id = (int)$subj_id;
      if($subj_id <= 0) continue;
      $subj = $this->conn->query("SELECT * FROM `subject_list` WHERE id = '{$subj_id}' AND course_id = (SELECT id FROM `course_list` WHERE name = '{$this->conn->real_escape_string($student['course'])}' LIMIT 1) AND year_level = '{$this->conn->real_escape_string($student['year'])}' AND semester = '{$semester_esc}' AND status = 1")->fetch_assoc();
      if($subj){
        $valid_subject_ids[] = $subj_id;
      }
    }
    
     if(empty($valid_subject_ids)){
       $resp['status'] = 'failed';
       $resp['msg'] = 'No valid subjects selected. Please select subjects applicable to your course, year level, and semester.';
       return json_encode($resp);
     }
    
    // A browser-modified submission must still satisfy every prerequisite.
    // Eligibility is derived only from approved final-grade records.
    $prerequisiteChecker = new PrerequisiteService($this->conn);
    $violations = $prerequisiteChecker->validateSubjects((int)$student['id'], $valid_subject_ids, array(
      'year_level' => $student['year'],
      'semester' => $semester,
      'academic_year' => $academic_year
    ));
    if(!empty($violations)){
      $resp['status'] = 'failed';
      $resp['msg'] = 'Cannot enroll ' . $violations[0]['subject'] . '. ' . $violations[0]['message'];
      return json_encode($resp);
    }
    
    $total_units = 0;
    foreach($valid_subject_ids as $subj_id){
      $subj = $this->conn->query("SELECT unit FROM `subject_list` WHERE id = '{$subj_id}'")->fetch_assoc();
      $total_units += $subj ? (int)$subj['unit'] : 0;
    }
    
    $this->conn->query("START TRANSACTION");
    
    $ins_request = $this->conn->query("INSERT INTO `enrollment_requests` SET student_id = '{$student['id']}', academic_year = '{$academic_year_esc}', semester = '{$semester_esc}', total_units = '{$total_units}', status = 'Submitted', date_created = NOW(), date_updated = NOW()");
    if(!$ins_request){
      $this->conn->query("ROLLBACK");
      $resp['status'] = 'failed';
      $resp['msg'] = 'Failed to create enrollment request: ' . $this->conn->error;
      return json_encode($resp);
    }
    $request_id = $this->conn->insert_id;
    
    foreach($valid_subject_ids as $subj_id){
      $this->conn->query("INSERT INTO `enrollment_request_subjects` SET request_id = '{$request_id}', subject_code = '{$subj_id}', date_created = NOW()");
    }
    
    $hashed_password = md5($new_password);
    $ins_user = $this->conn->query("INSERT INTO `users` SET username = '{$username_esc}', password = '{$hashed_password}', temporary_password = '{$hashed_password}', firstname = '{$this->conn->real_escape_string($student['firstname'])}', lastname = '{$this->conn->real_escape_string($student['lastname'])}', type = 5, status = 0, must_change_password = 1, student_list_id = '{$student['id']}'");
    if(!$ins_user){
      $this->conn->query("ROLLBACK");
      $resp['status'] = 'failed';
      $resp['msg'] = 'Failed to create user account: ' . $this->conn->error;
      return json_encode($resp);
    }
    $user_account_id = $this->conn->insert_id;
    
    $this->conn->query("UPDATE `enrollment_requests` SET student_id = '{$student['id']}' WHERE id = '{$request_id}'");
    
    $this->conn->query("INSERT INTO `student_notifications` (student_id, title, message, type, date_created) VALUES ('{$student['id']}', 'Enrollment Application Submitted', 'Your enrollment application for {$academic_year_esc} - {$semester_esc} has been submitted and is awaiting approval. {$total_units} units total.', 'enrollment', NOW())");
    
    $this->conn->query("COMMIT");
    
    $resp['status'] = 'success';
    $resp['msg'] = 'Enrollment application submitted successfully. Your application is now pending approval.';
    $resp['request_id'] = $request_id;
    $resp['student_name'] = $student['firstname'] . ' ' . ($student['middlename'] ?? '') . ' ' . $student['lastname'];
    $resp['academic_year'] = $academic_year;
    $resp['semester'] = $semester;
    $resp['total_units'] = $total_units;
    $resp['username'] = $username;
    
     return json_encode($resp);
   }

   /**
    * Submit enrollment application from student-facing form.
    * Creates a new student record, enrollment request, subjects, and portal user account.
    */
   public function submit_enrollment_form() {
       if (($error = $this->request_error()) !== null) return $error;
       require_once __DIR__.'/EnrollmentFields.php';
       try { EnrollmentFields::validate($_POST, true); }
       catch (InvalidArgumentException $e) { return json_encode(['status'=>'failed','msg'=>$e->getMessage()]); }
       $resp = array();

        require_once(__DIR__ . '/EnrollmentWorkflow.php');

        // Collect form data
        $firstname = trim($_POST['firstname'] ?? '');
        $middlename = trim($_POST['middlename'] ?? '');
        $lastname = trim($_POST['lastname'] ?? '');
        $course = trim($_POST['course'] ?? '');
        $year = trim($_POST['year'] ?? '');
        $student_type = EnrollmentWorkflow::normalizeStudentType($_POST['student_type'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $dob = trim($_POST['dob'] ?? '');
        $civil_status = trim($_POST['civil_status'] ?? '');
        $nationality = trim($_POST['nationality'] ?? '');
        $religion = trim($_POST['religion'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $fb_name = trim($_POST['fb_name'] ?? '');
        $contact = $_POST['contact'] ?? '';
        if (!valid_enrollment_mobile($contact)) {
            return json_encode(['status' => 'failed', 'msg' => 'Mobile number must contain exactly 11 digits and start with 09.']);
        }
        $birthplace = trim($_POST['birthplace'] ?? '');
        $present_address = trim($_POST['present_address'] ?? '');
        $permanent_address = trim($_POST['permanent_address'] ?? '');
        try { $addressValues=StudentAddress::validate($_POST); }
        catch (InvalidArgumentException $e) { return json_encode(['status'=>'failed','msg'=>$e->getMessage()]); }
        foreach ($addressValues as $addressKey=>$addressValue) $$addressKey=$addressValue;
        $admission_cred = trim($_POST['admission_cred'] ?? '');
        $elem_name = trim($_POST['elem_name'] ?? '');
        $elem_address = trim($_POST['elem_address'] ?? '');
        $elem_year = trim($_POST['elem_year'] ?? '');
        $strand_name = trim($_POST['strand_name'] ?? '');
        $hs_name = trim($_POST['hs_name'] ?? '');
        $hs_address = trim($_POST['hs_address'] ?? '');
        $hs_year = trim($_POST['hs_year'] ?? '');
        $shs_name = trim($_POST['shs_name'] ?? '');
        $shs_address = trim($_POST['shs_address'] ?? '');
        $shs_year = trim($_POST['shs_year'] ?? '');
        $vocational_name = trim($_POST['vocational_name'] ?? '');
        $vocational_address = trim($_POST['vocational_address'] ?? '');
        $vocational_year = trim($_POST['vocational_year'] ?? '');
        $college_name = trim($_POST['college_name'] ?? '');
        $college_address = trim($_POST['college_address'] ?? '');
        $college_year = trim($_POST['college_year'] ?? '');
        $course_name = trim($_POST['course_name'] ?? '');
        $father_name = trim($_POST['father_name'] ?? '');
        $father_address = trim($_POST['father_address'] ?? $_POST['father_occupation'] ?? '');
        $father_number = trim($_POST['father_number'] ?? '');
        $mother_name = trim($_POST['mother_name'] ?? '');
        $mother_address = trim($_POST['mother_address'] ?? $_POST['mother_occupation'] ?? '');
        $mother_number = trim($_POST['mother_number'] ?? '');
        $guardian_name = trim($_POST['guardian_name'] ?? '');
        $guardian_address = trim($_POST['guardian_address'] ?? $_POST['guardian_occupation'] ?? '');
        $guardian_relationship = trim($_POST['guardian_relationship'] ?? '');
        $guardian_relationship_other = trim($_POST['guardian_relationship_other'] ?? '');
        $guardian_number = trim($_POST['guardian_number'] ?? '');
        $preferred_contact = trim($_POST['preferred_contact'] ?? '');
        $academic_year = trim($_POST['academic_year'] ?? '');
        $semester = trim($_POST['semester'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $new_password = trim($_POST['new_password'] ?? '');
        $confirm_password = trim($_POST['confirm_password'] ?? '');
// ---- N/A handling for Parents/Guardian Information ----
        // If the applicant marks a parent/guardian group as not applicable, the
        // relevant fields are standardized to "N/A" so no fake/invented details
        // are stored just to satisfy validation.
        foreach (['father', 'mother', 'guardian'] as $pg) {
            if (!empty($_POST[$pg . '_na'])) {
                ${$pg . '_name'}       = 'N/A';
                ${$pg . '_address'}    = 'N/A';
                ${$pg . '_number'}     = 'N/A';
            }
        }
        if ($guardian_relationship === 'Other') $guardian_relationship = $guardian_relationship_other;
        if (!empty($_POST['guardian_na'])) $guardian_relationship = 'N/A';
        if (!empty($_POST['middle_na'])) $middlename = 'N/A';
        if (!empty($_POST['vocational_na'])) {
            $vocational_name = 'N/A';
            $vocational_address = 'N/A';
            $vocational_year = 'N/A';
        }
        if (!empty($_POST['college_na'])) {
            $college_name = 'N/A';
            $college_address = 'N/A';
            $college_year = 'N/A';
        }
        if (!empty($_POST['course_na'])) $course_name = 'N/A';
        // NSTP number, section, and subject IDs are never accepted from this form.
        // Authorized staff derive and confirm subjects later in the workflow.

        // Normalize only enrollment descriptive fields.
        foreach (enrollment_text_fields() as $field) {
            if (isset($$field)) {
                $$field = normalize_enrollment_text($$field);
            }
        }

        // ---- Validate required student fields ----
        // student_id is intentionally omitted — it is auto-generated on approval.
        $required_fields = ['firstname', 'lastname', 'course', 'year', 'student_type', 'gender', 'dob', 'birthplace', 'present_address', 'permanent_address', 'civil_status', 'nationality', 'religion', 'contact', 'father_name', 'father_address', 'father_number', 'mother_name', 'mother_address', 'mother_number', 'preferred_contact'];
        foreach ($required_fields as $field) {
            if (empty($$field)) {
                $resp['status'] = 'failed';
                $resp['msg'] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
                return json_encode($resp);
            }
        }

       // ---- Validate portal account fields ----
       if (empty($username)) {
           $resp['status'] = 'failed';
           $resp['msg'] = 'Portal username is required.';
           return json_encode($resp);
       }
       if (empty($new_password) || empty($confirm_password)) {
           $resp['status'] = 'failed';
           $resp['msg'] = 'Password and confirmation are required.';
           return json_encode($resp);
       }
       if ($new_password !== $confirm_password) {
           $resp['status'] = 'failed';
           $resp['msg'] = 'Passwords do not match.';
           return json_encode($resp);
       }
       if (strlen($new_password) < 6) {
           $resp['status'] = 'failed';
           $resp['msg'] = 'Password must be at least 6 characters.';
           return json_encode($resp);
       }

       // ---- Validate academic year and semester ----
       if (empty($academic_year) || empty($semester)) {
           $resp['status'] = 'failed';
           $resp['msg'] = 'Academic year and semester are required.';
           return json_encode($resp);
       }

       $active_acad_qry = $this->conn->query("SELECT school_year FROM `acad_info` ORDER BY id DESC LIMIT 1");
       $active_acad = $active_acad_qry ? $active_acad_qry->fetch_assoc() : null;
       if (!$active_acad || trim((string)$active_acad['school_year']) !== $academic_year) {
           return json_encode(array('status' => 'failed', 'msg' => 'The academic year has changed. Refresh the form and try again.'));
       }

       // ---- Validate against the same canonical semester source used by the form ----
       $semester_check = $this->conn->query("SELECT id FROM `semester` WHERE id != 3 AND semester = '".$this->conn->real_escape_string($semester)."' LIMIT 1");
       if (!$semester_check || $semester_check->num_rows === 0) {
           $resp['status'] = 'failed';
           $resp['msg'] = 'Invalid semester selected.';
           return json_encode($resp);
       }

        // ---- Validate course and year level ----
       $course_check_qry = $this->conn->query("SELECT id FROM `course_list` WHERE name = '" . $this->conn->real_escape_string($course) . "' AND delete_flag = 0 AND status = 1 LIMIT 1");
       $year_check_qry = $this->conn->query("SELECT id, alt FROM `year_level` WHERE `year` = '" . $this->conn->real_escape_string($year) . "' AND delete_flag = 0 LIMIT 1");
       $course_check = $course_check_qry ? $course_check_qry->fetch_assoc() : null;
       $year_check = $year_check_qry ? $year_check_qry->fetch_assoc() : null;
       $course_id_check = (int)($course_check['id'] ?? 0);
       $year_id_check = (int)($year_check['id'] ?? 0);
       if (!$course_id_check || !$year_id_check) {
           $resp['status'] = 'failed';
           $resp['msg'] = 'Invalid course or year level selected.';
           return json_encode($resp);
       }

        // Serialize submissions that share either a username or applicant
        // identity. This closes the race left by frontend button disabling:
        // simultaneous requests cannot both pass the duplicate checks.
        $username_lock = 'enroll_user_' . sha1(strtolower($username));
        $student_lock = 'enroll_student_' . sha1(strtolower($firstname.'|'.$lastname.'|'.$dob));
        $username_lock_esc = $this->conn->real_escape_string($username_lock);
        $student_lock_esc = $this->conn->real_escape_string($student_lock);
        $username_lock_qry = $this->conn->query("SELECT GET_LOCK('{$username_lock_esc}', 10) AS acquired");
        $username_locked = $username_lock_qry ? (int)($username_lock_qry->fetch_assoc()['acquired'] ?? 0) : 0;
        if ($username_locked !== 1) {
            return json_encode(array('status' => 'failed', 'msg' => 'Another enrollment submission is being processed. Please wait and try again.'));
        }
        $student_locked = 0;
        try {
        $student_lock_qry = $this->conn->query("SELECT GET_LOCK('{$student_lock_esc}', 10) AS acquired");
        $student_locked = $student_lock_qry ? (int)($student_lock_qry->fetch_assoc()['acquired'] ?? 0) : 0;
        if ($student_locked !== 1) {
            return json_encode(array('status' => 'failed', 'msg' => 'Another enrollment submission is being processed. Please wait and try again.'));
        }


        // ---- Check if student already exists (by name + dob to prevent duplicates) ----
        $dob_esc = $this->conn->real_escape_string($dob);
        $firstname_esc = $this->conn->real_escape_string($firstname);
        $lastname_esc = $this->conn->real_escape_string($lastname);
        $existing_student = $this->conn->query("SELECT id, student_id, firstname, middlename, lastname, course, year, status FROM `student_list` WHERE firstname = '{$firstname_esc}' AND lastname = '{$lastname_esc}' AND dob = '{$dob_esc}' AND delete_flag = 0 LIMIT 1")->fetch_assoc();
        $student_list_id = 0;

        if ($existing_student) {
            // Student already exists — reuse the existing record
            $student_list_id = (int)$existing_student['id'];

            // Check if this student already has a user account (portal account)
            $existing_user = $this->conn->query("SELECT id FROM `users` WHERE student_list_id = '{$student_list_id}' AND type = 5 LIMIT 1")->fetch_assoc();
            if ($existing_user) {
                $resp['status'] = 'failed';
                $resp['msg'] = 'A portal account already exists for this student. Please use the login form instead.';
                return json_encode($resp);
            }
        }

        // ---- Check if username already taken ----
        $existing_username = $this->conn->query("SELECT id FROM `users` WHERE username = '" . $this->conn->real_escape_string($username) . "' LIMIT 1")->fetch_assoc();
        if ($existing_username) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'This username is already taken. Please choose a different username.';
            return json_encode($resp);
        }

        // ---- Check for pending enrollment requests (only for existing students) ----
        if ($existing_student && $student_list_id > 0) {
            $pending_request = $this->conn->query("SELECT id, status FROM `enrollment_requests` WHERE student_id = '{$student_list_id}' AND status IN ('Draft','Submitted','Under Review') LIMIT 1")->fetch_assoc();
            if ($pending_request) {
                $resp['status'] = 'failed';
                $resp['msg'] = 'An enrollment application is already pending for this student. Current status: ' . $pending_request['status'];
                return json_encode($resp);
            }
        }

        $this->conn->query("START TRANSACTION");

        // ---- Step 1: Save or update student record ----
        if (!$existing_student) {
            // student_id is intentionally excluded — it is auto-generated
            // by the system after the Registrar approves the enrollment.
            $allowed_columns = [
                'firstname', 'middlename', 'lastname', 'course', 'year', 'student_type',
                'gender', 'civil_status', 'nationality', 'religion', 'email', 'fb_name', 'contact',
                'birthplace', 'present_address', 'permanent_address', 'dob', 'admission_cred',
                'elem_name', 'elem_address', 'elem_year', 'strand_name',
                'hs_name', 'hs_address', 'hs_year', 'shs_name', 'shs_address', 'shs_year',
                'vocational_name', 'vocational_address', 'vocational_year', 'college_name',
                'college_address', 'college_year', 'course_name', 'father_name', 'father_address',
                'father_number', 'mother_name', 'mother_address', 'mother_number',
                'guardian_name', 'guardian_address', 'guardian_relationship', 'guardian_number', 'preferred_contact'
            ];

            $allowed_columns=array_merge($allowed_columns,StudentAddress::fields());
            $data_pairs = [];
            foreach ($allowed_columns as $col) {
                $val = $$col ?? '';
                if (!is_numeric($val)) {
                    $val = $this->conn->real_escape_string($val);
                }
                $data_pairs[] = "`{$col}` = '{$val}'";
            }

            $data_pairs[] = "`status` = '0'";
            $data_pairs[] = "`remarks` = 'Pending Enrollment'";

            $insert_sql = "INSERT INTO `student_list` SET " . implode(', ', $data_pairs);

            $save_student = $this->conn->query($insert_sql);
            if (!$save_student) {
                $this->conn->query("ROLLBACK");
                $resp['status'] = 'failed';
                $resp['msg'] = 'Unable to submit your enrollment. Please try again.';
                return json_encode($resp);
            }
            $student_list_id = (int)$this->conn->insert_id;
        } else {
            // Keep an existing applicant update inside the same transaction so
            // any later request/subject/account failure rolls it back as well.
            $course_esc = $this->conn->real_escape_string($course);
            $year_esc = $this->conn->real_escape_string($year);
            $student_type_esc = $this->conn->real_escape_string($student_type);
            $addressSql='';
            foreach ($addressValues as $addressKey=>$addressValue) $addressSql .= ", $addressKey='".$this->conn->real_escape_string($addressValue)."'";
            foreach (['guardian_name','guardian_address','guardian_relationship','guardian_number'] as $guardianField) {
                $addressSql .= ", $guardianField='".$this->conn->real_escape_string($$guardianField)."'";
            }
            if (!$this->conn->query("UPDATE `student_list` SET course = '{$course_esc}', year = '{$year_esc}', student_type = '{$student_type_esc}' {$addressSql} WHERE id = '{$student_list_id}'")) {
                $this->conn->query("ROLLBACK");
                return json_encode(array('status' => 'failed', 'msg' => 'Failed to update student information. No changes were saved.'));
            }
        }

        // Applicants do not choose or receive subjects. Staff build the subject
        // set later in the review/evaluation stage from the curriculum.
        $academic_year_esc = $this->conn->real_escape_string($academic_year);
        $semester_esc = $this->conn->real_escape_string($semester);

        // A repeated submission for the same period must never create another
        // logical enrollment. Rejected requests may be resubmitted normally.
        $period_check = $this->conn->query("SELECT id, status FROM `enrollment_requests`
            WHERE student_id = '{$student_list_id}' AND academic_year = '{$academic_year_esc}'
            AND semester = '{$semester_esc}' AND status <> 'Rejected' LIMIT 1 FOR UPDATE");
        if ($period_check && $period_check->num_rows > 0) {
            $existing_period = $period_check->fetch_assoc();
            $this->conn->query("ROLLBACK");
            return json_encode(array('status' => 'failed', 'msg' => 'An enrollment already exists for this academic year and semester. Current status: '.$existing_period['status']));
        }

        $request_status = EnrollmentWorkflow::initialStatus($student_type);
        $student_type_esc = $this->conn->real_escape_string($student_type);
        $request_status_esc = $this->conn->real_escape_string($request_status);
        $ins_request = $this->conn->query("INSERT INTO `enrollment_requests` SET student_id = '{$student_list_id}', student_type = '{$student_type_esc}', academic_year = '{$academic_year_esc}', semester = '{$semester_esc}', total_units = 0, status = '{$request_status_esc}', enrollment_source = 'NEW_STUDENT_PORTAL', date_created = NOW(), date_updated = NOW()");
       if (!$ins_request) {
           $this->conn->query("ROLLBACK");
           $resp['status'] = 'failed';
           $resp['msg'] = 'Unable to submit your enrollment. Please try again.';
           return json_encode($resp);
       }
       $request_id = $this->conn->insert_id;

       // ---- Step 7: Create user account (status = 0, pending approval) ----
       $hashed_password = md5($new_password);
       $username_esc = $this->conn->real_escape_string($username);
       $firstname_esc = $this->conn->real_escape_string($firstname);
       $middlename_esc = $this->conn->real_escape_string($middlename);
       $lastname_esc = $this->conn->real_escape_string($lastname);

       $ins_user = $this->conn->query("INSERT INTO `users` SET username = '{$username_esc}', password = '{$hashed_password}', temporary_password = '{$hashed_password}', firstname = '{$firstname_esc}', middlename = '{$middlename_esc}', lastname = '{$lastname_esc}', type = 5, status = 0, must_change_password = 1, student_list_id = '{$student_list_id}'");
       if (!$ins_user) {
           $this->conn->query("ROLLBACK");
           $resp['status'] = 'failed';
           $resp['msg'] = 'Unable to submit your enrollment. Please try again.';
           return json_encode($resp);
       }

       // ---- Step 8: Log notification ----
        $notification_message = $student_type === EnrollmentWorkflow::TRANSFEREE
            ? "Your transferee application for {$academic_year_esc} - {$semester_esc} is pending evaluation."
            : "Your enrollment application for {$academic_year_esc} - {$semester_esc} is pending staff review. Subjects will be assigned during enrollment processing.";
        $notification_message_esc = $this->conn->real_escape_string($notification_message);
        $this->conn->query("INSERT INTO `student_notifications` (student_id, title, message, type, date_created) VALUES ('{$student_list_id}', 'Enrollment Application Submitted', '{$notification_message_esc}', 'enrollment', NOW())");

       if (!$this->conn->query("COMMIT")) {
           $this->conn->query("ROLLBACK");
           return json_encode(['status'=>'failed', 'msg'=>'Unable to submit your enrollment. Please try again.']);
       }

       $resp['status'] = 'success';
       $resp['msg'] = 'Enrollment application submitted successfully. Current status: ' . $request_status . '.';
       $resp['request_id'] = $request_id;
       $resp['student_id'] = $student_list_id;
       $resp['username'] = $username;
       $resp['academic_year'] = $academic_year;
       $resp['semester'] = $semester;
       $resp['total_units'] = 0;
       $resp['student_type'] = $student_type;
       $resp['student_name'] = $firstname . ' ' . ($middlename ? $middlename . ' ' : '') . $lastname;
       $print_token = bin2hex(random_bytes(24));
       if (!isset($_SESSION['enrollment_print_tokens']) || !is_array($_SESSION['enrollment_print_tokens'])) {
           $_SESSION['enrollment_print_tokens'] = array();
       }
       $_SESSION['enrollment_print_tokens'][(int)$request_id] = $print_token;
       $resp['print_token'] = $print_token;

       return json_encode($resp);
        } finally {
            try {
                if ($student_locked === 1) $this->conn->query("SELECT RELEASE_LOCK('{$student_lock_esc}')");
            } finally {
                $this->conn->query("SELECT RELEASE_LOCK('{$username_lock_esc}')");
            }
        }
   }

	public function logout(){
		$id = isset($_SESSION['userdata']['id']) ? (int)$_SESSION['userdata']['id'] : 0;
		$type = isset($_SESSION['userdata']['type']) ? (int)$_SESSION['userdata']['type'] : 0;
		$label = ($type === 1) ? 'Registrar' : (($type === 2) ? 'Enrollment Coordinator' : (($type === 3) ? 'Evaluator' : (($type === 4) ? 'Faculty' : 'Student')));
		if($id > 0){
			$this->log_auth_event(
				'Logout',
				$label.' signed out of the system.',
				$label,
				($type === 5 ? 'student' : (($type === 4) ? 'faculty' : (in_array($type, array(1,2,3), true) ? 'staff' : 'system'))),
				'Success'
			);
			// A logout must immediately remove the account from Active Users.
			$this->conn->query("UPDATE `users` SET `last_activity` = NULL WHERE id = '{$id}'");
		}
		if($this->settings->sess_des()){
			redirect('admin/login.php');
		}
	}
	public function student_logout(){
		$id = isset($_SESSION['userdata']['id']) ? (int)$_SESSION['userdata']['id'] : 0;
		if($id > 0){
			$this->log_auth_event(
				'Logout',
				'Student signed out of the Student Portal.',
				'Student',
				'student',
				'Success'
			);
			$this->conn->query("UPDATE `users` SET `last_activity` = NULL WHERE id = '{$id}'");
		}
		if($this->settings->sess_des()){
			redirect('student/login.php');
		}
	}
	function employee_login(){
        if (!isset($_POST['email'], $_POST['password']) || !is_string($_POST['email']) || !is_string($_POST['password']) || $_POST['email'] === '' || $_POST['password'] === '') {
            return json_encode(array('status'=>'failed','msg'=>'Email and password are required.'));
        }
		$email = $_POST['email'];
		$password = $_POST['password'];
		$resp = array();
		$stmt = $this->conn->prepare("SELECT *,concat(lastname,', ',firstname,' ',middlename) as fullname from employee_list where email = ? and `password` = ? ");
		$pw = md5($password);
		$stmt->bind_param('ss',$email,$pw);
		$stmt->execute();
		$qry = $stmt->get_result();
		if($this->conn->error){
			$resp['status'] = 'failed';
			$resp['msg'] = "An error occurred while fetching data. Error:". $this->conn->error;
		}else{
			if($qry->num_rows > 0){
				$res = $qry->fetch_array();
				if($res['status'] == 1){
					foreach($res as $k => $v){
						$this->settings->set_userdata($k,$v);
					}
					$this->settings->set_userdata('login_type',2);
			// employee_list is a legacy portal table and has no presence columns.
				$this->log_auth_event(
					'Login',
					$this->auth_display_name($res).' signed in to the employee portal.',
					'Staff',
					'staff',
					'Success'
				);
					$resp['status'] = 'success';
				}else{
					$resp['status'] = 'failed';
					$resp['msg'] = "Your Account is Inactive. Please Contact the Management to verify your account.";
				}
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = "Invalid email or password.";
			}
		}
		return json_encode($resp);
	}
	public function employee_logout(){
		$id = isset($_SESSION['userdata']['id']) ? (int)$_SESSION['userdata']['id'] : 0;
		if($id > 0){
			$this->log_auth_event(
				'Logout',
				'Staff member signed out of the employee portal.',
				'Staff',
				'staff',
				'Success'
			);
		}
		if($this->settings->sess_des()){
			redirect('./login.php');
		}
	}
}
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
$action = isset($_GET['f']) && is_string($_GET['f']) ? strtolower($_GET['f']) : 'none';
$auth = new Login();
switch ($action) {
	case 'login':
		echo $auth->login();
		break;
 	case 'student_login':
 		echo $auth->student_login();
 		break;
  	case 'register_student':
  		echo $auth->register_student();
  		break;
   	case 'submit_enrollment_application':
   		echo $auth->submit_enrollment_application();
   		break;
   	case 'submit_enrollment_form':
   		echo $auth->submit_enrollment_form();
   		break;
  	case 'logout':
		echo $auth->logout();
		break;
	case 'student_logout':
		echo $auth->student_logout();
		break;
  	case 'elogin':
		echo $auth->employee_login();
	break;
	case 'elogout':
		echo $auth->employee_logout();
	break;
	default:
		echo $auth->index();
		break;
}
}
