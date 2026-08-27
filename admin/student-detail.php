<?php
/**
 * Admin Student Profile Dossier Viewer
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$studentId = (int)($_GET['id'] ?? 0);
$isDashboard = true;
$activeTab = 'students';
$pageTitle = 'Student Details Dossier';

$db = get_db();

$stmt = $db->prepare("
    SELECT s.*, u.email, u.status as account_status, u.created_at as account_created
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE s.id = ?
");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    redirect_with_message(BASE_URL . '/admin/students.php', 'error', 'Student record not found.');
}

// Fetch Skills, Projects, Certifications, Applications
$skills = $db->prepare("SELECT * FROM student_skills WHERE student_id = ?");
$skills->execute([$studentId]);
$skillsList = $skills->fetchAll();

$projects = $db->prepare("SELECT * FROM projects WHERE student_id = ?");
$projects->execute([$studentId]);
$projectsList = $projects->fetchAll();

$certs = $db->prepare("SELECT * FROM certifications WHERE student_id = ?");
$certs->execute([$studentId]);
$certsList = $certs->fetchAll();

$stmtApps = $db->prepare("
    SELECT a.*, j.title as job_title, j.salary_display, c.company_name
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN companies c ON a.company_id = c.id
    WHERE a.student_id = ?
    ORDER BY a.applied_at DESC
");
$stmtApps->execute([$studentId]);
$applicationsList = $stmtApps->fetchAll();

$resumeUrl = !empty($student['resume_path']) ? UPLOAD_URL . '/' . $student['resume_path'] : null;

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
                    <h5 class="fw-bold font-heading mb-0">Student Dossier: <?= e($student['full_name']) ?></h5>
                    <small class="text-muted"><?= e($student['roll_number']) ?></small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?= BASE_URL ?>/admin/students.php" class="btn btn-outline-secondary btn-sm px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Directory
                </a>
                <?php if ($resumeUrl): ?>
                    <a href="<?= e($resumeUrl) ?>" target="_blank" download class="btn btn-primary btn-sm px-3">
                        <i class="fa-solid fa-file-pdf me-1"></i> Download Resume
                    </a>
                <?php endif; ?>
            </div>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Header Card -->
            <div class="portal-card p-4 p-md-5 mb-4 bg-white">
                <div class="row align-items-center g-4">
                    <div class="col-md-8">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center font-heading fw-bold" style="width:64px;height:64px;font-size:1.6rem;">
                                <?= strtoupper(substr($student['full_name'], 0, 1)) ?>
                            </div>
                            <div>
                                <h3 class="fw-bold font-heading mb-0 text-dark"><?= e($student['full_name']) ?></h3>
                                <div class="text-muted small">
                                    <span class="fw-bold text-dark"><?= e($student['roll_number']) ?></span> • 
                                    <span><?= e($student['department']) ?></span> • 
                                    <span class="badge bg-light text-dark border">CGPA: <?= number_format($student['cgpa'], 2) ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-3 small text-muted pt-2">
                            <span><i class="fa-solid fa-envelope me-1"></i> <?= e($student['email']) ?></span>
                            <?php if (!empty($student['phone'])): ?>
                                <span><i class="fa-solid fa-phone me-1"></i> <?= e($student['phone']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($student['linkedin_url'])): ?>
                                <a href="<?= e($student['linkedin_url']) ?>" target="_blank" class="fw-semibold text-primary"><i class="fa-brands fa-linkedin me-1"></i> LinkedIn</a>
                            <?php endif; ?>
                            <?php if (!empty($student['github_url'])): ?>
                                <a href="<?= e($student['github_url']) ?>" target="_blank" class="fw-semibold text-dark"><i class="fa-brands fa-github me-1"></i> GitHub</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-md-4 text-md-end">
                        <div class="p-3 bg-light rounded-3 border d-inline-block text-start w-100 max-w-300 ms-auto">
                            <div class="small text-muted">Placement Status</div>
                            <div class="mb-2"><?= status_badge($student['placement_status']) ?></div>
                            <div class="small text-muted">Academic Batch</div>
                            <div class="fw-bold text-dark">Class of <?= e($student['graduation_year']) ?> (Semester <?= e($student['current_semester']) ?>)</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Left: Application History -->
                <div class="col-lg-6">
                    <div class="portal-card mb-4">
                        <div class="card-header-clean">
                            <h6 class="fw-bold font-heading mb-0">Campus Drive Applications (<?= count($applicationsList) ?>)</h6>
                        </div>
                        <?php if (empty($applicationsList)): ?>
                            <div class="p-4 text-center text-muted small">No applications submitted by student.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-custom">
                                    <thead>
                                        <tr>
                                            <th>Role & Company</th>
                                            <th>Applied Date</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($applicationsList as $app): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= e($app['job_title']) ?></div>
                                                    <small class="text-muted"><?= e($app['company_name']) ?> • <?= e($app['salary_display']) ?></small>
                                                </td>
                                                <td>
                                                    <span class="small text-muted"><?= format_date($app['applied_at']) ?></span>
                                                </td>
                                                <td>
                                                    <?= status_badge($app['status']) ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Skills & Projects -->
                    <div class="portal-card p-4">
                        <h6 class="fw-bold font-heading mb-3">Technical Skills & Projects</h6>
                        <div class="d-flex flex-wrap gap-2 mb-4">
                            <?php foreach ($skillsList as $sk): ?>
                                <span class="skill-pill">
                                    <span><?= e($sk['skill_name']) ?></span>
                                    <span class="badge bg-white text-primary border" style="font-size:0.7rem;"><?= e($sk['proficiency']) ?></span>
                                </span>
                            <?php endforeach; ?>
                        </div>

                        <h6 class="fw-bold font-heading mb-2">Projects (<?= count($projectsList) ?>)</h6>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($projectsList as $pj): ?>
                                <div class="p-2.5 bg-light rounded-2 border">
                                    <div class="fw-bold small text-dark"><?= e($pj['title']) ?></div>
                                    <small class="text-secondary"><?= e($pj['description']) ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Right: Attached Resume Preview -->
                <div class="col-lg-6">
                    <div class="portal-card p-4 h-100 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <h6 class="fw-bold font-heading mb-0"><i class="fa-solid fa-file-pdf text-danger me-1"></i> Resume Document</h6>
                            <?php if ($resumeUrl): ?>
                                <a href="<?= e($resumeUrl) ?>" target="_blank" class="btn btn-sm btn-light">Open in New Tab</a>
                            <?php endif; ?>
                        </div>

                        <?php if ($resumeUrl): ?>
                            <div class="flex-grow-1 border rounded-3 overflow-hidden bg-light" style="min-height: 520px;">
                                <iframe src="<?= e($resumeUrl) ?>" width="100%" height="100%" style="border:none; min-height:520px;"></iframe>
                            </div>
                        <?php else: ?>
                            <div class="p-5 text-center my-auto text-muted">
                                <i class="fa-solid fa-file-circle-xmark fs-2 mb-2"></i>
                                <p class="small mb-0">Student has not uploaded a PDF resume.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
