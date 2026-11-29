<?php
require_once(__DIR__ . '/../config.php');
require_once(__DIR__ . '/Master.php');
Class Users extends Master {
	private $settings;
	public function __construct(){
		global $_settings;
		$this->settings = $_settings;
		parent::__construct();
	}
	public function __destruct(){
		parent::__destruct();
	}
	public function save_users(){
		$resp = array();
		foreach ($_POST as $value) {
			if (!is_scalar($value)) return json_encode(array('status'=>'failed','msg'=>'Invalid user field.'));
		}
		if (!isset($_POST['username']) || trim((string)$_POST['username']) === '') {
			return json_encode(array('status'=>'failed','msg'=>'Username is required.'));
		}
		$id = $_POST['id'] ?? '';
		if(!isset($_POST['status']) && $this->settings->userdata('login_type') == 1){
			$_POST['status'] = 1;
		}
		extract($_POST);
		$oid = $id ?? 0;
		$data = '';
		if(isset($oldpassword)){
			if(md5($oldpassword) != $this->settings->userdata('password')){
				$resp['status'] = 'failed';
				$resp['msg'] = 'Current password is incorrect.';
				return json_encode($resp);
			}
		}
		$username_esc = $this->conn->real_escape_string($username ?? '');
		$chk = $this->conn->query("SELECT * FROM `users` where username ='{$username_esc}' ".($id > 0 ? " and id!= '{$id}' " : ""))->num_rows;
		if($chk > 0){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Username already exists.';
			return json_encode($resp);
		}
		$typeValue = (int)($type ?? 0);
		$emailValue = trim((string)($_POST['email'] ?? ''));
		if($typeValue === 4 && $emailValue !== '' && !filter_var($emailValue, FILTER_VALIDATE_EMAIL)){
			return json_encode(array('status'=>'failed','msg'=>'Enter a valid Faculty email address.'));
		}
		foreach($_POST as $k => $v){
			if(in_array($k,array('firstname','middlename','lastname','username','type','status')) || ($k === 'email' && $typeValue === 4)){
				$v = $this->conn->real_escape_string($v);
				if(!empty($data)) $data .=" , ";
				$data .= " {$k} = '{$v}' ";
			}
		}
		if(!empty($password)){
			$password = md5($password);
			if(!empty($data)) $data .=" , ";
			$data .= " `password` = '{$password}' ";
		}

		if(empty($id)){
			$qry = $this->conn->query("INSERT INTO users set {$data}");
			if($qry){
				$id = $this->conn->insert_id;
				$this->settings->set_flashdata('success','User Details successfully saved.');
				$resp['status'] = 'success';
				$resp['msg'] = 'User Details successfully saved.';
				// Credentials are deliberately excluded from the log entry.
				$this->log_action(
					'User Management',
					'User account created',
					"Created the user account of {$this->user_activity_label($id)}.",
					$this->user_activity_label($id),
					array('related_type' => 'user', 'related_id' => (int)$id, 'status' => 'Created')
				);
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = 'An error occurred while saving user.';
				$resp['err'] = $this->conn->error;
			}

		}else{
			$qry = $this->conn->query("UPDATE users set $data where id = {$id}");
			if($qry){
				$this->settings->set_flashdata('success','User Details successfully updated.');
				$resp['status'] = 'success';
				$resp['msg'] = 'User Details successfully updated.';
				// Credentials are deliberately excluded from the log entry.
				$this->log_action(
					'User Management',
					'User account updated',
					"Updated the user account of {$this->user_activity_label($id)}.",
					$this->user_activity_label($id),
					array('related_type' => 'user', 'related_id' => (int)$id, 'status' => 'Updated')
				);
				if($id == $this->settings->userdata('id')){
					foreach($_POST as $k => $v){
						if($k != 'id'){
							$this->settings->set_userdata($k,$v);
						}
					}
				}
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = 'An error occurred while updating user.';
				$resp['err'] = $this->conn->error;
			}
		}
		return json_encode($resp);
	}
	
	public function delete_users(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		$resp = array();
		if(($failure = $this->require_delete_password_confirmation()) !== null) return $failure;
		extract($_POST);
		$id = (int)$id;
		$label = $this->user_activity_label($id);

		// Safety: prevent deletion of Registrar account and prevent self-deletion.
		// If the acting registrar tries to delete another registrar account,
		// block it (a system should normally have exactly one registrar).
		if($id <= 1){
			$resp['status'] = 'failed';
			$resp['msg'] = "The root system account cannot be deleted.";
			return json_encode($resp);
		}

		$user_type_row = $this->conn->query("SELECT `type` FROM `users` WHERE id = '{$id}' LIMIT 1")->fetch_array();
		$user_type = isset($user_type_row['type']) ? (int)$user_type_row['type'] : 0;
		if($user_type == 1){
			$resp['status'] = 'failed';
			$resp['msg'] = "The Registrar account cannot be deleted. Archive it instead if needed.";
			return json_encode($resp);
		}

		if($id == $this->settings->userdata('id')){
			$resp['status'] = 'failed';
			$resp['msg'] = "You cannot delete your own account.";
			return json_encode($resp);
		}

		$label = $this->user_activity_label($id);
		$role_name = $this->activity_role_label($user_type);

		// Optional soft-delete / deactivation path.
		if(isset($_POST['soft_delete']) && $_POST['soft_delete'] == '1'){
			$qry = $this->conn->query("UPDATE `users` SET `status` = 0 WHERE id = '{$id}'");
			if($qry){
				$this->settings->set_flashdata('success', "User account of {$label} has been deactivated.");
				$resp['status'] = 'success';
				$this->log_action(
					'User Management',
					'User account deactivated',
					"Deactivated the account of {$label}.",
					NULL,
					array('related_type' => 'user', 'related_id' => (int)$id, 'status' => 'Deactivated', 'role_label' => $role_name)
				);
			}else{
				$resp['status'] = 'failed';
				$resp['msg'] = 'An error occurred while deactivating the account.';
			}
			return json_encode($resp);
		}

		// Regular (non-Registrar) accounts may be permanently deleted.
		// Activity log entries are intentionally preserved for audit history.
		$qry = $this->conn->query("DELETE FROM `users` WHERE id = '{$id}'");
		if($qry){
			$this->settings->set_flashdata('success', "User account of {$label} has been deleted.");
			$resp['status'] = 'success';
			$this->log_action(
				'User Management',
				'User account deleted',
				"Deleted the account of {$label}.",
				NULL,
				array('related_type' => 'user', 'related_id' => (int)$id, 'status' => 'Deleted', 'role_label' => $role_name)
			);
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred while deleting the user account.';
		}
		return json_encode($resp);
	}

	function user_activity_label($user_id){
		$user_id = (int)$user_id;
		$qry = $this->conn->query("SELECT CONCAT(firstname, ' ', lastname) AS name, username, type FROM `users` WHERE id = '{$user_id}' LIMIT 1");
		if($qry && $qry->num_rows > 0){
			$row = $qry->fetch_assoc();
			$name = trim((string)$row['name']);
			if($name === '') $name = (string)$row['username'];
			return $name.' ('.$this->activity_role_label($row['type']).')';
		}
		return 'User #'.$user_id;
	}
	public function verify_user(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		$resp = array();
		extract($_POST);
		$label = $this->user_activity_label($id);
		$update = $this->conn->query("UPDATE `users` set status = 1 where id = '{$id}'");
		if($update){
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success','User has been activated successfully.');
			$this->log_action(
				'User Management',
				'User account activated',
				"Activated the user account of {$label}.",
				$label,
				array('related_type' => 'user', 'related_id' => (int)$id, 'status' => 'Active')
			);
		}else{
			$resp['status'] = 'failed';
			$resp['err'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	public function toggle_status(){
		if (($error = $this->request_error(array('id', 'status'))) !== null) return $error;
		$resp = array();
		$id = $_POST['id'];
		$status = $_POST['status'];
		$label = $this->user_activity_label($id);
		$update = $this->conn->query("UPDATE `users` set status = '{$status}' where id = '{$id}'");
		if($update){
			$action_text = $status == 1 ? 'Activated' : 'Deactivated';
			$resp['status'] = 'success';
			$this->settings->set_flashdata('success',"User has been {$action_text} successfully.");
			$this->log_action(
				'User Management',
				"User account {$action_text}",
				"{$action_text} the user account of {$label}.",
				$label,
				array('related_type' => 'user', 'related_id' => (int)$id, 'status' => $status == 1 ? 'Active' : 'Inactive')
			);
		}else{
			$resp['status'] = 'failed';
			$resp['err'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	public function reset_password(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		$resp = array();
		extract($_POST);
		$default_password = 'password123';
		$hashed_password = md5($default_password);
		$label = $this->user_activity_label($id);
		$update = $this->conn->query("UPDATE `users` set password = '{$hashed_password}', must_change_password = 1 where id = '{$id}'");
		if($update){
			$resp['status'] = 'success';
			$resp['default_password'] = $default_password;
			$this->settings->set_flashdata('success','Password has been reset successfully.');
			// NOTE: never log the password or its hash - only the fact that a
			// reset happened.
			$this->log_action(
				'User Management',
				'User password reset',
				"Reset the password of {$label} and required a password change on next sign in.",
				$label,
				array('related_type' => 'user', 'related_id' => (int)$id, 'status' => 'Reset')
			);
		}else{
			$resp['status'] = 'failed';
			$resp['err'] = $this->conn->error;
		}
		return json_encode($resp);
	}
	public function save_employee(){
		if (($error = $this->request_error()) !== null) return $error;
		if (($error = $this->upload_error('img')) !== null) return json_encode(array('status'=>'failed','msg'=>$error));
		$resp = array();
		$user_id = $this->settings->userdata('id');
		
		if(!empty($_POST['password'])){
			$_POST['password'] = md5($_POST['password']);
		}else{
			unset($_POST['password']);
		}
		
		$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
		
		$employee_columns = ['code','firstname','middlename','lastname','email','position','status'];
		$user_columns = ['firstname','middlename','lastname','email'];
		
		$employee_data = '';
		$user_data = '';
		
		foreach($_POST as $k => $v){
			if($k == 'id') continue;
			
			$v = $this->conn->real_escape_string($v);
			
			if(in_array($k, $employee_columns)){
				if(!empty($employee_data)) $employee_data .=" , ";
				$employee_data .= " {$k} = '{$v}' ";
			}
			
			if(in_array($k, $user_columns)){
				if(!empty($user_data)) $user_data .=" , ";
				$user_data .= " {$k} = '{$v}' ";
			}
		}
		
		if(!empty($_POST['password'])){
			if(!empty($user_data)) $user_data .=" , ";
			$user_data .= " `password` = '{$_POST['password']}' ";
		}
		
		$check = $this->conn->query("SELECT id FROM `employee_list` where id = '{$id}' ")->num_rows;
		
		if($check > 0){
			$save = true;
			if ($employee_data !== '') {
				$sql = "UPDATE employee_list set {$employee_data} where id = '{$id}' ";
				$save = $this->conn->query($sql);
			}
		}else{
			if(!empty($employee_data)){
				$sql = "INSERT INTO employee_list set id = '{$id}', {$employee_data}";
				$save = $this->conn->query($sql);
			}else{
				$save = true;
			}
		}
		
		if($save && !empty($user_data)){
			$this->conn->query("UPDATE users set {$user_data} where id = '{$user_id}'");
			foreach($_POST as $k => $v){
				if(in_array($k, $user_columns) && $k != 'id'){
					$this->settings->set_userdata($k, $v);
				}
			}
		}
		
		if($save){
			$resp['status'] = 'success';
			$resp['msg'] = 'Profile updated successfully.';
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred while saving profile: ' . $this->conn->error;
			$resp['err'] = $this->conn->error;
		}
		
		if(isset($_FILES['img']) && $_FILES['img']['tmp_name'] != ''){
			$eid = $id;
			$fname = 'uploads/employee-'.$eid.'.png';
			$dir_path =base_app. $fname;
			$upload = $_FILES['img']['tmp_name'];
			$type = mime_content_type($upload);
			$allowed = array('image/png','image/jpeg');
			if(!in_array($type,$allowed)){
				$resp['msg'].=" But Image failed to upload due to invalid file type.";
			}else{
				$new_height = 200; 
				$new_width = 200; 
		
				$img_size = getimagesize($upload);
				if($img_size === false){
					$resp['msg'].=" But Image failed to upload due to invalid image file.";
				}else{
					list($width, $height) = $img_size;
					$t_image = imagecreatetruecolor($new_width, $new_height);
					imagealphablending( $t_image, false );
					imagesavealpha( $t_image, true );
					$gdImg = ($type == 'image/png')? imagecreatefrompng($upload) : imagecreatefromjpeg($upload);
					if($gdImg){
						imagecopyresampled($t_image, $gdImg, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
						if(is_file($dir_path))
						unlink($dir_path);
						$uploaded_img = imagepng($t_image,$dir_path);
						imagedestroy($gdImg);
						imagedestroy($t_image);
						if(isset($uploaded_img)){
							$this->conn->query("UPDATE employee_list set `avatar` = CONCAT('{$fname}','?v=',unix_timestamp(CURRENT_TIMESTAMP)) where id = '{$eid}' ");
							if($this->settings->userdata('login_type') == 2 && $id == $this->settings->userdata('id')){
									$this->settings->set_userdata('avatar',$fname);
							}
						}
					}else{
					$resp['msg'].=" But Image failed to upload due to unkown reason.";
					}
				}
			}
		}
		
		if(isset($resp['msg']))
		$this->settings->set_flashdata('success',$resp['msg']);
		return  json_encode($resp);
	}
	public function delete_employee(){
		if (($error = $this->request_error(array('id'))) !== null) return $error;
		$resp = array();
		if(($failure = $this->require_delete_password_confirmation()) !== null) return $failure;
		extract($_POST);
		$id = (int)$id;
		if($id <= 0){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Invalid request.';
			return json_encode($resp);
		}

		$row = $this->conn->query("SELECT *, CONCAT(lastname,', ',firstname,' ',middlename) AS fullname FROM `employee_list` WHERE id = '{$id}' LIMIT 1")->fetch_array();
		if(!$row){
			$resp['status'] = 'failed';
			$resp['msg'] = 'Employee record not found.';
			return json_encode($resp);
		}
		$avatar  = (string)($row['avatar'] ?? '');
		$label   = trim((string)($row['fullname'] ?? ''));
		if($label === '') $label = 'Employee #'.$id;
		$role_name = trim((string)($row['position'] ?? ''));
		if($role_name === '') $role_name = 'Staff';

		// Safety: never allow deactivation of the currently authenticated user's own account.
		if($id == $this->settings->userdata('id')){
			$resp['status'] = 'failed';
			$resp['msg'] = "You cannot deactivate your own account.";
			return json_encode($resp);
		}

		// Soft-deactivate as the safer default for staff accounts (Requirement 20).
		$qry = $this->conn->query("UPDATE `employee_list` SET `status` = 0 WHERE id = '{$id}'");
		if($qry){
			$this->settings->set_flashdata('success', "Account of {$label} has been deactivated.");
			$resp['status'] = 'success';
			if(!empty($avatar) && is_file(base_app.$avatar)){
				$avatar = explode("?", $avatar)[0];
				if(is_file(base_app.$avatar)) unlink(base_app.$avatar);
			}
			$this->log_action(
				'User Management',
				'User account deactivated',
				"Deactivated the employee account of {$label} ({$role_name}).",
				NULL,
				array('related_type' => 'user', 'related_id' => $id, 'status' => 'Deactivated', 'role_label' => $role_name)
			);
		}else{
			$resp['status'] = 'failed';
			$resp['msg'] = 'An error occurred while deactivating the account.';
		}
		return json_encode($resp);
	}
	
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
$users = new Users();
$action = isset($_GET['f']) && is_string($_GET['f']) ? strtolower($_GET['f']) : 'none';
switch ($action) {
	case 'save':
		echo $users->save_users();
	break;
	case 'delete':
		echo $users->delete_users();
	break;
	case 'save_employee':
		echo $users->save_employee();
	break;
	case 'delete_employee':
		echo $users->delete_employee();
	break;
	case 'verify_user':
		echo $users->verify_user();
	break;
	case 'toggle_status':
		echo $users->toggle_status();
	break;
	case 'reset_password':
		echo $users->reset_password();
	break;
	default:
		// echo $sysset->index();
		break;
}
}

