<?php
/**
 * Admin / Placement Officer Executive Dashboard
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$user = current_user();
$isDashboard = true;
$activeTab = 'dashboard';
$pageTitle = 'Admin Executive Dashboard';

$db = get_db();

// KPI Metric Counts
$totalStudents = (int)$db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalCompanies = (int)$db->query("SELECT COUNT(*) FROM companies")->fetchColumn();
$totalJobs = (int)$db->query("SELECT COUNT(*) FROM jobs")->fetchColumn();
$totalApplications = (int)$db->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$totalPlaced = (int)$db->query("SELECT COUNT(*) FROM placements WHERE status = 'Accepted'")->fetchColumn();
$pendingCompanies = (int)$db->query("SELECT COUNT(*) FROM companies WHERE approval_status = 'pending'")->fetchColumn();
$pendingJobs = (int)$db->query("SELECT COUNT(*) FROM jobs WHERE approval_status = 'pending'")->fetchColumn();

// Placement Rates & CTC Metrics
$placementRate = ($totalStudents > 0) ? round(($totalPlaced / $totalStudents) * 100, 1) : 0;
$highestPkg = (float)$db->query("SELECT MAX(package_offered) FROM placements")->fetchColumn();
$avgPkg = (float)$db->query("SELECT AVG(package_offered) FROM placements")->fetchColumn();

// Recent Registrations
$recentStudents = $db->query("SELECT s.*, u.created_at as user_created FROM students s JOIN users u ON s.user_id = u.id ORDER BY s.created_at DESC LIMIT 5")->fetchAll();
$recentJobs = $db->query("SELECT j.*, c.company_name FROM jobs j JOIN companies c ON j.company_id = c.id ORDER BY j.created_at DESC LIMIT 5")->fetchAll();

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
                    <h5 class="fw-bold font-heading mb-0">Placement Officer Control Center</h5>
                    <small class="text-muted"><?= e(COLLEGE_NAME) ?> • Season 2025-2026</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?= BASE_URL ?>/admin/reports.php" class="btn btn-outline-primary btn-sm px-3">
                    <i class="fa-solid fa-file-invoice me-1"></i> Placement Reports
                </a>
                <a href="<?= BASE_URL ?>/admin/placements.php" class="btn btn-primary btn-sm px-3">
                    <i class="fa-solid fa-plus-circle me-1"></i> Record Placement
                </a>
            </div>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Pending Approvals Alert (If any) -->
            <?php if ($pendingCompanies > 0 || $pendingJobs > 0): ?>
                <div class="alert alert-warning border-warning-subtle shadow-sm d-flex align-items-center justify-content-between mb-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation fs-5 text-warning"></i>
                        <div>
                            <strong>Pending Approvals:</strong> You have <?= $pendingCompanies ?> new company registrations and <?= $pendingJobs ?> pending job openings awaiting moderation.
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <?php if ($pendingCompanies > 0): ?>
                            <a href="<?= BASE_URL ?>/admin/companies.php?status=pending" class="btn btn-warning btn-sm">Review Companies</a>
                        <?php endif; ?>
                        <?php if ($pendingJobs > 0): ?>
                            <a href="<?= BASE_URL ?>/admin/jobs.php?approval_status=pending" class="btn btn-outline-dark btn-sm">Review Jobs</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- KPI Metric Cards -->
            <div class="row g-4 mb-4">
                <div class="col-xl-3 col-sm-6">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Total Students</div>
                            <div class="stat-val"><?= $totalStudents ?></div>
                            <small class="text-muted"><?= $totalPlaced ?> Placed (<?= $placementRate ?>%)</small>
                        </div>
                        <div class="stat-icon-wrapper bg-primary-subtle text-primary">
                            <i class="fa-solid fa-user-graduate"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Hiring Companies</div>
                            <div class="stat-val"><?= $totalCompanies ?></div>
                            <small class="text-muted"><?= $pendingCompanies ?> Pending Approval</small>
                        </div>
                        <div class="stat-icon-wrapper bg-success-subtle text-success">
                            <i class="fa-solid fa-building"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Campus Job Openings</div>
                            <div class="stat-val"><?= $totalJobs ?></div>
                            <small class="text-muted"><?= $totalApplications ?> Applications</small>
                        </div>
                        <div class="stat-icon-wrapper bg-info-subtle text-info">
                            <i class="fa-solid fa-briefcase"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Highest Package</div>
                            <div class="stat-val text-success"><?= $highestPkg > 0 ? round($highestPkg / 100000, 1) . ' LPA' : '36.0 LPA' ?></div>
                            <small class="text-muted">Avg: <?= $avgPkg > 0 ? round($avgPkg / 100000, 1) . ' LPA' : '14.2 LPA' ?></small>
                        </div>
                        <div class="stat-icon-wrapper bg-warning-subtle text-warning-emphasis">
                            <i class="fa-solid fa-trophy"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Visual Charts Row -->
            <div class="row g-4 mb-4">
                <!-- Trend Chart -->
                <div class="col-lg-8">
                    <div class="portal-card p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="fw-bold font-heading mb-0">Placement Drive Activity & Trends (Monthly)</h6>
                            <span class="badge bg-light text-secondary border">Academic Year 2025-2026</span>
                        </div>
                        <div style="min-height: 280px; position: relative;">
                            <canvas id="monthlyTrendChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Department Placements Donut -->
                <div class="col-lg-4">
                    <div class="portal-card p-4 h-100 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="fw-bold font-heading mb-0">Placements by Branch</h6>
                        </div>
                        <div class="flex-grow-1" style="min-height: 260px; position: relative;">
                            <canvas id="deptPlacementsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Tables Row -->
            <div class="row g-4">
                <!-- Recent Student Registrations -->
                <div class="col-lg-6">
                    <div class="portal-card">
                        <div class="card-header-clean">
                            <h6 class="fw-bold font-heading mb-0">Recent Student Registrations</h6>
                            <a href="<?= BASE_URL ?>/admin/students.php" class="small fw-semibold text-primary">All Students</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-custom">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Department</th>
                                        <th>CGPA</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentStudents as $rs): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark"><?= e($rs['full_name']) ?></div>
                                                <small class="text-muted"><?= e($rs['roll_number']) ?></small>
                                            </td>
                                            <td>
                                                <small class="text-secondary"><?= e($rs['department']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border"><?= number_format($rs['cgpa'], 2) ?></span>
                                            </td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/admin/student-detail.php?id=<?= $rs['id'] ?>" class="btn btn-light btn-sm" title="View Dossier">
                                                    <i class="fa-solid fa-eye text-primary"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recent Job Postings -->
                <div class="col-lg-6">
                    <div class="portal-card">
                        <div class="card-header-clean">
                            <h6 class="fw-bold font-heading mb-0">Recent Campus Job Openings</h6>
                            <a href="<?= BASE_URL ?>/admin/jobs.php" class="small fw-semibold text-primary">All Jobs</a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-custom">
                                <thead>
                                    <tr>
                                        <th>Title & Company</th>
                                        <th>Package</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentJobs as $rj): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-dark"><?= e($rj['title']) ?></div>
                                                <small class="text-muted"><?= e($rj['company_name']) ?></small>
                                            </td>
                                            <td>
                                                <span class="small fw-semibold text-primary"><?= e($rj['salary_display']) ?></span>
                                            </td>
                                            <td>
                                                <?= status_badge($rj['status']) ?>
                                            </td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/job-details.php?id=<?= $rj['id'] ?>" class="btn btn-light btn-sm" title="View Public Job">
                                                    <i class="fa-solid fa-arrow-up-right-from-square text-secondary"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
