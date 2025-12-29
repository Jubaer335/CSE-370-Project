<?php
// Database connection settings
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'project');

// Connect to database
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Database Connection Error: " . $conn->connect_error . 
            "<br><br>Please check:<br>" .
            "1. MySQL is running in XAMPP Control Panel<br>" .
            "2. Database '" . DB_NAME . "' exists in phpMyAdmin<br>" .
            "3. Database username and password are correct");
    }
    
    $conn->set_charset("utf8mb4");
    return $conn;
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['profile_ID']);
}

// Get current user's ID
function getCurrentUserId() {
    return isset($_SESSION['profile_ID']) ? $_SESSION['profile_ID'] : null;
}

// Redirect to login if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}
?>
