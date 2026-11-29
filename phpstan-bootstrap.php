<?php
/**
 * PHPStan bootstrap file.
 * Defines constants and global variables so PHPStan can resolve
 * references that are normally set up at runtime by config.php / initialize.php.
 * Does NOT include class files that have side-effects (e.g. SystemSettings.php
 * instantiates itself at file scope and connects to MySQL).
 * PHPStan discovers class definitions from the scanned `classes` directory.
 */

// --- Constants normally defined in initialize.php ---
if (!defined('DB_SERVER')) define('DB_SERVER', '127.0.0.1');
if (!defined('DB_USERNAME')) define('DB_USERNAME', 'root');
if (!defined('DB_PASSWORD')) define('DB_PASSWORD', '');
if (!defined('DB_NAME')) define('DB_NAME', 'sis_db');
if (!defined('DB_PORT')) define('DB_PORT', 3306);
if (!defined('base_url')) define('base_url', '/rmis/');
if (!defined('base_app')) define('base_app', __DIR__ . '/');

// --- Helper functions normally defined in config.php ---
if (!function_exists('redirect')) {
    function redirect($url = '') {
        if (!empty($url)) {
            echo '<script>location.href="' . base_url . $url . '"</script>';
        }
    }
}
if (!function_exists('validate_image')) {
    function validate_image(?string $file) {
        return base_url . $file;
    }
}
if (!function_exists('isMobileDevice')) {
    function isMobileDevice() {
        return false;
    }
}

// --- Global variables normally set in config.php ---
// PHPStan scans the classes/ directory and discovers class definitions.
// We provide type hints here so 'global $conn' / 'global $_settings' resolve.
$GLOBALS['conn'] = @new mysqli();
if (class_exists('SystemSettings', false)) {
    $_settings = $GLOBALS['_settings'] = new SystemSettings();
} else {
    // When SystemSettings isn't loaded yet, declare the global with a stub
    // so PHPStan at least knows the variable is used. The type will be
    // resolved when PHPStan analyses the classes/ directory.
    /** @var \SystemSettings|null $_settings */
    $_settings = null;
    $GLOBALS['_settings'] = $_settings;
}
