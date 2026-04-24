<?php
require 'includes/functions.php';
require 'includes/db_connect.php';

// SECURE: Only Admin can access the Analytics Dashboard
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: index.php");
    exit();
}

// Set current page for the consistent sidebar logic
$current_page = basename($_SERVER['PHP_SELF']);

// --- 1. PROCESS JSON DATA (Content Analytics) ---
$jsonPath = 'api/data.json';
$sentiment_totals = ['positive' => 0, 'neutral' => 0, 'negative' => 0];
$json_categories = [];
$total_json_articles = 0;

if (file_exists($jsonPath)) {
    $news = json_decode(file_get_contents($jsonPath), true);
    $total_json_articles = count($news);
    
    foreach ($news as $article) {
        // Aggregate Sentiment Stats
        $sentiment_totals['positive'] += $article['sentiment_stats']['positive'];
        $sentiment_totals['neutral'] += $article['sentiment_stats']['neutral'];
        $sentiment_totals['negative'] += $article['sentiment_stats']['negative'];
        
        // Count Categories
        $cat = $article['category'][0] ?? 'Uncategorized';
        $json_categories[$cat] = ($json_categories[$cat] ?? 0) + 1;
    }
    
    // Calculate Averages
    if ($total_json_articles > 0) {
        foreach ($sentiment_totals as $key => $val) {
            $sentiment_totals[$key] = round($val / $total_json_articles, 2);
        }
    }
}

// --- 2. PROCESS DATABASE DATA (Subscriber Analytics) ---
$subStmt = $pdo->query("SELECT payment_status, COUNT(*) as count FROM users WHERE role = 'Subscriber' GROUP BY payment_status");
$subData = $subStmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Count Total Articles in DB
$artCount = $pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();

// --- 3. FETCH DYNAMIC RULES ---
$rulesStmt = $pdo->query("SELECT * FROM analysis_rules ORDER BY weight DESC");
$active_rules = $rulesStmt->fetchAll();

include 'includes/header.php';
?>

<div class="row g-4">
    <div class="col-md-3">
        <?php include 'includes/admin_sidebar.php'; ?>
    </div>

    <div class="col-md-9">
        <div class="d-flex align-items-center mb-4">
            <div class="bg-danger text-white rounded-circle p-2 me-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 50px; height: 50px;">
                <i class="fas fa-microchip fa-lg"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-0">Smart Content Intelligence</h4>
                <small class="text-muted text-uppercase fw-bold">Real-time Analysis of News API & Database</small>
            </div>
        </div>

        <div class="row g-3 mb-4 text-center">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                    <h6 class="text-muted small fw-bold">API ARTICLES</h6>
                    <h2 class="fw-bold text-danger mb-0"><?= $total_json_articles ?></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                    <h6 class="text-muted small fw-bold">DB ARTICLES</h6>
                    <h2 class="fw-bold text-dark mb-0"><?= $artCount ?></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 bg-white">
                    <h6 class="text-muted small fw-bold">PREMIUM USERS</h6>
                    <h2 class="fw-bold text-success mb-0"><?= $subData['Premium'] ?? 0 ?></h2>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-7">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                    <h6 class="fw-bold mb-4 border-bottom pb-2">Global Sentiment Analysis (API)</h6>
                    <canvas id="sentimentChart"></canvas>
                    <div class="mt-4 p-3 bg-light rounded-4 small text-center">
                        <i class="fas fa-lightbulb text-warning me-2"></i>
                        <strong>Insight:</strong> The current news feed is <strong><?= $sentiment_totals['positive'] ?>% positive</strong>.
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100 text-center">
                    <h6 class="fw-bold mb-4 border-bottom pb-2">Topic Distribution</h6>
                    <canvas id="categoryChart"></canvas>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mt-4 border-start border-danger border-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Active Recommendation Rules</h6>
                <a href="admin_rules.php" class="btn btn-sm btn-outline-danger border-0 small fw-bold">MANAGE RULES <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm small align-middle">
                    <thead class="bg-light">
                        <tr>
                            <th>Auto-Category</th>
                            <th>Trigger Keywords</th>
                            <th>Weight</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($active_rules as $rule): ?>
                        <tr>
                            <td><span class="badge bg-<?= ($rule['category'] == 'Politic') ? 'primary' : (($rule['category'] == 'Sport') ? 'success' : 'info') ?> px-2"><?= $rule['category'] ?></span></td>
                            <td><code class="text-dark"><?= escape(substr($rule['keywords'], 0, 50)) ?>...</code></td>
                            <td><span class="text-uppercase x-small fw-bold <?= $rule['weight'] == 'High' ? 'text-danger' : 'text-muted' ?>"><?= $rule['weight'] ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($active_rules)): ?>
                            <tr><td colspan="3" class="text-center text-muted italic">No rules defined in database.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Sentiment Chart
const ctxSent = document.getElementById('sentimentChart').getContext('2d');
new Chart(ctxSent, {
    type: 'bar',
    data: {
        labels: ['Positive', 'Neutral', 'Negative'],
        datasets: [{
            label: 'Average % Score',
            data: [<?= $sentiment_totals['positive'] ?>, <?= $sentiment_totals['neutral'] ?>, <?= $sentiment_totals['negative'] ?>],
            backgroundColor: ['#28a745', '#6c757d', '#dc3545'],
            borderRadius: 10
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});

// Category Distribution
const ctxCat = document.getElementById('categoryChart').getContext('2d');
new Chart(ctxCat, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_keys($json_categories)) ?>,
        datasets: [{
            data: <?= json_encode(array_values($json_categories)) ?>,
            backgroundColor: ['#dc3545', '#343a40', '#ffc107', '#17a2b8', '#fd7e14']
        }]
    },
    options: { cutout: '70%', plugins: { legend: { position: 'bottom' } } }
});
</script>

<?php include 'includes/footer.php'; ?>