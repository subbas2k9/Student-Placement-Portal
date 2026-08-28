<?php
/**
 * User Login Page with 1-Click Demo Accounts
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

// If already logged in, redirect to respective dashboard
if (is_logged_in()) {
    $user = current_user();
    header('Location: ' . get_dashboard_url_for_role($user['role'] ?? ''));
    exit;
}

$pageTitle = 'Sign In to Placement Portal';
$error = '';
$redirect = $_GET['redirect'] ?? '';

// Handle POST Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $error = 'Security session expired. Please refresh and try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please enter both your email address and password.';
        } else {
            $db = get_db();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] === 'suspended') {
                    $error = 'Your account has been suspended. Please contact the placement cell.';
                } elseif ($user['status'] === 'pending' && $user['role'] === 'recruiter') {
                    $error = 'Your recruiter account is awaiting administrative verification.';
                } elseif ($user['status'] === 'rejected') {
                    $error = 'Your account registration was rejected.';
                } else {
                    login_user($user);
                    set_flash_message('success', 'Welcome back, ' . htmlspecialchars($email) . '!');

                    if (!empty($redirect) && str_starts_with($redirect, '/')) {
                        header('Location: ' . BASE_URL . $redirect);
                    } else {
                        header('Location: ' . get_dashboard_url_for_role($user['role']));
                    }
                    exit;
                }
            } else {
                $error = 'Invalid email or password. Please check your credentials.';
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
            <div class="col-lg-5 col-md-7 col-sm-10">

                <!-- Login Card -->
                <div class="portal-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="sidebar-brand-icon mx-auto mb-3" style="width:48px;height:48px;font-size:1.35rem;">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                        <h3 class="font-heading fw-bold">Welcome Back</h3>
                        <p class="text-muted small">Sign in to access your placement dashboard</p>
                    </div>

                    <?= render_flash_messages() ?>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger border-danger-subtle d-flex align-items-center gap-2 mb-4" role="alert">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <div><?= e($error) ?></div>
                        </div>
                    <?php endif; ?>

                    <!-- 1-Click Quick Demo Login Switcher -->
                    <div class="bg-light p-3 rounded-3 border border-secondary-subtle mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="small fw-bold text-dark"><i class="fa-solid fa-bolt text-warning me-1"></i> Quick Demo Logins:</span>
                            <span class="badge bg-secondary-subtle text-secondary" style="font-size:0.68rem;">1-Click Auto Fill</span>
                        </div>
                        <div class="row g-2">
                            <div class="col-4">
                                <button type="button" class="btn btn-outline-primary btn-sm w-100 py-1.5" onclick="fillDemo('student')">
                                    <i class="fa-solid fa-user-graduate me-1"></i> Student
                                </button>
                            </div>
                            <div class="col-4">
                                <button type="button" class="btn btn-outline-success btn-sm w-100 py-1.5" onclick="fillDemo('recruiter')">
                                    <i class="fa-solid fa-building me-1"></i> Recruiter
                                </button>
                            </div>
                            <div class="col-4">
                                <button type="button" class="btn btn-outline-danger btn-sm w-100 py-1.5" onclick="fillDemo('admin')">
                                    <i class="fa-solid fa-shield-halved me-1"></i> Admin
                                </button>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="" class="needs-validation">
                        <?= csrf_field() ?>
                        <input type="hidden" name="redirect" value="<?= e($redirect) ?>">

                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="fa-solid fa-envelope"></i></span>
                                <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="name@domain.com" required autofocus>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="password" class="form-label small fw-semibold mb-0">Password</label>
                                <a href="<?= BASE_URL ?>/auth/forgot-password.php" class="small text-muted text-decoration-none">Forgot password?</a>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="fa-solid fa-lock"></i></span>
                                <input type="password" class="form-control border-start-0 border-end-0 ps-0" id="password" name="password" placeholder="••••••••" required>
                                <button class="btn btn-outline-secondary border-start-0" type="button" onclick="togglePasswordVisibility('password', this)">
                                    <i class="fa-solid fa-eye text-muted"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-4 form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember">
                            <label class="form-check-label small text-muted" for="remember">Keep me signed in on this device</label>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2.5 fw-semibold d-flex align-items-center justify-content-center gap-2">
                            <span>Sign In</span> <i class="fa-solid fa-arrow-right-to-bracket"></i>
                        </button>
                    </form>

                    <div class="text-center mt-4 pt-3 border-top">
                        <span class="text-muted small">Don't have an account? </span>
                        <a href="<?= BASE_URL ?>/auth/register.php" class="small fw-bold text-primary">Register Now</a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
