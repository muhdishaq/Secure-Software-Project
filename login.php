<?php
require_once 'includes/db_connect.php'; 

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    $target = in_array($_SESSION['role'], ['Admin', 'Editor', 'Journalist']) ? 'dashboard.php' : 'profile.php';
    header("Location: " . url($target));
    exit();
}

$error = "";
$info_message = "";

// Capture Status Messages from the URL
if (isset($_GET['status'])) {
    if ($_GET['status'] == 'concurrent') {
        $error = "You have been logged out because your account was accessed from another device.";
    } elseif ($_GET['status'] == 'timeout') {
        $info_message = "Your session has expired due to 10 minutes of inactivity. Please login again.";
    } elseif ($_GET['status'] == 'unauthorized') {
        $error = "You do not have permission to access that page. Please login with a valid account.";
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $formToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (empty($formToken) || !hash_equals($sessionToken, $formToken)) {
        $error = "Security session invalid. Please refresh and try again.";
    } else {
        $user_input = trim($_POST['username']);
        $pass_input = $_POST['password'];

        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$user_input]);
            $user_data = $stmt->fetch();

            if ($user_data && password_verify($pass_input, $user_data['password'])) {
                
                // 1. SECURE: Prevent Session Fixation
                session_regenerate_id(true);
                $new_session_id = session_id();

                // 2. ENFORCE SINGLE LOGIN
                $updateSession = $pdo->prepare("UPDATE users SET current_session_id = ? WHERE id = ?");
                $updateSession->execute([$new_session_id, $user_data['id']]);

                // 3. Store User Info
                $_SESSION['user_id'] = $user_data['id'];
                $_SESSION['username'] = $user_data['username'];
                $_SESSION['role'] = $user_data['role']; 
                $_SESSION['last_activity'] = time();

                // 4. Redirect based on role
                $redirect = in_array($_SESSION['role'], ['Admin', 'Editor', 'Journalist']) ? 'dashboard.php' : 'profile.php';
                header("Location: " . url($redirect));
                exit();
            } else {
                $error = "Invalid username or password.";
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = "A system error occurred. Please try again later.";
        }
    }
}

include 'includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center mt-5">
        <div class="col-md-5">
            <div class="card shadow-lg border-0 rounded-4 p-4 bg-white">
                <div class="text-center mb-4">
                    <div class="bg-danger text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow" style="width: 60px; height: 60px;">
                        <i class="fas fa-lock fa-lg"></i>
                    </div>
                    <h3 class="fw-bold">Login to Al-Haqiqa</h3>
                    <p class="text-muted small">Please enter your credentials to continue</p>
                    </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger border-0 small py-2 text-center mb-3 shadow-sm">
                        <i class="fas fa-exclamation-circle me-2"></i><?= escape($error) ?>
                    </div>
                <?php endif; ?>

                <?php if ($info_message): ?>
                    <div class="alert alert-info border-0 small py-2 text-center mb-3 shadow-sm text-dark">
                        <i class="fas fa-clock me-2"></i><?= escape($info_message) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= url('login.php') ?>" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0"><i class="fas fa-user text-danger"></i></span>
                            <input type="text" name="username" class="form-control bg-light border-0 p-2" required autofocus placeholder="Enter username">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted text-uppercase">Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0"><i class="fas fa-key text-danger"></i></span>
                            <input type="password" name="password" class="form-control bg-light border-0 p-2" required placeholder="Enter password">
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-danger w-100 fw-bold py-3 shadow mt-3 rounded-pill">
                        LOGIN <i class="fas fa-sign-in-alt ms-2"></i>
                    </button>
                </form>
                
                <div class="text-center mt-4 pt-3 border-top">
                    <p class="small text-muted mb-1">Are you a new subscriber?</p>
                    <a href="<?= url('index.php#signup') ?>" class="text-danger small fw-bold text-decoration-none">Create a Free Account</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>