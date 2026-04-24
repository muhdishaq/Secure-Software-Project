<?php
// Use require_once to pull in the unified config/db connection
require_once 'includes/db_connect.php'; 

if (!isset($_GET['id'])) { 
    header("Location: " . url('index.php')); 
    exit(); 
}

// 1. Fetch the article with Author details - Prepared statement prevents SQL Injection
$stmt = $pdo->prepare("SELECT a.*, u.username as author FROM articles a LEFT JOIN users u ON a.author_id = u.id WHERE a.id = ?");
$stmt->execute([$_GET['id']]);
$art = $stmt->fetch();

if (!$art) { 
    die("Article not found."); 
}

// 2. FETCH CURRENT USER STATUS
$is_premium_user = false;
$user_role = $_SESSION['role'] ?? 'Guest';

if (isset($_SESSION['user_id'])) {
    $userCheck = $pdo->prepare("SELECT payment_status, role FROM users WHERE id = ?");
    $userCheck->execute([$_SESSION['user_id']]);
    $userData = $userCheck->fetch();
    
    if ($userData) {
        $is_premium_user = ($userData['payment_status'] === 'Premium');
        $_SESSION['payment_status'] = $userData['payment_status'];
    }

    // SMART ANALYTICS: Record this visit
    $logHistory = $pdo->prepare("INSERT INTO reading_history (user_id, category_viewed) VALUES (?, ?)");
    $logHistory->execute([$_SESSION['user_id'], $art['category']]);
}

// 3. ACCESS CONTROL LOGIC
// Updated to include 'Crime' in premium categories if desired
$premium_categories = ['Politic', 'Innovation', 'Crime']; 
$is_locked = in_array($art['category'], $premium_categories);
$is_staff = in_array($user_role, ['Admin', 'Editor', 'Journalist']);

include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-10">
        
        <?php if ($is_locked && !$is_premium_user && !$is_staff): ?>
            <div class="text-center py-5">
                <div class="mb-5 text-center">
                    <h1 class="display-4 fw-bold text-uppercase"><?= escape($art['category']) ?></h1>
                    <div class="bg-danger mx-auto" style="width: 60px; height: 4px;"></div>
                    <p class="text-muted mt-2">Exclusive Insight Story</p>
                </div>

                <h1 class="display-4 fw-bold mb-3 text-muted" style="filter: blur(3px); opacity: 0.5; user-select: none;">
                    <?= escape($art['title']) ?>
                </h1>
                
                <div class="card border-0 shadow-lg rounded-5 overflow-hidden mt-5">
                    <div class="card-body p-5">
                        <div class="mb-4">
                            <i class="fas fa-lock text-danger fa-4x animate-bounce"></i>
                        </div>
                        <h2 class="fw-bold">Premium Content</h2>
                        <p class="text-muted fs-5">This exclusive report on <strong><?= escape($art['category']) ?></strong> is only available to Al-Haqiqa Premium members.</p>
                        <hr class="my-4 mx-auto" style="width: 60px;">
                        
                        <p class="mb-4">Join our premium community to unlock investigative reporting and ad-free reading.</p>
                        
                        <a href="<?= url('upgrade.php') ?>" class="btn btn-danger btn-lg px-5 fw-bold rounded-pill shadow">UPGRADE TO UNLOCK</a>
                        <p class="small mt-3"><a href="<?= url('index.php') ?>" class="text-muted text-decoration-none"><i class="fas fa-arrow-left me-1"></i> Return to Home</a></p>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <nav aria-label="breadcrumb" class="mb-4">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= url('index.php') ?>" class="text-danger text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item active text-uppercase small fw-bold"><?= escape($art['category']) ?></li>
                </ol>
            </nav>

            <h1 class="display-4 fw-bold mb-3"><?= escape($art['title']) ?></h1>
            <div class="d-flex align-items-center mb-4">
                <div class="bg-danger rounded-circle me-2" style="width:10px; height:10px;"></div>
                <p class="text-muted mb-0">By <strong><?= escape($art['author'] ?? 'Staff Writer') ?></strong> • <?= date('M d, Y', strtotime($art['created_at'])) ?></p>
            </div>

            <div class="rounded-4 overflow-hidden mb-5 shadow-sm">
                <?php 
                    $img_path = (filter_var($art['image'], FILTER_VALIDATE_URL)) ? $art['image'] : url('img/' . $art['image']);
                ?>
                <img src="<?= $img_path ?>" class="img-fluid w-100" style="max-height: 600px; object-fit: cover;">
            </div>

            <div class="article-content fs-5 lh-lg mb-5" style="white-space: pre-line; color: #2c3e50;">
                <?= nl2br(escape($art['content'])) ?>
            </div>
            
            <div class="p-4 bg-light rounded-4 mb-5 border-start border-danger border-4 d-flex justify-content-between align-items-center">
                <p class="small text-muted mb-0">
                    <i class="fas fa-check-circle text-success me-2"></i>
                    You are viewing this as a <strong>
                        <?= escape($is_staff ? 'Staff Member (' . $user_role . ')' : ($is_premium_user ? 'Premium Subscriber' : 'Public Reader')) ?>
                    </strong>.
                </p>
                <button onclick="window.print()" class="btn btn-sm btn-outline-secondary border-0" title="Print Article"><i class="fas fa-print"></i></button>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php include 'includes/footer.php'; ?>