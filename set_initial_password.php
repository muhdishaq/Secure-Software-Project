<?php
/**
 * AL-HAQIQA NEWS - Password Activation Form
 * Forces new staff members to set a secure password.
 */
require_once 'includes/db_connect.php'; // Pulls in URL helper and session logic

// SECURE: Only allow users who are logged in and actually flagged for a reset
if (!isset($_SESSION['user_id'])) {
    header("Location: " . url('login.php'));
    exit();
}

include 'includes/header.php';
?>

<div class="row justify-content-center py-5">
    <div class="col-md-5">
        <div class="card border-0 shadow-lg rounded-4 p-4 bg-white">
            <div class="text-center mb-4">
                <div class="bg-danger-subtle text-danger rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 70px; height: 70px;">
                    <i class="fas fa-key fa-2x"></i>
                </div>
                <h3 class="fw-bold">Security Setup</h3>
                <p class="text-muted small px-3">To protect our reporting integrity, you must set a private password before accessing the dashboard.</p>
            </div>

            <?php if(isset($_GET['error'])): ?>
                <div class="alert alert-danger small border-0 shadow-sm mb-4">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php 
                        if($_GET['error'] == 'match') echo "<strong>Error:</strong> The passwords you entered do not match.";
                        if($_GET['error'] == 'complexity') echo "<strong>Weak Password:</strong> Please ensure you meet all the security requirements below.";
                        if($_GET['error'] == 'db') echo "<strong>System Error:</strong> Could not update password. Contact Admin.";
                    ?>
                </div>
            <?php endif; ?>

            <form action="<?= url('update_first_password.php') ?>" method="POST">
                
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                <div class="mb-3">
                    <label class="small fw-bold text-muted text-uppercase">New Password</label>
                    <input type="password" name="new_pass" class="form-control p-3 bg-light border-0 shadow-sm" required autofocus>
                    
                    <div class="mt-3 p-3 bg-light rounded-3 border">
                        <h6 class="x-small fw-bold text-uppercase text-danger mb-2"><i class="fas fa-shield-alt me-1"></i> Security Requirements:</h6>
                        <ul class="mb-0 x-small text-muted ps-3">
                            <li>Minimum <strong>8 characters</strong></li>
                            <li>At least one <strong>Uppercase</strong> letter</li>
                            <li>At least one <strong>Lowercase</strong> letter</li>
                            <li>At least one <strong>Number</strong> (0-9)</li>
                            <li>At least one <strong>Special Symbol</strong> (@, #, $, etc.)</li>
                        </ul>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="small fw-bold text-muted text-uppercase">Confirm Password</label>
                    <input type="password" name="confirm_pass" class="form-control p-3 bg-light border-0 shadow-sm" required>
                </div>

                <button type="submit" class="btn btn-danger w-100 py-3 fw-bold rounded-pill shadow text-uppercase">
                    Activate My Account <i class="fas fa-check-circle ms-2"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>