<?php
/**
 * AL-HAQIQA NEWS - Article Update Logic
 * Enforces strict ownership checks and workflow constraints for Journalists.
 */

require_once 'includes/db_connect.php'; 

// SECURE: Verify Role Access (RBAC)
check_access(['Admin', 'Editor', 'Journalist']);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // SECURE: CSRF Token Validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("Security Validation Failed: CSRF token mismatch.");
    }

    // 1. COLLECT AND SANITIZE INPUT
    $article_id = filter_input(INPUT_POST, 'article_id', FILTER_SANITIZE_NUMBER_INT);
    $title      = trim($_POST['title']);
    $category   = $_POST['category']; 
    $content    = trim($_POST['content']);
    $user_id    = $_SESSION['user_id'];
    $role       = $_SESSION['role'];

    try {
        // 2. FETCH ARTICLE FOR SECURITY & CLEANUP CHECKS
        $stmt = $pdo->prepare("SELECT image, status, author_id FROM articles WHERE id = ?");
        $stmt->execute([$article_id]);
        $current_article = $stmt->fetch();

        if (!$current_article) {
            die("Article not found.");
        }

        // --- SECURITY ENFORCEMENT: WORKFLOW CONTROL ---
        if ($role === 'Journalist') {
            // Check 1: Ensure the journalist owns this article
            if ($current_article['author_id'] != $user_id) {
                header("Location: " . url("manage_articles.php?status=unauthorized"));
                exit();
            }
            
            // Check 2: Prevent editing if the article is already "Live"
            if ($current_article['status'] === 'Published') {
                header("Location: " . url("manage_articles.php?status=error_published"));
                exit();
            }
        }
        // --- END WORKFLOW CONTROL ---

        // 3. SECURE IMAGE UPLOAD HANDLING
        if (!empty($_FILES['article_image']['name']) && $_FILES['article_image']['error'] === UPLOAD_ERR_OK) {
            
            $file_tmp   = $_FILES['article_image']['tmp_name'];
            $file_name  = $_FILES['article_image']['name'];
            $file_size  = $_FILES['article_image']['size'];
            $image_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
            if (!in_array($image_extension, $allowed_types)) {
                header("Location: " . url("edit_article.php?id=$article_id&status=invalid_format"));
                exit();
            }

            // Max size 2MB
            if ($file_size > 2 * 1024 * 1024) {
                header("Location: " . url("edit_article.php?id=$article_id&status=too_large"));
                exit();
            }

            // Rename file to prevent collisions
            $new_image_name = "art_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $image_extension;
            $target_path = "img/" . $new_image_name;

            if (move_uploaded_file($file_tmp, $target_path)) {
                $sql = "UPDATE articles SET title = ?, category = ?, content = ?, image = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$title, $category, $content, $new_image_name, $article_id]);

                // CLEANUP: Delete old image
                if (!empty($current_article['image']) && $current_article['image'] !== 'news_default.jpg') {
                    $old_file_path = "img/" . $current_article['image'];
                    if (file_exists($old_file_path)) {
                        unlink($old_file_path); 
                    }
                }
            } else {
                throw new Exception("Failed to move uploaded file.");
            }
        } else {
            // Update database WITHOUT changing the image
            $sql = "UPDATE articles SET title = ?, category = ?, content = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $category, $content, $article_id]);
        }

        header("Location: " . url("manage_articles.php?status=updated"));
        exit();

    } catch (Exception $e) {
        error_log("Update Error: " . $e->getMessage());
        header("Location: " . url("edit_article.php?id=$article_id&status=error"));
        exit();
    }
} else {
    header("Location: " . url('index.php'));
    exit();
}