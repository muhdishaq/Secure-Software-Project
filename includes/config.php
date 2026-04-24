<?php
/**
 * AL-HAQIQA NEWS - Master Configuration
 * Optimized for Multi-Laptop Connectivity & Secure Coding
 */

// 1. SECURE SESSIONS
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1); 
    ini_set('session.cookie_samesite', 'Lax'); 
    session_start();
}

// 2. NETWORK SETTINGS
// MANUAL OVERRIDE: Change this to your current IPv4 (10.206.37.212)
$current_server_ip = "10.206.37.212"; 
$project_folder = "Secure_Software_Project";

// Determine if the visitor is the Server Laptop or a Team Laptop
$is_local_visitor = ($_SERVER['REMOTE_ADDR'] === '127.0.0.1' || $_SERVER['REMOTE_ADDR'] === '::1');

// If local, use localhost; if teammate, use the IP
$base_host = $is_local_visitor ? "localhost" : $current_server_ip;
define('BASE_URL', "http://" . $base_host . "/" . $project_folder . "/");

// 3. DATABASE CONFIGURATION
$db_name = 'al_haqiqa_db';
$db_host = '127.0.0.1'; // MySQL is always local to the server files

if ($is_local_visitor) {
    $db_user = 'root';
    $db_pass = '';
} else {
    // Teammates connect via the haqiqa_user
    $db_user = 'haqiqa_user'; 
    $db_pass = 'Haqiqa@2025';
}

// 4. PDO CONNECTION
try {
    $dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false, 
    ]);
} catch (PDOException $e) {
    error_log("DB Error: " . $e->getMessage());
    // Friendly error for the team
    die("<div style='font-family:sans-serif; text-align:center; padding:50px;'>
            <h2>📡 Network Connection Error</h2>
            <p>Cannot reach the database at <b>$current_server_ip</b></p>
            <p>Check if XAMPP is running and Firewall Port 3306 is open.</p>
         </div>");
}

// 5. SECURE HELPERS
function url($path = '') {
    return BASE_URL . ltrim($path, '/');
}

function escape($html) {
    return htmlspecialchars($html ?? '', ENT_QUOTES, 'UTF-8');
}

function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}
?>