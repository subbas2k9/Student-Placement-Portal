<?php
/**
 * Password Recovery Demonstration Page
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

$pageTitle = 'Password Recovery | Placement Portal';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $error = 'Session expired. Please try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        if (empty($email)) {
            $error = 'Please enter your registered email address.';
        } else {
            $db = get_db();
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $message = 'A password reset link has been dispatched to ' . htmlspecialchars($email) . '. (For demo testing, default demo password is Password@123)';
            } else {
                $error = 'No registered account found with that email address.';
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="py-5 bg-body d-flex align-items-center" style="min-height: calc(100vh - 180px);">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-7">
                <div class="portal-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="sidebar-brand-icon mx-auto mb-3" style="width:48px;height:48px;font-size:1.35rem;">
                            <i class="fa-solid fa-key"></i>
                        </div>
                        <h3 class="font-heading fw-bold">Reset Password</h3>
                        <p class="text-muted small">Enter your email to receive recovery instructions</p>
                    </div>

                    <?php if (!empty($message)): ?>
                        <div class="alert alert-success border-success-subtle d-flex align-items-center gap-2 mb-4">
                            <i class="fa-solid fa-circle-check"></i>
                            <div><?= e($message) ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger border-danger-subtle d-flex align-items-center gap-2 mb-4">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <div><?= e($error) ?></div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <?= csrf_field() ?>
                        <div class="mb-4">
                            <label for="email" class="form-label small fw-semibold">Registered Email</label>
                            <input type="email" class="form-control" id="email" name="email" placeholder="name@domain.com" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2.5 fw-semibold">
                            Send Reset Instructions
                        </button>
                    </form>

                    <div class="text-center mt-4 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/auth/login.php" class="small fw-semibold text-primary">
                            <i class="fa-solid fa-arrow-left me-1"></i> Back to Sign In
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
