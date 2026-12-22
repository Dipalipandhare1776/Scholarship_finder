<?php
// ScholarMatch database connection.
// Default configuration works for MySQL port 3307.
// To override locally (e.g., XAMPP MariaDB on port 3306), create backend/db.local.php
// returning an associative array with keys: host, username, password, database, port.

$dbConfig = [
    'host' => '127.0.0.1',
    'username' => 'root',
    'password' => '',
    'database' => 'scholar_match',
    'port' => 3307,
];

$localConfigFile = __DIR__ . '/db.local.php';
if (is_file($localConfigFile)) {
    $override = require $localConfigFile;
    if (is_array($override)) {
        $dbConfig = array_merge($dbConfig, $override);
    }
}

$host = $dbConfig['host'];
$username = $dbConfig['username'];
$password = $dbConfig['password'];
$database = $dbConfig['database'];
$port = (int)$dbConfig['port'];

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($host, $username, $password, $database, $port);

if ($conn->connect_error) {
    error_log('ScholarMatch DB connection failed: ' . $conn->connect_error);
    http_response_code(500);
    die('Database connection failed. Check backend/db.php or backend/db.local.php settings and make sure MySQL is running.');
}

$conn->set_charset('utf8mb4');
