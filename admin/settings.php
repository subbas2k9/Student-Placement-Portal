<?php
/**
 * Admin Portal Settings & Configuration
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$user = current_user();
$userId = (int)$user['id'];
$isDashboard = true;
$activeTab = 'settings';
$pageTitle = 'Portal Settings';

$db = get_db();

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired. Please try again.');
    } else {
        $settingsToSave = [
            'site_title'                  => trim($_POST['site_title'] ?? APP_NAME),
            'placement_year'              => trim($_POST['placement_year'] ?? '2025-2026'),
            'min_cgpa_default'            => trim($_POST['min_cgpa_default'] ?? '6.0'),
            'allow_student_registration'  => isset($_POST['allow_student_registration']) ? '1' : '0',
            'allow_company_registration'  => isset($_POST['allow_company_registration']) ? '1' : '0',
            'contact_email'               => trim($_POST['contact_email'] ?? 'placements@apextech.edu'),
            'contact_phone'               => trim($_POST['contact_phone'] ?? '+91 (080) 2899-7700')
        ];

        foreach ($settingsToSave as $k => $v) {
            $stmt = $db->prepare("INSERT INTO settings (key_name, key_value) VALUES (?, ?) ON CONFLICT(key_name) DO UPDATE SET key_value = excluded.key_value");
            // If MySQL, standard ON DUPLICATE KEY UPDATE
            if (Database::getDriver() === 'mysql') {
                $stmt = $db->prepare("INSERT INTO settings (key_name, key_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE key_value = VALUES(key_value)");
            }
            $stmt->execute([$k, $v]);
        }

        set_flash_message('success', 'Portal configuration settings updated successfully.');
        header('Location: ' . BASE_URL . '/admin/settings.php');
        exit;
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired.');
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
            $db->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$newHash, $userId]);
            set_flash_message('success', 'Admin password changed successfully.');
        }
        header('Location: ' . BASE_URL . '/admin/settings.php');
        exit;
    }
}

// Fetch Current Settings
$stmtSet = $db->query("SELECT * FROM settings");
$settingsMap = [];
while ($row = $stmtSet->fetch()) {
    $settingsMap[$row['key_name']] = $row['key_value'];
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
                <h5 class="fw-bold font-heading mb-0">Portal Configuration & Administration</h5>
            </div>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <div class="row g-4">
                <!-- System Configuration Form -->
                <div class="col-lg-7">
                    <div class="portal-card p-4 p-md-5">
                        <h5 class="fw-bold font-heading mb-4"><i class="fa-solid fa-sliders text-primary me-2"></i> Placement Portal Preferences</h5>

                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="save_settings" value="1">

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Portal / Institution Title</label>
                                <input type="text" class="form-control" name="site_title" value="<?= e($settingsMap['site_title'] ?? APP_NAME) ?>" required>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Active Placement Academic Year</label>
                                    <input type="text" class="form-control" name="placement_year" value="<?= e($settingsMap['placement_year'] ?? '2025-2026') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Default CGPA Cutoff</label>
                                    <input type="number" step="0.1" class="form-control" name="min_cgpa_default" value="<?= e($settingsMap['min_cgpa_default'] ?? '6.0') ?>" required>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Placement Cell Support Email</label>
                                    <input type="email" class="form-control" name="contact_email" value="<?= e($settingsMap['contact_email'] ?? 'placements@apextech.edu') ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Direct Desk Phone</label>
                                    <input type="text" class="form-control" name="contact_phone" value="<?= e($settingsMap['contact_phone'] ?? '+91 (080) 2899-7700') ?>" required>
                                </div>
                            </div>

                            <div class="p-3 bg-light rounded-3 border mb-4">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="allow_student_registration" id="allowStudentReg" <?= (($settingsMap['allow_student_registration'] ?? '1') === '1') ? 'checked' : '' ?>>
                                    <label class="form-check-label small fw-semibold" for="allowStudentReg">Allow Open Student Self-Registration</label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="allow_company_registration" id="allowCompanyReg" <?= (($settingsMap['allow_company_registration'] ?? '1') === '1') ? 'checked' : '' ?>>
                                    <label class="form-check-label small fw-semibold" for="allowCompanyReg">Allow Public Employer / Recruiter Registration</label>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Configuration
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Admin Security Form -->
                <div class="col-lg-5">
                    <div class="portal-card p-4 p-md-5 mb-4">
                        <h5 class="fw-bold font-heading mb-3"><i class="fa-solid fa-lock text-danger me-2"></i> Update Admin Password</h5>

                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="change_password" value="1">

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Current Password</label>
                                <input type="password" class="form-control" name="current_password" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">New Password</label>
                                <input type="password" class="form-control" name="new_password" placeholder="Min. 6 characters" required>
                            </div>

                            <div class="mb-4">
                                <label class="form-label small fw-semibold">Confirm New Password</label>
                                <input type="password" class="form-control" name="confirm_password" placeholder="Re-enter password" required>
                            </div>

                            <button type="submit" class="btn btn-danger px-4 py-2 fw-semibold">
                                Update Admin Password
                            </button>
                        </form>
                    </div>

                    <!-- Environment & Diagnostics Card -->
                    <div class="portal-card p-4">
                        <h6 class="fw-bold font-heading mb-3"><i class="fa-solid fa-server text-primary me-2"></i> System Diagnostics</h6>
                        <div class="d-flex flex-column gap-2 small text-secondary">
                            <div class="d-flex justify-content-between">
                                <span>Active Database Driver</span>
                                <span class="badge bg-primary text-uppercase"><?= Database::getDriver() ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>PHP Version</span>
                                <span class="fw-semibold text-dark"><?= PHP_VERSION ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Upload Storage Limit</span>
                                <span class="fw-semibold text-dark">5 MB / file</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Timezone</span>
                                <span class="fw-semibold text-dark"><?= date_default_timezone_get() ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
