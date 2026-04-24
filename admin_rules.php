<?php
require 'includes/functions.php';
require 'includes/db_connect.php';

// SECURE: Only Admin access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: index.php");
    exit();
}

// Set current page for consistent sidebar logic
$current_page = basename($_SERVER['PHP_SELF']);

// Fetch rules from database
$stmt = $pdo->query("SELECT * FROM analysis_rules ORDER BY category ASC");
$active_rules = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="row g-4">
    <div class="col-md-3">
        <?php include 'includes/admin_sidebar.php'; ?>
    </div>

    <div class="col-md-9">
        <?php if(isset($_GET['status'])): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4 rounded-4" role="alert">
                <i class="fas fa-check-circle me-2"></i> 
                <?php 
                    if($_GET['status'] === 'success') echo "Rule Engine updated successfully!";
                    elseif($_GET['status'] === 'deleted') echo "Rule removed successfully.";
                    else echo "Action completed.";
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="fw-bold mb-0">Recommendation Rule Engine</h4>
                    <p class="text-muted small mb-0">Configure keywords that trigger automated content categorization.</p>
                </div>
                <button class="btn btn-danger btn-sm rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#addRuleModal">
                    <i class="fas fa-plus me-1"></i> ADD NEW RULE
                </button>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="bg-light">
                        <tr class="x-small text-muted text-uppercase">
                            <th>Auto-Category</th>
                            <th>Trigger Keywords</th>
                            <th>Analysis Weight</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($active_rules as $rule): ?>
                        <tr>
                            <td>
                                <span class="badge bg-<?= ($rule['category'] == 'Politic') ? 'primary' : (($rule['category'] == 'Sport') ? 'success' : 'info') ?> px-3 shadow-sm">
                                    <?= escape($rule['category']) ?>
                                </span>
                            </td>
                            <td><code class="small text-dark p-1 bg-light rounded"><?= escape($rule['keywords']) ?></code></td>
                            <td>
                                <div class="progress mb-1" style="height: 6px; width: 120px; border-radius: 10px;">
                                    <div class="progress-bar bg-danger" style="width: <?= ($rule['weight'] == 'High') ? '100%' : (($rule['weight'] == 'Medium') ? '60%' : '30%') ?>;"></div>
                                </div>
                                <span class="x-small fw-bold text-muted"><?= $rule['weight'] ?> Priority</span>
                            </td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-light text-primary border-0 me-2" data-bs-toggle="modal" data-bs-target="#editRuleModal<?= $rule['id'] ?>">
                                    <i class="fas fa-edit"></i>
                                </button>

                                <form action="<?= url('process_rules.php') ?>" method="POST" class="d-inline">
                                    <input type="hidden" name="rule_id" value="<?= $rule['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-light text-danger border-0" onclick="return confirm('Permanently delete this rule?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>

                        <div class="modal fade" id="editRuleModal<?= $rule['id'] ?>" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 rounded-4 shadow-lg">
                                    <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                                        <h5 class="fw-bold mb-0">Edit Rule: <?= escape($rule['category']) ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body p-4">
                                        <form action="<?= url('process_rules.php') ?>" method="POST">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="rule_id" value="<?= $rule['id'] ?>">
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                                            <div class="mb-3">
                                                <label class="small fw-bold text-muted text-uppercase">Target Category</label>
                                                <select name="category" class="form-select bg-light border-0 p-3" required>
                                                    <?php 
                                                    $cats = ['Sport', 'Politic', 'Innovation', 'Travel', 'Fashion'];
                                                    foreach($cats as $cat): ?>
                                                        <option value="<?= $cat ?>" <?= ($rule['category'] == $cat) ? 'selected' : '' ?>><?= $cat ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>

                                            <div class="mb-3">
                                                <label class="small fw-bold text-muted text-uppercase">Trigger Keywords</label>
                                                <textarea name="keywords" class="form-control bg-light border-0 p-3" rows="3" required><?= escape($rule['keywords']) ?></textarea>
                                            </div>

                                            <div class="mb-4">
                                                <label class="small fw-bold text-muted text-uppercase">Analysis Weight</label>
                                                <select name="weight" class="form-select bg-light border-0 p-3">
                                                    <option value="High" <?= ($rule['weight'] == 'High') ? 'selected' : '' ?>>High</option>
                                                    <option value="Medium" <?= ($rule['weight'] == 'Medium') ? 'selected' : '' ?>>Medium</option>
                                                    <option value="Low" <?= ($rule['weight'] == 'Low') ? 'selected' : '' ?>>Low</option>
                                                </select>
                                            </div>

                                            <button type="submit" class="btn btn-primary w-100 fw-bold rounded-pill py-3 shadow">
                                                UPDATE RULE <i class="fas fa-sync ms-2"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="p-3 bg-light rounded-4 mt-4 small text-muted border-start border-danger border-5">
                <i class="fas fa-info-circle me-2 text-danger"></i>
                <strong>Note:</strong> These rules guide the <strong>Smart Content Analytics</strong> engine when processing articles from the <strong>JSON News API</strong>.
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="addRuleModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow-lg">
            <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                <h5 class="fw-bold mb-0">Create New Analysis Rule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <form action="<?= url('process_rules.php') ?>" method="POST">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                    <div class="mb-3">
                        <label class="small fw-bold text-muted text-uppercase">Target Category</label>
                        <select name="category" class="form-select bg-light border-0 p-3" required>
                            <option value="Sport">Sport</option>
                            <option value="Politic">Politic</option>
                            <option value="Innovation">Innovation</option>
                            <option value="Travel">Travel</option>
                            <option value="Fashion">Fashion</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="small fw-bold text-muted text-uppercase">Trigger Keywords</label>
                        <textarea name="keywords" class="form-control bg-light border-0 p-3" rows="3" placeholder="e.g. Vote, Election, Parliament" required></textarea>
                        <div class="form-text x-small">Separate multiple keywords with commas.</div>
                    </div>
                    <div class="mb-4">
                        <label class="small fw-bold text-muted text-uppercase">Analysis Weight</label>
                        <select name="weight" class="form-select bg-light border-0 p-3">
                            <option value="High">High (Immediate Recommendation)</option>
                            <option value="Medium" selected>Medium (Standard Weight)</option>
                            <option value="Low">Low (Minor Influence)</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-danger w-100 fw-bold rounded-pill py-3 shadow">
                        SAVE NEW RULE <i class="fas fa-save ms-2"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>