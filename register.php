
<?php
require 'includes/functions.php';
require 'includes/db_connect.php';

$message = "";

// 1. Capture the email from the URL (pre-filled from index.php)
$prefilled_email = $_GET['email'] ?? '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // 2. Comprehensive Security Validations
    if (empty($username) || empty($email) || empty($password)) {
        $message = "<div class='alert alert-danger border-0 shadow-sm rounded-3'><i class='fas fa-exclamation-circle me-2'></i>All fields are required.</div>";
    } 
    // Check if passwords match
    elseif ($password !== $confirm_password) {
        $message = "<div class='alert alert-danger border-0 shadow-sm rounded-3'><i class='fas fa-exclamation-triangle me-2'></i>Passwords do not match.</div>";
    }
    // Secure Password Requirements: Min 8 chars, at least one letter and one number
    elseif (strlen($password) < 8 || !preg_match("/[A-Za-z]/", $password) || !preg_match("/[0-9]/", $password)) {
        $message = "<div class='alert alert-danger border-0 shadow-sm rounded-3'><i class='fas fa-shield-alt me-2'></i>Password must be at least 8 characters long and include both letters and numbers.</div>";
    }
    else {
        // 3. Check if Email or Username already exists before attempting insert
        $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $checkStmt->execute([$email, $username]);
        
        if ($checkStmt->rowCount() > 0) {
            $message = "<div class='alert alert-danger border-0 shadow-sm rounded-3'><i class='fas fa-times-circle me-2'></i>Username or Email is already registered.</div>";
        } else {
            // 4. Secure Password Hashing
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $role = 'Subscriber';
            $payment_status = 'Free';
            $force_change = 0; 

            try {
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, payment_status, force_password_change) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$username, $email, $hashed_password, $role, $payment_status, $force_change]);
                
                $message = "<div class='alert alert-success border-0 shadow-sm rounded-3'><i class='fas fa-check-circle me-2'></i>Registration successful! <a href='login.php' class='fw-bold text-decoration-none'>Login here</a></div>";
            } catch (PDOException $e) {
                $message = "<div class='alert alert-danger border-0 shadow-sm rounded-3'><i class='fas fa-bug me-2'></i>System error. Please try again later.</div>";
            }
        }
    }
}

include 'includes/header.php';
?>



<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-lg border-0 rounded-4 p-4 bg-white">
                <div class="text-center mb-4">
                    <div class="bg-danger text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow" style="width: 60px; height: 60px;">
                        <i class="fas fa-user-plus fa-lg"></i>
                    </div>
                    <h3 class="fw-bold">Create Account</h3>
                    <p class="text-muted small">Join Al-Haqiqa News Community</p>
                </div>

                <?= $message ?>

                <form method="POST" action="register.php" class="mt-3" id="regForm">
                    <div class="mb-3">
                        <label class="small fw-bold text-muted">USERNAME</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0"><i class="fas fa-user text-danger"></i></span>
                            <input type="text" name="username" class="form-control bg-light border-0 p-2" placeholder="e.g. news_reader" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="small fw-bold text-muted">EMAIL ADDRESS</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0"><i class="fas fa-envelope text-danger"></i></span>
                            <input type="email" name="email" class="form-control bg-light border-0 p-2" 
                                   value="<?= escape($prefilled_email) ?>" placeholder="email@example.com" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="small fw-bold text-muted">PASSWORD</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0"><i class="fas fa-key text-danger"></i></span>
                            <input type="password" name="password" id="password" class="form-control bg-light border-0 p-2" placeholder="Min. 8 chars (A-z, 0-9)" required>
                        </div>
                        <div id="passwordHelp" class="x-small text-muted mt-1">Must include letters and numbers.</div>
                    </div>

                    <div class="mb-3">
                        <label class="small fw-bold text-muted">CONFIRM PASSWORD</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0"><i class="fas fa-check-double text-danger"></i></span>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control bg-light border-0 p-2" placeholder="Repeat your password" required>
                        </div>
                        <div id="matchMessage" class="x-small mt-1"></div>
                    </div>

                    <button type="submit" class="btn btn-danger w-100 fw-bold py-3 rounded-pill shadow mt-3">
                        REGISTER NOW <i class="fas fa-arrow-right ms-2"></i>
                    </button>
                </form>

                <div class="text-center mt-4 pt-3 border-top">
                    <p class="small text-muted mb-1">Already have an account?</p>
                    <a href="login.php" class="text-danger small fw-bold text-decoration-none">Login to your dashboard</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Client-side password matching validation
    const password = document.getElementById('password');
    const confirm = document.getElementById('confirm_password');
    const matchMsg = document.getElementById('matchMessage');

    function validatePassword() {
        if (confirm.value.length > 0) {
            if (password.value === confirm.value) {
                matchMsg.innerHTML = '<i class="fas fa-check"></i> Passwords match';
                matchMsg.className = 'x-small text-success mt-1';
            } else {
                matchMsg.innerHTML = '<i class="fas fa-times"></i> Passwords do not match';
                matchMsg.className = 'x-small text-danger mt-1';
            }
        } else {
            matchMsg.innerHTML = '';
        }
    }

    password.addEventListener('keyup', validatePassword);
    confirm.addEventListener('keyup', validatePassword);
</script>

<?php include 'includes/footer.php'; ?>