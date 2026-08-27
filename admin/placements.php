<?php
/**
 * Admin Official Placement Records & CSV Export
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$db = get_db();
$driver = Database::getDriver();

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $stmtExp = $db->query("
        SELECT p.id, s.full_name, s.roll_number, s.department, c.company_name, j.title as job_title, p.package_display, p.placement_date, p.academic_year, p.status, p.remarks
        FROM placements p
        JOIN students s ON p.student_id = s.id
        JOIN companies c ON p.company_id = c.id
        LEFT JOIN jobs j ON p.job_id = j.id
        ORDER BY p.placement_date DESC
    ");
    $rows = $stmtExp->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Campus_Placements_Report_' . date('Ymd_His') . '.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Placement ID', 'Student Name', 'Roll Number', 'Department', 'Company Name', 'Job Role', 'Offered Package (CTC)', 'Placement Date', 'Academic Year', 'Offer Status', 'Remarks']);

    foreach ($rows as $row) {
        fputcsv($output, [
            '#PLC-' . str_pad($row['id'], 5, '0', STR_PAD_LEFT),
            $row['full_name'],
            $row['roll_number'],
            $row['department'],
            $row['company_name'],
            $row['job_title'] ?? 'Software Engineer',
            $row['package_display'],
            $row['placement_date'],
            $row['academic_year'],
            $row['status'],
            $row['remarks']
        ]);
    }
    fclose($output);
    exit;
}

// Handle Add Manual Placement Record
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_placement'])) {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired. Please try again.');
    } else {
        $studentId = (int)$_POST['student_id'];
        $companyId = (int)$_POST['company_id'];
        $packageOffered = (float)($_POST['package_offered'] ?? 0);
        $packageDisplay = trim($_POST['package_display'] ?? '12.0 LPA');
        $placementDate = !empty($_POST['placement_date']) ? $_POST['placement_date'] : date('Y-m-d');
        $academicYear = trim($_POST['academic_year'] ?? '2025-2026');
        $status = $_POST['status'] ?? 'Accepted';
        $remarks = trim($_POST['remarks'] ?? '');

        if ($studentId <= 0 || $companyId <= 0 || empty($packageDisplay)) {
            set_flash_message('error', 'Please select both the Student and Company, and specify the package.');
        } else {
            $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";
            $stmtIns = $db->prepare("
                INSERT INTO placements (student_id, company_id, package_offered, package_display, placement_date, academic_year, status, remarks, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, {$timeSql})
            ");
            $stmtIns->execute([$studentId, $companyId, $packageOffered, $packageDisplay, $placementDate, $academicYear, $status, $remarks]);

            // Update student placement status
            $db->prepare("UPDATE students SET placement_status = 'Placed' WHERE id = ?")->execute([$studentId]);

            // Notify Student
            $stmtUser = $db->prepare("SELECT user_id, full_name FROM students WHERE id = ?");
            $stmtUser->execute([$studentId]);
            $stRow = $stmtUser->fetch();
            if ($stRow) {
                send_notification((int)$stRow['user_id'], '🎉 Official Placement Record Added', "Congratulations! Your placement offer of {$packageDisplay} has been officially recorded by the placement cell.", 'success', 'student/placement-status.php');
            }

            set_flash_message('success', "Placement record added successfully for {$stRow['full_name']}.");
        }
        header('Location: ' . BASE_URL . '/admin/placements.php');
        exit;
    }
}

// Handle Delete Placement
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $plcId = (int)$_GET['id'];
    $db->prepare("DELETE FROM placements WHERE id = ?")->execute([$plcId]);
    set_flash_message('success', 'Placement record deleted.');
    header('Location: ' . BASE_URL . '/admin/placements.php');
    exit;
}

$isDashboard = true;
$activeTab = 'placements';
$pageTitle = 'Manage Placement Records';

// Fetch all placements
$stmt = $db->query("
    SELECT p.*, s.full_name, s.roll_number, s.department, s.cgpa, c.company_name, j.title as job_title
    FROM placements p
    JOIN students s ON p.student_id = s.id
    JOIN companies c ON p.company_id = c.id
    LEFT JOIN jobs j ON p.job_id = j.id
    ORDER BY p.placement_date DESC
");
$placements = $stmt->fetchAll();

// Dropdown lists
$allStudents = $db->query("SELECT id, full_name, roll_number, department FROM students ORDER BY full_name ASC")->fetchAll();
$allCompanies = $db->query("SELECT id, company_name FROM companies WHERE approval_status = 'approved' ORDER BY company_name ASC")->fetchAll();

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
                    <h5 class="fw-bold font-heading mb-0">Official Placement Records</h5>
                    <small class="text-muted">Total Placed Offers: <?= count($placements) ?></small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="?export=csv" class="btn btn-outline-success btn-sm px-3">
                    <i class="fa-solid fa-file-csv me-1"></i> Export Placements (CSV)
                </a>
                <button type="button" class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#addPlacementModal">
                    <i class="fa-solid fa-plus-circle me-1"></i> Record New Placement
                </button>
            </div>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Placements Table -->
            <div class="portal-card">
                <div class="card-header-clean">
                    <h6 class="fw-bold font-heading mb-0">Placement Master Ledger</h6>
                    <div class="w-250px">
                        <input type="text" class="form-control form-control-sm" placeholder="Search placements..." data-table-search="adminPlacementsTable">
                    </div>
                </div>

                <?php if (empty($placements)): ?>
                    <div class="p-5 text-center text-muted">
                        <i class="fa-solid fa-trophy fs-1 mb-3"></i>
                        <h5 class="fw-bold font-heading">No Placement Records</h5>
                        <p class="small mb-3">Record candidate selections when offers are confirmed.</p>
                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPlacementModal">Record First Placement</button>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom" id="adminPlacementsTable">
                            <thead>
                                <tr>
                                    <th>Record ID</th>
                                    <th>Student Name</th>
                                    <th>Department</th>
                                    <th>Company</th>
                                    <th>Offered CTC</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($placements as $pl): ?>
                                    <tr>
                                        <td>
                                            <span class="font-monospace small fw-bold text-muted">#PLC-<?= str_pad($pl['id'], 4, '0', STR_PAD_LEFT) ?></span>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= e($pl['full_name']) ?></div>
                                            <small class="text-muted"><?= e($pl['roll_number']) ?></small>
                                        </td>
                                        <td>
                                            <span class="small text-secondary"><?= e($pl['department']) ?></span>
                                        </td>
                                        <td>
                                            <span class="fw-semibold text-dark"><?= e($pl['company_name']) ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 font-heading fw-bold">
                                                <?= e($pl['package_display']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="small text-muted"><?= format_date($pl['placement_date']) ?></span>
                                        </td>
                                        <td>
                                            <?= status_badge($pl['status']) ?>
                                        </td>
                                        <td>
                                            <a href="?action=delete&id=<?= $pl['id'] ?>" class="btn btn-light btn-sm text-danger" title="Delete Record" data-confirm="Are you sure you want to remove this placement record?">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </a>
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

<!-- ADD PLACEMENT MODAL -->
<div class="modal fade" id="addPlacementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="add_placement" value="1">

                <div class="modal-header border-bottom">
                    <h5 class="modal-title font-heading fw-bold">Record Campus Placement Selection</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Select Student *</label>
                        <select class="form-select" name="student_id" required>
                            <option value="">-- Choose Student --</option>
                            <?php foreach ($allStudents as $st): ?>
                                <option value="<?= $st['id'] ?>"><?= e($st['full_name']) ?> (<?= e($st['roll_number']) ?>) - <?= e($st['department']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Select Hiring Company *</label>
                        <select class="form-select" name="company_id" required>
                            <option value="">-- Choose Employer --</option>
                            <?php foreach ($allCompanies as $cp): ?>
                                <option value="<?= $cp['id'] ?>"><?= e($cp['company_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Package Display *</label>
                            <input type="text" class="form-control" name="package_display" placeholder="e.g. 18.5 LPA" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Package (Raw Value in ₹)</label>
                            <input type="number" class="form-control" name="package_offered" placeholder="1850000">
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Placement Date *</label>
                            <input type="date" class="form-control" name="placement_date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Academic Year</label>
                            <input type="text" class="form-control" name="academic_year" value="2025-2026">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Remarks / Notes</label>
                        <textarea class="form-control" name="remarks" rows="2" placeholder="e.g. Selected in Day-1 campus drive"></textarea>
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Placement Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
