<?php
/**
 * AL-HAQIQA NEWS - Secure User Deletion
 * Handles Admin-only privileges, self-deletion prevention, and CSRF protection.
 */

// 1. Load unified security and DB logic
require_once 'includes/db_connect.php'; 

// 2. SECURE: Centralized Access Check (RBAC)
// Only Admins are permitted to delete user accounts.
check_access(['Admin']);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['user_id'])) {
    
    // 3. SECURE: CSRF Token Validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        error_log("CSRF Failure in user deletion by User ID: " . $_SESSION['user_id']);
        die("Security Validation Failed.");
    }

    $id_to_delete = $_POST['user_id'];
    $current_admin_id = $_SESSION['user_id'];
    $current_admin_name = $_SESSION['username'];

    // 4. Prevent Admin from deleting themselves
    if ($id_to_delete == $current_admin_id) {
        header("Location: " . url("dashboard.php?error=self_delete"));
        exit();
    }

    try {
        // 5. START TRANSACTION: Ensures data integrity
        $pdo->beginTransaction();

        // Optional: Fetch username before deletion for the audit log
        $nameStmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
        $nameStmt->execute([$id_to_delete]);
        $target_username = $nameStmt->fetchColumn() ?: "Unknown ID $id_to_delete";

        // 6. DELETE USER
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id_to_delete]);

        // 7. LOG ACTION: Record this event in the audit_logs table
        $logAction = "Deleted user account: $target_username";
        $logStmt = $pdo->prepare("INSERT INTO audit_logs (action, performed_by, created_at) VALUES (?, ?, NOW())");
        $logStmt->execute([$logAction, $current_admin_name]);
        
        // Commit changes to the database
        $pdo->commit();
        
        header("Location: " . url("dashboard.php?status=deleted"));
    } catch (PDOException $e) {
        // Roll back changes if something goes wrong
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log("User Deletion Error: " . $e->getMessage());
        header("Location: " . url("dashboard.php?status=error"));
    }
    exit();
}

// Redirect if accessed directly without a POST request
header("Location: " . url('dashboard.php'));
exit();
?>