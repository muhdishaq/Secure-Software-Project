<?php
/**
 * AL-HAQIQA NEWS - Secure Article Deletion
 * Handles RBAC, CSRF validation, and physical file cleanup.
 */

require_once 'includes/db_connect.php'; 

// SECURE: Centralized Access Check (Item 2: Secure Coding)
// Validates that only Admin, Editor, or Journalist can access this logic
check_access(['Admin', 'Editor', 'Journalist']);

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['article_id'])) {
    
    // SECURE: CSRF Validation (Crucial for destructive actions)
    // Prevents Cross-Site Request Forgery attacks
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Security Validation Failed: CSRF token mismatch.");
    }

    $article_id = $_POST['article_id'];
    $user_id = $_SESSION['user_id'];
    $role = $_SESSION['role'];

    try {
        // 1. Fetch article details first to get the image filename for cleanup
        $fetchStmt = $pdo->prepare("SELECT image FROM articles WHERE id = ?");
        $fetchStmt->execute([$article_id]);
        $article = $fetchStmt->fetch();

        if ($article) {
            $image_name = $article['image'];
            $image_path = "img/" . $image_name;

            // 2. Perform RBAC-based deletion
            if ($role === 'Admin' || $role === 'Editor') {
                // High-level roles can delete any article
                $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
                $stmt->execute([$article_id]);
                $deleted = $stmt->rowCount();
            } else {
                // Journalists are restricted to deleting only their own work
                $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ? AND author_id = ?");
                $stmt->execute([$article_id, $user_id]);
                $deleted = $stmt->rowCount();
            }

            // 3. Physical File Cleanup
            // Only delete the file if the DB row was removed AND it's not the default image
            if ($deleted > 0 && !empty($image_name) && $image_name !== 'news_default.jpg') {
                if (file_exists($image_path)) {
                    unlink($image_path); 
                }
            }

            // 4. SECURE REDIRECT: Multi-laptop compatibility
            header("Location: " . url("manage_articles.php?status=deleted"));
            exit();
        }
    } catch (PDOException $e) {
        // Secure Error Logging: Internal error is logged, user gets a generic redirect
        error_log("Delete Error: " . $e->getMessage());
        header("Location: " . url("manage_articles.php?status=error"));
        exit();
    }
}

// Fallback redirect if accessed incorrectly
header("Location: " . url('manage_articles.php'));
exit();