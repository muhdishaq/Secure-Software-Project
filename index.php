<?php
require 'includes/functions.php';
require 'includes/db_connect.php';

// 1. REAL-TIME SUBSCRIPTION & ROLE CHECK
$is_premium_user = false;
$user_role = $_SESSION['role'] ?? 'Guest';

if (isset($_SESSION['user_id'])) {
    // Verify status directly from DB to handle instant unsubscriptions
    $statusStmt = $pdo->prepare("SELECT payment_status, role FROM users WHERE id = ?");
    $statusStmt->execute([$_SESSION['user_id']]);
    $userRow = $statusStmt->fetch();
    
    if ($userRow) {
        $_SESSION['payment_status'] = $userRow['payment_status'];
        $is_premium_user = ($userRow['payment_status'] === 'Premium');
    }
}
// Staff (Admin/Editor/Journalist) are treated as Premium for viewing purposes
$has_access = ($is_premium_user || in_array($user_role, ['Admin', 'Editor', 'Journalist']));

// 2. SMART RECOMMENDATION LOGIC
$recommended_cat = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT category_viewed FROM reading_history WHERE user_id = ? GROUP BY category_viewed ORDER BY COUNT(*) DESC LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $recommended_cat = $stmt->fetchColumn();
}

// 3. FETCH HERO ARTICLE (Prioritize Recommended Category)
$heroQuery = "SELECT a.*, u.username as author FROM articles a 
              LEFT JOIN users u ON a.author_id = u.id 
              WHERE a.status = 'Published' ";
if ($recommended_cat) {
    $heroQuery .= "ORDER BY (a.category = :cat) DESC, a.created_at DESC LIMIT 1";
} else {
    $heroQuery .= "ORDER BY a.created_at DESC LIMIT 1";
}

$heroStmt = $pdo->prepare($heroQuery);
if ($recommended_cat) { $heroStmt->bindValue(':cat', $recommended_cat); }
$heroStmt->execute();
$heroArt = $heroStmt->fetch();

// 4. FETCH API DATA (JSON Feed)
$jsonPath = 'api/data.json';
$api_articles = file_exists($jsonPath) ? json_decode(file_get_contents($jsonPath), true) : [];

// 5. FETCH GRID ARTICLES (DB)
$excludeId = $heroArt ? $heroArt['id'] : 0;
$gridStmt = $pdo->prepare("SELECT a.*, u.username as author FROM articles a 
                           LEFT JOIN users u ON a.author_id = u.id 
                           WHERE a.status = 'Published' AND a.id != ? 
                           ORDER BY a.created_at DESC LIMIT 8");
$gridStmt->execute([$excludeId]);
$db_articles = $gridStmt->fetchAll();

// Merge DB and API articles
$all_posts = array_merge($db_articles, array_slice($api_articles, 0, 4));
$premium_cats = ['Politic', 'Innovation'];

include 'includes/header.php';
?>

<?php if ($heroArt): ?>
    <?php 
        $hero_is_premium = in_array($heroArt['category'], $premium_cats);
        $hero_locked = ($hero_is_premium && !$has_access);
    ?>
    <div class="p-5 mb-5 bg-dark text-white rounded-4 shadow-lg overflow-hidden position-relative" 
         style="background: linear-gradient(rgba(0,0,0,0.7), rgba(0,0,0,0.5)), url('<?= (filter_var($heroArt['image'], FILTER_VALIDATE_URL)) ? $heroArt['image'] : 'img/' . $heroArt['image'] ?>'); background-size: cover; background-position: center; min-height: 500px; <?= $hero_locked ? 'filter: grayscale(0.5);' : '' ?>">
        
        <div class="container-fluid py-5 d-flex flex-column justify-content-center h-100 position-relative" style="z-index: 2;">
            <?php if ($recommended_cat == $heroArt['category']): ?>
                <div class="mb-2"><span class="badge bg-warning text-dark shadow-sm"><i class="fas fa-magic me-1"></i> Personalized Recommendation</span></div>
            <?php endif; ?>
            
            <div class="mb-3">
                <span class="badge <?= $hero_locked ? 'bg-warning text-dark' : 'bg-danger' ?> px-3 py-2 text-uppercase fw-bold shadow-sm">
                    <?= ($hero_is_premium) ? '<i class="fas fa-crown me-1"></i> Premium: ' : 'Featured: ' ?>
                    <?= $heroArt['category'] ?>
                </span>
            </div>

            <h1 class="display-3 fw-bold text-uppercase col-lg-9 <?= $hero_locked ? 'text-muted opacity-50' : '' ?>">
                <?= escape($heroArt['title']) ?>
            </h1>
            
            <p class="fs-5 col-md-7 text-light opacity-75 mb-4">
                <?= $hero_locked ? 'This exclusive analysis is reserved for our Premium members.' : substr(strip_tags($heroArt['content']), 0, 180) . '...' ?>
            </p>

            <div>
                <a href="view_article.php?id=<?= $heroArt['id'] ?>" class="btn btn-<?= $hero_locked ? 'warning' : 'danger' ?> btn-lg px-5 fw-bold shadow-sm rounded-pill">
                    <?= $hero_locked ? '<i class="fas fa-lock me-2"></i> UNLOCK NOW' : 'READ FULL STORY' ?>
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-end mb-4 border-bottom pb-2">
    <h3 class="fw-bold mb-0">Smart Feed <span class="small text-muted fw-normal fs-6">| Personalized Insights</span></h3>
</div>


<div class="row g-4">
    <?php foreach($all_posts as $post): ?>
        <?php 
            $p_title = $post['title'];
            $p_cat = is_array($post['category']) ? $post['category'][0] : $post['category'];
            $p_img = $post['image_url'] ?? $post['image'];
            $p_img_url = (filter_var($p_img, FILTER_VALIDATE_URL)) ? $p_img : 'img/'.$p_img;
            $p_link = isset($post['article_id']) ? 'view_api_article.php?id='.$post['article_id'] : 'view_article.php?id='.$post['id'];
            
            $is_premium = in_array($p_cat, $premium_cats);
            $is_locked = ($is_premium && !$has_access && !isset($post['article_id']));
        ?>
        <div class="col-md-6 col-lg-3">
            <div class="card h-100 shadow-sm border-0 news-card rounded-4 overflow-hidden position-relative <?= $is_locked ? 'bg-light' : '' ?>">
                <div class="position-relative">
                    <img src="<?= $p_img_url ?>" class="card-img-top" style="height: 200px; object-fit: cover; <?= $is_locked ? 'filter: blur(4px) grayscale(100%);' : '' ?>">
                    
                    <span class="position-absolute top-0 start-0 m-3 badge <?= $is_locked ? 'bg-warning text-dark' : 'bg-danger' ?> small shadow-sm">
                        <?= $is_premium ? '<i class="fas fa-crown me-1"></i>' : '' ?> <?= $p_cat ?>
                    </span>
                </div>

                <div class="card-body d-flex flex-column p-4">
                    <h5 class="card-title fw-bold lh-base <?= $is_locked ? 'text-muted' : '' ?>" style="height: 3rem; overflow: hidden;">
                        <?= escape($p_title) ?>
                    </h5>
                    
                    <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                        <?php if ($is_locked): ?>
                            <a href="upgrade.php" class="btn btn-sm btn-dark w-100 rounded-pill fw-bold">UPGRADE</a>
                        <?php else: ?>
                            <a href="<?= $p_link ?>" class="btn btn-outline-danger btn-sm stretched-link fw-bold px-3 rounded-pill">Read More</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div id="signup" class="mt-5 pt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="p-5 bg-white shadow rounded-5 text-center border-bottom border-danger border-5">
                <i class="fas fa-envelope-open-text text-danger fa-3x mb-3"></i>
                <h2 class="fw-bold mb-3">Customized For You</h2>
                <p class="text-muted mb-4 px-lg-5">Subscribe to Al-Haqiqa to unlock <span class="text-danger fw-bold">Innovation & Politic</span> deep-dives tailored to your interests.</p>
                <form action="register.php" method="GET" class="px-lg-5">
                    <div class="input-group mb-3 shadow-sm rounded-pill overflow-hidden border">
                        <input type="email" name="email" class="form-control p-3 border-0 bg-white" placeholder="Enter your email" required>
                        <button class="btn btn-danger px-4 fw-bold" type="submit">JOIN NOW</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>