<?php
require 'includes/functions.php';
require 'includes/db_connect.php';

// SECURE: Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 1. Fetch Category Distribution for the Chart
$chartStmt = $pdo->prepare("
    SELECT category_viewed, COUNT(*) as count 
    FROM reading_history 
    WHERE user_id = ? 
    GROUP BY category_viewed 
    ORDER BY count DESC
");
$chartStmt->execute([$user_id]);
$category_stats = $chartStmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Fetch Top Category for the badge
$top_category = !empty($category_stats) ? $category_stats[0]['category_viewed'] : "None yet";

// 3. Fetch Recent Reading History (Last 10 articles)
// Note: We join with articles to get the Title, but if an article was deleted, 
// we still show the category from the history log.
$historyStmt = $pdo->prepare("
    SELECT h.category_viewed, h.viewed_at, a.title, a.id as article_id
    FROM reading_history h
    LEFT JOIN articles a ON (h.category_viewed = a.category AND a.status = 'Published')
    WHERE h.user_id = ?
    GROUP BY h.id
    ORDER BY h.viewed_at DESC
    LIMIT 10
");
$historyStmt->execute([$user_id]);
$recent_history = $historyStmt->fetchAll();

include 'includes/header.php';
?>

<div class="row g-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden sticky-top" style="top: 20px;">
            <div class="card-body text-center p-4">
                <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow-sm" style="width: 80px; height: 80px;">
                    <i class="fas fa-chart-line fa-2x text-danger"></i>
                </div>
                <h5 class="fw-bold mb-1"><?= escape($_SESSION['username']) ?></h5>
                <p class="text-muted small mb-3">Reader Insights</p>
                <hr>
                <div class="text-start">
                    <a href="profile.php" class="btn btn-outline-dark btn-sm w-100 mb-2 rounded-pill fw-bold">
                        <i class="fas fa-user me-2"></i> BACK TO PROFILE
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <div class="d-flex align-items-center mb-4">
            <div class="bg-dark text-white rounded-circle p-2 me-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 50px; height: 50px;">
                <i class="fas fa-brain"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Your Reading Analytics</h4>
                <p class="text-muted small mb-0">Discover your interests and how we personalize your feed.</p>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white border-start border-danger border-5">
                    <h6 class="text-muted small fw-bold text-uppercase">Favorite Topic</h6>
                    <h3 class="fw-bold text-danger mb-2"><?= escape($top_category) ?></h3>
                    <p class="x-small text-muted mb-0">We prioritize news from this category in your <strong>Smart Feed</strong>.</p>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white">
                    <h6 class="fw-bold mb-3">Interest Distribution</h6>
                    <?php if (empty($category_stats)): ?>
                        <p class="text-muted small italic py-4">Start reading articles to see your personalized chart!</p>
                    <?php else: ?>
                        <div style="height: 200px;">
                            <canvas id="userInterestsChart"></canvas>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h5 class="fw-bold mb-4 border-bottom pb-2">Recently Read</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="bg-light">
                        <tr class="small text-muted text-uppercase">
                            <th>Article</th>
                            <th>Category</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_history as $item): ?>
                            <tr>
                                <td>
                                    <?php if ($item['title']): ?>
                                        <a href="view_article.php?id=<?= $item['article_id'] ?>" class="text-dark fw-bold text-decoration-none small">
                                            <?= escape($item['title']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small italic">Archived Content</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-danger border border-danger x-small">
                                        <?= escape($item['category_viewed']) ?>
                                    </span>
                                </td>
                                <td class="text-muted x-small">
                                    <?= date('M d, H:i', strtotime($item['viewed_at'])) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recent_history)): ?>
                            <tr><td colspan="3" class="text-center py-4 text-muted">No reading history found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
<?php if (!empty($category_stats)): ?>
const ctx = document.getElementById('userInterestsChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($category_stats, 'category_viewed')) ?>,
        datasets: [{
            label: 'Articles Read',
            data: <?= json_encode(array_column($category_stats, 'count')) ?>,
            backgroundColor: '#dc3545',
            borderRadius: 5,
            barThickness: 20
        }]
    },
    options: {
        indexAxis: 'y',
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true, grid: { display: false } },
            y: { grid: { display: false } }
        }
    }
});
<?php endif; ?>
</script>

<?php include 'includes/footer.php'; ?>