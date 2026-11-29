<?php
/** Shared dump execution; credentials never appear in the process command line. */
require_once __DIR__ . '/../initialize.php';
class DatabaseDump
{
    public static function executable(): string
    {
        $override = defined('RMIS_MYSQLDUMP') ? RMIS_MYSQLDUMP : getenv('RMIS_MYSQLDUMP');
        if ($override) {
            if (!is_file($override)) throw new RuntimeException('Configured RMIS_MYSQLDUMP file does not exist.');
            return $override;
        }
        $names = PHP_OS_FAMILY === 'Windows' ? ['mysqldump.exe', 'mariadb-dump.exe'] : ['mysqldump', 'mariadb-dump'];
        $directories = [dirname(PHP_BINARY, 2) . '/mysql/bin', dirname(__DIR__, 3) . '/mysql/bin'];
        $iniFile = php_ini_loaded_file();
        if ($iniFile) $directories[] = dirname($iniFile, 2) . '/mysql/bin';
        $directories = array_merge($directories, explode(PATH_SEPARATOR, (string)getenv('PATH')));
        foreach ($directories as $directory) foreach ($names as $name) {
            $candidate = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $name;
            if (is_file($candidate)) return $candidate;
        }
        throw new RuntimeException('mysqldump not found. Set RMIS_MYSQLDUMP in config.local.php.');
    }

    private static function option(string $value): string
    {
        return '"' . str_replace(["\\", '"', "\r", "\n"], ["\\\\", '\\"', '\\r', '\\n'], (string)$value) . '"';
    }

    /** Returns a verified nonempty temporary SQL path. Caller must delete it. */
    public static function create(bool $schemaOnly = false): string
    {
        if (!function_exists('proc_open')) throw new RuntimeException('PHP proc_open must be enabled for database backup.');
        $executable = self::executable();
        $directory = sys_get_temp_dir() . '/ermis-dump-' . bin2hex(random_bytes(12));
        if (!mkdir($directory, 0700)) throw new RuntimeException('Cannot create private backup temporary directory.');
        $options = $directory . '/client.cnf';
        $output = $directory . '/backup.sql';
        $errors = $directory . '/stderr.txt';
        try {
            $settings = "[client]\nhost=" . self::option(DB_SERVER) . "\nuser=" . self::option(DB_USERNAME)
                . "\npassword=" . self::option(DB_PASSWORD) . "\nport=" . (int)DB_PORT . "\n";
            if (file_put_contents($options, $settings) === false) throw new RuntimeException('Cannot write backup client options.');
            chmod($options, 0600);
            $command = [$executable, '--defaults-extra-file=' . $options, '--single-transaction', '--quick', '--skip-lock-tables',
                '--hex-blob', '--default-character-set=utf8mb4', '--routines', '--events', '--triggers', '--result-file=' . $output];
            if ($schemaOnly) { $command[] = '--no-data'; $command[] = '--skip-add-drop-table'; }
            $command[] = DB_NAME;
            $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['file', $directory . '/stdout.txt', 'w'], 2 => ['file', $errors, 'w']], $pipes, null, null, ['bypass_shell' => true]);
            if (!is_resource($process)) throw new RuntimeException('Cannot start database backup process.');
            fclose($pipes[0]);
            $status = proc_close($process);
            clearstatcache(true, $output);
            if ($status !== 0 || !is_file($output) || filesize($output) === 0) {
                $diagnostic = is_file($errors) ? (string)file_get_contents($errors) : '';
                if (DB_PASSWORD !== '') $diagnostic = str_replace(DB_PASSWORD, '[redacted]', $diagnostic);
                error_log('ERMIS mysqldump: ' . trim($diagnostic));
                // Do not expose client options, server addresses or account names to browsers.
                throw new RuntimeException('Database dump failed (exit ' . $status . '). Check server availability, credentials and dump privileges.');
            }
            return $output;
        } finally {
            foreach ([$options, $errors, $directory . '/stdout.txt'] as $file) if (is_file($file)) unlink($file);
            if (!isset($status) || $status !== 0 || !is_file($output) || filesize($output) === 0) {
                if (is_file($output)) unlink($output);
                rmdir($directory);
            }
        }
    }

    public static function cleanup(string $file): void
    {
        if (is_file($file)) unlink($file);
        rmdir(dirname($file));
    }
}
