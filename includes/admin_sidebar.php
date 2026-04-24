<div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 sticky-top" style="top: 20px; z-index: 10;">
    <div class="bg-danger p-3 text-white text-center">
        <h6 class="mb-0 fw-bold text-uppercase"><?= $_SESSION['role'] ?> Control Panel</h6>
    </div>
    <div class="list-group list-group-flush">
        <a href="dashboard.php" class="list-group-item list-group-item-action py-3 <?= ($current_page == 'dashboard.php') ? 'active border-0' : '' ?>">
            <i class="fas fa-home me-2"></i> Overview
        </a>
        
        <?php if($_SESSION['role'] === 'Admin'): ?>
        <a href="analytics_dashboard.php" class="list-group-item list-group-item-action py-3 <?= ($current_page == 'analytics_dashboard.php') ? 'active border-0' : '' ?>">
            <i class="fas fa-chart-pie me-2 text-danger"></i> Content Analytics
        </a>
        <a href="admin_rules.php" class="list-group-item list-group-item-action py-3 <?= ($current_page == 'admin_rules.php') ? 'active border-0' : '' ?>">
            <i class="fas fa-tasks me-2 text-danger"></i> Rule Management
        </a>
        <a href="add_staff.php" class="list-group-item list-group-item-action py-3 <?= ($current_page == 'add_staff.php') ? 'active border-0' : '' ?>">
            <i class="fas fa-user-plus me-2 text-danger"></i> Add Staff Member
        </a>
        <?php endif; ?>

        <a href="add_article.php" class="list-group-item list-group-item-action py-3 <?= ($current_page == 'add_article.php') ? 'active border-0' : '' ?>">
            <i class="fas fa-file-pen me-2 text-danger"></i> Post New Article
        </a>
        
        <a href="manage_articles.php" class="list-group-item list-group-item-action py-3 <?= ($current_page == 'manage_articles.php') ? 'active border-0' : '' ?>">
            <i class="fas fa-tasks me-2 text-danger"></i> <?= ($_SESSION['role'] === 'Admin') ? 'Manage All News' : 'My News Portfolio' ?>
        </a>
    </div>
</div>