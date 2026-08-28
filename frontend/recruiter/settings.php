<?php
/**
 * Recruiter Settings & Security
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('recruiter');

$user = current_user();
$userId = (int)$user['id'];
$company = $user['company'];
$isDashboard = true;
$activeTab = 'settings';
$pageTitle = 'Recruiter Settings';

$db = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired. Please try again.');
    } else {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $storedHash = $stmt->fetchColumn();

        if (!password_verify($currentPassword, $storedHash)) {
            set_flash_message('error', 'Current password is incorrect.');
        } elseif (strlen($newPassword) < 6) {
            set_flash_message('error', 'New password must be at least 6 characters.');
        } elseif ($newPassword !== $confirmPassword) {
            set_flash_message('error', 'Passwords do not match.');
        } else {
            $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmtUp = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmtUp->execute([$newHash, $userId]);
            set_flash_message('success', 'Your password was updated successfully.');
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none" id="sidebarToggle" type="button">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h5 class="fw-bold font-heading mb-0">Employer Account Settings</h5>
            </div>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="portal-card p-4 p-md-5">
                        <h5 class="fw-bold font-heading mb-3"><i class="fa-solid fa-lock text-primary me-2"></i> Change Password</h5>
                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="change_password" value="1">

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Current Password *</label>
                                <input type="password" class="form-control" name="current_password" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">New Password *</label>
                                <input type="password" class="form-control" name="new_password" placeholder="Min. 6 characters" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label small fw-semibold">Confirm New Password *</label>
                                <input type="password" class="form-control" name="confirm_password" placeholder="Re-enter new password" required>
                            </div>

                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-key me-1"></i> Update Password
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="portal-card p-4 p-md-5">
                        <h5 class="fw-bold font-heading mb-3"><i class="fa-solid fa-shield-halved text-success me-2"></i> Recruiter Account Overview</h5>
                        <div class="d-flex flex-column gap-3 text-secondary small">
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="text-muted">Company Name</div>
                                <div class="fw-bold text-dark fs-6"><?= e($company['company_name']) ?></div>
                            </div>
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="text-muted">Registered Login Email</div>
                                <div class="fw-bold text-dark fs-6"><?= e($user['email']) ?></div>
                            </div>
                            <div class="p-3 bg-light rounded-3 border">
                                <div class="text-muted">Verification Status</div>
                                <div class="fw-bold text-success text-uppercase"><?= e($company['approval_status']) ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
