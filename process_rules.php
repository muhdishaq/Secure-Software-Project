<?php
/**
 * AL-HAQIQA NEWS - Rule Engine Processor
 * Handles Add, Update, and Delete actions with CSRF protection and Audit Logging.
 */
require_once 'includes/db_connect.php'; 

// 1. SECURE: Role-Based Access Control (Admin Only)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: " . url('index.php'));
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 2. SECURE: CSRF Token Validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Security Validation Failed: CSRF token mismatch.");
    }

    $action = $_POST['action'] ?? '';
    $admin_name = $_SESSION['username'];

    try {
        if ($action === 'add') {
            $category = $_POST['category'];
            $keywords = $_POST['keywords'];
            $weight = $_POST['weight'];

            $stmt = $pdo->prepare("INSERT INTO analysis_rules (category, keywords, weight) VALUES (?, ?, ?)");
            $stmt->execute([$category, $keywords, $weight]);

            // 3. LOG ACTION: Track who added the rule
            $log = $pdo->prepare("INSERT INTO audit_logs (action, performed_by, created_at) VALUES (?, ?, NOW())");
            $log->execute(["Added analysis rule for category: $category", $admin_name]);
        } 
        
        elseif ($action === 'update') {
            $id = $_POST['rule_id'];
            $category = $_POST['category'];
            $keywords = $_POST['keywords'];
            $weight = $_POST['weight'];

            // 4. NEW: Update logic for editing rules
            $stmt = $pdo->prepare("UPDATE analysis_rules SET category = ?, keywords = ?, weight = ? WHERE id = ?");
            $stmt->execute([$category, $keywords, $weight, $id]);

            $log = $pdo->prepare("INSERT INTO audit_logs (action, performed_by, created_at) VALUES (?, ?, NOW())");
            $log->execute(["Updated analysis rule ID: $id ($category)", $admin_name]);
        } 
        
        elseif ($action === 'delete') {
            $id = $_POST['rule_id'];
            
            // Fetch category before deleting for more detailed logging
            $check = $pdo->prepare("SELECT category FROM analysis_rules WHERE id = ?");
            $check->execute([$id]);
            $rule_cat = $check->fetchColumn();

            $stmt = $pdo->prepare("DELETE FROM analysis_rules WHERE id = ?");
            $stmt->execute([$id]);

            $log = $pdo->prepare("INSERT INTO audit_logs (action, performed_by, created_at) VALUES (?, ?, NOW())");
            $log->execute(["Deleted analysis rule for category: $rule_cat", $admin_name]);
        }

        header("Location: " . url("admin_rules.php?status=success"));
        exit();

    } catch (PDOException $e) {
        error_log("Rule Engine Error: " . $e->getMessage());
        header("Location: " . url("admin_rules.php?status=error"));
        exit();
    }
}

// Redirect if accessed directly without POST
header("Location: " . url('admin_rules.php'));
exit();