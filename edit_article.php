<?php
// Use require_once to prevent redeclaration errors
require_once 'includes/db_connect.php'; 

// SECURE: Use the check_access helper from db_connect
check_access(['Admin', 'Editor', 'Journalist']);

if (!isset($_GET['id'])) { 
    header("Location: " . url('manage_articles.php')); 
    exit(); 
}

// Fetch the existing article using a Prepared Statement
$stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
$stmt->execute([$_GET['id']]);
$article = $stmt->fetch();

if (!$article) { 
    die("Article not found."); 
}

/**
 * NEW SECURITY LOGIC: Editorial Workflow Control
 * 1. Admin and Editor can edit anything.
 * 2. Journalist can ONLY edit if the article status is 'Draft'.
 * 3. Journalist cannot edit other people's work (handled by ID check).
 */
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($role === 'Journalist') {
    // Check if the journalist owns the article
    if ($article['author_id'] != $user_id) {
        header("Location: " . url('manage_articles.php?error=not_author'));
        exit();
    }
    
    // Check if the article is already "Live" (Published)
    if ($article['status'] === 'Published') {
        header("Location: " . url('manage_articles.php?error=already_live'));
        exit();
    }
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-3">
        <?php $current_page = 'manage_articles.php'; include 'includes/admin_sidebar.php'; ?>
    </div>

    <div class="col-md-9">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="bg-dark p-4 text-white">
                <h4 class="fw-bold mb-0"><i class="fas fa-edit me-2"></i> Edit News Content</h4>
                <p class="small opacity-75 mb-0">Article ID: #<?= escape($article['id']) ?> | Status: <?= escape($article['status']) ?></p>
            </div>

            <div class="card-body p-4 bg-white">
                <form action="<?= url('update_article_logic.php') ?>" method="POST" enctype="multipart/form-data">
                    
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <input type="hidden" name="article_id" value="<?= escape($article['id']) ?>">

                    <div class="mb-3">
                        <label class="small fw-bold text-muted">ARTICLE TITLE</label>
                        <input type="text" name="title" class="form-control p-3 bg-light border-0" 
                               value="<?= escape($article['title']) ?>" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="small fw-bold text-muted">CATEGORY</label>
                            <select name="category" class="form-select p-3 bg-light border-0" required>
                                <?php 
                                $categories = ['Sport', 'Politic', 'Innovation', 'Travel', 'Fashion'];
                                foreach($categories as $cat): ?>
                                    <option value="<?= $cat ?>" <?= ($article['category'] == $cat) ? 'selected' : '' ?>>
                                        <?= $cat ?>
                                    </option>
                                <?php endforeach; ?>
                                
                                <?php if ($article['category'] == 'Crime'): ?>
                                    <option value="Crime" selected>Crime (Legacy - Please Change)</option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="small fw-bold text-muted">REPLACE IMAGE (Optional)</label>
                            <input type="file" name="article_image" class="form-control p-3 bg-light border-0">
                            <div class="x-small text-muted mt-1">Current File: <?= escape($article['image']) ?></div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="small fw-bold text-muted">ARTICLE BODY</label>
                        <textarea name="content" class="form-control bg-light border-0" rows="12" required><?= escape($article['content']) ?></textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-danger px-5 py-3 fw-bold rounded-pill shadow-sm">
                            SAVE CHANGES <i class="fas fa-save ms-2"></i>
                        </button>
                        <a href="<?= url('manage_articles.php') ?>" class="btn btn-light px-4 py-3 fw-bold rounded-pill">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>