<?php
/**
 * Visual Database Installer & Diagnostics Utility
 * Student Placement Portal
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Database Installer & System Diagnostics';
$action = $_POST['action'] ?? '';
$msg = '';
$msgType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'reseed') {
    try {
        $db = Database::getConnection();
        $sqlFile = __DIR__ . '/database/database.sql';
        if (Database::getDriver() === 'mysql' && file_exists($sqlFile)) {
            $db->exec(file_get_contents($sqlFile));
            $msg = 'MySQL Database schema re-imported and demo dataset seeded successfully!';
            $msgType = 'success';
        } else {
            // Delete sqlite file and re-init
            $sqliteFile = __DIR__ . '/database/placement_portal.sqlite';
            if (file_exists($sqliteFile)) {
                @unlink($sqliteFile);
            }
            // Trigger connection to recreate & seed
            $ref = new ReflectionClass('Database');
            $prop = $ref->getProperty('instance');
            $prop->setAccessible(true);
            $prop->setValue(null, null);
            Database::getConnection();
            $msg = 'SQLite Database rebuilt and demo dataset seeded successfully!';
            $msgType = 'success';
        }
    } catch (Exception $e) {
        $msg = 'Database rebuild error: ' . $e->getMessage();
        $msgType = 'danger';
    }
}

// Diagnostics
$phpVersion = PHP_VERSION;
$hasPdoMysql = extension_loaded('pdo_mysql');
$hasPdoSqlite = extension_loaded('pdo_sqlite');
$hasFileinfo = extension_loaded('fileinfo');
$hasMbstring = extension_loaded('mbstring');
$hasOpenssl = extension_loaded('openssl');
$activeDriver = Database::getDriver();

$db = Database::getConnection();
$usersCount = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$studentsCount = (int)$db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$companiesCount = (int)$db->query("SELECT COUNT(*) FROM companies")->fetchColumn();
$jobsCount = (int)$db->query("SELECT COUNT(*) FROM jobs")->fetchColumn();
$applicationsCount = (int)$db->query("SELECT COUNT(*) FROM applications")->fetchColumn();
$placementsCount = (int)$db->query("SELECT COUNT(*) FROM placements")->fetchColumn();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<div class="py-5 bg-body">
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="portal-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="sidebar-brand-icon mx-auto mb-3" style="width:52px;height:52px;font-size:1.5rem;">
                            <i class="fa-solid fa-server"></i>
                        </div>
                        <h2 class="font-heading fw-bold">Database Setup & Diagnostics</h2>
                        <p class="text-muted small">System health, table statistics, and 1-click seed generator</p>
                    </div>

                    <?php if (!empty($msg)): ?>
                        <div class="alert alert-<?= $msgType ?> border-<?= $msgType ?>-subtle d-flex align-items-center gap-2 mb-4">
                            <i class="fa-solid fa-circle-check fs-5"></i>
                            <div><?= e($msg) ?></div>
                        </div>
                    <?php endif; ?>

                    <!-- Diagnostic Checks -->
                    <h5 class="fw-bold font-heading mb-3"><i class="fa-solid fa-microchip text-primary me-2"></i> Environment Checks</h5>
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border d-flex justify-content-between align-items-center">
                                <span>PHP Version (>= 8.0)</span>
                                <span class="badge bg-success-subtle text-success border border-success-subtle"><?= $phpVersion ?></span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-3 border d-flex justify-content-between align-items-center">
                                <span>Active Database Engine</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-uppercase"><?= $activeDriver ?></span>
                            </div>
                        </div>
                        <div class="col-md-4 col-6">
                            <div class="p-2.5 bg-light rounded-3 border d-flex justify-content-between align-items-center small">
                                <span>PDO MySQL</span>
                                <i class="fa-solid <?= $hasPdoMysql ? 'fa-circle-check text-success' : 'fa-circle-xmark text-danger' ?>"></i>
                            </div>
                        </div>
                        <div class="col-md-4 col-6">
                            <div class="p-2.5 bg-light rounded-3 border d-flex justify-content-between align-items-center small">
                                <span>PDO SQLite</span>
                                <i class="fa-solid <?= $hasPdoSqlite ? 'fa-circle-check text-success' : 'fa-circle-xmark text-danger' ?>"></i>
                            </div>
                        </div>
                        <div class="col-md-4 col-12">
                            <div class="p-2.5 bg-light rounded-3 border d-flex justify-content-between align-items-center small">
                                <span>Fileinfo Extension</span>
                                <i class="fa-solid <?= $hasFileinfo ? 'fa-circle-check text-success' : 'fa-circle-xmark text-danger' ?>"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Current Data Counts -->
                    <h5 class="fw-bold font-heading mb-3"><i class="fa-solid fa-database text-success me-2"></i> Database Seed Inventory</h5>
                    <div class="row g-3 text-center mb-4">
                        <div class="col-4 col-md-2">
                            <div class="p-2 bg-light rounded-3 border">
                                <div class="text-muted small" style="font-size:0.75rem;">Users</div>
                                <div class="fs-5 fw-bold text-dark font-heading"><?= $usersCount ?></div>
                            </div>
                        </div>
                        <div class="col-4 col-md-2">
                            <div class="p-2 bg-light rounded-3 border">
                                <div class="text-muted small" style="font-size:0.75rem;">Students</div>
                                <div class="fs-5 fw-bold text-primary font-heading"><?= $studentsCount ?></div>
                            </div>
                        </div>
                        <div class="col-4 col-md-2">
                            <div class="p-2 bg-light rounded-3 border">
                                <div class="text-muted small" style="font-size:0.75rem;">Companies</div>
                                <div class="fs-5 fw-bold text-success font-heading"><?= $companiesCount ?></div>
                            </div>
                        </div>
                        <div class="col-4 col-md-2">
                            <div class="p-2 bg-light rounded-3 border">
                                <div class="text-muted small" style="font-size:0.75rem;">Jobs</div>
                                <div class="fs-5 fw-bold text-info font-heading"><?= $jobsCount ?></div>
                            </div>
                        </div>
                        <div class="col-4 col-md-2">
                            <div class="p-2 bg-light rounded-3 border">
                                <div class="text-muted small" style="font-size:0.75rem;">Applications</div>
                                <div class="fs-5 fw-bold text-warning-emphasis font-heading"><?= $applicationsCount ?></div>
                            </div>
                        </div>
                        <div class="col-4 col-md-2">
                            <div class="p-2 bg-light rounded-3 border">
                                <div class="text-muted small" style="font-size:0.75rem;">Placements</div>
                                <div class="fs-5 fw-bold text-purple font-heading"><?= $placementsCount ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Demo Credentials Box -->
                    <div class="p-4 rounded-3 bg-light border mb-4">
                        <h6 class="fw-bold font-heading mb-3"><i class="fa-solid fa-key text-warning me-1"></i> Pre-Configured Demo Credentials</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-borderless small mb-0">
                                <thead>
                                    <tr class="text-muted">
                                        <th>Role</th>
                                        <th>Login Email</th>
                                        <th>Default Password</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><span class="badge bg-danger">Admin</span></td>
                                        <td><code>admin@example.com</code></td>
                                        <td><code>Password@123</code></td>
                                    </tr>
                                    <tr>
                                        <td><span class="badge bg-success">Recruiter</span></td>
                                        <td><code>recruiter@example.com</code></td>
                                        <td><code>Password@123</code></td>
                                    </tr>
                                    <tr>
                                        <td><span class="badge bg-primary">Student</span></td>
                                        <td><code>student@example.com</code></td>
                                        <td><code>Password@123</code></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center pt-3 border-top">
                        <form method="POST" action="" onsubmit="return confirm('Reset and re-populate the entire database with fresh demo data?');">
                            <input type="hidden" name="action" value="reseed">
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="fa-solid fa-rotate-left me-1"></i> Re-Seed Clean Demo Data
                            </button>
                        </form>

                        <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-primary px-4 fw-semibold">
                            Launch Portal Sign In <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
