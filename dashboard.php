<?php
require 'includes/functions.php';
require 'includes/db_connect.php';

// SECURE: Role-Based Access Control
check_access(['Admin', 'Editor', 'Journalist']);

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// --- NEW: FORCED PASSWORD CHANGE LOGIC ---
/**
 * SECURITY CHECK:
 * Verify if the 'requires_password_set' flag is active (1).
 * If true, the user is redirected to set their own private password.
 */
$stmt_check = $pdo->prepare("SELECT requires_password_set FROM users WHERE id = ?");
$stmt_check->execute([$user_id]);
$setup_needed = $stmt_check->fetchColumn();

if ($setup_needed == 1) {
    header("Location: " . url('set_initial_password.php'));
    exit();
}
// --- END FORCED PASSWORD LOGIC ---

$current_page = basename($_SERVER['PHP_SELF']); 

// --- START: SYSTEM HEALTH & API LOGIC ---
$jsonPath = 'api/data.json';
$api_status = file_exists($jsonPath) ? 'Active' : 'Offline';
$api_size = $api_status === 'Active' ? round(filesize($jsonPath) / 1024, 2) . ' KB' : '0 KB';

$history_count = $pdo->query("SELECT COUNT(*) FROM reading_history")->fetchColumn();
$engine_status = ($history_count > 0) ? 'Learning' : 'Idle';
// --- END: SYSTEM HEALTH & API LOGIC ---

// 1. DATA FETCHING
if ($user_role === 'Admin') {
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $articleCount = $pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    $stmt = $pdo->query("SELECT id, username, email, role, payment_status, created_at FROM users ORDER BY created_at DESC LIMIT 10");
    $allUsers = $stmt->fetchAll();
    $auditStmt = $pdo->query("SELECT * FROM audit_logs ORDER BY created_at DESC LIMIT 5");
    $logs = $auditStmt->fetchAll();
} else {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE author_id = ?");
    $stmt->execute([$user_id]);
    $personalArticles = $stmt->fetchColumn();
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stmt = $pdo->prepare("SELECT title, category, created_at, status FROM articles WHERE author_id = ? ORDER BY created_at DESC LIMIT 10");
    $stmt->execute([$user_id]);
    $myArticles = $stmt->fetchAll();
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-3">
        <?php include 'includes/admin_sidebar.php'; ?>
    </div>

    <div class="col-md-9">
        <?php if(isset($_GET['status'])): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4 rounded-4" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php 
                    switch($_GET['status']) {
                        case 'deleted': echo "Success: User has been permanently removed."; break;
                        case 'updated': echo "Success: User details have been updated."; break;
                        case 'security_updated': echo "Security Update: Password successfully set and account activated."; break;
                        default: echo "Action completed successfully.";
                    }
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['error']) && $_GET['error'] == 'self_delete'): ?>
            <div class="alert alert-danger border-0 shadow-sm mb-4 rounded-4" role="alert">
                <i class="fas fa-shield-alt me-2"></i> Security Alert: You cannot delete your own Administrator account.
            </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold">Welcome, <?= escape($_SESSION['username']) ?></h2>
            <span class="badge bg-dark px-3 py-2 rounded-pill shadow-sm">Role: <?= $user_role ?></span>
        </div>

        <?php if ($user_role === 'Admin'): ?>
        <div class="row g-3 mb-4 text-center">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                    <h6 class="small fw-bold text-muted mb-2">API STATUS</h6>
                    <h5 class="fw-bold mb-1 text-<?= $api_status === 'Active' ? 'success' : 'danger' ?>"><?= $api_status ?></h5>
                    <p class="x-small text-muted mb-0"><?= $api_size ?></p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                    <h6 class="small fw-bold text-muted mb-2">ENGINE</h6>
                    <h5 class="fw-bold mb-1 text-info"><?= $engine_status ?></h5>
                    <p class="x-small text-muted mb-0"><?= $history_count ?> Hits</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm rounded-4 p-3 bg-white h-100">
                    <h6 class="small fw-bold text-muted mb-2">MEMBERS</h6>
                    <h5 class="fw-bold mb-1 text-danger"><?= $totalUsers ?></h5>
                    <p class="x-small text-muted mb-0">Active Users</p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="row g-3 mb-5 text-center">
            <div class="col-md-6">
                <div class="card border-0 shadow-sm p-4 rounded-4 bg-white border-start border-danger border-5">
                    <p class="text-muted small fw-bold mb-1">TOTAL MEMBERS</p>
                    <h2 class="fw-bold mb-0 text-danger"><?= $totalUsers ?></h2>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card border-0 shadow-sm p-4 rounded-4 bg-white border-start border-primary border-5">
                    <p class="text-muted small fw-bold mb-1"><?= ($user_role === 'Admin') ? 'GLOBAL ARTICLES' : 'MY CONTRIBUTIONS' ?></p>
                    <h2 class="fw-bold mb-0 text-primary"><?= ($user_role === 'Admin') ? $articleCount : $personalArticles ?></h2>
                </div>
            </div>
        </div>

        <?php if ($user_role === 'Admin'): ?>
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">System User Management</h5>
                    <a href="<?= url('add_staff.php') ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-bold small">New Staff</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-muted x-small text-uppercase">
                            <tr>
                                <th class="ps-4">User Details</th>
                                <th>Role</th>
                                <th>Subscription</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($allUsers as $u): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 35px; height: 35px; font-weight: bold; font-size: 12px;">
                                            <?= strtoupper(substr($u['username'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold small"><?= escape($u['username']) ?></div>
                                            <div class="text-muted x-small"><?= escape($u['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border fw-normal small"><?= $u['role'] ?></span></td>
                                <td><span class="text-<?= $u['payment_status'] == 'Premium' ? 'success' : 'muted' ?> x-small fw-bold text-uppercase"><?= $u['payment_status'] ?></span></td>
                                <td class="text-end pe-4">
                                    <a href="<?= url('edit_user.php?id=' . $u['id']) ?>" class="btn btn-sm btn-light border me-1"><i class="fas fa-edit"></i></a>
                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <button class="btn btn-sm btn-outline-danger border" data-bs-toggle="modal" data-bs-target="#delModal<?= $u['id'] ?>"><i class="fas fa-trash-alt"></i></button>
                                        <div class="modal fade" id="delModal<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered modal-sm">
                                                <div class="modal-content border-0 shadow rounded-4 text-center p-3">
                                                    <div class="modal-body">
                                                        <i class="fas fa-user-minus text-danger fa-2x mb-3"></i>
                                                        <h6 class="fw-bold">Delete User?</h6>
                                                        <p class="x-small text-muted">Remove <b><?= escape($u['username']) ?></b> from the system?</p>
                                                        <form action="<?= url('delete_user.php') ?>" method="POST" class="d-flex gap-2">
                                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                                            <button type="button" class="btn btn-light btn-sm w-100 rounded-pill" data-bs-dismiss="modal">No</button>
                                                            <button type="submit" class="btn btn-danger btn-sm w-100 rounded-pill">Yes</button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-dark py-3"><h6 class="text-white small fw-bold mb-0">RECENT SECURITY EVENTS</h6></div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                            <?php foreach($logs as $log): ?>
                            <tr class="x-small">
                                <td class="ps-4 py-3 fw-bold text-danger"><?= escape($log['action']) ?></td>
                                <td>By: <?= escape($log['performed_by']) ?></td>
                                <td class="pe-4 text-muted text-end"><?= date('M d, H:i', strtotime($log['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">My Recent Contributions</h5>
                    <a href="<?= url('add_article.php') ?>" class="btn btn-sm btn-danger rounded-pill px-3 shadow-sm fw-bold small">Post News</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-muted x-small text-uppercase">
                            <tr><th class="ps-4">Article Title</th><th>Category</th><th>Status</th><th class="pe-4 text-end">Date</th></tr>
                        </thead>
                        <tbody>
                            <?php if(empty($myArticles)): ?>
                                <tr><td colspan="4" class="text-center py-5 text-muted">No articles found.</td></tr>
                            <?php else: ?>
                                <?php foreach($myArticles as $art): ?>
                                <tr>
                                    <td class="ps-4 fw-bold small"><?= escape($art['title']) ?></td>
                                    <td><span class="badge bg-light text-danger border fw-normal"><?= escape($art['category']) ?></span></td>
                                    <td><span class="badge rounded-pill <?= $art['status'] === 'Published' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?> x-small"><?= $art['status'] ?></span></td>
                                    <td class="pe-4 text-muted text-end small"><?= date('M d, Y', strtotime($art['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>