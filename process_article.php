<?php
/**
 * AL-HAQIQA NEWS - Article Processing Logic
 * Handles secure database insertion, image uploads, and RBAC.
 */

// Use require_once to pull in unified security and DB logic
require_once 'includes/db_connect.php'; 

// SECURE: Centralized Access Check (RBAC)
check_access(['Admin', 'Editor', 'Journalist']);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // SECURE: CSRF Token Validation
    // Prevents Cross-Site Request Forgery by comparing the form token to the session
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Security Validation Failed: CSRF token mismatch.");
    }

    // 1. Sanitize and Collect Input
    $title    = trim($_POST['title']);
    $category = $_POST['category']; // Supports 'Crime' and others
    $content  = trim($_POST['content']);
    $author_id = $_SESSION['user_id'];
    $role      = $_SESSION['role'];
    
    // DEFAULT IMAGE
    $image_name = "news_default.jpg";

    // 2. EDITORIAL WORKFLOW LOGIC
    // Journalists must have articles approved (Status: Draft)
    // Admins/Editors can publish immediately (Status: Published)
    $status = ($role === 'Journalist') ? 'Draft' : 'Published';

    // 3. SECURE IMAGE UPLOAD
    if (isset($_FILES['news_img']) && $_FILES['news_img']['error'] == 0) {
        $target_dir = "img/";
        
        // Ensure the directory exists securely
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }

        $file_name = $_FILES["news_img"]["name"];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];

        // Validate extension (Secure Coding: Whitelisting)
        if (in_array($file_ext, $allowed_ext)) {
            // Rename file using a secure random string to prevent directory traversal/collisions
            $image_name = "art_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $file_ext;
            $target_file = $target_dir . $image_name;
            
            if (!move_uploaded_file($_FILES["news_img"]["tmp_name"], $target_file)) {
                $image_name = "news_default.jpg"; // Fallback
            }
        }
    }

    try {
        // 4. DATABASE INSERTION (SQLi Protection via Prepared Statements)
        $stmt = $pdo->prepare("INSERT INTO articles (title, category, content, image, author_id, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $category, $content, $image_name, $author_id, $status]);
        
        // 5. SECURE REDIRECT: Use url() for multi-laptop network compatibility
        // Ensures the browser goes back to the server laptop (10.206.37.212)
        $redirect_status = ($status === 'Draft') ? 'draft_saved' : 'published';
        header("Location: " . url("manage_articles.php?status=" . $redirect_status));
        exit();

    } catch (PDOException $e) {
        // Secure Error Handling: Log internally, don't show structure to users
        error_log("Database Error: " . $e->getMessage());
        die("An internal error occurred. Please try again later.");
    }
} else {
    header("Location: " . url('add_article.php'));
    exit();
}