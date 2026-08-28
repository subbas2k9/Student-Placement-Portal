<?php
/**
 * Detailed Candidate Dossier Viewer
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role(['recruiter', 'admin']);

$studentId = (int)($_GET['id'] ?? 0);
$appId = (int)($_GET['app_id'] ?? 0);
$isDashboard = true;
$activeTab = 'candidates';
$pageTitle = 'Candidate Dossier';

$db = get_db();

// Fetch Student
$stmt = $db->prepare("
    SELECT s.*, u.email
    FROM students s
    JOIN users u ON s.user_id = u.id
    WHERE s.id = ?
");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    redirect_with_message(BASE_URL . '/recruiter/applications.php', 'error', 'Candidate profile not found.');
}

// Fetch Skills, Projects, Certifications
$stmtSkills = $db->prepare("SELECT * FROM student_skills WHERE student_id = ?");
$stmtSkills->execute([$studentId]);
$skills = $stmtSkills->fetchAll();

$stmtProj = $db->prepare("SELECT * FROM projects WHERE student_id = ?");
$stmtProj->execute([$studentId]);
$projects = $stmtProj->fetchAll();

$stmtCert = $db->prepare("SELECT * FROM certifications WHERE student_id = ?");
$stmtCert->execute([$studentId]);
$certs = $stmtCert->fetchAll();

// Resume path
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
                    <h5 class="fw-bold font-heading mb-0">Candidate Dossier</h5>
                    <small class="text-muted"><?= e($student['full_name']) ?> (<?= e($student['roll_number']) ?>)</small>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?= BASE_URL ?>/recruiter/applications.php" class="btn btn-outline-secondary btn-sm px-3">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to ATS
                </a>
                <?php if ($resumeUrl): ?>
                    <a href="<?= e($resumeUrl) ?>" target="_blank" download class="btn btn-primary btn-sm px-3">
                        <i class="fa-solid fa-download me-1"></i> Download PDF Resume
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
                                    <span><?= e($student['roll_number']) ?></span> • 
                                    <span><?= e($student['department']) ?></span> • 
                                    <span class="badge bg-light text-dark border fw-bold">CGPA: <?= number_format($student['cgpa'], 2) ?></span>
                                </div>
                            </div>
                        </div>
                        <?php if (!empty($student['bio'])): ?>
                            <p class="text-secondary small mb-3"><?= nl2br(e($student['bio'])) ?></p>
                        <?php endif; ?>

                        <!-- Social / External Links -->
                        <div class="d-flex flex-wrap gap-3 small">
                            <?php if (!empty($student['linkedin_url'])): ?>
                                <a href="<?= e($student['linkedin_url']) ?>" target="_blank" class="fw-semibold text-primary"><i class="fa-brands fa-linkedin me-1"></i> LinkedIn</a>
                            <?php endif; ?>
                            <?php if (!empty($student['github_url'])): ?>
                                <a href="<?= e($student['github_url']) ?>" target="_blank" class="fw-semibold text-dark"><i class="fa-brands fa-github me-1"></i> GitHub</a>
                            <?php endif; ?>
                            <?php if (!empty($student['portfolio_url'])): ?>
                                <a href="<?= e($student['portfolio_url']) ?>" target="_blank" class="fw-semibold text-success"><i class="fa-solid fa-globe me-1"></i> Portfolio</a>
                            <?php endif; ?>
                            <span class="text-muted"><i class="fa-solid fa-envelope me-1"></i> <?= e($student['email']) ?></span>
                            <?php if (!empty($student['phone'])): ?>
                                <span class="text-muted"><i class="fa-solid fa-phone me-1"></i> <?= e($student['phone']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-md-4 text-md-end">
                        <div class="p-3 bg-light rounded-3 border d-inline-block text-start w-100 max-w-300 ms-auto">
                            <div class="small text-muted">Placement Status</div>
                            <div class="mb-2"><?= status_badge($student['placement_status']) ?></div>
                            <div class="small text-muted">Graduation Class</div>
                            <div class="fw-bold text-dark"><?= e($student['graduation_year']) ?> (Semester <?= e($student['current_semester']) ?>)</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Left Column: Skills, Projects, Certs -->
                <div class="col-lg-6">
                    <!-- Skills -->
                    <div class="portal-card p-4 mb-4">
                        <h5 class="fw-bold font-heading mb-3"><i class="fa-solid fa-code text-primary me-2"></i> Technical Skills</h5>
                        <?php if (empty($skills)): ?>
                            <p class="text-muted small mb-0">No specific skills listed.</p>
                        <?php else: ?>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($skills as $sk): ?>
                                    <div class="skill-pill">
                                        <span><?= e($sk['skill_name']) ?></span>
                                        <span class="badge bg-white text-primary border" style="font-size:0.7rem;"><?= e($sk['proficiency']) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Projects -->
                    <div class="portal-card p-4 mb-4">
                        <h5 class="fw-bold font-heading mb-3"><i class="fa-solid fa-diagram-project text-success me-2"></i> Project Portfolio</h5>
                        <?php if (empty($projects)): ?>
                            <p class="text-muted small mb-0">No showcased projects added.</p>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($projects as $pj): ?>
                                    <div class="p-3 bg-light rounded-3 border">
                                        <h6 class="fw-bold mb-1 text-dark"><?= e($pj['title']) ?></h6>
                                        <p class="text-secondary small mb-2"><?= nl2br(e($pj['description'])) ?></p>
                                        <?php if (!empty($pj['technologies'])): ?>
                                            <div class="small text-muted mb-2"><strong>Tech Stack:</strong> <?= e($pj['technologies']) ?></div>
                                        <?php endif; ?>
                                        <div class="d-flex gap-3 small">
                                            <?php if (!empty($pj['repo_url'])): ?>
                                                <a href="<?= e($pj['repo_url']) ?>" target="_blank" class="fw-semibold text-dark"><i class="fa-brands fa-github me-1"></i> Repository</a>
                                            <?php endif; ?>
                                            <?php if (!empty($pj['project_url'])): ?>
                                                <a href="<?= e($pj['project_url']) ?>" target="_blank" class="fw-semibold text-primary"><i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Live Demo</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Certifications -->
                    <div class="portal-card p-4">
                        <h5 class="fw-bold font-heading mb-3"><i class="fa-solid fa-certificate text-warning me-2"></i> Certifications</h5>
                        <?php if (empty($certs)): ?>
                            <p class="text-muted small mb-0">No certifications recorded.</p>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($certs as $ct): ?>
                                    <div class="p-3 bg-light rounded-3 border d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold text-dark small"><?= e($ct['certificate_name']) ?></div>
                                            <small class="text-muted">Issued by <?= e($ct['issuing_organization']) ?></small>
                                        </div>
                                        <?php if (!empty($ct['credential_url'])): ?>
                                            <a href="<?= e($ct['credential_url']) ?>" target="_blank" class="small text-primary fw-semibold">Verify</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Column: Attached Resume Preview -->
                <div class="col-lg-6">
                    <div class="portal-card p-4 h-100 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <h6 class="fw-bold font-heading mb-0"><i class="fa-solid fa-file-pdf text-danger me-1"></i> Attached Resume Preview</h6>
                            <?php if ($resumeUrl): ?>
                                <a href="<?= e($resumeUrl) ?>" target="_blank" class="btn btn-sm btn-light">
                                    <i class="fa-solid fa-expand me-1"></i> Open Fullscreen
                                </a>
                            <?php endif; ?>
                        </div>

                        <?php if ($resumeUrl): ?>
                            <div class="flex-grow-1 border rounded-3 overflow-hidden bg-light" style="min-height: 520px;">
                                <iframe src="<?= e($resumeUrl) ?>" width="100%" height="100%" style="border:none; min-height:520px;"></iframe>
                            </div>
                        <?php else: ?>
                            <div class="p-5 text-center my-auto text-muted">
                                <i class="fa-solid fa-file-circle-xmark fs-2 mb-2"></i>
                                <p class="small mb-0">Candidate has not uploaded a PDF resume yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
