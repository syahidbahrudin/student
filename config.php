<?php
// config.php
// Central configuration file.
// - Creates a MySQLi connection using XAMPP defaults.
// - Starts a PHP session.
// - Provides a small helper for safe HTML output.

// Security note:
// In production you should NOT hard-code credentials and you should NOT use the root user.
// For this assignment we use XAMPP defaults to keep setup simple.

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = ''; // XAMPP default (empty password)
$dbName = 'student_portal';

$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);

if ($conn->connect_error) {
    die('Database connection failed: ' . htmlspecialchars($conn->connect_error));
}

// Start or resume the session on every page that includes this file,
// and enforce basic security controls for cookies and inactivity.
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps, // Becomes true when served over HTTPS (SR2)
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

// Implement simple inactivity timeout (SR3).
if (!empty($_SESSION['last_activity'])) {
    $now = time();
    $maxIdleSeconds = 15 * 60; // 15 minutes of inactivity
    if ($now - (int)$_SESSION['last_activity'] > $maxIdleSeconds) {
        $_SESSION = [];
        session_destroy();
        session_start();
    }
}
$_SESSION['last_activity'] = time();

/**
 * Escape output to reduce risk of XSS when echoing user or DB data.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>


