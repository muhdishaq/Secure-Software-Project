<?php
require 'includes/functions.php';
require 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) exit();

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES['profile_img'])) {
    $user_id = $_SESSION['user_id'];
    $file    = $_FILES['profile_img'];
    
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (in_array($ext, $allowed)) {
        if ($file['size'] < 2000000) { 
            
            // --- THE FIX: Use __DIR__ to get the absolute path ---
            $uploadDir = __DIR__ . '/img/';
            
            // Check if folder exists, if not, create it
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $newName = "user_" . $user_id . "_" . time() . "." . $ext;
            $dest    = $uploadDir . $newName;

            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $stmt = $pdo->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
                $stmt->execute([$newName, $user_id]);
                
                header("Location: profile.php?status=photo_success");
            } else {
                echo "Upload failed. Check folder permissions.";
            }
        } else {
            header("Location: profile.php?status=too_large");
        }
    } else {
        header("Location: profile.php?status=invalid_format");
    }
}