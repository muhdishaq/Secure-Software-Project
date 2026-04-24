<?php
/**
 * AL-HAQIQA NEWS - Secure Rule Update Processor
 * Synchronized with Admin Rule Engine for Keyword & Weight adjustments.
 */

require_once 'includes/db_connect.php'; 

// 1. SECURE: Centralized Access Check (RBAC)
// Only Admins can modify the Smart Engine analysis rules.
check_access(['Admin']);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 2. SECURE: CSRF Token Validation
    // Ensures the request was submitted from your authenticated admin panel.
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        error_log("Security Alert: Unauthorized CSRF attempt on update_rule.php by User ID: " . $_SESSION['user_id']);
        die("Security Validation Failed.");
    }

    // 3. Capture and Sanitize Input
    $rule_id  = $_POST['rule_id'] ?? null;
    $category = $_POST['category'] ?? '';
    $keywords = trim($_POST['keywords'] ?? '');
    $weight   = $_POST['weight'] ?? 'Medium';

    if (!$rule_id || empty($keywords)) {
        header("Location: " . url("admin_rules.php?status=error"));
        exit();
    }

    try {
        // 4. DATABASE UPDATE: Using Prepared Statements for SQLi Protection
        $stmt = $pdo->prepare("UPDATE analysis_rules SET keywords = ?, weight = ?, category = ? WHERE id = ?");
        $stmt->execute([$keywords, $weight, $category, $rule_id]);

        // 5. AUDIT LOGGING: Record the administrative change
        $admin_user = $_SESSION['username'];
        $log_action = "Updated Analysis Rule: [$category] with Keywords: " . substr($keywords, 0, 30) . "...";
        
        $log_stmt = $pdo->prepare("INSERT INTO audit_logs (action, performed_by, created_at) VALUES (?, ?, NOW())");
        $log_stmt->execute([$log_action, $admin_user]);

        // 6. SECURE REDIRECT: Use url() for network IP compatibility
        header("Location: " . url("admin_rules.php?status=success"));
        
    } catch (PDOException $e) {
        error_log("Rule Update Database Error: " . $e->getMessage());
        header("Location: " . url("admin_rules.php?status=error"));
    }
    exit();
}

// Redirect if accessed directly via GET
header("Location: " . url('admin_rules.php'));
exit();
?>