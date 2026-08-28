<?php
/**
 * 404 Not Found Page
 * Student Placement Portal
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

http_response_code(404);
$pageTitle = 'Page Not Found | 404';

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<div class="py-5 bg-body d-flex align-items-center" style="min-height: calc(100vh - 180px);">
    <div class="container text-center py-5">
        <div class="stat-icon-wrapper bg-primary-subtle text-primary mx-auto mb-4" style="width:80px;height:80px;font-size:2.5rem;">
            <i class="fa-solid fa-compass"></i>
        </div>
        <h1 class="display-3 font-heading fw-extrabold text-dark mb-2">404</h1>
        <h3 class="fw-bold font-heading mb-3">Opportunity Not Found</h3>
        <p class="text-muted max-w-500 mx-auto mb-4">
            The page or job opening you are looking for might have been removed, had its name changed, or is temporarily unavailable.
        </p>
        <div class="d-flex justify-content-center gap-3">
            <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary px-4 py-2.5 fw-semibold">
                <i class="fa-solid fa-house me-1"></i> Return Home
            </a>
            <a href="<?= BASE_URL ?>/jobs.php" class="btn btn-outline-secondary px-4 py-2.5 fw-semibold">
                <i class="fa-solid fa-briefcase me-1"></i> Explore Jobs
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
