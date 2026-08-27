<?php
/**
 * Admin Student Management & CSV Export
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$db = get_db();

// Handle CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $stmtExp = $db->query("
        SELECT s.id, s.full_name, s.roll_number, u.email, s.phone, s.department, s.course, s.current_semester, s.cgpa, s.graduation_year, s.placement_status, u.status as account_status, s.created_at
        FROM students s
        JOIN users u ON s.user_id = u.id
        ORDER BY s.roll_number ASC
    ");
    $rows = $stmtExp->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Students_Directory_' . date('Ymd_His') . '.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Full Name', 'Roll Number', 'Email', 'Phone', 'Department', 'Course', 'Semester', 'CGPA', 'Grad Year', 'Placement Status', 'Account Status', 'Registered Date']);

    foreach ($rows as $row) {
        fputcsv($output, [
            $row['id'],
            $row['full_name'],
            $row['roll_number'],
            $row['email'],
            $row['phone'],
            $row['department'],
            $row['course'],
            $row['current_semester'],
            $row['cgpa'],
            $row['graduation_year'],
            $row['placement_status'],
            $row['account_status'],
            $row['created_at']
        ]);
    }
    fclose($output);
    exit;
}

// Handle Account Actions (Suspend, Activate, Delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $targetStudentId = (int)$_GET['id'];
    $act = $_GET['action'];

    $stmtUser = $db->prepare("SELECT user_id, full_name FROM students WHERE id = ?");
    $stmtUser->execute([$targetStudentId]);
    $st = $stmtUser->fetch();

    if ($st) {
        $userId = (int)$st['user_id'];
        if ($act === 'toggle_status') {
            $currStatus = $db->query("SELECT status FROM users WHERE id = {$userId}")->fetchColumn();
            $newStatus = ($currStatus === 'active') ? 'suspended' : 'active';
            $db->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$newStatus, $userId]);
            set_flash_message('success', "Student account status updated to '{$newStatus}'.");
        } elseif ($act === 'delete') {
            $db->prepare("DELETE FROM users WHERE id = ?")->execute([$userId]);
            set_flash_message('success', "Student '{$st['full_name']}' deleted successfully.");
        }
    }
    header('Location: ' . BASE_URL . '/admin/students.php');
    exit;
}

$isDashboard = true;
$activeTab = 'students';
$pageTitle = 'Manage Students';

// Filter parameters
$search = trim($_GET['q'] ?? '');
$department = trim($_GET['department'] ?? '');
$minCgpa = (float)($_GET['min_cgpa'] ?? 0);
$placementStatus = trim($_GET['placement_status'] ?? '');

$where = ["1=1"];
$params = [];

if (!empty($search)) {
    $where[] = "(s.full_name LIKE ? OR s.roll_number LIKE ? OR u.email LIKE ?)";
    $s = "%{$search}%";
    $params[] = $s; $params[] = $s; $params[] = $s;
}

if (!empty($department)) {
    $where[] = "s.department = ?";
    $params[] = $department;
}

if ($minCgpa > 0) {
    $where[] = "s.cgpa >= ?";
    $params[] = $minCgpa;
}

if (!empty($placementStatus)) {
    $where[] = "s.placement_status = ?";
    $params[] = $placementStatus;
}

$whereSql = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT s.*, u.email, u.status as account_status,
           (SELECT COUNT(*) FROM applications WHERE student_id = s.id) as applications_count
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE {$whereSql}
    ORDER BY s.roll_number ASC
");
$stmt->execute($params);
$students = $stmt->fetchAll();

$departments = $db->query("SELECT DISTINCT department FROM students WHERE department IS NOT NULL AND department != ''")->fetchAll(PDO::FETCH_COLUMN);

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
                    <h5 class="fw-bold font-heading mb-0">Student Administration</h5>
                    <small class="text-muted">Total Enrolled: <?= count($students) ?> Students</small>
                </div>
            </div>
            <a href="?export=csv" class="btn btn-success btn-sm px-3">
                <i class="fa-solid fa-file-csv me-1"></i> Export Students to CSV
            </a>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Filter Card -->
            <div class="portal-card p-4 mb-4">
                <form method="GET" action="" class="row g-3 align-items-end">
                    <div class="col-lg-3 col-md-6">
                        <label class="form-label small fw-semibold">Search Keywords</label>
                        <input type="text" class="form-control form-control-sm" name="q" value="<?= e($search) ?>" placeholder="Name, roll #, email...">
                    </div>
                    <div class="col-lg-3 col-md-3 col-6">
                        <label class="form-label small fw-semibold">Department</label>
                        <select class="form-select form-select-sm" name="department">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= e($dept) ?>" <?= ($department === $dept) ? 'selected' : '' ?>><?= e($dept) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-3 col-6">
                        <label class="form-label small fw-semibold">Min. CGPA</label>
                        <input type="number" step="0.1" class="form-control form-control-sm" name="min_cgpa" value="<?= $minCgpa > 0 ? $minCgpa : '' ?>" placeholder="e.g. 7.5">
                    </div>
                    <div class="col-lg-2 col-md-4 col-6">
                        <label class="form-label small fw-semibold">Placement</label>
                        <select class="form-select form-select-sm" name="placement_status">
                            <option value="">All Statuses</option>
                            <option value="Placed" <?= ($placementStatus === 'Placed') ? 'selected' : '' ?>>Placed</option>
                            <option value="Unplaced" <?= ($placementStatus === 'Unplaced') ? 'selected' : '' ?>>Unplaced</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Filter</button>
                        <a href="<?= BASE_URL ?>/admin/students.php" class="btn btn-light btn-sm" title="Reset"><i class="fa-solid fa-arrow-rotate-left"></i></a>
                    </div>
                </form>
            </div>

            <!-- Students Table -->
            <div class="portal-card">
                <div class="card-header-clean">
                    <h6 class="fw-bold font-heading mb-0">Student Directory</h6>
                    <div class="w-250px">
                        <input type="text" class="form-control form-control-sm" placeholder="Search table..." data-table-search="adminStudentsTable">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-custom" id="adminStudentsTable">
                        <thead>
                            <tr>
                                <th>Roll Number</th>
                                <th>Student Name</th>
                                <th>Department</th>
                                <th>CGPA</th>
                                <th>Applications</th>
                                <th>Placement</th>
                                <th>Account</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $st): ?>
                                <tr>
                                    <td>
                                        <span class="fw-bold font-monospace small"><?= e($st['roll_number']) ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= e($st['full_name']) ?></div>
                                        <small class="text-muted"><?= e($st['email']) ?></small>
                                    </td>
                                    <td>
                                        <span class="small text-secondary"><?= e($st['department']) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border"><?= number_format($st['cgpa'], 2) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= $st['applications_count'] ?> Applied</span>
                                    </td>
                                    <td>
                                        <?= status_badge($st['placement_status']) ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= ($st['account_status'] === 'active') ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> border">
                                            <?= ucfirst($st['account_status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <a href="<?= BASE_URL ?>/admin/student-detail.php?id=<?= $st['id'] ?>" class="btn btn-outline-primary btn-sm px-2" title="View Full Dossier">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            <?php if (!empty($st['resume_path'])): ?>
                                                <a href="<?= UPLOAD_URL ?>/<?= e($st['resume_path']) ?>" target="_blank" class="btn btn-light btn-sm text-danger" title="Download Resume">
                                                    <i class="fa-solid fa-file-pdf"></i>
                                                </a>
                                            <?php endif; ?>
                                            <a href="?action=toggle_status&id=<?= $st['id'] ?>" class="btn btn-light btn-sm" title="<?= ($st['account_status'] === 'active') ? 'Suspend Account' : 'Activate Account' ?>">
                                                <i class="fa-solid <?= ($st['account_status'] === 'active') ? 'fa-user-slash text-warning' : 'fa-user-check text-success' ?>"></i>
                                            </a>
                                            <a href="?action=delete&id=<?= $st['id'] ?>" class="btn btn-light btn-sm text-danger" title="Delete Student" data-confirm="Are you sure you want to permanently delete this student account?">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </a>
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
