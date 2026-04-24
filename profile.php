<?php
// Use require_once for consolidated security and DB logic
require_once 'includes/db_connect.php'; 

// SECURE: Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: " . url('login.php'));
    exit();
}

$user_id = $_SESSION['user_id'];

// 1. Fetch current user data from database
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$is_staff = in_array($user['role'], ['Admin', 'Editor', 'Journalist']);

// Determine the display name: Use full_name if available, else username
$displayName = !empty($user['full_name']) ? $user['full_name'] : $user['username'];

// 2. Fetch Payment History
$payStmt = $pdo->prepare("SELECT * FROM payments WHERE user_id = ? ORDER BY created_at DESC");
$payStmt->execute([$user_id]);
$payments = $payStmt->fetchAll();

include 'includes/header.php';
?>

<?php if (isset($_GET['status'])): ?>
    <div class="alert alert-dark alert-dismissible fade show border-0 shadow-sm mb-4 py-2 small" role="alert">
        <i class="fas fa-info-circle me-2 text-danger"></i>
        <?php
        switch($_GET['status']) {
            case 'updated': echo "Your personal information has been updated."; break;
            case 'photo_success': echo "New profile picture uploaded successfully!"; break;
            case 'upgrade_success': echo "Welcome to Premium!"; break;
            case 'cancelled': echo "Your Premium subscription has been cancelled."; break;
            case 'error': echo "An error occurred. Please try again."; break;
            default: echo "Profile activity recorded.";
        }
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card shadow-sm border-0 text-center p-4 rounded-4 bg-white mb-4">
            <div class="position-relative d-inline-block mx-auto mb-3">
                <img src="<?= url('img/' . escape($user['profile_pic'] ?: 'default.png')) ?>" 
                     class="rounded-circle border border-3 border-danger shadow-sm" 
                     style="width: 150px; height: 150px; object-fit: cover;">
            </div>
            
            <h4 class="fw-bold mb-0"><?= escape($displayName) ?></h4>
            <p class="text-muted small mb-3"><?= escape($user['email']) ?></p>
            
            <div class="mb-4">
                <?php if ($is_staff): ?>
                    <span class="badge rounded-pill bg-dark px-3 py-2">
                        <i class="fas fa-user-shield text-danger me-1"></i>
                        Official <?= escape($user['role']) ?>
                    </span>
                <?php else: ?>
                    <span class="badge rounded-pill bg-<?= $user['payment_status'] == 'Premium' ? 'success' : 'secondary' ?> px-3 py-2">
                        <i class="fas fa-<?= $user['payment_status'] == 'Premium' ? 'crown text-warning' : 'user' ?> me-1"></i>
                        <?= escape($user['payment_status']) ?> Member
                    </span>
                <?php endif; ?>
            </div>

            <form action="<?= url('upload_pic.php') ?>" method="POST" enctype="multipart/form-data" class="border-top pt-3 text-start">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <label class="form-label x-small fw-bold text-muted text-uppercase">Update Profile Photo</label>
                <input type="file" name="profile_img" class="form-control form-control-sm mb-2" required>
                <button type="submit" class="btn btn-dark btn-sm w-100 fw-bold rounded-pill">UPLOAD PHOTO</button>
            </form>
        </div>

        <a href="<?= url('reading_stats.php') ?>" class="btn btn-outline-danger w-100 py-3 rounded-4 shadow-sm fw-bold border-2">
            <i class="fas fa-chart-line me-2"></i> VIEW READING INSIGHTS
        </a>
    </div>

    <div class="col-md-8">
        <div class="card shadow-sm border-0 p-4 rounded-4 mb-4 bg-white">
            <h5 class="fw-bold border-bottom pb-3 mb-4"><i class="fas fa-user-edit me-2 text-danger"></i>Account Settings</h5>
            
            <form action="<?= url('update_profile.php') ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label class="small fw-bold text-muted text-uppercase">Display Name</label>
                        <input type="text" name="full_name" class="form-control p-3 bg-light border-0" 
                               value="<?= escape($user['full_name'] ?? '') ?>" placeholder="Enter your full name" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small fw-bold text-muted text-uppercase">Email Address</label>
                        <input type="text" class="form-control p-3 bg-light border-0" value="<?= escape($user['email']) ?>" readonly>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small fw-bold text-muted text-uppercase">Username (Login ID)</label>
                        <input type="text" class="form-control p-3 bg-light border-0 text-muted" value="<?= escape($user['username']) ?>" readonly>
                    </div>
                </div>
                <div class="text-end mt-2">
                    <button type="submit" class="btn btn-danger px-5 fw-bold py-2 shadow-sm rounded-pill">SAVE CHANGES</button>
                </div>
            </form>
        </div>

        <?php if (!$is_staff): ?>
            <div class="card shadow-sm border-0 p-4 rounded-4 bg-white border-start border-danger border-5 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0">Subscription Plan</h5>
                        <p class="text-muted small mb-0">
                            <?= $user['payment_status'] == 'Premium' ? 'Enjoy your unlimited access to all news archives.' : 'Upgrade to unlock exclusive investigative reports.' ?>
                        </p>
                    </div>
                    <div class="text-end">
                        <h4 class="fw-bold text-danger mb-0">$9.99</h4>
                        <span class="x-small text-muted">per month</span>
                    </div>
                </div>
                
                <div class="bg-light p-4 rounded-3">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <p class="small text-muted mb-0">
                                <i class="fas fa-shield-alt me-1 <?= $user['payment_status'] == 'Premium' ? 'text-success' : '' ?>"></i> 
                                <?= $user['payment_status'] == 'Premium' ? 'Your subscription is currently active.' : 'All transactions are secure and encrypted.' ?>
                            </p>
                        </div>
                        <div class="col-md-4 text-md-end mt-3 mt-md-0">
                            <?php if($user['payment_status'] == 'Premium'): ?>
                                <form action="<?= url('cancel_subscription.php') ?>" method="POST" onsubmit="return confirm('Are you sure?');">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <button type="submit" class="btn btn-outline-danger w-100 fw-bold py-2 rounded-pill">CANCEL PLAN</button>
                                </form>
                            <?php else: ?>
                                <a href="<?= url('upgrade.php') ?>" class="btn btn-dark w-100 fw-bold py-2 rounded-pill">UPGRADE NOW</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card shadow-sm border-0 p-4 rounded-4 bg-white">
                <h5 class="fw-bold border-bottom pb-3 mb-4"><i class="fas fa-receipt me-2 text-danger"></i>Billing History</h5>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="bg-light">
                            <tr class="x-small text-muted text-uppercase">
                                <th>Date</th>
                                <th>Transaction ID</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $pay): ?>
                            <tr>
                                <td class="small"><?= date('M d, Y', strtotime($pay['created_at'])) ?></td>
                                <td class="small text-muted"><code><?= escape($pay['transaction_id']) ?></code></td>
                                <td class="fw-bold small">$<?= number_format($pay['amount'], 2) ?></td>
                                <td>
                                    <span class="badge bg-success-subtle text-success border border-success px-2 py-1 x-small">
                                        <?= escape($pay['status']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>