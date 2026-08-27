<?php
/**
 * Talent Search Directory for Recruiters
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('recruiter');

$user = current_user();
$company = $user['company'];
$isDashboard = true;
$activeTab = 'candidates';
$pageTitle = 'Search Campus Talent';

$db = get_db();

// Filter parameters
$search = trim($_GET['q'] ?? '');
$department = trim($_GET['department'] ?? '');
$minCgpa = (float)($_GET['min_cgpa'] ?? 0);
$placementStatus = trim($_GET['placement_status'] ?? '');

$where = ["u.status = 'active'"];
$params = [];

if (!empty($search)) {
    $where[] = "(s.full_name LIKE ? OR s.roll_number LIKE ? OR s.bio LIKE ?)";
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
    SELECT s.*, u.email,
           (SELECT COUNT(*) FROM student_skills WHERE student_id = s.id) as skills_count,
           (SELECT COUNT(*) FROM projects WHERE student_id = s.id) as projects_count
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE {$whereSql}
    ORDER BY s.cgpa DESC, s.full_name ASC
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
                    <h5 class="fw-bold font-heading mb-0">Search Student Talent Directory</h5>
                    <small class="text-muted">Total Available Students: <?= count($students) ?></small>
                </div>
            </div>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Filter Card -->
            <div class="portal-card p-4 mb-4">
                <form method="GET" action="" class="row g-3 align-items-end">
                    <div class="col-lg-4 col-md-4">
                        <label class="form-label small fw-semibold">Search by Name / Roll Number</label>
                        <input type="text" class="form-control form-control-sm" name="q" value="<?= e($search) ?>" placeholder="Student name, roll #...">
                    </div>
                    <div class="col-lg-3 col-md-3 col-6">
                        <label class="form-label small fw-semibold">Engineering Department</label>
                        <select class="form-select form-select-sm" name="department">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= e($dept) ?>" <?= ($department === $dept) ? 'selected' : '' ?>><?= e($dept) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-2 col-6">
                        <label class="form-label small fw-semibold">Minimum CGPA</label>
                        <input type="number" step="0.1" min="0" max="10" class="form-control form-control-sm" name="min_cgpa" value="<?= $minCgpa > 0 ? $minCgpa : '' ?>" placeholder="e.g. 7.5">
                    </div>
                    <div class="col-lg-3 col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Filter Talent</button>
                        <a href="<?= BASE_URL ?>/recruiter/candidates.php" class="btn btn-light btn-sm" title="Reset"><i class="fa-solid fa-arrow-rotate-left"></i></a>
                    </div>
                </form>
            </div>

            <!-- Student Directory Grid -->
            <div class="row g-4">
                <?php if (empty($students)): ?>
                    <div class="col-12">
                        <div class="portal-card p-5 text-center text-muted">
                            <i class="fa-solid fa-user-slash fs-1 mb-3"></i>
                            <h5 class="fw-bold font-heading">No Students Match Criteria</h5>
                            <p class="small">Try expanding your CGPA or department filters.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($students as $st): ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="portal-card p-4 h-100 d-flex flex-column">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center font-heading fw-bold" style="width:48px;height:48px;font-size:1.2rem;">
                                            <?= strtoupper(substr($st['full_name'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark font-heading"><?= e($st['full_name']) ?></h6>
                                            <small class="text-muted"><?= e($st['roll_number']) ?></small>
                                        </div>
                                    </div>
                                    <span class="badge bg-light text-dark border font-heading">
                                        CGPA <?= number_format($st['cgpa'], 2) ?>
                                    </span>
                                </div>

                                <div class="small text-secondary mb-2">
                                    <i class="fa-solid fa-graduation-cap text-primary me-1"></i> <?= e($st['department']) ?>
                                </div>

                                <p class="text-muted small line-clamp-2 mb-3">
                                    <?= e($st['bio'] ?? 'Dedicated engineering student actively participating in campus recruitment drives.') ?>
                                </p>

                                <div class="d-flex gap-3 small text-muted mb-3">
                                    <span><i class="fa-solid fa-code text-primary me-1"></i> <?= $st['skills_count'] ?> Skills</span>
                                    <span><i class="fa-solid fa-diagram-project text-success me-1"></i> <?= $st['projects_count'] ?> Projects</span>
                                    <span><?= status_badge($st['placement_status']) ?></span>
                                </div>

                                <div class="mt-auto pt-3 border-top d-flex align-items-center justify-content-between">
                                    <a href="<?= BASE_URL ?>/recruiter/candidate-detail.php?id=<?= $st['id'] ?>" class="btn btn-outline-primary btn-sm w-100 fw-semibold">
                                        <i class="fa-solid fa-id-badge me-1"></i> View Dossier & Resume
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
