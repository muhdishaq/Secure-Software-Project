<?php
/**
 * AL-HAQIQA NEWS - Publish Approval Logic
 * Enforces RBAC and CSRF protection for editorial publishing.
 */

// Use require_once to pull in unified security and DB logic
require_once 'includes/db_connect.php'; 

// SECURE: Centralized Access Check (RBAC)
// Only Editors and Admins have permission to move a draft to 'Published' status.
check_access(['Admin', 'Editor']);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['article_id'])) {
    
    // SECURE: CSRF Token Validation
    // Prevents attackers from tricking an Editor into publishing articles via malicious links.
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Security Validation Failed: CSRF token mismatch.");
    }

    $id = $_POST['article_id'];

    try {
        // 1. Update the article status using a Prepared Statement (SQLi Protection)
        $stmt = $pdo->prepare("UPDATE articles SET status = 'Published' WHERE id = ?");
        $stmt->execute([$id]);

        // 2. SECURE REDIRECT: Use the url() helper for multi-laptop compatibility
        // This ensures the Editor is sent back to the server IP (10.206.37.212).
        header("Location: " . url("manage_articles.php?status=published"));
        exit();

    } catch (PDOException $e) {
        error_log("Publishing Error: " . $e->getMessage());
        header("Location: " . url("manage_articles.php?status=error"));
        exit();
    }
} else {
    // Redirect if accessed directly without a POST request
    header("Location: " . url('manage_articles.php'));
    exit();
}