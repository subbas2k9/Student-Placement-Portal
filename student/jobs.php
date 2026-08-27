<?php
/**
 * Student Job Catalog with Real-Time Eligibility Checks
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
$activeTab = 'jobs';
$pageTitle = 'Available Jobs & Drives';

$db = get_db();

// Search & Filter
$search = trim($_GET['q'] ?? '');
$jobType = trim($_GET['type'] ?? '');
$workMode = trim($_GET['mode'] ?? '');
$filterEligible = isset($_GET['eligible_only']) && $_GET['eligible_only'] == '1';

$where = ["j.status = 'active'", "j.approval_status = 'approved'"];
$params = [];

if (!empty($search)) {
    $where[] = "(j.title LIKE ? OR j.skills_required LIKE ? OR c.company_name LIKE ?)";
    $s = "%{$search}%";
    $params[] = $s; $params[] = $s; $params[] = $s;
}

if (!empty($jobType)) {
    $where[] = "j.job_type = ?";
    $params[] = $jobType;
}

if (!empty($workMode)) {
    $where[] = "j.work_mode = ?";
    $params[] = $workMode;
}

$whereSql = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT j.*, c.company_name, c.logo_path, c.industry, c.location as company_location
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    WHERE {$whereSql}
    ORDER BY j.created_at DESC
");
$stmt->execute($params);
$allJobs = $stmt->fetchAll();

// Fetch already applied job IDs
$stmtApplied = $db->prepare("SELECT job_id, status FROM applications WHERE student_id = ?");
$stmtApplied->execute([$studentId]);
$appliedJobsMap = [];
while ($row = $stmtApplied->fetch()) {
    $appliedJobsMap[$row['job_id']] = $row['status'];
}

// Handle Auto-Open Apply Modal if ?apply=jobId passed
$applyModalJobId = (int)($_GET['apply'] ?? 0);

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
                    <h5 class="fw-bold font-heading mb-0">Campus Job Openings</h5>
                    <small class="text-muted">Opportunities matched for <?= e($student['department']) ?></small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?= BASE_URL ?>/student/applications.php" class="btn btn-outline-primary btn-sm px-3">
                    <i class="fa-solid fa-paper-plane me-1"></i> Track My Applications
                </a>
            </div>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Search & Filter Card -->
            <div class="portal-card p-4 mb-4">
                <form method="GET" action="" class="row g-3 align-items-end">
                    <div class="col-lg-4 col-md-6">
                        <label class="form-label small fw-semibold">Search Keywords</label>
                        <input type="text" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Job title, company, skills...">
                    </div>
                    <div class="col-lg-3 col-md-3 col-6">
                        <label class="form-label small fw-semibold">Job Type</label>
                        <select class="form-select" name="type">
                            <option value="">All Types</option>
                            <option value="Full-time" <?= $jobType === 'Full-time' ? 'selected' : '' ?>>Full-time</option>
                            <option value="Internship" <?= $jobType === 'Internship' ? 'selected' : '' ?>>Internship</option>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-3 col-6">
                        <label class="form-label small fw-semibold">Work Mode</label>
                        <select class="form-select" name="mode">
                            <option value="">All Modes</option>
                            <option value="Hybrid" <?= $workMode === 'Hybrid' ? 'selected' : '' ?>>Hybrid</option>
                            <option value="On-site" <?= $workMode === 'On-site' ? 'selected' : '' ?>>On-site</option>
                            <option value="Remote" <?= $workMode === 'Remote' ? 'selected' : '' ?>>Remote</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="fa-solid fa-filter me-1"></i> Filter
                        </button>
                        <a href="<?= BASE_URL ?>/student/jobs.php" class="btn btn-light" title="Reset Filters">
                            <i class="fa-solid fa-arrow-rotate-left"></i>
                        </a>
                    </div>
                </form>
            </div>

            <!-- Job Cards Grid -->
            <div class="row g-4">
                <?php if (empty($allJobs)): ?>
                    <div class="col-12">
                        <div class="portal-card p-5 text-center">
                            <i class="fa-solid fa-briefcase fs-1 text-muted mb-3"></i>
                            <h5 class="fw-bold font-heading">No Campus Jobs Found</h5>
                            <p class="text-muted small">Check back later or adjust your search filters.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($allJobs as $job): 
                        $eligibility = check_student_eligibility($student, $job);
                        $hasApplied = isset($appliedJobsMap[$job['id']]);
                        $appStatus = $appliedJobsMap[$job['id']] ?? null;
                    ?>
                        <div class="col-lg-6">
                            <div class="portal-card p-4 h-100 d-flex flex-column">
                                <div class="d-flex align-items-start justify-content-between mb-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center font-heading fw-bold" style="width:48px;height:48px;font-size:1.2rem;">
                                            <?= strtoupper(substr($job['company_name'], 0, 2)) ?>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark"><?= e($job['company_name']) ?></h6>
                                            <small class="text-muted"><i class="fa-solid fa-location-dot me-1"></i> <?= e($job['location']) ?></small>
                                        </div>
                                    </div>
                                    <div>
                                        <?= job_type_badge($job['job_type']) ?>
                                    </div>
                                </div>

                                <h5 class="fw-bold font-heading mb-1">
                                    <a href="<?= BASE_URL ?>/job-details.php?id=<?= $job['id'] ?>" class="text-dark hover-primary">
                                        <?= e($job['title']) ?>
                                    </a>
                                </h5>

                                <p class="text-muted small line-clamp-2 mb-3">
                                    <?= e(substr($job['description'], 0, 130)) ?>...
                                </p>

                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <?php 
                                    $skills = array_slice(explode(',', $job['skills_required']), 0, 3);
                                    foreach ($skills as $sk): 
                                    ?>
                                        <span class="badge bg-light text-secondary border"><?= e(trim($sk)) ?></span>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Eligibility Indicator Badge -->
                                <div class="mb-3">
                                    <?php if ($hasApplied): ?>
                                        <div class="p-2 rounded-2 bg-light border d-flex align-items-center justify-content-between">
                                            <span class="small text-muted"><i class="fa-solid fa-paper-plane text-primary me-1"></i> Applied:</span>
                                            <?= status_badge($appStatus) ?>
                                        </div>
                                    <?php elseif ($eligibility['eligible']): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 rounded-pill">
                                            <i class="fa-solid fa-circle-check me-1"></i> You are Eligible to Apply
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2.5 py-1.5 rounded-pill" title="<?= e(implode(', ', $eligibility['reasons'])) ?>">
                                            <i class="fa-solid fa-triangle-exclamation me-1"></i> Criteria Mismatch (Min CGPA <?= number_format($job['min_cgpa'], 2) ?>)
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="mt-auto pt-3 border-top d-flex align-items-center justify-content-between">
                                    <div>
                                        <div class="text-muted" style="font-size:0.75rem;">Offered Package</div>
                                        <div class="fw-extrabold text-primary font-heading"><?= e($job['salary_display']) ?></div>
                                    </div>

                                    <div class="d-flex gap-2">
                                        <a href="<?= BASE_URL ?>/job-details.php?id=<?= $job['id'] ?>" class="btn btn-outline-primary btn-sm px-3">
                                            Details
                                        </a>

                                        <?php if ($hasApplied): ?>
                                            <a href="<?= BASE_URL ?>/student/applications.php" class="btn btn-light btn-sm px-3">
                                                Track
                                            </a>
                                        <?php elseif ($eligibility['eligible']): ?>
                                            <button type="button" class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#applyJobModal<?= $job['id'] ?>">
                                                Apply Now
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-secondary btn-sm px-3" disabled title="CGPA or department criteria not met">
                                                Ineligible
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- MODAL FOR JOB APPLY -->
                        <?php if (!$hasApplied && $eligibility['eligible']): ?>
                        <div class="modal fade <?= ($applyModalJobId === (int)$job['id']) ? 'show' : '' ?>" id="applyJobModal<?= $job['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <form method="POST" action="<?= BASE_URL ?>/student/apply.php">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="job_id" value="<?= $job['id'] ?>">

                                        <div class="modal-header border-bottom">
                                            <h5 class="modal-title font-heading fw-bold">
                                                Apply for <?= e($job['title']) ?>
                                            </h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>

                                        <div class="modal-body p-4">
                                            <div class="bg-light p-3 rounded-3 border mb-3">
                                                <div class="small fw-bold text-dark mb-1">Applying as:</div>
                                                <div class="small text-secondary"><?= e($student['full_name']) ?> (<?= e($student['roll_number']) ?>)</div>
                                                <div class="small text-secondary"><?= e($student['department']) ?> • CGPA: <?= number_format($student['cgpa'], 2) ?></div>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Attached Resume</label>
                                                <?php if (!empty($student['resume_path'])): ?>
                                                    <div class="p-2.5 rounded-3 bg-success-subtle border border-success-subtle d-flex align-items-center justify-content-between">
                                                        <span class="small text-success fw-semibold"><i class="fa-solid fa-file-pdf me-1"></i> Current Profile Resume Ready</span>
                                                        <a href="<?= BASE_URL ?>/student/resume.php" target="_blank" class="small text-primary text-decoration-none">Change</a>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="alert alert-warning p-2 small mb-0">
                                                        <i class="fa-solid fa-triangle-exclamation me-1"></i> No resume uploaded.
                                                        <a href="<?= BASE_URL ?>/student/resume.php" class="fw-bold">Upload Resume</a> first.
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Cover Note / Remarks (Optional)</label>
                                                <textarea class="form-control" name="cover_letter" rows="3" placeholder="Brief note on your project experience and why you are excited about this opportunity..."></textarea>
                                            </div>
                                        </div>

                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary" <?= empty($student['resume_path']) ? 'disabled' : '' ?>>
                                                <i class="fa-solid fa-paper-plane me-1"></i> Confirm & Submit
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
