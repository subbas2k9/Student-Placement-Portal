<?php
/**
 * Detailed Job Specifications & 1-Click Application View
 * Student Placement Portal
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$jobId = (int)($_GET['id'] ?? 0);
if ($jobId <= 0) {
    header('Location: ' . BASE_URL . '/jobs.php');
    exit;
}

$db = get_db();

// Increment views count
$db->prepare("UPDATE jobs SET views_count = views_count + 1 WHERE id = ?")->execute([$jobId]);

// Fetch Job with Company
$stmt = $db->prepare("
    SELECT j.*, c.company_name, c.company_type, c.industry, c.website, c.location as company_location, c.description as company_description, c.hr_name, c.hr_designation, c.contact_email
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    WHERE j.id = ? AND j.status = 'active'
");
$stmt->execute([$jobId]);
$job = $stmt->fetch();

if (!$job) {
    header('Location: ' . BASE_URL . '/404.php');
    exit;
}

$pageTitle = $job['title'] . ' at ' . $job['company_name'];
$activeNav = 'jobs';
$currentUser = current_user();

// If current user is a student, check application status & eligibility
$studentApp = null;
$eligibility = ['eligible' => true, 'reasons' => []];
if ($currentUser && $currentUser['role'] === 'student' && !empty($currentUser['student']['id'])) {
    $studentId = (int)$currentUser['student']['id'];
    $studentApp = has_student_applied($studentId, $jobId);
    $eligibility = check_student_eligibility($currentUser['student'], $job);
}

// Handle Student Application Submission from this page
$applyError = '';
$applySuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_application'])) {
    if (!verify_csrf_token()) {
        $applyError = 'Session expired. Please try again.';
    } elseif (!$currentUser || $currentUser['role'] !== 'student') {
        $applyError = 'You must be logged in as a student to apply.';
    } elseif ($studentApp) {
        $applyError = 'You have already applied for this opening.';
    } elseif (!$eligibility['eligible']) {
        $applyError = 'You do not meet the eligibility requirements for this job.';
    } else {
        $studentId = (int)$currentUser['student']['id'];
        $coverLetter = trim($_POST['cover_letter'] ?? '');
        $resumePath = $currentUser['student']['resume_path'] ?? null;

        // Check if student has a resume uploaded
        if (empty($resumePath)) {
            $applyError = 'Please upload a PDF resume in your profile before submitting an application.';
        } else {
            try {
                $driver = Database::getDriver();
                $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";
                $stmtApply = $db->prepare("
                    INSERT INTO applications (job_id, student_id, company_id, resume_path, cover_letter, status, applied_at)
                    VALUES (?, ?, ?, ?, ?, 'Applied', {$timeSql})
                ");
                $stmtApply->execute([$jobId, $studentId, $job['company_id'], $resumePath, $coverLetter]);
                $appId = (int)$db->lastInsertId();

                // Send notification to student
                send_notification($currentUser['id'], '📄 Application Submitted: ' . $job['title'], 'Your application for ' . $job['title'] . ' at ' . $job['company_name'] . ' was submitted successfully.', 'success', 'student/applications.php');

                // Send notification to recruiter
                $stmtRecruiterUser = $db->prepare("SELECT user_id FROM companies WHERE id = ?");
                $stmtRecruiterUser->execute([$job['company_id']]);
                $recruiterUserId = (int)$stmtRecruiterUser->fetchColumn();
                if ($recruiterUserId > 0) {
                    send_notification($recruiterUserId, '📥 New Candidate Applied', $currentUser['student']['full_name'] . ' applied for ' . $job['title'], 'info', 'recruiter/applications.php');
                }

                // Redirect to applications tracker
                redirect_with_message(BASE_URL . '/student/applications.php', 'success', 'Application submitted successfully! You can track its progress here.');
            } catch (Exception $e) {
                $applyError = 'Failed to submit application: ' . $e->getMessage();
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<div class="bg-light py-4 border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/jobs.php">Jobs</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= e($job['title']) ?></li>
            </ol>
        </nav>

        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <?= job_type_badge($job['job_type']) ?>
                    <?= work_mode_badge($job['work_mode']) ?>
                    <span class="badge bg-secondary-subtle text-secondary border">Category: <?= e($job['category']) ?></span>
                </div>
                <h1 class="font-heading fw-bold mb-1 fs-3"><?= e($job['title']) ?></h1>
                <div class="text-muted d-flex flex-wrap align-items-center gap-3">
                    <span class="fw-semibold text-dark"><i class="fa-solid fa-building me-1 text-primary"></i> <?= e($job['company_name']) ?></span>
                    <span><i class="fa-solid fa-location-dot me-1"></i> <?= e($job['location']) ?></span>
                    <span><i class="fa-solid fa-calendar me-1"></i> Deadline: <?= format_date($job['deadline']) ?></span>
                </div>
            </div>

            <div class="col-lg-4 text-lg-end">
                <div class="font-heading fs-4 fw-extrabold text-primary mb-2">
                    <?= e($job['salary_display']) ?>
                </div>

                <?php if ($studentApp): ?>
                    <div class="d-inline-flex align-items-center gap-2">
                        <span class="text-muted small">Status:</span>
                        <?= status_badge($studentApp['status']) ?>
                        <a href="<?= BASE_URL ?>/student/applications.php" class="btn btn-outline-primary btn-sm ms-2">
                            View Tracker
                        </a>
                    </div>
                <?php elseif ($currentUser && $currentUser['role'] === 'student'): ?>
                    <?php if ($eligibility['eligible']): ?>
                        <button type="button" class="btn btn-primary btn-lg px-4" data-bs-toggle="modal" data-bs-target="#applyModal">
                            <i class="fa-solid fa-paper-plane me-1"></i> Apply Now
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn-secondary btn-lg px-4" disabled title="You do not meet the eligibility criteria">
                            Not Eligible to Apply
                        </button>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/auth/login.php?redirect=/job-details.php?id=<?= $job['id'] ?>" class="btn btn-primary btn-lg px-4">
                        Sign In to Apply
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <?= render_flash_messages() ?>

    <?php if (!empty($applyError)): ?>
        <div class="alert alert-danger border-danger-subtle d-flex align-items-center gap-2 mb-4">
            <i class="fa-solid fa-circle-exclamation fs-5"></i>
            <div><?= e($applyError) ?></div>
        </div>
    <?php endif; ?>

    <!-- Student Eligibility Banner -->
    <?php if ($currentUser && $currentUser['role'] === 'student'): ?>
        <?php if ($eligibility['eligible']): ?>
            <div class="alert alert-success border-success-subtle d-flex align-items-center gap-2 mb-4">
                <i class="fa-solid fa-circle-check fs-5 text-success"></i>
                <div>
                    <strong>You are eligible for this position!</strong> Your CGPA (<?= number_format($currentUser['student']['cgpa'], 2) ?>) and department (<?= e($currentUser['student']['department']) ?>) match the company criteria.
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning border-warning-subtle d-flex align-items-start gap-2 mb-4">
                <i class="fa-solid fa-triangle-exclamation fs-5 text-warning mt-1"></i>
                <div>
                    <strong>Eligibility Notice:</strong> You do not meet one or more criteria for this drive:
                    <ul class="mb-0 mt-1 ps-3 small">
                        <?php foreach ($eligibility['reasons'] as $r): ?>
                            <li><?= e($r) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Main Job Body -->
        <div class="col-lg-8">
            <div class="portal-card p-4 p-md-5 mb-4">
                <!-- Description -->
                <h5 class="fw-bold font-heading mb-3">Job Description</h5>
                <div class="text-secondary mb-4" style="line-height: 1.7;">
                    <?= nl2br(e($job['description'])) ?>
                </div>

                <!-- Responsibilities -->
                <?php if (!empty($job['responsibilities'])): ?>
                    <h5 class="fw-bold font-heading mb-3">Key Responsibilities</h5>
                    <div class="text-secondary mb-4" style="line-height: 1.7;">
                        <?= nl2br(e($job['responsibilities'])) ?>
                    </div>
                <?php endif; ?>

                <!-- Requirements -->
                <?php if (!empty($job['requirements'])): ?>
                    <h5 class="fw-bold font-heading mb-3">Candidate Requirements</h5>
                    <div class="text-secondary mb-4" style="line-height: 1.7;">
                        <?= nl2br(e($job['requirements'])) ?>
                    </div>
                <?php endif; ?>

                <!-- Required Skills -->
                <h5 class="fw-bold font-heading mb-3">Required Technical Skills</h5>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <?php 
                    $skills = explode(',', $job['skills_required']);
                    foreach ($skills as $sk): 
                        if (trim($sk)):
                    ?>
                        <span class="skill-pill">
                            <i class="fa-solid fa-check text-primary"></i> <?= e(trim($sk)) ?>
                        </span>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                </div>

                <!-- Eligible Departments -->
                <h5 class="fw-bold font-heading mb-3">Eligible Engineering Branches</h5>
                <p class="text-secondary small">
                    <?= e($job['eligible_departments']) ?>
                </p>
            </div>
        </div>

        <!-- Sidebar / Company Info -->
        <div class="col-lg-4">
            <!-- Company Card -->
            <div class="portal-card p-4 mb-4">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center font-heading fw-bold" style="width:54px;height:54px;font-size:1.4rem;">
                        <?= strtoupper(substr($job['company_name'], 0, 2)) ?>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 font-heading"><?= e($job['company_name']) ?></h6>
                        <small class="text-muted"><?= e($job['industry']) ?></small>
                    </div>
                </div>

                <p class="text-muted small mb-3">
                    <?= e(substr($job['company_description'] ?? 'Leading technology employer participating in campus placement drive.', 0, 160)) ?>...
                </p>

                <hr class="my-3">

                <div class="d-flex flex-column gap-2 small">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Location</span>
                        <span class="fw-semibold text-dark"><?= e($job['company_location']) ?></span>
                    </div>
                    <?php if (!empty($job['website'])): ?>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Website</span>
                            <a href="<?= e($job['website']) ?>" target="_blank" class="fw-semibold text-primary"><?= parse_url($job['website'], PHP_URL_HOST) ?: 'Visit site' ?> <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i></a>
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Total Openings</span>
                        <span class="fw-semibold text-dark"><?= $job['openings_count'] ?> Positions</span>
                    </div>
                </div>
            </div>

            <!-- Important Dates Card -->
            <div class="portal-card p-4">
                <h6 class="fw-bold font-heading mb-3"><i class="fa-solid fa-clock-rotate-left me-1 text-primary"></i> Drive Schedule</h6>
                <div class="d-flex flex-column gap-3 small">
                    <div class="d-flex align-items-center justify-content-between pb-2 border-bottom">
                        <span class="text-muted">Posted Date</span>
                        <span class="fw-semibold"><?= format_date($job['created_at']) ?></span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between pb-2 border-bottom">
                        <span class="text-muted">Application Deadline</span>
                        <span class="fw-bold text-danger"><?= format_date($job['deadline']) ?></span>
                    </div>
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="text-muted">Min. CGPA Cutoff</span>
                        <span class="badge bg-primary-subtle text-primary"><?= number_format($job['min_cgpa'], 2) ?> CGPA</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- APPLY NOW MODAL (Student) -->
<?php if ($currentUser && $currentUser['role'] === 'student'): ?>
<div class="modal fade" id="applyModal" tabindex="-1" aria-labelledby="applyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="submit_application" value="1">

                <div class="modal-header border-bottom">
                    <h5 class="modal-title font-heading fw-bold" id="applyModalLabel">
                        Apply for <?= e($job['title']) ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <!-- Applicant Summary -->
                    <div class="bg-light p-3 rounded-3 border mb-3">
                        <div class="small fw-bold text-dark mb-1"><i class="fa-solid fa-id-badge text-primary me-1"></i> Applicant Profile:</div>
                        <div class="small text-secondary"><?= e($currentUser['student']['full_name']) ?> (<?= e($currentUser['student']['roll_number']) ?>)</div>
                        <div class="small text-secondary"><?= e($currentUser['student']['department']) ?> • CGPA: <?= number_format($currentUser['student']['cgpa'], 2) ?></div>
                    </div>

                    <!-- Resume Verification -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Attached Resume (PDF)</label>
                        <?php if (!empty($currentUser['student']['resume_path'])): ?>
                            <div class="p-2.5 rounded-3 bg-success-subtle border border-success-subtle d-flex align-items-center justify-content-between">
                                <span class="small text-success fw-semibold"><i class="fa-solid fa-file-pdf me-1"></i> Profile Resume Attached</span>
                                <a href="<?= BASE_URL ?>/student/resume.php" target="_blank" class="small text-primary text-decoration-none">Review / Change</a>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning p-2 small mb-0">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i> No resume uploaded in your profile yet.
                                <a href="<?= BASE_URL ?>/student/resume.php" class="fw-bold">Upload Resume first</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Cover Note -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Cover Note / Brief Pitch (Optional)</label>
                        <textarea class="form-control" name="cover_letter" rows="3" placeholder="Briefly describe why you are a great fit for this role and your key technical strengths..."></textarea>
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" <?= empty($currentUser['student']['resume_path']) ? 'disabled' : '' ?>>
                        <i class="fa-solid fa-paper-plane me-1"></i> Confirm & Submit Application
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
