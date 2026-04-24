<?php
/**
 * AL-HAQIQA NEWS - Staff Registration Portal
 * Refined for Forced Password Change and Network Stability
 */

require_once 'includes/db_connect.php'; 

// 1. SECURE: Centralized Access Check (RBAC)
// Only Admins can access the staff registration portal.
check_access(['Admin']);

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 2. SECURE: CSRF Token Validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Security Validation Failed: CSRF token mismatch.");
    }

    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $role = $_POST['role']; 
    
    // Hash the temporary password
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    try {
        // Start a transaction
        $pdo->beginTransaction();

        // 3. DATABASE INSERT: Register the new staff member
        /**
         * UPDATED: Using 'requires_password_set' column instead of 'force_password_change'
         * to match the column we added to your database.
         */
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, payment_status, requires_password_set) VALUES (?, ?, ?, ?, 'Premium', 1)");
        $stmt->execute([$username, $email, $password, $role]);

        // 4. AUDIT LOGGING: Record the administrative action
        $logStmt = $pdo->prepare("INSERT INTO audit_logs (action, performed_by, created_at) VALUES (?, ?, NOW())");
        $action_desc = "Admin Created New " . $role . " Account: " . $username;
        $logStmt->execute([$action_desc, $_SESSION['username']]);

        // Commit the changes to the database
        $pdo->commit();
        
        $message = "
        <div class='alert alert-success border-0 shadow-sm rounded-4 p-3'>
            <i class='fas fa-check-circle me-2'></i>
            <strong>Success!</strong> $role account for <strong>$username</strong> created. They will be forced to change their password on first login.
        </div>";

    } catch (PDOException $e) {
        // Rollback if something goes wrong
        $pdo->rollBack();
        
        $message = "
        <div class='alert alert-danger border-0 shadow-sm rounded-4 p-3'>
            <i class='fas fa-bug me-2'></i>
            <strong>Database Error:</strong> " . $e->getMessage() . "
        </div>";
    }
}

include 'includes/header.php';
?>

<div class="row g-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 sticky-top" style="top: 20px;">
            <div class="list-group list-group-flush">
                <a href="<?= url('dashboard.php') ?>" class="list-group-item list-group-item-action py-3 border-0">
                    <i class="fas fa-chart-line me-2 text-muted"></i> Dashboard Home
                </a>
                <a href="<?= url('add_staff.php') ?>" class="list-group-item list-group-item-action py-3 active bg-danger border-0">
                    <i class="fas fa-user-plus me-2"></i> Add Staff Member
                </a>
                <a href="<?= url('manage_articles.php') ?>" class="list-group-item list-group-item-action py-3 border-0">
                    <i class="fas fa-newspaper me-2 text-muted"></i> Manage News
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <div class="card shadow-sm border-0 rounded-4 p-4 bg-white">
            <div class="d-flex align-items-center mb-4 border-bottom pb-3">
                <div class="bg-danger text-white rounded-circle p-2 me-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 50px; height: 50px;">
                    <i class="fas fa-user-shield fa-lg"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-0">Staff Registration Portal</h4>
                    <p class="text-muted small mb-0">Authorized Admin: <strong><?= escape($_SESSION['username']) ?></strong></p>
                </div>
            </div>
            
            <?php echo $message; ?>
            
            <form action="<?= url('add_staff.php') ?>" method="POST" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="small fw-bold text-secondary mb-2 text-uppercase">Username</label>
                        <input type="text" name="username" class="form-control bg-light border-0 p-3" placeholder="e.g. journalist_aulia" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small fw-bold text-secondary mb-2 text-uppercase">Email</label>
                        <input type="email" name="email" class="form-control bg-light border-0 p-3" placeholder="staff@alhaqiqa.com" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small fw-bold text-secondary mb-2 text-uppercase">Temp Password</label>
                        <input type="password" name="password" class="form-control bg-light border-0 p-3" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small fw-bold text-secondary mb-2 text-uppercase">Role</label>
                        <select name="role" class="form-select bg-light border-0 p-3" required>
                            <option value="Journalist">Journalist</option>
                            <option value="Editor">Editor</option>
                            <option value="Admin">Admin</option>
                        </select>
                    </div>
                </div>

                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-danger px-5 fw-bold py-3 rounded-pill shadow">
                        REGISTER STAFF
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>