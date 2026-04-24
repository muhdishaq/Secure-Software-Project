<?php
// Use require_once to pull in unified security and DB logic
require_once 'includes/db_connect.php'; 

// SECURE: Centralized Access Check (RBAC)
check_access(['Admin', 'Editor', 'Journalist']);

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// 1. DATA FETCHING: Apply Privacy Filter based on Role (Prepared Statements prevent SQLi)
if ($user_role === 'Admin' || $user_role === 'Editor') {
    // Admins and Editors see ALL articles
    $stmt = $pdo->query("SELECT a.*, u.username as author FROM articles a LEFT JOIN users u ON a.author_id = u.id ORDER BY status ASC, a.created_at DESC");
} else {
    // Journalists see ONLY their own articles
    $stmt = $pdo->prepare("SELECT a.*, u.username as author FROM articles a LEFT JOIN users u ON a.author_id = u.id WHERE a.author_id = ? ORDER BY a.created_at DESC");
    $stmt->execute([$user_id]);
}
$articles = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 sticky-top" style="top:20px;">
            <div class="list-group list-group-flush">
                <a href="<?= url('dashboard.php') ?>" class="list-group-item list-group-item-action py-3 border-0">
                    <i class="fas fa-home me-2"></i> Overview
                </a>
                <a href="<?= url('manage_articles.php') ?>" class="list-group-item list-group-item-action py-3 active bg-danger border-0">
                    <i class="fas fa-newspaper me-2"></i> 
                    <?= ($user_role === 'Journalist') ? 'My Articles' : 'Manage News' ?>
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <?php if(isset($_GET['status'])): ?>
            <div class="alert alert-success border-0 shadow-sm mb-4 alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i> 
                <?php 
                    switch($_GET['status']) {
                        case 'deleted': echo "Article removed successfully."; break;
                        case 'updated': echo "Article updated successfully."; break;
                        case 'published': echo "Article is now LIVE on the homepage!"; break;
                        case 'draft_saved': echo "Draft saved. Waiting for Editor approval."; break;
                        case 'error_published': echo "Action Denied: Live articles cannot be edited by Journalists."; break;
                        default: echo "Action completed successfully.";
                    }
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">
                <?= ($user_role === 'Journalist') ? 'My News Portfolio' : 'Editorial Manager' ?>
            </h3>
            <a href="<?= url('add_article.php') ?>" class="btn btn-danger fw-bold px-4 shadow-sm">
                <i class="fas fa-plus me-2"></i> Create New Article
            </a>
        </div>

        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4">Title & Category</th>
                            <?php if($user_role !== 'Journalist'): ?>
                                <th>Author</th>
                            <?php endif; ?>
                            <th>Status</th>
                            <th>Date</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($articles)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted fst-italic">No articles found.</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach($articles as $art): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark mb-1"><?= escape($art['title']) ?></div>
                                <?php if (!empty($art['category'])): ?>
                                    <span class="badge bg-light text-danger border px-2 py-1" style="font-size: 0.7rem;">
                                        <i class="fas fa-tag me-1 small"></i><?= escape($art['category']) ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            
                            <?php if($user_role !== 'Journalist'): ?>
                                <td class="small"><?= escape($art['author'] ?? 'Deleted User') ?></td>
                            <?php endif; ?>

                            <td>
                                <?php if($art['status'] === 'Published'): ?>
                                    <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3">Live</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3">Draft</span>
                                <?php endif; ?>
                            </td>
                            
                            <td class="small text-muted"><?= date('M d, Y', strtotime($art['created_at'])) ?></td>
                            
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2">
                                    <?php if(($user_role === 'Editor' || $user_role === 'Admin') && $art['status'] === 'Draft'): ?>
                                        <form action="<?= url('publish_logic.php') ?>" method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                            <input type="hidden" name="article_id" value="<?= $art['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-success px-3 fw-bold">Publish</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php 
                                        // WORKFLOW CONTROL: Journalists can only modify drafts
                                        $can_modify = ($user_role !== 'Journalist' || $art['status'] === 'Draft');
                                    ?>

                                    <?php if ($can_modify): ?>
                                        <a href="<?= url('edit_article.php?id=' . $art['id']) ?>" class="btn btn-sm btn-light border">
                                            <i class="fas fa-edit text-muted"></i>
                                        </a>

                                        <form action="<?= url('delete_article.php') ?>" method="POST" onsubmit="return confirm('WARNING: Are you sure?');">
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                            <input type="hidden" name="article_id" value="<?= $art['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-light border text-danger">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border py-2 px-3">
                                            <i class="fas fa-lock me-1"></i> Locked
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>