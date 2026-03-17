<?php
/**
 * Database Configuration - Alumni Web Portal
 * All files are in ONE flat folder: www/alumni-portal/
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // WAMP default MySQL user
define('DB_PASS', '');           // WAMP default MySQL password (empty)
define('DB_NAME', 'alumni_portal');

// Site base URL - update if folder name differs
define('BASE_URL', 'http://localhost/alumni-portal');
define('SITE_NAME', 'Alumni Web Portal');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Create and return a MySQLi database connection
 */
function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die('<div style="font-family:sans-serif;padding:2rem;background:#fdf0f0;color:#c00;border:1px solid #fcc;border-radius:8px;margin:2rem;">
            <strong>Database Connection Failed:</strong> ' . $conn->connect_error . '<br><br>
            <small>Make sure WAMP is running and you have imported <strong>alumni_portal.sql</strong> via phpMyAdmin.</small>
        </div>');
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

/**
 * Redirect with a flash message stored in session
 */
function redirectWithMessage($url, $type, $message) {
    $_SESSION['flash_type']    = $type;
    $_SESSION['flash_message'] = $message;
    header("Location: $url");
    exit();
}

/**
 * Retrieve and clear flash message from session
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $flash = ['type' => $_SESSION['flash_type'] ?? 'info', 'message' => $_SESSION['flash_message']];
        unset($_SESSION['flash_type'], $_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

/**
 * Require alumni to be logged in; redirect to login.php otherwise
 */
function requireAlumniLogin() {
    if (!isset($_SESSION['alumni_id'])) {
        header('Location: login.php');
        exit();
    }
}

/**
 * Require admin to be logged in; redirect to admin_login.php otherwise
 */
function requireAdminLogin() {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: admin_login.php');
        exit();
    }
}

/**
 * Get current logged-in alumni data from DB
 */
function getCurrentAlumni() {
    if (!isset($_SESSION['alumni_id'])) return null;
    $conn = getConnection();
    $id   = (int)$_SESSION['alumni_id'];
    $res  = $conn->query("SELECT * FROM alumni WHERE id = $id LIMIT 1");
    $row  = $res ? $res->fetch_assoc() : null;
    $conn->close();
    return $row;
}

/**
 * Get current logged-in admin data from DB
 */
function getCurrentAdmin() {
    if (!isset($_SESSION['admin_id'])) return null;
    $conn = getConnection();
    $id   = (int)$_SESSION['admin_id'];
    $res  = $conn->query("SELECT * FROM admin WHERE id = $id LIMIT 1");
    $row  = $res ? $res->fetch_assoc() : null;
    $conn->close();
    return $row;
}

/**
 * Count unread messages for a given alumni ID
 */
function getUnreadCount($alumniId) {
    $conn = getConnection();
    $id   = (int)$alumniId;
    $res  = $conn->query("SELECT COUNT(*) as cnt FROM messages WHERE receiver_id = $id AND is_read = 0");
    $row  = $res ? $res->fetch_assoc() : ['cnt' => 0];
    $conn->close();
    return (int)$row['cnt'];
}

/**
 * Get initials from a full name (e.g. "John Doe" → "JD")
 */
function getInitials($name) {
    $parts = explode(' ', trim($name));
    return strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
}
?>
