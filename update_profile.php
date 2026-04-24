<?php
require 'includes/functions.php';
require 'includes/db_connect.php';

// SECURE: Verify user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id   = $_SESSION['user_id'];
    $full_name = trim($_POST['full_name']);
    $dob       = $_POST['dob'];

    try {
        // SECURE: Use prepared statements for data integrity
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, dob = ? WHERE id = ?");
        $success = $stmt->execute([$full_name, $dob, $user_id]);

        if ($success) {
            header("Location: profile.php?status=updated");
        } else {
            header("Location: profile.php?status=error");
        }
    } catch (PDOException $e) {
        header("Location: profile.php?status=db_error");
    }
    exit();
}