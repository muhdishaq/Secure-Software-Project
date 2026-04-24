// Inside your login logic, after verifying the password:
if ($user && password_verify($password, $user['password'])) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['payment_status'] = $user['payment_status'];

    // CHECK FOR FORCED PASSWORD CHANGE
    if ($user['force_password_change'] == 1) {
        header("Location: change_password_required.php");
        exit();
    }

    header("Location: dashboard.php");
    exit();
}