<?php
require 'includes/functions.php';
require 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) exit();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $verify_password = $_POST['verify_password'];

    // 1. Fetch user's current hashed password from DB
    $stmtUser = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmtUser->execute([$user_id]);
    $user = $stmtUser->fetch();

    // 2. VERIFY PASSWORD
    if (!$user || !password_verify($verify_password, $user['password'])) {
        header("Location: upgrade.php?error=wrong_password");
        exit();
    }

    // 3. PROCEED WITH PAYMENT LOGIC
    $transaction_id = "TXN-" . strtoupper(bin2hex(random_bytes(4)));
    $amount = 9.99;

    try {
        $pdo->beginTransaction();

        // Log the payment
        $stmtPay = $pdo->prepare("INSERT INTO payments (user_id, amount, transaction_id, status) VALUES (?, ?, ?, 'Success')");
        $stmtPay->execute([$user_id, $amount, $transaction_id]);

        // Update User Role
        $stmtUpdate = $pdo->prepare("UPDATE users SET payment_status = 'Premium' WHERE id = ?");
        $stmtUpdate->execute([$user_id]);

        $_SESSION['payment_status'] = 'Premium';

        $pdo->commit();
        header("Location: profile.php?status=upgrade_success");

    } catch (PDOException $e) {
        $pdo->rollBack();
        header("Location: upgrade.php?status=error");
    }
    exit();
}