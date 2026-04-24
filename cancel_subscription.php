<?php
require 'includes/functions.php';
require 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) exit();

$user_id = $_SESSION['user_id'];

try {
    // 1. Update Database
    $stmt = $pdo->prepare("UPDATE users SET payment_status = 'Free' WHERE id = ?");
    $stmt->execute([$user_id]);

    // 2. CRITICAL FIX: Update the Session variable
    $_SESSION['payment_status'] = 'Free';

    // Redirect back to profile with success message
    header("Location: profile.php?status=cancelled");
} catch (PDOException $e) {
    header("Location: profile.php?status=error");
}
exit();