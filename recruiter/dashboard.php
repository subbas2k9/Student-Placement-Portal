<?php
/**
 * Recruiter / Employer Dashboard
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
$activeTab = 'dashboard';
$pageTitle = 'Recruiter Dashboard';

$db = get_db();

// Metrics
$stmtJobs = $db->prepare("SELECT COUNT(*) FROM jobs WHERE company_id = ?");
$stmtJobs->execute([$companyId]);
$totalJobs = (int)$stmtJobs->fetchColumn();

$stmtActiveJobs = $db->prepare("SELECT COUNT(*) FROM jobs WHERE company_id = ? AND status = 'active' AND approval_status = 'approved'");
$stmtActiveJobs->execute([$companyId]);
$totalActiveJobs = (int)$stmtActiveJobs->fetchColumn();

$stmtApps = $db->prepare("SELECT COUNT(*) FROM applications WHERE company_id = ?");
$stmtApps->execute([$companyId]);
$totalApplicants = (int)$stmtApps->fetchColumn();

$stmtShort = $db->prepare("SELECT COUNT(*) FROM applications WHERE company_id = ? AND status IN ('Shortlisted', 'Interview')");
$stmtShort->execute([$companyId]);
$totalShortlisted = (int)$stmtShort->fetchColumn();

$stmtHired = $db->prepare("SELECT COUNT(*) FROM applications WHERE company_id = ? AND status = 'Selected'");
$stmtHired->execute([$companyId]);
$totalHired = (int)$stmtHired->fetchColumn();

// Recent Applicants
$stmtRecent = $db->prepare("
    SELECT a.*, s.full_name, s.roll_number, s.department, s.cgpa, j.title as job_title
    FROM applications a
    JOIN students s ON a.student_id = s.id
    JOIN jobs j ON a.job_id = j.id
    WHERE a.company_id = ?
    ORDER BY a.applied_at DESC
    LIMIT 6
");
$stmtRecent->execute([$companyId]);
$recentApplicants = $stmtRecent->fetchAll();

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
                    <h5 class="fw-bold font-heading mb-0">Employer Recruitment Hub</h5>
                    <small class="text-muted"><?= e($company['company_name']) ?></small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?= BASE_URL ?>/recruiter/create-job.php" class="btn btn-primary btn-sm px-3 shadow-sm">
                    <i class="fa-solid fa-plus-circle me-1"></i> Post New Job
                </a>
            </div>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Company Welcome Card -->
            <div class="portal-card p-4 p-md-5 mb-4 bg-white border-0 shadow-sm" style="background: linear-gradient(135deg, rgba(16,185,129,0.06), rgba(59,130,246,0.06)); border-left: 5px solid var(--success) !important;">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5 rounded-pill small fw-bold mb-2">
                            <i class="fa-solid fa-building-circle-check me-1"></i> Verified Campus Employer
                        </span>
                        <h2 class="font-heading fw-bold mb-1"><?= e($company['company_name']) ?></h2>
                        <p class="text-secondary mb-0">
                            HR Lead: <strong><?= e($company['hr_name'] ?? 'Talent Team') ?></strong> (<?= e($company['hr_designation'] ?? 'Recruitment') ?>) • <?= e($company['industry']) ?>
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="<?= BASE_URL ?>/recruiter/applications.php" class="btn btn-success px-4 py-2.5 fw-semibold shadow-sm">
                            <i class="fa-solid fa-users-viewfinder me-1"></i> Review Applications (<?= $totalApplicants ?>)
                        </a>
                    </div>
                </div>
            </div>

            <!-- KPI Metric Cards -->
            <div class="row g-4 mb-4">
                <div class="col-xl-3 col-sm-6">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Active Openings</div>
                            <div class="stat-val text-primary"><?= $totalActiveJobs ?></div>
                            <small class="text-muted"><?= $totalJobs ?> total posted</small>
                        </div>
                        <div class="stat-icon-wrapper bg-primary-subtle text-primary">
                            <i class="fa-solid fa-briefcase"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Total Applicants</div>
                            <div class="stat-val"><?= $totalApplicants ?></div>
                            <small class="text-muted">Student submissions</small>
                        </div>
                        <div class="stat-icon-wrapper bg-info-subtle text-info">
                            <i class="fa-solid fa-users"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Shortlisted / Pipeline</div>
                            <div class="stat-val text-warning"><?= $totalShortlisted ?></div>
                            <small class="text-muted">Interview candidates</small>
                        </div>
                        <div class="stat-icon-wrapper bg-warning-subtle text-warning-emphasis">
                            <i class="fa-solid fa-user-check"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Selected / Hired</div>
                            <div class="stat-val text-success"><?= $totalHired ?></div>
                            <small class="text-muted">Offers confirmed</small>
                        </div>
                        <div class="stat-icon-wrapper bg-success-subtle text-success">
                            <i class="fa-solid fa-trophy"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Recent Applicants -->
                <div class="col-lg-8">
                    <div class="portal-card">
                        <div class="card-header-clean">
                            <h6 class="fw-bold font-heading mb-0">Recent Candidate Applications</h6>
                            <a href="<?= BASE_URL ?>/recruiter/applications.php" class="small fw-semibold text-primary">View All ATS</a>
                        </div>
                        <?php if (empty($recentApplicants)): ?>
                            <div class="p-5 text-center text-muted">
                                <i class="fa-solid fa-inbox fs-2 mb-2"></i>
                                <p class="small mb-0">No applications received yet for your active postings.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-custom">
                                    <thead>
                                        <tr>
                                            <th>Candidate</th>
                                            <th>Applied For</th>
                                            <th>CGPA</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentApplicants as $ap): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= e($ap['full_name']) ?></div>
                                                    <small class="text-muted"><?= e($ap['roll_number']) ?> • <?= e($ap['department']) ?></small>
                                                </td>
                                                <td>
                                                    <span class="small fw-semibold"><?= e($ap['job_title']) ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border"><?= number_format($ap['cgpa'], 2) ?></span>
                                                </td>
                                                <td>
                                                    <?= status_badge($ap['status']) ?>
                                                </td>
                                                <td>
                                                    <a href="<?= BASE_URL ?>/recruiter/candidate-detail.php?id=<?= $ap['student_id'] ?>&app_id=<?= $ap['id'] ?>" class="btn btn-outline-primary btn-sm px-2.5" title="Review Dossier">
                                                        <i class="fa-solid fa-id-card"></i>
                                                    </a>
                                                    <?php if (!empty($ap['resume_path'])): ?>
                                                        <a href="<?= UPLOAD_URL ?>/<?= e($ap['resume_path']) ?>" target="_blank" class="btn btn-light btn-sm text-danger" title="Download Resume">
                                                            <i class="fa-solid fa-file-pdf"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Pipeline Breakdown Chart -->
                <div class="col-lg-4">
                    <div class="portal-card p-4 h-100 d-flex flex-column">
                        <h6 class="fw-bold font-heading mb-3">Applicant Pipeline Funnel</h6>
                        <div class="flex-grow-1" style="min-height: 240px; position: relative;">
                            <canvas id="recruiterPipelineChart"></canvas>
                        </div>
                        <div class="mt-3 pt-3 border-top text-center">
                            <a href="<?= BASE_URL ?>/recruiter/applications.php" class="small fw-bold text-primary">
                                Manage Candidate ATS Pipeline <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
