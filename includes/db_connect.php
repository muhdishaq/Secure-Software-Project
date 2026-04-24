<?php
/**
 * AL-HAQIQA NEWS - Master Security & Database File
 * REORDERED: Functions defined first, then Global Variables, then Logic.
 */

// --- 1. SECURE SESSION START ---
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// --- 2. DEFINE FUNCTIONS FIRST ---
if (!function_exists('url')) {
    function url($path = '') {
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $project_folder = "Secure_Software_Project";
        return "http://" . $host . "/" . $project_folder . "/" . ltrim($path, '/');
    }
}

if (!function_exists('escape')) {
    function escape($html) {
        return htmlspecialchars($html ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// --- 3. DYNAMIC NETWORK SETTINGS ---
$current_host = $_SERVER['HTTP_HOST'] ?? 'localhost'; 
$project_folder = "Secure_Software_Project";

/**
 * FIXED: Explicitly define $server_ip globally.
 * This removes the "Undefined variable" error in login.php and sidebars.
 */
$server_ip = explode(':', $current_host)[0]; 

if (!defined('BASE_URL')) {
    define('BASE_URL', "http://" . $current_host . "/" . $project_folder . "/");
}

// --- 4. TIMEOUT LOGIC ---
$timeout_duration = 600; 
if (isset($_SESSION['user_id']) && isset($_SESSION['last_activity'])) {
    $elapsed_time = time() - $_SESSION['last_activity'];
    if ($elapsed_time > $timeout_duration) {
        session_unset();
        session_destroy();
        header("Location: " . url('login.php?status=timeout'));
        exit();
    }
}
$_SESSION['last_activity'] = time();

// --- 5. DATABASE & PDO CONNECTION ---
$db_name = 'al_haqiqa_db';
$db_host = '127.0.0.1'; // DB remains local to the server laptop
$visitor_ip = $_SERVER['REMOTE_ADDR'];
$is_local_visitor = ($visitor_ip === '127.0.0.1' || $visitor_ip === '::1');

if ($is_local_visitor) {
    $db_user = 'root';
    $db_pass = '';
} else {
    $db_user = 'haqiqa_user';
    $db_pass = 'Haqiqa@2025';
}

try {
    $dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false 
    ]);
} catch (PDOException $e) {
    error_log("Connection failed: " . $e->getMessage());
    die("<h3>Database Error</h3><p>The central news database is unreachable.</p>");
}

// --- 6. REMAINING SECURITY CHECKS ---
if (!function_exists('check_access')) {
    function check_access($allowed_roles) {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], (array)$allowed_roles)) {
            header("Location: " . url('login.php?status=unauthorized'));
            exit();
        }
    }
}

// Concurrent Login Enforcement
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT current_session_id FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userRow = $stmt->fetch();

    if ($userRow && $userRow['current_session_id'] !== session_id()) {
        session_unset();
        session_destroy();
        header("Location: " . url('login.php?status=concurrent'));
        exit();
    }
}

// Ensure this is at the very end of db_connect.php
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}