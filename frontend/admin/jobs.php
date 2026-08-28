<?php
/**
 * Admin Job Moderation & Management
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$db = get_db();

// Handle Actions (Approve, Reject, Toggle Feature, Delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $jobId = (int)$_GET['id'];
    $act = $_GET['action'];

    if ($act === 'approve') {
        $db->prepare("UPDATE jobs SET approval_status = 'approved', status = 'active' WHERE id = ?")->execute([$jobId]);
        set_flash_message('success', 'Job opening approved and published to students.');
    } elseif ($act === 'reject') {
        $db->prepare("UPDATE jobs SET approval_status = 'rejected', status = 'closed' WHERE id = ?")->execute([$jobId]);
        set_flash_message('success', 'Job opening marked as rejected.');
    } elseif ($act === 'toggle_feature') {
        $curr = $db->query("SELECT is_featured FROM jobs WHERE id = {$jobId}")->fetchColumn();
        $newVal = $curr ? 0 : 1;
        $db->prepare("UPDATE jobs SET is_featured = ? WHERE id = ?")->execute([$newVal, $jobId]);
        set_flash_message('success', 'Job featured status updated.');
    } elseif ($act === 'delete') {
        $db->prepare("DELETE FROM jobs WHERE id = ?")->execute([$jobId]);
        set_flash_message('success', 'Job opening deleted.');
    }
    header('Location: ' . BASE_URL . '/admin/jobs.php');
    exit;
}

$isDashboard = true;
$activeTab = 'jobs';
$pageTitle = 'Manage Job Postings';

$filterStatus = $_GET['approval_status'] ?? '';
$search = trim($_GET['q'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($filterStatus)) {
    $where[] = "j.approval_status = ?";
    $params[] = $filterStatus;
}

if (!empty($search)) {
    $where[] = "(j.title LIKE ? OR c.company_name LIKE ? OR j.skills_required LIKE ?)";
    $s = "%{$search}%";
    $params[] = $s; $params[] = $s; $params[] = $s;
}

$whereSql = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT j.*, c.company_name, c.logo_path,
           (SELECT COUNT(*) FROM applications WHERE job_id = j.id) as applications_count
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    WHERE {$whereSql}
    ORDER BY j.created_at DESC
");
$stmt->execute($params);
$jobs = $stmt->fetchAll();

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
                    <h5 class="fw-bold font-heading mb-0">Campus Job Moderation</h5>
                    <small class="text-muted">Total Openings: <?= count($jobs) ?></small>
                </div>
            </div>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Status Filter Pills -->
            <div class="d-flex flex-wrap gap-2 mb-4">
                <a href="<?= BASE_URL ?>/admin/jobs.php" class="btn btn-sm <?= empty($filterStatus) ? 'btn-primary' : 'btn-light border' ?>">
                    All Job Postings
                </a>
                <a href="?approval_status=pending" class="btn btn-sm <?= $filterStatus === 'pending' ? 'btn-primary' : 'btn-light border' ?>">
                    Pending Approvals
                </a>
                <a href="?approval_status=approved" class="btn btn-sm <?= $filterStatus === 'approved' ? 'btn-primary' : 'btn-light border' ?>">
                    Approved & Active
                </a>
                <a href="?approval_status=rejected" class="btn btn-sm <?= $filterStatus === 'rejected' ? 'btn-primary' : 'btn-light border' ?>">
                    Rejected
                </a>
            </div>

            <!-- Jobs Table -->
            <div class="portal-card">
                <div class="card-header-clean">
                    <h6 class="fw-bold font-heading mb-0">Job Openings Directory</h6>
                    <div class="w-250px">
                        <input type="text" class="form-control form-control-sm" placeholder="Search jobs..." data-table-search="adminJobsTable">
                    </div>
                </div>

                <?php if (empty($jobs)): ?>
                    <div class="p-5 text-center text-muted">
                        <i class="fa-solid fa-briefcase fs-1 mb-3"></i>
                        <h5 class="fw-bold font-heading">No Job Postings Found</h5>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom" id="adminJobsTable">
                            <thead>
                                <tr>
                                    <th>Role Title</th>
                                    <th>Company</th>
                                    <th>Package</th>
                                    <th>Cutoff CGPA</th>
                                    <th>Applicants</th>
                                    <th>Approval</th>
                                    <th>Featured</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jobs as $jb): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark">
                                                <a href="<?= BASE_URL ?>/job-details.php?id=<?= $jb['id'] ?>" target="_blank" class="text-dark hover-primary">
                                                    <?= e($jb['title']) ?>
                                                </a>
                                            </div>
                                            <small class="text-muted"><?= e($jb['job_type']) ?> • <?= e($jb['work_mode']) ?></small>
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-dark"><?= e($jb['company_name']) ?></span>
                                        </td>
                                        <td>
                                            <span class="small fw-bold text-primary"><?= e($jb['salary_display']) ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?= number_format($jb['min_cgpa'], 2) ?></span>
                                        </td>
                                        <td>
                                            <a href="<?= BASE_URL ?>/admin/applications.php?job_id=<?= $jb['id'] ?>" class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none">
                                                <?= $jb['applications_count'] ?> Applicants
                                            </a>
                                        </td>
                                        <td>
                                            <?= status_badge($jb['approval_status']) ?>
                                        </td>
                                        <td>
                                            <a href="?action=toggle_feature&id=<?= $jb['id'] ?>" class="btn btn-sm <?= $jb['is_featured'] ? 'btn-warning' : 'btn-light border' ?> py-0 px-2" title="Toggle Homepage Feature">
                                                <i class="fa-solid fa-star"></i>
                                            </a>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1">
                                                <?php if ($jb['approval_status'] === 'pending'): ?>
                                                    <a href="?action=approve&id=<?= $jb['id'] ?>" class="btn btn-success btn-sm px-2" title="Approve Job">
                                                        <i class="fa-solid fa-check"></i>
                                                    </a>
                                                    <a href="?action=reject&id=<?= $jb['id'] ?>" class="btn btn-outline-danger btn-sm px-2" title="Reject Job">
                                                        <i class="fa-solid fa-ban"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <a href="<?= BASE_URL ?>/job-details.php?id=<?= $jb['id'] ?>" target="_blank" class="btn btn-light btn-sm" title="View Public Page">
                                                    <i class="fa-solid fa-arrow-up-right-from-square text-secondary"></i>
                                                </a>
                                                <a href="?action=delete&id=<?= $jb['id'] ?>" class="btn btn-light btn-sm text-danger" title="Delete Job" data-confirm="Are you sure you want to delete this job posting?">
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
