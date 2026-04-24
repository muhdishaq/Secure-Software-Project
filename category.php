<?php
/**
 * AL-HAQIQA NEWS - Category Viewing Page
 * Standardized for Network Compatibility and XSS Protection
 */

// Use require_once to pull in unified security and DB logic
require_once 'includes/db_connect.php'; 

// 1. Get the category name from the URL
if (!isset($_GET['name'])) {
    header("Location: " . url('index.php'));
    exit();
}

$cat_name = $_GET['name'];
$db_articles = [];
$api_articles = [];

try {
    // 2. Fetch articles from DATABASE matching this category (SQLi Protection via Prepared Statements)
    $stmt = $pdo->prepare("SELECT a.*, u.username as author FROM articles a 
                           LEFT JOIN users u ON a.author_id = u.id 
                           WHERE a.category = ? AND a.status = 'Published' 
                           ORDER BY a.created_at DESC");
    $stmt->execute([$cat_name]);
    $db_articles = $stmt->fetchAll();

    // 3. Fetch articles from NEWS API (data.json) matching this category
    $jsonPath = 'api/data.json';
    if (file_exists($jsonPath)) {
        $jsonRaw = file_get_contents($jsonPath);
        $all_api_data = json_decode($jsonRaw, true);
        
        if (is_array($all_api_data)) {
            foreach ($all_api_data as $item) {
                // News API categories are arrays; check for requested category (case-insensitive)
                $api_cats = array_map('strtolower', $item['category'] ?? []);
                if (in_array(strtolower($cat_name), $api_cats)) {
                    $api_articles[] = $item;
                }
            }
        }
    }
} catch (PDOException $e) {
    error_log("Category Fetch Error: " . $e->getMessage());
}

include 'includes/header.php';
?>

<div class="container mt-4">
    <div class="mb-5 text-center">
        <h1 class="display-4 fw-bold text-uppercase"><?= escape($cat_name) ?></h1>
        <div class="bg-danger mx-auto" style="width: 60px; height: 4px;"></div>
        <p class="text-muted mt-2">Browsing local and global stories in <?= escape($cat_name) ?></p>
    </div>

    <div class="row g-4">
        <?php if (empty($db_articles) && empty($api_articles)): ?>
            <div class="col-12 text-center py-5">
                <i class="fas fa-folder-open fa-3x text-light mb-3"></i>
                <p class="text-muted fs-5">No articles found in this category yet.</p>
                <a href="<?= url('index.php') ?>" class="btn btn-outline-danger rounded-pill">Back to Home</a>
            </div>
        <?php else: ?>
            
            <?php foreach($db_articles as $post): ?>
            <div class="col-md-4 col-lg-3">
                <div class="card h-100 shadow-sm border-0 news-card rounded-4 overflow-hidden position-relative">
                    <span class="position-absolute top-0 end-0 m-2 badge bg-dark opacity-75 small">Local</span>
                    
                    <img src="<?= url('img/' . escape($post['image'])) ?>" class="card-img-top" style="height: 180px; object-fit: cover;">
                    
                    <div class="card-body d-flex flex-column p-4">
                        <h5 class="card-title fw-bold mb-3" style="height: 3.6rem; overflow: hidden;">
                            <?= escape($post['title']) ?>
                        </h5>
                        <p class="card-text text-muted small flex-grow-1">
                            <?= substr(strip_tags($post['content']), 0, 90) ?>...
                        </p>
                        <div class="mt-auto pt-3">
                            <a href="<?= url('view_article.php?id=' . $post['id']) ?>" class="btn btn-danger btn-sm w-100 fw-bold rounded-pill">Read Story</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <?php foreach($api_articles as $api): ?>
            <div class="col-md-4 col-lg-3">
                <div class="card h-100 shadow-sm border-0 news-card rounded-4 overflow-hidden position-relative border-start border-info border-4">
                    <span class="position-absolute top-0 end-0 m-2 badge bg-info text-dark small">Global Feed</span>
                    <img src="<?= escape($api['image_url'] ?? '') ?>" class="card-img-top" style="height: 180px; object-fit: cover;">
                    <div class="card-body d-flex flex-column p-4">
                        <h5 class="card-title fw-bold mb-2" style="height: 3.6rem; overflow: hidden;"><?= escape($api['title'] ?? '') ?></h5>
                        <div class="mb-2">
                             <span class="x-small text-muted"><i class="fas fa-robot me-1"></i> AI Sentiment: <?= escape($api['sentiment'] ?? 'Neutral') ?></span>
                        </div>
                        <p class="card-text text-muted small flex-grow-1">
                            <?= escape($api['ai_summary'] ?? '') ?>
                        </p>
                        <div class="mt-auto pt-3 text-center">
                            <a href="<?= url('view_api_article.php?id=' . ($api['article_id'] ?? '')) ?>" class="btn btn-outline-dark btn-sm w-100 fw-bold rounded-pill">View Intelligence</a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>