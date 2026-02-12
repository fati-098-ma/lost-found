<?php
// ENABLE ERROR REPORTING
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// DEFINE BASE URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https://" : "http://";
define('BASE_URL', $protocol . $_SERVER['HTTP_HOST'] . '/lost-found/');

// DEFINE ROOT PATH
define('ROOT_PATH', realpath(__DIR__ . '/..'));

// In config.php
define('MESSAGE_CONTENT_COLUMN', 'content');

// SESSION CONFIGURATION
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'],
        'secure' => $protocol === 'https://',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
    // Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
}

// DATABASE CONFIGURATION
$host = 'localhost';
$dbname = 'lost-found';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// INCLUDE FUNCTIONS FILE
require_once ROOT_PATH . '/includes/function.php';
?>