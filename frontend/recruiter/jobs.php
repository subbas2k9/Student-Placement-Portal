<?php
/**
 * Recruiter Job Listings Management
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
$activeTab = 'jobs';
$pageTitle = 'Manage Job Postings';

$db = get_db();

// Handle Status Toggle / Delete
if (isset($_GET['action']) && isset($_GET['id'])) {
    $jobId = (int)$_GET['id'];
    $act = $_GET['action'];

    if ($act === 'toggle_status') {
        $stmtStatus = $db->prepare("SELECT status FROM jobs WHERE id = ? AND company_id = ?");
        $stmtStatus->execute([$jobId, $companyId]);
        $current = $stmtStatus->fetchColumn();
        if ($current) {
            $newStatus = ($current === 'active') ? 'closed' : 'active';
            $stmtUp = $db->prepare("UPDATE jobs SET status = ? WHERE id = ? AND company_id = ?");
            $stmtUp->execute([$newStatus, $jobId, $companyId]);
            set_flash_message('success', "Job status updated to '{$newStatus}'.");
        }
    } elseif ($act === 'delete') {
        $stmtDel = $db->prepare("DELETE FROM jobs WHERE id = ? AND company_id = ?");
        $stmtDel->execute([$jobId, $companyId]);
        set_flash_message('success', 'Job posting deleted successfully.');
    }
    header('Location: ' . BASE_URL . '/recruiter/jobs.php');
    exit;
}

// Fetch all jobs posted by company
$stmt = $db->prepare("
    SELECT j.*, COUNT(a.id) as applicants_count
    FROM jobs j
    LEFT JOIN applications a ON j.id = a.job_id
    WHERE j.company_id = ?
    GROUP BY j.id
    ORDER BY j.created_at DESC
");
$stmt->execute([$companyId]);
$companyJobs = $stmt->fetchAll();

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
                    <h5 class="fw-bold font-heading mb-0">Manage Job Postings</h5>
                    <small class="text-muted">Total Posted: <?= count($companyJobs) ?></small>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/recruiter/create-job.php" class="btn btn-primary btn-sm px-3 shadow-sm">
                <i class="fa-solid fa-plus-circle me-1"></i> Post New Job
            </a>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <div class="portal-card">
                <div class="card-header-clean">
                    <h6 class="fw-bold font-heading mb-0">Your Campus Job Openings</h6>
                    <div class="w-250px">
                        <input type="text" class="form-control form-control-sm" placeholder="Filter jobs table..." data-table-search="recruiterJobsTable">
                    </div>
                </div>

                <?php if (empty($companyJobs)): ?>
                    <div class="p-5 text-center text-muted">
                        <i class="fa-solid fa-briefcase fs-1 mb-3"></i>
                        <h5 class="fw-bold font-heading">No Job Postings Found</h5>
                        <p class="small mb-3">You haven't posted any job openings yet.</p>
                        <a href="<?= BASE_URL ?>/recruiter/create-job.php" class="btn btn-primary btn-sm">Post First Job</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom" id="recruiterJobsTable">
                            <thead>
                                <tr>
                                    <th>Job Title</th>
                                    <th>Type / Mode</th>
                                    <th>Package</th>
                                    <th>Applicants</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($companyJobs as $jb): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?= e($jb['title']) ?></div>
                                            <small class="text-muted">Min CGPA: <?= number_format($jb['min_cgpa'], 2) ?> • <?= $jb['openings_count'] ?> Openings</small>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                <?= job_type_badge($jb['job_type']) ?>
                                                <small class="text-muted"><?= e($jb['work_mode']) ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-primary"><?= e($jb['salary_display']) ?></span>
                                        </td>
                                        <td>
                                            <a href="<?= BASE_URL ?>/recruiter/applications.php?job_id=<?= $jb['id'] ?>" class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1.5 text-decoration-none">
                                                <i class="fa-solid fa-users me-1"></i> <?= $jb['applicants_count'] ?> Candidates
                                            </a>
                                        </td>
                                        <td>
                                            <span class="small <?= (strtotime($jb['deadline']) < time()) ? 'text-danger fw-bold' : 'text-muted' ?>">
                                                <?= format_date($jb['deadline']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?= status_badge($jb['status']) ?>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1">
                                                <a href="<?= BASE_URL ?>/recruiter/applications.php?job_id=<?= $jb['id'] ?>" class="btn btn-light btn-sm" title="View Applicants">
                                                    <i class="fa-solid fa-users text-primary"></i>
                                                </a>
                                                <a href="<?= BASE_URL ?>/recruiter/edit-job.php?id=<?= $jb['id'] ?>" class="btn btn-light btn-sm" title="Edit Opening">
                                                    <i class="fa-solid fa-pen-to-square text-secondary"></i>
                                                </a>
                                                <a href="?action=toggle_status&id=<?= $jb['id'] ?>" class="btn btn-light btn-sm" title="<?= ($jb['status'] === 'active') ? 'Close Job' : 'Reactivate Job' ?>">
                                                    <i class="fa-solid <?= ($jb['status'] === 'active') ? 'fa-pause text-warning' : 'fa-play text-success' ?>"></i>
                                                </a>
                                                <a href="?action=delete&id=<?= $jb['id'] ?>" class="btn btn-light btn-sm text-danger" title="Delete Job" data-confirm="Are you sure you want to delete this job posting? All attached candidate applications will also be deleted.">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
