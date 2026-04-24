<?php
require 'includes/functions.php';
require 'includes/db_connect.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$article_id = $_GET['id'];
$jsonPath = 'api/data.json';
$found_article = null;
$related_articles = [];

// 1. Fetch the article and filter related content from the JSON API
if (file_exists($jsonPath)) {
    $news = json_decode(file_get_contents($jsonPath), true);
    foreach ($news as $item) {
        if ($item['article_id'] === $article_id) {
            $found_article = $item;
        } else {
            // Recommendation Logic: Find articles in the same primary category
            if ($found_article && in_array($found_article['category'][0], $item['category'])) {
                $related_articles[] = $item;
            }
        }
    }
}

if (!$found_article) {
    die("API Article not found.");
}

// 2. SMART ANALYTICS: Record visit for user habits
if (isset($_SESSION['user_id'])) {
    $cat = $found_article['category'][0] ?? 'General';
    $logHistory = $pdo->prepare("INSERT INTO reading_history (user_id, category_viewed) VALUES (?, ?)");
    $logHistory->execute([$_SESSION['user_id'], $cat]);
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php" class="text-danger text-decoration-none">Home</a></li>
                <li class="breadcrumb-item active text-uppercase small fw-bold">Smart News Feed</li>
            </ol>
        </nav>

        <h1 class="display-4 fw-bold mb-3"><?= escape($found_article['title']) ?></h1>
        <div class="d-flex align-items-center mb-4">
            <span class="badge bg-danger me-3 px-3"><?= strtoupper($found_article['category'][0]) ?></span>
            <p class="text-muted mb-0 small">
                <i class="fas fa-globe me-1"></i> Source: <?= escape($found_article['source_name']) ?>
            </p>
        </div>

        <div class="rounded-4 overflow-hidden mb-5 shadow-sm">
            <img src="<?= $found_article['image_url'] ?>" class="img-fluid w-100" style="max-height: 500px; object-fit: cover;">
        </div>

        <div class="card border-0 bg-light rounded-4 p-4 mb-5 border-start border-info border-5">
            <h6 class="fw-bold text-info small text-uppercase"><i class="fas fa-robot me-2"></i> Intelligence Summary</h6>
            <p class="mb-0 italic text-dark small"><?= escape($found_article['ai_summary']) ?></p>
        </div>

        <div class="article-content fs-5 lh-lg mb-5" style="white-space: pre-line;">
            <?= $found_article['content'] ?>
        </div>

        <div class="p-4 bg-light rounded-4 mb-5 border border-light shadow-sm">
            <h6 class="fw-bold mb-3 small text-uppercase">Sentiment Analysis Stats</h6>
            <div class="progress mb-2" style="height: 12px; border-radius: 10px;">
                <div class="progress-bar bg-success" style="width: <?= $found_article['sentiment_stats']['positive'] ?>%"></div>
                <div class="progress-bar bg-warning" style="width: <?= $found_article['sentiment_stats']['neutral'] ?>%"></div>
                <div class="progress-bar bg-danger" style="width: <?= $found_article['sentiment_stats']['negative'] ?>%"></div>
            </div>
            <div class="d-flex justify-content-between x-small text-muted fw-bold">
                <span>Positive: <?= $found_article['sentiment_stats']['positive'] ?>%</span>
                <span>Negative: <?= $found_article['sentiment_stats']['negative'] ?>%</span>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="sticky-top" style="top: 20px;">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <h6 class="fw-bold mb-3 border-bottom pb-2">Related Smart News</h6>
                <?php if (empty($related_articles)): ?>
                    <p class="small text-muted italic">Analyzing more stories...</p>
                <?php else: ?>
                    <?php foreach (array_slice($related_articles, 0, 3) as $rel): ?>
                        <div class="mb-3 pb-3 border-bottom last-child-no-border">
                            <a href="view_api_article.php?id=<?= $rel['article_id'] ?>" class="text-dark text-decoration-none">
                                <p class="small fw-bold mb-1 lh-sm"><?= escape($rel['title']) ?></p>
                            </a>
                            <span class="badge bg-light text-danger x-small"><?= $rel['category'][0] ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if (!isset($_SESSION['payment_status']) || $_SESSION['payment_status'] !== 'Premium'): ?>
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-dark text-white text-center">
                    <i class="fas fa-crown text-warning fa-2x mb-2"></i>
                    <h6 class="fw-bold mb-2">Upgrade for More</h6>
                    <p class="x-small opacity-75 mb-3">Get unlimited access to Politics & Innovation categories.</p>
                    <a href="upgrade.php" class="btn btn-warning btn-sm fw-bold w-100 rounded-pill">UPGRADE NOW</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>