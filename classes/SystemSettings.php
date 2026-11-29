<?php
// Also serves a direct AJAX endpoint: load its dependencies without recursing
// through config.php before the SystemSettings class has been declared.
require_once __DIR__ . '/DBConnection.php';
if (session_status() === PHP_SESSION_NONE) session_start();
class SystemSettings extends DBConnection{
	public function __construct(){
		parent::__construct();
	}
	function check_connection(){
		return($this->conn);
	}
	function load_system_info(){
		// if(!isset($_SESSION['system_info'])){
			$sql = "SELECT * FROM system_info";
			$qry = $this->conn->query($sql);
				while($row = $qry->fetch_assoc()){
					$_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
				}
		// }
	}
	function update_system_info(){
		$sql = "SELECT * FROM system_info";
		$qry = $this->conn->query($sql);
			while($row = $qry->fetch_assoc()){
				if(isset($_SESSION['system_info'][$row['meta_field']]))unset($_SESSION['system_info'][$row['meta_field']]);
				$_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
			}
		return true;
	}
	function update_settings_info(){
		if (($error = $this->request_error(array(), array('content'))) !== null) {
			error_log('System settings rejected: '.$error);
			return false;
		}
		foreach (array('img', 'cover') as $field) {
			if (($error = $this->upload_error($field, true)) !== null) {
				error_log('System settings rejected: '.$error);
				return false;
			}
		}
		foreach ($_POST['content'] ?? array() as $name => $value) {
			if (!is_string($name) || !preg_match('/\A[a-zA-Z0-9_-]+\z/', $name)) throw new InvalidArgumentException('Invalid content filename.');
			$path = base_app.$name.'.html';
			if ((file_exists($path) && !is_writable($path)) || (!file_exists($path) && !is_writable(base_app))) throw new RuntimeException('Content destination is not writable.');
		}
		$data = "";
		foreach ($_POST as $key => $value) {
			if ($key === 'content') continue;
			$meta_field = $this->conn->real_escape_string((string)$key);
			if(isset($_SESSION['system_info'][$key])){
				$value = str_replace("'", "&apos;", $value);
				$value = $this->conn->real_escape_string($value);
				$qry = $this->conn->query("UPDATE system_info set meta_value = '{$value}' where meta_field = '{$meta_field}' ");
			}else{
				$value = $this->conn->real_escape_string((string)$value);
				$qry = $this->conn->query("INSERT into system_info set meta_value = '{$value}', meta_field = '{$meta_field}' ");
			}
		}
		if(isset($_POST['content']))
		foreach($_POST['content'] as $k => $v){
			if (file_put_contents(base_app.$k.'.html', $v) === false) throw new RuntimeException('Unable to save settings content.');

		}
		$resp['msg'] = "System Info Successfully Updated.";
		
		if(isset($_FILES['img']) && $_FILES['img']['tmp_name'] != ''){
			$fname = 'uploads/logo-'.(time()).'.png';
			$dir_path =base_app. $fname;
			$upload = $_FILES['img']['tmp_name'];
			$type = mime_content_type($upload);
			// echo $type;exit;
			$allowed = array('image/png','image/jpeg');
			if(!in_array($type,$allowed)){
				$resp['msg'] .=" But Image failed to upload due to invalid file type.";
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
					}else{
					$resp['msg'].=" But Image failed to upload due to unkown reason.";
					}
				}
			}
			if(isset($uploaded_img) && $uploaded_img == true){
				if(isset($_SESSION['system_info']['logo'])){
					$qry = $this->conn->query("UPDATE system_info set meta_value = '{$fname}' where meta_field = 'logo' ");
					if(is_file(base_app.$_SESSION['system_info']['logo'])) unlink(base_app.$_SESSION['system_info']['logo']);
				}else{
					$qry = $this->conn->query("INSERT into system_info set meta_value = '{$fname}',meta_field = 'logo' ");
				}
				unset($uploaded_img);
			}
		}
		if(isset($_FILES['cover']) && $_FILES['cover']['tmp_name'] != ''){
			$fname = 'uploads/cover-'.time().'.png';
			$dir_path =base_app. $fname;
			$upload = $_FILES['cover']['tmp_name'];
			$type = mime_content_type($upload);
			$allowed = array('image/png','image/jpeg');
			if(!in_array($type,$allowed)){
				$resp['msg'].=" But Image failed to upload due to invalid file type.";
			}else{
				$new_height = 720; 
				$new_width = 1280; 
		
				$img_size = getimagesize($upload);
				if($img_size === false){
					$resp['msg'].=" But Image failed to upload due to invalid image file.";
				}else{
					list($width, $height) = $img_size;
					$t_image = imagecreatetruecolor($new_width, $new_height);
					$gdImg = ($type == 'image/png')? imagecreatefrompng($upload) : imagecreatefromjpeg($upload);
					if($gdImg){
						imagecopyresampled($t_image, $gdImg, 0, 0, 0, 0, $new_width, $new_height, $width, $height);
						if(is_file($dir_path))
						unlink($dir_path);
						$uploaded_img = imagepng($t_image,$dir_path);
						imagedestroy($gdImg);
						imagedestroy($t_image);
					}else{
					$resp['msg'].=" But Image failed to upload due to unkown reason.";
					}
				}
			}
			if(isset($uploaded_img) && $uploaded_img == true){
				if(isset($_SESSION['system_info']['cover'])){
					$qry = $this->conn->query("UPDATE system_info set meta_value = '{$fname}' where meta_field = 'cover' ");
					if(is_file(base_app.$_SESSION['system_info']['cover'])) unlink(base_app.$_SESSION['system_info']['cover']);
				}else{
					$qry = $this->conn->query("INSERT into system_info set meta_value = '{$fname}',meta_field = 'cover' ");
				}
				unset($uploaded_img);
			}
		}
		
		$update = $this->update_system_info();
		$flash = $this->set_flashdata('success',$resp['msg']);
		if($update && $flash){
			// var_dump($_SESSION);
			return true;
		}
	}
	function set_userdata($field='',$value=''){
		if($field !== ''){
			$_SESSION['userdata'][$field]= $value;
		}
	}
	function userdata($field = ''){
		if(!empty($field)){
			if(isset($_SESSION['userdata'][$field]))
				return $_SESSION['userdata'][$field];
			else
				return null;
		}else{
			return false;
		}
	}
	function set_flashdata($flash='',$value=''){
		if(!empty($flash) && !empty($value)){
			$_SESSION['flashdata'][$flash]= $value;
		return true;
		}
	}
	function chk_flashdata($flash = ''){
		if(isset($_SESSION['flashdata'][$flash])){
			return true;
		}else{
			return false;
		}
	}
	function flashdata($flash = ''){
		if(!empty($flash) && isset($_SESSION['flashdata'][$flash])){
			$_tmp = $_SESSION['flashdata'][$flash];
			unset($_SESSION['flashdata'][$flash]);
			return $_tmp;
		}else{
			return false;
		}
	}
	function sess_des(){
		if(isset($_SESSION['userdata'])){
				unset($_SESSION['userdata']);
			return true;
		}
			return true;
	}
	function info($field=''){
		if(!empty($field)){
			if(isset($_SESSION['system_info'][$field]))
				return $_SESSION['system_info'][$field];
			else
				return false;
		}else{
			return false;
		}
	}
	function set_info($field='',$value=''){
		if(!empty($field) && !empty($value)){
			$_SESSION['system_info'][$field] = $value;
		}
	}
	function notify_user($user_id, $title, $message, $type='system', $reference_id=null){
		$user_id = intval($user_id);
		$title = $this->conn->real_escape_string($title);
		$message = $this->conn->real_escape_string($message);
		$type = $this->conn->real_escape_string($type);
		$ref = $reference_id !== null ? intval($reference_id) : 'NULL';
		$this->conn->query("INSERT INTO `user_notifications` SET user_id = '{$user_id}', title = '{$title}', message = '{$message}', type = '{$type}', reference_id = {$ref}, date_created = NOW()");
	}
}
$_settings = new SystemSettings();
$_settings->load_system_info();
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
$action = isset($_GET['f']) && is_string($_GET['f']) ? strtolower($_GET['f']) : 'none';
switch ($action) {
	case 'update_settings':
		echo $_settings->update_settings_info();
		break;
	default:
		// echo $sysset->index();
		break;
}
}
?>
