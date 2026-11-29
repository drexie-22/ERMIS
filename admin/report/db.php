<?php
// db.php
require_once __DIR__ . '/../../initialize.php';
$host = DB_SERVER;
$db   = DB_NAME;
$user = DB_USERNAME;
$pass = DB_PASSWORD;
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=" . DB_PORT . ";dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    $pdo->exec("SET time_zone = '+08:00'");
} catch (\PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
