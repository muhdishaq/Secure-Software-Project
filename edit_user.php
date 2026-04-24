<?php
require 'includes/functions.php';
require 'includes/db_connect.php';

// SECURITY: Only Admin can edit other users
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: index.php");
    exit();
}

$user_to_edit = null;
$message = "";

// 1. Fetch user data based on ID in URL
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $user_to_edit = $stmt->fetch();
}

// 2. Handle the Update Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_user'])) {
    $id = $_POST['user_id'];
    $username = $_POST['username'];
    $role = $_POST['role'];
    $payment = $_POST['payment_status'];

    try {
        $stmt = $pdo->prepare("UPDATE users SET username = ?, role = ?, payment_status = ? WHERE id = ?");
        $stmt->execute([$username, $role, $payment, $id]);
        header("Location: dashboard.php?status=updated");
        exit();
    } catch (PDOException $e) {
        $message = "<div class='alert alert-danger'>Update failed: " . $e->getMessage() . "</div>";
    }
}

if (!$user_to_edit) {
    die("User not found.");
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm border-0 rounded-4 p-4">
            <h4 class="fw-bold mb-4"><i class="fas fa-user-edit text-danger me-2"></i>Edit User Profile</h4>
            
            <?php echo $message; ?>

            <form action="edit_user.php?id=<?= $user_to_edit['id'] ?>" method="POST">
                <input type="hidden" name="user_id" value="<?= $user_to_edit['id'] ?>">

                <div class="mb-3">
                    <label class="small fw-bold text-muted">USERNAME</label>
                    <input type="text" name="username" class="form-control bg-light border-0 p-3" value="<?= escape($user_to_edit['username']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="small fw-bold text-muted">EMAIL (Read Only)</label>
                    <input type="email" class="form-control bg-light border-0 p-3" value="<?= escape($user_to_edit['email']) ?>" readonly>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="small fw-bold text-muted">SYSTEM ROLE</label>
                        <select name="role" class="form-select bg-light border-0 p-3">
                            <option value="Subscriber" <?= $user_to_edit['role'] == 'Subscriber' ? 'selected' : '' ?>>Subscriber</option>
                            <option value="Journalist" <?= $user_to_edit['role'] == 'Journalist' ? 'selected' : '' ?>>Journalist</option>
                            <option value="Editor" <?= $user_to_edit['role'] == 'Editor' ? 'selected' : '' ?>>Editor</option>
                            <option value="Admin" <?= $user_to_edit['role'] == 'Admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="small fw-bold text-muted">SUBSCRIPTION</label>
                        <select name="payment_status" class="form-select bg-light border-0 p-3">
                            <option value="Free" <?= $user_to_edit['payment_status'] == 'Free' ? 'selected' : '' ?>>Free</option>
                            <option value="Premium" <?= $user_to_edit['payment_status'] == 'Premium' ? 'selected' : '' ?>>Premium</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <a href="dashboard.php" class="btn btn-light border fw-bold w-100 py-2">CANCEL</a>
                    <button type="submit" name="update_user" class="btn btn-danger fw-bold w-100 py-2 shadow-sm">SAVE CHANGES</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>