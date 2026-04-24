<?php
require 'includes/functions.php';
require 'includes/header.php';
?>

<div class="row justify-content-center py-5">
    <div class="col-md-5">
        <div class="card border-0 shadow-lg rounded-4 p-4">
            <div class="text-center mb-4">
                <i class="fas fa-key text-danger fa-3x"></i>
                <h3 class="fw-bold mt-3">Reset Password</h3>
                <p class="text-muted small">Your new password must be secure.</p>
            </div>

            <?php if(isset($_GET['error'])): ?>
                <div class="alert alert-danger small border-0 shadow-sm">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php 
                        if($_GET['error'] == 'match') echo "Passwords do not match.";
                        if($_GET['error'] == 'complexity') echo "Password does not meet security requirements.";
                    ?>
                </div>
            <?php endif; ?>

            <form action="update_first_password.php" method="POST">
                <div class="mb-3">
                    <label class="small fw-bold text-muted">NEW PASSWORD</label>
                    <input type="password" name="new_pass" class="form-control p-3 bg-light border-0" required>
                    <div class="mt-2 x-small text-muted">
                        <ul class="mb-0">
                            <li>Minimum 8 characters</li>
                            <li>At least one <strong>Uppercase</strong> (A-Z)</li>
                            <li>At least one <strong>Lowercase</strong> (a-z)</li>
                            <li>At least one <strong>Number</strong> (0-9)</li>
                            <li>At least one <strong>Symbol</strong> (@, #, $, etc.)</li>
                        </ul>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="small fw-bold text-muted">CONFIRM PASSWORD</label>
                    <input type="password" name="confirm_pass" class="form-control p-3 bg-light border-0" required>
                </div>
                <button type="submit" class="btn btn-danger w-100 py-3 fw-bold rounded-pill shadow">UPDATE PASSWORD</button>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>