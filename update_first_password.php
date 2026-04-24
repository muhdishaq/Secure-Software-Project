<?php
/**
 * AL-HAQIQA NEWS - First-Time Password Activation
 * Enforces complexity, updates the security flag, and logs the event.
 */
require_once 'includes/db_connect.php';

// SECURE: Ensure only logged-in users who actually need a change can access this logic
if (!isset($_SESSION['user_id'])) {
    header("Location: " . url('login.php'));
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. SECURE: CSRF Token Validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Security Validation Failed: CSRF token mismatch.");
    }

    $new_pass = $_POST['new_pass'];
    $confirm_pass = $_POST['confirm_pass'];
    $user_id = $_SESSION['user_id'];
    $username = $_SESSION['username'];

    // 2. MATCH CHECK
    if ($new_pass !== $confirm_pass) {
        header("Location: " . url("set_initial_password.php?error=match"));
        exit();
    }

    // 3. COMPLEXITY CHECK (REGEX)
    // Enforces: 8+ chars, Uppercase, Lowercase, Number, and Special Character
    $pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/';

    if (!preg_match($pattern, $new_pass)) {
        header("Location: " . url("set_initial_password.php?error=complexity"));
        exit();
    }

    try {
        // 4. SECURE HASHING
        $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
        
        // 5. DATABASE UPDATE
        // We set requires_password_set to 0 to "unlock" the account
        $stmt = $pdo->prepare("UPDATE users SET password = ?, requires_password_set = 0 WHERE id = ?");
        $stmt->execute([$hashed_pass, $user_id]);

        // 6. AUDIT LOGGING: Accountability for security events
        $logAction = "Account Activated: User changed initial password.";
        $logStmt = $pdo->prepare("INSERT INTO audit_logs (action, performed_by, created_at) VALUES (?, ?, NOW())");
        $logStmt->execute([$logAction, $username]);

        // 7. SUCCESS REDIRECT
        header("Location: " . url("dashboard.php?status=security_updated"));
        exit();

    } catch (PDOException $e) {
        error_log("Password Update Error: " . $e->getMessage());
        header("Location: " . url("set_initial_password.php?error=db"));
        exit();
    }
}

// Redirect if accessed via GET
header("Location: " . url('dashboard.php'));
exit();