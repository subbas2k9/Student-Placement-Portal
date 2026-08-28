<?php
/**
 * Admin Company Approvals & Management
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$db = get_db();

// Handle Actions (Approve, Reject, Delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $companyId = (int)$_GET['id'];
    $act = $_GET['action'];

    $stmtC = $db->prepare("SELECT c.*, u.id as user_id FROM companies c JOIN users u ON c.user_id = u.id WHERE c.id = ?");
    $stmtC->execute([$companyId]);
    $comp = $stmtC->fetch();

    if ($comp) {
        if ($act === 'approve') {
            $db->prepare("UPDATE companies SET approval_status = 'approved' WHERE id = ?")->execute([$companyId]);
            $db->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$comp['user_id']]);
            send_notification($comp['user_id'], '✅ Company Account Approved', 'Your employer account has been approved by the placement cell. You can now post campus drives.', 'success', 'recruiter/create-job.php');
            set_flash_message('success', "Company '{$comp['company_name']}' approved successfully.");
        } elseif ($act === 'reject') {
            $db->prepare("UPDATE companies SET approval_status = 'rejected' WHERE id = ?")->execute([$companyId]);
            $db->prepare("UPDATE users SET status = 'rejected' WHERE id = ?")->execute([$comp['user_id']]);
            send_notification($comp['user_id'], '❌ Company Account Status', 'Your employer registration was rejected by the placement administration.', 'danger');
            set_flash_message('success', "Company '{$comp['company_name']}' marked as rejected.");
        } elseif ($act === 'delete') {
            $db->prepare("DELETE FROM users WHERE id = ?")->execute([$comp['user_id']]);
            set_flash_message('success', "Company '{$comp['company_name']}' deleted.");
        }
    }
    header('Location: ' . BASE_URL . '/admin/companies.php');
    exit;
}

$isDashboard = true;
$activeTab = 'companies';
$pageTitle = 'Manage Companies & Approvals';

$filterStatus = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($filterStatus)) {
    $where[] = "c.approval_status = ?";
    $params[] = $filterStatus;
}

if (!empty($search)) {
    $where[] = "(c.company_name LIKE ? OR c.industry LIKE ? OR c.hr_name LIKE ?)";
    $s = "%{$search}%";
    $params[] = $s; $params[] = $s; $params[] = $s;
}

$whereSql = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT c.*, u.email, u.status as user_account_status,
           (SELECT COUNT(*) FROM jobs WHERE company_id = c.id) as jobs_count
    FROM companies c
    JOIN users u ON c.user_id = u.id
    WHERE {$whereSql}
    ORDER BY c.created_at DESC
");
$stmt->execute($params);
$companies = $stmt->fetchAll();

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
                    <h5 class="fw-bold font-heading mb-0">Hiring Partner Directory & Approvals</h5>
                    <small class="text-muted">Total Registered Employers: <?= count($companies) ?></small>
                </div>
            </div>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Status Filter Pills -->
            <div class="d-flex flex-wrap gap-2 mb-4">
                <a href="<?= BASE_URL ?>/admin/companies.php" class="btn btn-sm <?= empty($filterStatus) ? 'btn-primary' : 'btn-light border' ?>">
                    All Companies
                </a>
                <a href="?status=pending" class="btn btn-sm <?= $filterStatus === 'pending' ? 'btn-primary' : 'btn-light border' ?>">
                    Pending Approvals
                </a>
                <a href="?status=approved" class="btn btn-sm <?= $filterStatus === 'approved' ? 'btn-primary' : 'btn-light border' ?>">
                    Approved Partners
                </a>
                <a href="?status=rejected" class="btn btn-sm <?= $filterStatus === 'rejected' ? 'btn-primary' : 'btn-light border' ?>">
                    Rejected
                </a>
            </div>

            <!-- Companies Table -->
            <div class="portal-card">
                <div class="card-header-clean">
                    <h6 class="fw-bold font-heading mb-0">Registered Employers</h6>
                    <div class="w-250px">
                        <input type="text" class="form-control form-control-sm" placeholder="Search companies..." data-table-search="adminCompaniesTable">
                    </div>
                </div>

                <?php if (empty($companies)): ?>
                    <div class="p-5 text-center text-muted">
                        <i class="fa-solid fa-building-circle-xmark fs-1 mb-3"></i>
                        <h5 class="fw-bold font-heading">No Companies Found</h5>
                        <p class="small mb-0">No employer accounts match your selected filter.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom" id="adminCompaniesTable">
                            <thead>
                                <tr>
                                    <th>Company Name</th>
                                    <th>HR Contact</th>
                                    <th>Industry & Location</th>
                                    <th>Jobs Posted</th>
                                    <th>Approval Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($companies as $cp): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-2 bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold font-heading" style="width:36px;height:36px;font-size:0.95rem;">
                                                    <?= strtoupper(substr($cp['company_name'], 0, 2)) ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark"><?= e($cp['company_name']) ?></div>
                                                    <small class="text-muted"><?= e($cp['email']) ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold"><?= e($cp['hr_name']) ?></div>
                                            <small class="text-muted"><?= e($cp['hr_designation']) ?></small>
                                        </td>
                                        <td>
                                            <div class="small text-secondary"><?= e($cp['industry']) ?></div>
                                            <small class="text-muted"><?= e($cp['location']) ?></small>
                                        </td>
                                        <td>
                                            <a href="<?= BASE_URL ?>/admin/jobs.php?company_id=<?= $cp['id'] ?>" class="badge bg-light text-dark border text-decoration-none">
                                                <?= $cp['jobs_count'] ?> Openings
                                            </a>
                                        </td>
                                        <td>
                                            <?= status_badge($cp['approval_status']) ?>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1">
                                                <?php if ($cp['approval_status'] === 'pending'): ?>
                                                    <a href="?action=approve&id=<?= $cp['id'] ?>" class="btn btn-success btn-sm px-2.5" title="Approve Registration">
                                                        <i class="fa-solid fa-check"></i> Approve
                                                    </a>
                                                    <a href="?action=reject&id=<?= $cp['id'] ?>" class="btn btn-outline-danger btn-sm px-2.5" title="Reject Registration">
                                                        <i class="fa-solid fa-xmark"></i> Reject
                                                    </a>
                                                <?php elseif ($cp['approval_status'] === 'approved'): ?>
                                                    <a href="?action=reject&id=<?= $cp['id'] ?>" class="btn btn-light btn-sm text-warning" title="Suspend / Reject">
                                                        <i class="fa-solid fa-ban"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="?action=approve&id=<?= $cp['id'] ?>" class="btn btn-light btn-sm text-success" title="Re-approve">
                                                        <i class="fa-solid fa-rotate-left"></i>
                                                    </a>
                                                <?php endif; ?>

                                                <a href="?action=delete&id=<?= $cp['id'] ?>" class="btn btn-light btn-sm text-danger" title="Delete Company" data-confirm="Are you sure you want to permanently delete this company and all its posted jobs?">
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
