<?php
require 'includes/functions.php';
require 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
            <div class="bg-danger p-4 text-white text-center">
                <h3 class="fw-bold mb-0">Al-Haqiqa Premium</h3>
                <p class="small mb-0 text-white-50">Secure Simulated Checkout</p>
            </div>
            
            <div class="card-body p-4">
                <div id="error-container">
                    <?php if (isset($_GET['error']) && $_GET['error'] == 'wrong_password'): ?>
                        <div class="alert alert-danger border-0 small mb-4 shadow-sm animate-shake">
                            <i class="fas fa-exclamation-circle me-2"></i> Verification failed: Incorrect password.
                        </div>
                    <?php endif; ?>
                </div>

                <div class="text-center mb-4">
                    <h2 class="fw-bold">$9.99<span class="fs-6 text-muted">/month</span></h2>
                    <p class="text-muted small">Unlock all innovation and political archives</p>
                </div>

                <form id="paymentForm" action="process_payment.php" method="POST">
                    <div class="mb-3">
                        <label class="small fw-bold text-uppercase text-muted">Cardholder Name</label>
                        <input type="text" name="card_name" class="form-control p-3 bg-light border-0" placeholder="John Doe" required>
                    </div>

                    <div class="mb-3">
                        <label class="small fw-bold text-uppercase text-muted">Card Number</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-0"><i class="fas fa-credit-card"></i></span>
                            <input type="text" name="card_num" class="form-control p-3 bg-light border-0" placeholder="0000 0000 0000 0000" maxlength="16" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="small fw-bold text-uppercase text-muted">Expiry Date</label>
                            <input type="text" name="expiry" id="expiry" class="form-control p-3 bg-light border-0" placeholder="MM/YY" maxlength="5" required>
                            <div id="expiry-feedback" class="x-small text-danger mt-1"></div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="small fw-bold text-uppercase text-muted">CVV</label>
                            <input type="password" name="cvv" class="form-control p-3 bg-light border-0" placeholder="***" maxlength="3" required>
                        </div>
                    </div>

                    <button type="button" onclick="validateAndPay()" class="btn btn-danger w-100 p-3 fw-bold mt-3 shadow-sm rounded-pill">
                        CONFIRM PAYMENT <i class="fas fa-lock ms-2"></i>
                    </button>

                    <div class="modal fade" id="passwordVerifyModal" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content border-0 rounded-4 shadow-lg">
                                <div class="modal-header border-0 bg-light p-4">
                                    <h5 class="fw-bold mb-0">Identity Verification</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                <div class="modal-body p-4 text-center">
                                    <div class="bg-danger text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3 shadow" style="width: 50px; height: 50px;">
                                        <i class="fas fa-shield-alt fa-lg"></i>
                                    </div>
                                    <p class="text-muted small mb-4">Enter your <strong>password</strong> to authorize payment.</p>
                                    <input type="password" name="verify_password" class="form-control p-3 bg-light border-0 mb-3" placeholder="Enter password" required>
                                    <button type="submit" class="btn btn-danger w-100 fw-bold py-3 rounded-pill shadow">AUTHORIZE & PAY</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>

                <div class="text-center mt-4">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/5/5e/Visa_Inc._logo.svg/2560px-Visa_Inc._logo.svg.png" height="20" class="me-3 opacity-50">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/2a/Mastercard-logo.svg/1280px-Mastercard-logo.svg.png" height="20" class="opacity-50">
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function validateAndPay() {
    const expiryInput = document.getElementById('expiry').value;
    const feedback = document.getElementById('expiry-feedback');
    
    // 1. Check format MM/YY
    if (!/^\d{2}\/\d{2}$/.test(expiryInput)) {
        feedback.innerText = "Please use MM/YY format.";
        return;
    }

    const [month, year] = expiryInput.split('/').map(num => parseInt(num));
    
    // 2. Validate Month
    if (month < 1 || month > 12) {
        feedback.innerText = "Invalid month.";
        return;
    }

    // 3. Check Date (Compare with current Date)
    const now = new Date();
    const currentYear = parseInt(now.getFullYear().toString().slice(-2));
    const currentMonth = now.getMonth() + 1;

    if (year < currentYear || (year === currentYear && month < currentMonth)) {
        feedback.innerText = "Card has expired.";
        return;
    }

    // If all good, clear feedback and show modal
    feedback.innerText = "";
    var myModal = new bootstrap.Modal(document.getElementById('passwordVerifyModal'));
    myModal.show();
}

// Auto-format MM/YY as user types
document.getElementById('expiry').addEventListener('input', function (e) {
    let value = e.target.value.replace(/\D/g, '');
    if (value.length > 2) {
        e.target.value = value.slice(0, 2) + '/' + value.slice(2, 4);
    }
});
</script>

<?php include 'includes/footer.php'; ?>