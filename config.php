<?php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(0);
// Database connection
$host = "localhost";
$username = "root";
$password = "";
$database = "exam_seat_allocation";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Sanitize input function with existence check
if (!function_exists('sanitizeInput')) {
    function sanitizeInput($data) {
        global $conn;
        return htmlspecialchars(strip_tags($conn->real_escape_string(trim($data))));
    }
}

// Define other configuration constants if needed
define('MAX_LOGIN_ATTEMPTS', 5);
define('SESSION_TIMEOUT', 1800); // 30 minutes
?>