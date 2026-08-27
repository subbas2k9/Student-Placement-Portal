<?php
/**
 * About Placement Cell & Institution Policy Page
 * Student Placement Portal
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'About Training & Placement Cell | ' . COLLEGE_NAME;
$activeNav = 'about';

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<div class="bg-light py-4 border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">About Placement Cell</li>
            </ol>
        </nav>
        <h2 class="font-heading fw-bold mb-0">About Training & Placement Cell</h2>
        <p class="text-muted small mb-0">Empowering future engineering leaders through intensive industry training and tier-1 campus recruitments.</p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5">
        <div class="col-lg-8">
            <div class="portal-card p-4 p-md-5 mb-4">
                <h4 class="font-heading fw-bold text-primary mb-3">Our Mission & Vision</h4>
                <p class="text-secondary" style="line-height:1.7;">
                    The Training and Placement Cell at <?= e(COLLEGE_NAME) ?> acts as an interface between our graduating students and leading corporate organizations. Our comprehensive career development ecosystem nurtures technical proficiency, soft skills, algorithmic problem-solving, and leadership qualities from the first semester onwards.
                </p>
                <p class="text-secondary" style="line-height:1.7;">
                    Through structured industry partnerships, hackathons, pre-placement workshops, mock interviews, and tech talks with industry architects, we ensure that every student is equipped to excel in modern high-performance engineering roles.
                </p>

                <h4 class="font-heading fw-bold text-primary mt-4 mb-3">Placement Policy & Highlights</h4>
                <ul class="list-unstyled d-flex flex-column gap-2 text-secondary">
                    <li class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-circle-check text-success mt-1"></i>
                        <span><strong>One Student, One Dream Job Policy:</strong> Equal opportunities for all eligible students across all engineering branches.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-circle-check text-success mt-1"></i>
                        <span><strong>Pre-Placement Training (PPT):</strong> 120+ hours of structured training in Data Structures, Algorithms, Full-Stack Development, and System Design.</span>
                    </li>
                    <li class="d-flex align-items-start gap-2">
                        <i class="fa-solid fa-circle-check text-success mt-1"></i>
                        <span><strong>Automated ATS & Real-Time Tracking:</strong> Complete transparency for students to track application status, schedule interviews, and verify official offer letters.</span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="portal-card p-4 mb-4">
                <h5 class="fw-bold font-heading mb-3"><i class="fa-solid fa-trophy text-warning me-1"></i> Placement Highlights</h5>
                <div class="d-flex flex-column gap-3">
                    <div class="p-3 bg-light rounded-3">
                        <div class="small text-muted">Highest CTC Package</div>
                        <div class="fs-4 fw-extrabold text-primary font-heading">36.0 LPA</div>
                    </div>
                    <div class="p-3 bg-light rounded-3">
                        <div class="small text-muted">Average CTC Package</div>
                        <div class="fs-4 fw-extrabold text-success font-heading">11.8 LPA</div>
                    </div>
                    <div class="p-3 bg-light rounded-3">
                        <div class="small text-muted">Total Placement Offers</div>
                        <div class="fs-4 fw-extrabold text-dark font-heading">850+ Offers</div>
                    </div>
                </div>
            </div>

            <div class="portal-card p-4">
                <h5 class="fw-bold font-heading mb-2">Need Guidance?</h5>
                <p class="text-muted small mb-3">Visit the placement cell or contact our officers for one-on-one resume reviews and interview preparation.</p>
                <a href="<?= BASE_URL ?>/contact.php" class="btn btn-outline-primary btn-sm w-100 fw-semibold">
                    Contact Placement Cell
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
