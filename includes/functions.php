<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// SECURE: Generate CSRF token for forms
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// SECURE: XSS Prevention
function escape($html) {
    return htmlspecialchars($html, ENT_QUOTES, 'UTF-8');
}

// SECURE: Role-Based Access Control
function check_access($allowed_roles) {
    if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], $allowed_roles)) {
        header("Location: login.php?error=unauthorized");
        exit();
    }
}