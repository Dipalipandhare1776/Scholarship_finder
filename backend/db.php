<?php
// ScholarMatch database connection.
// XAMPP settings from this project: MySQL port 3307, database scholar_match.

$host = "127.0.0.1";
$username = "root";
$password = ""; // Default XAMPP password. Change this if you set one.
$database = "scholar_match";
$port = 3307;

$conn = new mysqli($host, $username, $password, $database, $port);

if ($conn->connect_error) {
    http_response_code(500);
    die("Database connection failed. Check backend/db.php settings and make sure MySQL is running.");
}

$conn->set_charset("utf8mb4");
