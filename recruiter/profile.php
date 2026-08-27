<?php
/**
 * Company Profile Management
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('recruiter');

$user = current_user();
$company = $user['company'];
$companyId = (int)$company['id'];
$isDashboard = true;
$activeTab = 'profile';
$pageTitle = 'Company Profile';

$db = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired. Please try again.');
    } else {
        $companyName = trim($_POST['company_name'] ?? '');
        $companyType = trim($_POST['company_type'] ?? 'Product MNC');
        $industry = trim($_POST['industry'] ?? 'Information Technology');
        $website = trim($_POST['website'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $estYear = (int)($_POST['established_year'] ?? 2015);
        $hrName = trim($_POST['hr_name'] ?? '');
        $hrDesignation = trim($_POST['hr_designation'] ?? 'Talent Acquisition');
        $contactPhone = trim($_POST['contact_phone'] ?? '');

        if (empty($companyName) || empty($hrName)) {
            set_flash_message('error', 'Company Name and HR Contact Name are required.');
        } else {
            $stmt = $db->prepare("
                UPDATE companies SET
                    company_name = ?, company_type = ?, industry = ?, website = ?,
                    location = ?, description = ?, established_year = ?,
                    hr_name = ?, hr_designation = ?, contact_phone = ?
                WHERE id = ?
            ");
            $stmt->execute([$companyName, $companyType, $industry, $website, $location, $description, $estYear, $hrName, $hrDesignation, $contactPhone, $companyId]);
            set_flash_message('success', 'Company profile details updated successfully.');
            header('Location: ' . BASE_URL . '/recruiter/profile.php');
            exit;
        }
    }
}

// Refresh company record
$stmtC = $db->prepare("SELECT * FROM companies WHERE id = ?");
$stmtC->execute([$companyId]);
$company = $stmtC->fetch();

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
                <h5 class="fw-bold font-heading mb-0">Manage Company Profile</h5>
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill font-heading">
                Status: <?= ucfirst($company['approval_status']) ?>
            </span>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="portal-card p-4 p-md-5">
                        <h5 class="fw-bold font-heading mb-4"><i class="fa-solid fa-building text-primary me-2"></i> Organization Information</h5>

                        <form method="POST" action="">
                            <?= csrf_field() ?>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Company / Organization Name *</label>
                                    <input type="text" class="form-control" name="company_name" value="<?= e($company['company_name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Company Type</label>
                                    <input type="text" class="form-control" name="company_type" value="<?= e($company['company_type']) ?>" placeholder="e.g. Product MNC, SaaS Startup">
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Industry / Domain</label>
                                    <input type="text" class="form-control" name="industry" value="<?= e($company['industry']) ?>" placeholder="e.g. Fintech, AI, Cloud Infrastructure">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Established Year</label>
                                    <input type="number" class="form-control" name="established_year" value="<?= e($company['established_year']) ?>">
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Official Website</label>
                                    <input type="url" class="form-control" name="website" value="<?= e($company['website']) ?>" placeholder="https://example.com">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Office Location / City</label>
                                    <input type="text" class="form-control" name="location" value="<?= e($company['location']) ?>" placeholder="e.g. Bengaluru, Hyderabad">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label small fw-semibold">About Company / Overview</label>
                                <textarea class="form-control" name="description" rows="4" placeholder="Brief description of company mission, scale, and work culture..."><?= e($company['description']) ?></textarea>
                            </div>

                            <h5 class="fw-bold font-heading text-primary mt-4 mb-3"><i class="fa-solid fa-user-tie me-1"></i> Talent Acquisition & HR Lead</h5>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">HR Contact Name *</label>
                                    <input type="text" class="form-control" name="hr_name" value="<?= e($company['hr_name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Designation</label>
                                    <input type="text" class="form-control" name="hr_designation" value="<?= e($company['hr_designation']) ?>" placeholder="e.g. Campus Talent Lead">
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Contact Email</label>
                                    <input type="email" class="form-control bg-light" value="<?= e($user['email']) ?>" readonly disabled>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Direct Phone / Hotline</label>
                                    <input type="tel" class="form-control" name="contact_phone" value="<?= e($company['contact_phone']) ?>" placeholder="+91 80 12345678">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Company Profile
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Preview Card -->
                <div class="col-lg-4">
                    <div class="portal-card p-4">
                        <h6 class="fw-bold font-heading mb-3">Public Listing Preview</h6>
                        <div class="p-3 bg-light rounded-3 border text-center mb-3">
                            <div class="rounded-3 bg-primary-subtle text-primary mx-auto mb-2 d-flex align-items-center justify-content-center font-heading fw-bold" style="width:54px;height:54px;font-size:1.35rem;">
                                <?= strtoupper(substr($company['company_name'], 0, 2)) ?>
                            </div>
                            <h5 class="fw-bold mb-0 font-heading"><?= e($company['company_name']) ?></h5>
                            <small class="text-muted"><?= e($company['industry']) ?></small>
                        </div>
                        <p class="text-muted small">This is how your organization profile appears to graduating students across all campus job listings.</p>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
