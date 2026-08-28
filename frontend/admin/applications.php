<?php
/**
 * Admin Master Application Oversight
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$db = get_db();

// Filter parameters
$jobId = (int)($_GET['job_id'] ?? 0);
$status = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$where = ["1=1"];
$params = [];

if ($jobId > 0) {
    $where[] = "a.job_id = ?";
    $params[] = $jobId;
}

if (!empty($status)) {
    $where[] = "a.status = ?";
    $params[] = $status;
}

if (!empty($search)) {
    $where[] = "(s.full_name LIKE ? OR s.roll_number LIKE ? OR c.company_name LIKE ? OR j.title LIKE ?)";
    $s = "%{$search}%";
    $params[] = $s; $params[] = $s; $params[] = $s; $params[] = $s;
}

$whereSql = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT a.*, s.full_name, s.roll_number, s.department, s.cgpa, s.resume_path as student_resume,
           j.title as job_title, j.salary_display, c.company_name
    FROM applications a
    JOIN students s ON a.student_id = s.id
    JOIN jobs j ON a.job_id = j.id
    JOIN companies c ON a.company_id = c.id
    WHERE {$whereSql}
    ORDER BY a.applied_at DESC
");
$stmt->execute($params);
$applications = $stmt->fetchAll();

$isDashboard = true;
$activeTab = 'applications';
$pageTitle = 'Master Applications Directory';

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
                    <h5 class="fw-bold font-heading mb-0">Master Applications Directory</h5>
                    <small class="text-muted">Total Submissions: <?= count($applications) ?></small>
                </div>
            </div>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Filter Card -->
            <div class="portal-card p-4 mb-4">
                <form method="GET" action="" class="row g-3 align-items-end">
                    <div class="col-lg-5 col-md-5">
                        <label class="form-label small fw-semibold">Search Application</label>
                        <input type="text" class="form-control form-control-sm" name="q" value="<?= e($search) ?>" placeholder="Student name, roll #, company, role...">
                    </div>
                    <div class="col-lg-4 col-md-4">
                        <label class="form-label small fw-semibold">Application Status</label>
                        <select class="form-select form-select-sm" name="status">
                            <option value="">All Statuses</option>
                            <option value="Applied" <?= $status === 'Applied' ? 'selected' : '' ?>>Applied</option>
                            <option value="Under Review" <?= $status === 'Under Review' ? 'selected' : '' ?>>Under Review</option>
                            <option value="Shortlisted" <?= $status === 'Shortlisted' ? 'selected' : '' ?>>Shortlisted</option>
                            <option value="Interview" <?= $status === 'Interview' ? 'selected' : '' ?>>Interview</option>
                            <option value="Selected" <?= $status === 'Selected' ? 'selected' : '' ?>>Selected (Offered)</option>
                            <option value="Rejected" <?= $status === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Filter</button>
                        <a href="<?= BASE_URL ?>/admin/applications.php" class="btn btn-light btn-sm" title="Reset"><i class="fa-solid fa-arrow-rotate-left"></i></a>
                    </div>
                </form>
            </div>

            <!-- Applications Table -->
            <div class="portal-card">
                <div class="card-header-clean">
                    <h6 class="fw-bold font-heading mb-0">Submitted Applications</h6>
                    <div class="w-250px">
                        <input type="text" class="form-control form-control-sm" placeholder="Search table..." data-table-search="adminApplicationsTable">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-custom" id="adminApplicationsTable">
                        <thead>
                            <tr>
                                <th>Student Applicant</th>
                                <th>Company & Role</th>
                                <th>Department & CGPA</th>
                                <th>Applied Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($applications as $ap): ?>
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark"><?= e($ap['full_name']) ?></div>
                                        <small class="text-muted"><?= e($ap['roll_number']) ?></small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= e($ap['job_title']) ?></div>
                                        <small class="text-muted"><?= e($ap['company_name']) ?></small>
                                    </td>
                                    <td>
                                        <div class="small text-secondary"><?= e($ap['department']) ?></div>
                                        <span class="badge bg-light text-dark border">CGPA <?= number_format($ap['cgpa'], 2) ?></span>
                                    </td>
                                    <td>
                                        <span class="small text-muted"><?= format_date($ap['applied_at']) ?></span>
                                    </td>
                                    <td>
                                        <?= status_badge($ap['status']) ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <a href="<?= BASE_URL ?>/admin/student-detail.php?id=<?= $ap['student_id'] ?>" class="btn btn-outline-primary btn-sm px-2" title="View Dossier">
                                                <i class="fa-solid fa-id-badge"></i>
                                            </a>
                                            <?php $res = $ap['resume_path'] ?: $ap['student_resume']; ?>
                                            <?php if (!empty($res)): ?>
                                                <a href="<?= UPLOAD_URL ?>/<?= e($res) ?>" target="_blank" class="btn btn-light btn-sm text-danger" title="Download Resume">
                                                    <i class="fa-solid fa-file-pdf"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
