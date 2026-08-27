<?php
/**
 * Student Application Tracker & Visual Timeline Stepper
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
$activeTab = 'applications';
$pageTitle = 'My Applications & Status Tracker';

$db = get_db();
$filterStatus = $_GET['status'] ?? '';

// Build Query
$where = ["a.student_id = ?"];
$params = [$studentId];

if (!empty($filterStatus)) {
    $where[] = "a.status = ?";
    $params[] = $filterStatus;
}

$whereSql = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT a.*, j.title as job_title, j.job_type, j.salary_display, j.location as job_location,
           c.company_name, c.logo_path, c.industry,
           i.id as interview_id, i.interview_type, i.interview_date, i.interview_time, i.location_or_link, i.instructions as interview_instructions, i.status as interview_status
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN companies c ON a.company_id = c.id
    LEFT JOIN interviews i ON i.application_id = a.id
    WHERE {$whereSql}
    ORDER BY a.applied_at DESC
");
$stmt->execute($params);
$applications = $stmt->fetchAll();

// Stepper Step Order Definition
$steps = ['Applied', 'Under Review', 'Shortlisted', 'Interview', 'Selected'];

function get_step_class(string $currentStatus, string $stepName): string {
    $order = ['Applied' => 1, 'Under Review' => 2, 'Shortlisted' => 3, 'Interview' => 4, 'Selected' => 5, 'Rejected' => 99];
    $currentVal = $order[$currentStatus] ?? 1;
    $stepVal = $order[$stepName] ?? 1;

    if ($currentStatus === 'Rejected') {
        if ($stepName === 'Selected') return 'rejected';
        if ($stepVal < 4) return 'completed';
        return '';
    }

    if ($currentVal > $stepVal) return 'completed';
    if ($currentVal === $stepVal) return 'active';
    return '';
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
                <div>
                    <h5 class="fw-bold font-heading mb-0">Application Tracker</h5>
                    <small class="text-muted">Real-time status of your campus drive submissions</small>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/student/jobs.php" class="btn btn-primary btn-sm px-3">
                <i class="fa-solid fa-plus me-1"></i> Apply to More Jobs
            </a>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Status Filter Pills -->
            <div class="d-flex flex-wrap gap-2 mb-4">
                <a href="<?= BASE_URL ?>/student/applications.php" class="btn btn-sm <?= empty($filterStatus) ? 'btn-primary' : 'btn-light border' ?>">
                    All Applications
                </a>
                <a href="?status=Applied" class="btn btn-sm <?= $filterStatus === 'Applied' ? 'btn-primary' : 'btn-light border' ?>">
                    Applied
                </a>
                <a href="?status=Under Review" class="btn btn-sm <?= $filterStatus === 'Under Review' ? 'btn-primary' : 'btn-light border' ?>">
                    Under Review
                </a>
                <a href="?status=Shortlisted" class="btn btn-sm <?= $filterStatus === 'Shortlisted' ? 'btn-primary' : 'btn-light border' ?>">
                    Shortlisted
                </a>
                <a href="?status=Interview" class="btn btn-sm <?= $filterStatus === 'Interview' ? 'btn-primary' : 'btn-light border' ?>">
                    Interview Scheduled
                </a>
                <a href="?status=Selected" class="btn btn-sm <?= $filterStatus === 'Selected' ? 'btn-success' : 'btn-light border' ?>">
                    Selected / Offered 🎉
                </a>
            </div>

            <!-- Applications List -->
            <?php if (empty($applications)): ?>
                <div class="portal-card p-5 text-center">
                    <i class="fa-solid fa-paper-plane fs-1 text-muted mb-3"></i>
                    <h5 class="fw-bold font-heading">No Applications Found</h5>
                    <p class="text-muted small mb-3">You haven't submitted applications under this filter.</p>
                    <a href="<?= BASE_URL ?>/student/jobs.php" class="btn btn-primary btn-sm">Explore Open Jobs</a>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-4">
                    <?php foreach ($applications as $app): ?>
                        <div class="portal-card p-4 p-md-5">
                            <div class="row align-items-start g-3 mb-4">
                                <div class="col-md-8">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <?= job_type_badge($app['job_type']) ?>
                                        <span class="text-muted small"><i class="fa-solid fa-calendar me-1"></i> Applied on <?= format_date($app['applied_at']) ?></span>
                                    </div>
                                    <h4 class="fw-bold font-heading mb-1 text-dark"><?= e($app['job_title']) ?></h4>
                                    <div class="text-muted small">
                                        <span class="fw-bold text-dark"><i class="fa-solid fa-building text-primary me-1"></i> <?= e($app['company_name']) ?></span>
                                        <span class="mx-2">•</span>
                                        <span><?= e($app['job_location']) ?></span>
                                    </div>
                                </div>

                                <div class="col-md-4 text-md-end">
                                    <div class="font-heading fs-5 fw-extrabold text-primary mb-2">
                                        <?= e($app['salary_display']) ?>
                                    </div>
                                    <div>
                                        <span class="text-muted small me-2">Current Status:</span>
                                        <?= status_badge($app['status']) ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Visual 5-Step Timeline Stepper -->
                            <div class="stepper-timeline">
                                <?php foreach ($steps as $idx => $st): 
                                    $stepCls = get_step_class($app['status'], $st);
                                ?>
                                    <div class="step-item <?= $stepCls ?>">
                                        <div class="step-circle">
                                            <?php if ($stepCls === 'completed'): ?>
                                                <i class="fa-solid fa-check"></i>
                                            <?php elseif ($stepCls === 'rejected'): ?>
                                                <i class="fa-solid fa-xmark"></i>
                                            <?php else: ?>
                                                <?= $idx + 1 ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="step-title"><?= e($st) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Scheduled Interview Details Box (If in Interview round) -->
                            <?php if ($app['status'] === 'Interview' && !empty($app['interview_date'])): ?>
                                <div class="p-4 rounded-4 bg-primary-subtle border border-primary-subtle mt-4">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <h6 class="fw-bold font-heading mb-0 text-primary">
                                            <i class="fa-solid fa-calendar-star me-2"></i> Scheduled Interview: <?= e($app['interview_type']) ?>
                                        </h6>
                                        <span class="badge bg-primary text-white"><?= format_date($app['interview_date']) ?> at <?= format_time($app['interview_time']) ?></span>
                                    </div>
                                    <?php if (!empty($app['interview_instructions'])): ?>
                                        <p class="small text-secondary mb-3"><?= nl2br(e($app['interview_instructions'])) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($app['location_or_link'])): ?>
                                        <a href="<?= e($app['location_or_link']) ?>" target="_blank" class="btn btn-primary btn-sm fw-semibold">
                                            <i class="fa-solid fa-video me-1"></i> Open Meeting / Room Link
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <!-- Selection Congratulations Box -->
                            <?php if ($app['status'] === 'Selected'): ?>
                                <div class="p-4 rounded-4 bg-success-subtle border border-success-subtle mt-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="stat-icon-wrapper bg-success text-white" style="width:44px;height:44px;font-size:1.2rem;">
                                            <i class="fa-solid fa-trophy"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold font-heading mb-0 text-success">Congratulations! You have been selected!</h6>
                                            <small class="text-secondary">Official placement confirmation issued by <?= e($app['company_name']) ?>.</small>
                                        </div>
                                    </div>
                                    <a href="<?= BASE_URL ?>/student/placement-status.php" class="btn btn-success btn-sm px-3 fw-semibold">
                                        <i class="fa-solid fa-award me-1"></i> View Placement Record
                                    </a>
                                </div>
                            <?php endif; ?>

                            <!-- Recruiter Feedback / Notes -->
                            <?php if (!empty($app['recruiter_notes'])): ?>
                                <div class="mt-3 pt-3 border-top small text-muted">
                                    <strong class="text-dark"><i class="fa-solid fa-comment-dots text-primary me-1"></i> Recruiter Feedback:</strong>
                                    <?= e($app['recruiter_notes']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
