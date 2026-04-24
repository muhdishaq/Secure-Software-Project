<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Al-Haqiqa News | Truth in Reporting</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= url('css/style.css') ?>">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark py-3">
    <div class="container">
        <a class="navbar-brand fw-bold fs-3" href="<?= url('index.php') ?>">
            AL-HAQIQA <span class="text-danger">NEWS</span>
        </a>
        
        <div class="ms-auto d-flex align-items-center">
            <?php if(isset($_SESSION['username'])): ?>
                <?php 
                    $is_staff = in_array($_SESSION['role'], ['Admin', 'Editor', 'Journalist']); 
                ?>
                <div class="dropdown">
                    <button class="btn btn-outline-light dropdown-toggle border-0 fw-bold" type="button" data-bs-toggle="dropdown">
                        <i class="fas <?= $is_staff ? 'fa-user-shield' : 'fa-user-circle' ?> me-2 text-danger"></i>
                        <?= escape($_SESSION['username']) ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                        <?php if($is_staff): ?>
                            <li><a class="dropdown-item py-2" href="<?= url('dashboard.php') ?>"><i class="fas fa-desktop me-2 text-danger"></i> Staff Dashboard</a></li>
                            <?php if($_SESSION['role'] === 'Admin'): ?>
                                <li><a class="dropdown-item py-2" href="<?= url('analytics_dashboard.php') ?>"><i class="fas fa-microchip me-2 text-info"></i> System Analytics</a></li>
                                <li><a class="dropdown-item py-2" href="<?= url('admin_rules.php') ?>"><i class="fas fa-tasks me-2 text-warning"></i> Rule Management</a></li>
                            <?php endif; ?>
                        <?php endif; ?>
                        
                        <li><a class="dropdown-item py-2" href="<?= url('profile.php') ?>"><i class="fas fa-id-card me-2 text-muted"></i> My Profile</a></li>
                        <li><a class="dropdown-item py-2" href="<?= url('reading_stats.php') ?>"><i class="fas fa-chart-line me-2 text-primary"></i> Reading Stats</a></li>
                        
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2 text-danger fw-bold" href="<?= url('logout.php') ?>"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                    </ul>
                </div>
            <?php else: ?>
                <a href="<?= url('login.php') ?>" class="btn btn-danger px-4 fw-bold rounded-pill shadow-sm">
                    LOGIN <i class="fas fa-sign-in-alt ms-2"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<?php 
$current_page = basename($_SERVER['PHP_SELF']);
$admin_pages = [
    'dashboard.php', 'add_staff.php', 'manage_articles.php', 
    'add_article.php', 'edit_user.php', 'edit_article.php', 
    'analytics_dashboard.php', 'reading_stats.php', 'admin_rules.php'
];

if (!in_array($current_page, $admin_pages)): 
?>
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top py-0 border-bottom">
    <div class="container">
        <button class="navbar-toggler border-0 py-3" type="button" data-bs-toggle="collapse" data-bs-target="#categoryNav">
            <span class="navbar-toggler-icon"></span>
            <span class="ms-2 small fw-bold text-uppercase">Categories</span>
        </button>

        <div class="collapse navbar-collapse" id="categoryNav">
            <ul class="navbar-nav w-100 align-items-lg-center text-uppercase fw-bold small">
                <li class="nav-item"><a class="nav-link py-3 px-3 border-bottom-hover" href="<?= url('category.php?name=Sport') ?>">Sport</a></li>
                <li class="nav-item"><a class="nav-link py-3 px-3 border-bottom-hover" href="<?= url('category.php?name=Politic') ?>">Politic</a></li>
                <li class="nav-item"><a class="nav-link py-3 px-3 border-bottom-hover" href="<?= url('category.php?name=Innovation') ?>">Innovation</a></li>
                <li class="nav-item"><a class="nav-link py-3 px-3 border-bottom-hover" href="<?= url('category.php?name=Travel') ?>">Travel</a></li>
                <li class="nav-item"><a class="nav-link py-3 px-3 border-bottom-hover" href="<?= url('category.php?name=Fashion') ?>">Fashion</a></li>
                <li class="nav-item"><a class="nav-link py-3 px-3 border-bottom-hover" href="<?= url('category.php?name=Top') ?>">Top News</a></li>
                
                <li class="nav-item ms-lg-auto">
                    <?php 
                        $current_role = $_SESSION['role'] ?? 'Guest';
                        $payment_status = $_SESSION['payment_status'] ?? 'Free';
                    ?>
                    <?php if($current_role === 'Subscriber' && $payment_status !== 'Premium'): ?>
                        <a class="nav-link py-3 px-3 text-danger blink-soft" href="<?= url('upgrade.php') ?>">
                            <i class="fas fa-crown text-warning me-1"></i> Upgrade to Premium
                        </a>
                    <?php else: ?>
                        <span class="nav-link py-3 px-3 text-muted fw-normal x-small d-none d-lg-block">
                            <i class="fas fa-sync-alt fa-spin me-1"></i> Live API Feed Active
                        </span>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </div>
</nav>
<?php endif; ?>

<div class="container mt-4 pb-5">