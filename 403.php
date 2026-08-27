<?php
/**
 * 403 Access Denied Page
 * Student Placement Portal
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

http_response_code(403);
$pageTitle = 'Access Denied | 403 Forbidden';
$user = current_user();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<div class="py-5 bg-body d-flex align-items-center" style="min-height: calc(100vh - 180px);">
    <div class="container text-center py-5">
        <div class="stat-icon-wrapper bg-danger-subtle text-danger mx-auto mb-4" style="width:80px;height:80px;font-size:2.5rem;">
            <i class="fa-solid fa-ban"></i>
        </div>
        <h1 class="display-3 font-heading fw-extrabold text-danger mb-2">403</h1>
        <h3 class="fw-bold font-heading mb-3">Unauthorized Access</h3>
        <p class="text-muted max-w-500 mx-auto mb-4">
            You do not possess the required security permissions or role privileges to view this administrative or recruiter resource.
        </p>
        <div class="d-flex justify-content-center gap-3">
            <?php if ($user): ?>
                <a href="<?= get_dashboard_url_for_role($user['role']) ?>" class="btn btn-primary px-4 py-2.5 fw-semibold">
                    <i class="fa-solid fa-gauge me-1"></i> Back to My Dashboard
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-primary px-4 py-2.5 fw-semibold">
                    <i class="fa-solid fa-arrow-right-to-bracket me-1"></i> Sign In with Authorized Account
                </a>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/index.php" class="btn btn-outline-secondary px-4 py-2.5 fw-semibold">
                <i class="fa-solid fa-house me-1"></i> Return Home
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
