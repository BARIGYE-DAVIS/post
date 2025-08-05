<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'socialmedia');

// Site configuration
define('SITE_NAME', 'AI Social Content Generator');
define('SITE_URL', 'http://localhost/post');
define('ADMIN_URL', SITE_URL . '/admin');

// Debug mode
define('DEBUG_MODE', true);

// Database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    if (DEBUG_MODE) {
        die("Connection failed: " . $e->getMessage());
    } else {
        die("Database connection failed. Please try again later.");
    }
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['admin_id']);
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit();
    }
}

function redirectIfNotAdmin() {
    if (!isAdmin()) {
        header('Location: ' . ADMIN_URL . '/login.php');
        exit();
    }
}

function getAdminInfo() {
    global $pdo;
    if (!isAdmin()) {
        return null;
    }
    
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    return $stmt->fetch();
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

function debugLog($message, $data = null) {
    if (DEBUG_MODE) {
        $log_message = "[" . date('Y-m-d H:i:s') . "] " . $message;
        if ($data) {
            $log_message .= " - " . print_r($data, true);
        }
        error_log($log_message);
    }
}
?>