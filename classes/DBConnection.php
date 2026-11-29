<?php
require_once __DIR__ . '/../initialize.php';
// Direct JSON endpoints need a structured failure even when bootstrap or SQL
// throws. Included classes do not replace the caller's exception handler.
$endpointScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if (in_array($endpointScript, array(__DIR__.'/Master.php', __DIR__.'/Ajax.php', __DIR__.'/Login.php', __DIR__.'/Users.php', __DIR__.'/SystemSettings.php'), true)
    || in_array(str_replace('\\', '/', (string)$endpointScript), array_map(function ($file) { return str_replace('\\', '/', __DIR__.'/'.$file); }, array('Master.php','Ajax.php','Login.php','Users.php','SystemSettings.php')), true)) {
    set_exception_handler(function (Throwable $error) {
        error_log('ERMIS endpoint failure ['.get_class($error).']: '.$error->getMessage().' in '.$error->getFile().':'.$error->getLine());
        http_response_code(500);
        if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('status'=>'failed','msg'=>'The request could not be completed. Check the application error log.'));
    });
}
unset($endpointScript);
class DBConnection{

    private $host = DB_SERVER;
    private $username = DB_USERNAME;
    private $password = DB_PASSWORD;
    private $database = DB_NAME;
    
    public $conn;

    // Return the existing AJAX failure shape before coercing malformed fields.
    protected function request_error(array $required = array(), array $lists = array(), ?array $input = null) {
        $input = $input ?? $_POST;
        foreach ($input as $field => $value) {
            if (in_array($field, $lists, true)) {
                if (!is_array($value)) return json_encode(array('status'=>'failed','msg'=>'Invalid field: '.$field));
                foreach ($value as $item) {
                    if (!is_scalar($item)) return json_encode(array('status'=>'failed','msg'=>'Invalid list: '.$field));
                }
            } elseif (!is_scalar($value)) {
                return json_encode(array('status'=>'failed','msg'=>'Invalid field: '.$field));
            }
        }
        foreach ($required as $field) {
            if (!isset($input[$field]) || trim((string)$input[$field]) === '') return json_encode(array('status'=>'failed','msg'=>'Required field: '.$field));
        }
        return null;
    }
    
    protected function upload_error($field, $needsGd = false) {
        if (!isset($_FILES[$field])) return null;
        $file = $_FILES[$field];
        if (!is_array($file) || !isset($file['error'], $file['tmp_name'], $file['name'], $file['size'])
            || !is_int($file['error']) || !is_string($file['tmp_name']) || !is_string($file['name']) || !is_int($file['size'])) return 'Invalid upload metadata.';
        if ($file['error'] === UPLOAD_ERR_NO_FILE) return null;
        if ($file['error'] !== UPLOAD_ERR_OK) return 'The upload failed. Check the file size and server upload configuration.';
        if (!is_uploaded_file($file['tmp_name']) || !is_readable($file['tmp_name'])) return 'The temporary upload is unavailable.';
        if ($needsGd && !extension_loaded('gd')) return 'Image uploads require the PHP GD extension.';
        if (!is_dir(base_app.'uploads') || !is_writable(base_app.'uploads')) return 'The uploads directory is unavailable or not writable.';
        return null;
    }

    public function __construct(){

        if (!isset($this->conn)) {
            // Keep SQL failures explicit on every supported PHP runtime.
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            
            $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database, DB_PORT);
            
            if ($this->conn->connect_error) {
                echo 'Cannot connect to database server: ' . $this->conn->connect_error;
                exit;
            }
            $this->conn->set_charset('utf8mb4');
            $this->conn->query("SET time_zone = '+08:00'");
        }    
        
    }
    public function __destruct(){
        $connection = $this->conn;
        $this->conn = null;
        if ($connection instanceof mysqli) {
            try {
                $connection->close();
            } catch (Error $error) {
                // A caller may already have closed the shared connection.
                // Do not conceal any other cleanup failure.
                if ($error->getMessage() !== 'mysqli object is already closed') throw $error;
            }
        }
    }
}
?>
