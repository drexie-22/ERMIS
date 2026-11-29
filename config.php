<?php
ob_start();
ini_set('date.timezone','Asia/Manila');
date_default_timezone_set('Asia/Manila');
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/init.php';
require_once(__DIR__ . '/initialize.php');
require_once(__DIR__.'/classes/StudentAddress.php');
require_once(__DIR__ . '/classes/DBConnection.php');
require_once(__DIR__ . '/classes/SystemSettings.php');
require_once(__DIR__ . '/classes/Master.php');
$db = new DBConnection;
$conn = $db->conn;

// Lightweight presence heartbeat. A user remains "active" only while their
// authenticated session is making requests; updates are throttled to once a
// minute to avoid adding a write on every request.
if (!empty($_SESSION['userdata']['id']) && !empty($_SESSION['userdata']['login_type'])) {
    $presence_now = time();
    if (empty($_SESSION['_presence_heartbeat']) || ($presence_now - (int)$_SESSION['_presence_heartbeat']) >= 60) {
        $presence_user_id = (int)$_SESSION['userdata']['id'];
        $conn->query("UPDATE `users` SET `last_activity` = NOW() WHERE `id` = '{$presence_user_id}'");
        $_SESSION['_presence_heartbeat'] = $presence_now;
    }
}

// Auto-update deadline statuses
if (!class_exists('Master')) {
    require_once(__DIR__ . '/classes/Master.php');
}

if (class_exists('Master')) {
    $deadline_updater = new Master();
    $deadline_updater->auto_update_deadline_statuses();
}


function redirect($url=''){
	if(!empty($url))
	echo '<script>location.href="'.base_url .$url.'"</script>';
}

function validate_image(?string $file){
	if(!empty($file)){
			// exit;
        $ex = explode('?',$file);
        $file = $ex[0];
        $param =  isset($ex[1]) ? '?'.$ex[1]  : '';
		if(is_file(base_app.$file)){
			return base_url.$file.$param;
		}else{
			return base_url.'dist/img/no-image-available.png';
		}
	}else{
		return base_url.'dist/img/no-image-available.png';
	}
}
function isMobileDevice(){
    $aMobileUA = array(
        '/iphone/i' => 'iPhone', 
        '/ipod/i' => 'iPod', 
        '/ipad/i' => 'iPad', 
        '/android/i' => 'Android', 
        '/blackberry/i' => 'BlackBerry', 
        '/webos/i' => 'Mobile'
    );

    //Return true if Mobile User Agent is detected
    foreach($aMobileUA as $sMobileKey => $sMobileOS){
        if(preg_match($sMobileKey, $_SERVER['HTTP_USER_AGENT'] ?? '')){
            return true;
        }
    }
    //Otherwise return false..  
    return false;
}
/** Enrollment descriptive fields only; account values and codes stay exact. */
function enrollment_text_fields(){
    return [
        'firstname', 'middlename', 'lastname', 'nationality', 'religion', 'fb_name',
        // Structured present/permanent addresses already use canonical location names.
        'birthplace', 'strand_name',
        'shs_name', 'shs_address', 'course_name', 'college_name', 'college_address',
        'father_name', 'father_address', 'mother_name', 'mother_address',
        'guardian_name', 'guardian_address', 'guardian_relationship'
    ];
}

function normalize_enrollment_text($value){
    if ($value === null) return null;
    // Raise word initials only: retain McDonald, deGuzman, STEM and N/A.
    return preg_replace_callback('/(^|[\s\-\x{2010}\x{2011}])([\p{L}][\p{L}\p{M}\'\x{2019}]*)/u', function($match){
        $word = $match[2];
        $lower = function_exists('mb_strtolower') ? mb_strtolower($word, 'UTF-8') : strtolower($word);
        if ($word !== $lower) return $match[0];
        $initial = function_exists('mb_substr')
            ? mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($word, 1, null, 'UTF-8')
            : ucfirst($word);
        return $match[1] . $initial;
    }, trim((string)$value));
}

function valid_enrollment_mobile($value){
    return is_string($value) && preg_match('/\A09[0-9]{9}\z/', $value) === 1;
}

/** Validate a single mobile number: exactly 11 digits starting with 09.
 *  Returns the trimmed digit string, or null when the value is the string
 *  "N/A" (all roles) or empty (staff forms, optional in staff-facing edit). */
function validate_enrollment_mobile($value, $allow_na = true) {
    if ($value === null) return null;
    $v = trim((string)$value);
    if ($v === '') return null;
    if ($allow_na && strtoupper($v) === 'N/A') return 'N/A';
    if (!preg_match('/\A09[0-9]{9}\z/', $v)) {
        throw new InvalidArgumentException('Contact number must contain exactly 11 digits and start with 09.');
    }
    return $v;
}
ob_end_flush();
?>
