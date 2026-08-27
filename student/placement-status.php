<?php
/**
 * Student Placement Status & Official Offer Letter Viewer
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$user = current_user();
$student = $user['student'];
$studentId = (int)$student['id'];
$isDashboard = true;
$activeTab = 'placement';
$pageTitle = 'My Placement Status & Offers';

$db = get_db();

// Fetch Placement Record
$stmt = $db->prepare("
    SELECT p.*, c.company_name, c.logo_path, c.industry, c.location as company_location,
           j.title as job_title, j.salary_display
    FROM placements p
    JOIN companies c ON p.company_id = c.id
    LEFT JOIN jobs j ON p.job_id = j.id
    WHERE p.student_id = ?
    ORDER BY p.placement_date DESC
");
$stmt->execute([$studentId]);
$placements = $stmt->fetchAll();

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
                <div>
                    <h5 class="fw-bold font-heading mb-0">Placement Status & Offers</h5>
                    <small class="text-muted">Verified campus recruitment selections</small>
                </div>
            </div>
            <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> Print Placement Slip
            </button>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <?php if (!empty($placements)): ?>
                <?php foreach ($placements as $pl): ?>
                    <!-- Congratulations Banner -->
                    <div class="portal-card p-4 p-md-5 mb-4 border-0 text-white shadow-lg position-relative overflow-hidden" style="background: linear-gradient(135deg, #10b981, #047857);">
                        <div class="position-absolute" style="right: -20px; bottom: -30px; opacity: 0.15; font-size: 14rem;">
                            <i class="fa-solid fa-trophy"></i>
                        </div>

                        <div class="position-relative z-2">
                            <span class="badge bg-white text-success px-3 py-1.5 rounded-pill fw-bold font-heading mb-3">
                                <i class="fa-solid fa-award me-1"></i> Official Campus Selection Confirmed
                            </span>

                            <h1 class="display-5 fw-extrabold font-heading mb-2">
                                Congratulations, <?= e($student['full_name']) ?>! 🎉
                            </h1>
                            <p class="lead mb-4 text-white-50" style="max-width: 600px;">
                                You have been selected and issued a formal placement offer for <strong><?= e($pl['job_title'] ?? 'Software Engineer') ?></strong> at <strong><?= e($pl['company_name']) ?></strong>.
                            </p>

                            <div class="d-flex flex-wrap gap-4 pt-3 border-top border-white-50">
                                <div>
                                    <div class="text-white-50 small">Offered CTC Package</div>
                                    <div class="fs-3 fw-extrabold font-heading text-white"><?= e($pl['package_display']) ?></div>
                                </div>
                                <div class="border-start border-white-50 ps-4">
                                    <div class="text-white-50 small">Placement Drive Date</div>
                                    <div class="fs-4 fw-bold font-heading text-white"><?= format_date($pl['placement_date']) ?></div>
                                </div>
                                <div class="border-start border-white-50 ps-4">
                                    <div class="text-white-50 small">Academic Year</div>
                                    <div class="fs-4 fw-bold font-heading text-white"><?= e($pl['academic_year']) ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Placement Details Card -->
                    <div class="portal-card p-4 p-md-5 mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-4 pb-3 border-bottom">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-4 bg-primary-subtle text-primary d-flex align-items-center justify-content-center font-heading fw-bold" style="width:60px;height:60px;font-size:1.6rem;">
                                    <?= strtoupper(substr($pl['company_name'], 0, 2)) ?>
                                </div>
                                <div>
                                    <h4 class="fw-bold font-heading mb-0"><?= e($pl['company_name']) ?></h4>
                                    <small class="text-muted"><?= e($pl['industry']) ?> • <?= e($pl['company_location']) ?></small>
                                </div>
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill font-heading">
                                Status: <?= e($pl['status']) ?>
                            </span>
                        </div>

                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3">
                                    <div class="small text-muted mb-1">Student Particulars</div>
                                    <div class="fw-bold text-dark"><?= e($student['full_name']) ?> (<?= e($student['roll_number']) ?>)</div>
                                    <div class="small text-secondary"><?= e($student['department']) ?> • <?= e($student['course']) ?></div>
                                    <div class="small text-secondary">Cumulative CGPA: <?= number_format($student['cgpa'], 2) ?></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded-3">
                                    <div class="small text-muted mb-1">Institutional Placement Record</div>
                                    <div class="fw-bold text-dark"><?= e(COLLEGE_NAME) ?></div>
                                    <div class="small text-secondary">Batch: <?= e($student['graduation_year']) ?> • Session: <?= e($pl['academic_year']) ?></div>
                                    <div class="small text-secondary">Record ID: #PLC-<?= str_pad($pl['id'], 5, '0', STR_PAD_LEFT) ?></div>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($pl['remarks'])): ?>
                            <div class="alert alert-info border-info-subtle mb-4">
                                <strong class="d-block mb-1"><i class="fa-solid fa-info-circle me-1"></i> Placement Cell Remarks:</strong>
                                <?= nl2br(e($pl['remarks'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Not Placed State -->
                <div class="portal-card p-5 text-center my-4">
                    <div class="stat-icon-wrapper bg-primary-subtle text-primary mx-auto mb-3" style="width:72px;height:72px;font-size:2rem;">
                        <i class="fa-solid fa-rocket"></i>
                    </div>
                    <h3 class="fw-bold font-heading mb-2">Placement Drives in Progress</h3>
                    <p class="text-secondary max-w-500 mx-auto mb-4">
                        You have not confirmed a final placement offer yet. Explore ongoing campus job listings, sharpen your technical skills, and apply to upcoming recruiter drives!
                    </p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="<?= BASE_URL ?>/student/jobs.php" class="btn btn-primary px-4 py-2 fw-semibold">
                            <i class="fa-solid fa-briefcase me-1"></i> Explore Available Openings
                        </a>
                        <a href="<?= BASE_URL ?>/student/profile.php" class="btn btn-outline-secondary px-4 py-2 fw-semibold">
                            <i class="fa-solid fa-user-pen me-1"></i> Enhance Profile
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
