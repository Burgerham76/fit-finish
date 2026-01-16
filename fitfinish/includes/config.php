<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root'); // Change if needed
define('DB_PASS', ''); // Change if needed
define('DB_NAME', 'fit_and_finish');

// Site configuration
define('SITE_URL', 'http://localhost/fitfinish');
define('SITE_NAME', 'Fit & Finish');

// File upload configuration
define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/fitfinish/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif']);

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database connection
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    die("Database connection error: " . $e->getMessage());
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Get user role
function getUserRole() {
    return $_SESSION['role'] ?? 'guest';
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: login.php');
        exit();
    }
}

// Redirect if not admin
function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: index.php');
        exit();
    }
}

// Redirect if not vendor
function requireVendor() {
    requireLogin();
    if ($_SESSION['role'] !== 'vendor') {
        header('Location: index.php');
        exit();
    }
}

// Sanitize input
function sanitize($input) {
    global $conn;
    return htmlspecialchars(strip_tags(trim($input)));
}
?>