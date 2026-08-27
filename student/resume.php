<?php
/**
 * Student PDF Resume Manager
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$user = current_user();
$student = $user['student'];
$studentId = (int)$student['id'];
$isDashboard = true;
$activeTab = 'resume';
$pageTitle = 'My Resume';

$db = get_db();
$driver = Database::getDriver();

// Handle Resume Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_resume'])) {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired. Please try again.');
    } else {
        if (!isset($_FILES['resume_file']) || $_FILES['resume_file']['error'] === UPLOAD_ERR_NO_FILE) {
            set_flash_message('error', 'Please choose a PDF file to upload.');
        } else {
            $uploadResult = upload_file(
                $_FILES['resume_file'],
                RESUME_UPLOAD_PATH,
                ALLOWED_RESUME_TYPES,
                MAX_RESUME_SIZE,
                'resume_' . $student['roll_number']
            );

            if ($uploadResult['success']) {
                $relativePath = 'resumes/' . $uploadResult['file_name'];
                $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";
                $stmt = $db->prepare("UPDATE students SET resume_path = ?, resume_updated_at = {$timeSql} WHERE id = ?");
                $stmt->execute([$relativePath, $studentId]);

                set_flash_message('success', 'Your official PDF resume was uploaded and verified successfully.');
                header('Location: ' . BASE_URL . '/student/resume.php');
                exit;
            } else {
                set_flash_message('error', $uploadResult['error']);
            }
        }
    }
}

// Refresh Student record
$stmtS = $db->prepare("SELECT * FROM students WHERE id = ?");
$stmtS->execute([$studentId]);
$student = $stmtS->fetch();

$resumeUrl = !empty($student['resume_path']) ? UPLOAD_URL . '/' . $student['resume_path'] : null;
$resumeDiskPath = !empty($student['resume_path']) ? UPLOAD_PATH . '/' . $student['resume_path'] : null;
$resumeFileSize = ($resumeDiskPath && file_exists($resumeDiskPath)) ? round(filesize($resumeDiskPath) / 1024, 1) . ' KB' : 'PDF Document';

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
                <h5 class="fw-bold font-heading mb-0">PDF Resume Management</h5>
            </div>
            <?php if ($resumeUrl): ?>
                <a href="<?= e($resumeUrl) ?>" target="_blank" download class="btn btn-outline-primary btn-sm px-3">
                    <i class="fa-solid fa-download me-1"></i> Download Current Resume
                </a>
            <?php endif; ?>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <div class="row g-4">
                <!-- Upload / Replace Card -->
                <div class="col-lg-5">
                    <div class="portal-card p-4 p-md-5 mb-4">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="stat-icon-wrapper bg-danger-subtle text-danger" style="width:50px;height:50px;font-size:1.35rem;">
                                <i class="fa-solid fa-file-pdf"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold font-heading mb-0"><?= $resumeUrl ? 'Update Resume' : 'Upload Resume' ?></h5>
                                <small class="text-muted">PDF format only • Max 5MB</small>
                            </div>
                        </div>

                        <p class="text-secondary small mb-4">
                            Recruiters and placement officers evaluate candidates based on their attached resume. Ensure your contact info, skills, and projects match your portal profile.
                        </p>

                        <form method="POST" action="" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="upload_resume" value="1">

                            <div class="mb-4">
                                <label for="resume_file" class="form-label small fw-semibold">Choose PDF File</label>
                                <input class="form-control" type="file" id="resume_file" name="resume_file" accept="application/pdf" required>
                                <div class="form-text small text-muted">Only valid <code>.pdf</code> documents are accepted.</div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2.5 fw-semibold d-flex align-items-center justify-content-center gap-2">
                                <i class="fa-solid fa-cloud-arrow-up"></i>
                                <span><?= $resumeUrl ? 'Upload & Replace Resume' : 'Upload Resume' ?></span>
                            </button>
                        </form>
                    </div>

                    <!-- Guidelines Card -->
                    <div class="portal-card p-4">
                        <h6 class="fw-bold font-heading mb-3"><i class="fa-solid fa-lightbulb text-warning me-1"></i> Best Practices for Placement Resumes</h6>
                        <ul class="list-unstyled d-flex flex-column gap-2 text-secondary small mb-0">
                            <li class="d-flex align-items-start gap-2">
                                <i class="fa-solid fa-check text-success mt-1"></i>
                                <span>Keep your resume concise (1 single page recommended for freshers).</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="fa-solid fa-check text-success mt-1"></i>
                                <span>Include clickable GitHub, LinkedIn, and Live Demo links.</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="fa-solid fa-check text-success mt-1"></i>
                                <span>Clearly highlight your cumulative CGPA (<?= number_format($student['cgpa'], 2) ?>) and academic branch.</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Preview Card -->
                <div class="col-lg-7">
                    <div class="portal-card p-4 h-100 d-flex flex-column">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold font-heading mb-0">Live Document Preview</h6>
                                <small class="text-muted">
                                    <?= $resumeUrl ? 'Size: ' . $resumeFileSize . ' • Updated: ' . format_date($student['resume_updated_at'] ?? $student['created_at']) : 'No resume uploaded yet' ?>
                                </small>
                            </div>
                            <?php if ($resumeUrl): ?>
                                <a href="<?= e($resumeUrl) ?>" target="_blank" class="btn btn-sm btn-light">
                                    <i class="fa-solid fa-expand me-1"></i> Open in New Tab
                                </a>
                            <?php endif; ?>
                        </div>

                        <?php if ($resumeUrl): ?>
                            <div class="flex-grow-1 border rounded-3 overflow-hidden bg-light position-relative" style="min-height: 520px;">
                                <iframe src="<?= e($resumeUrl) ?>" width="100%" height="100%" style="border:none; min-height:520px;">
                                    <p>Your browser does not support PDF iframes. <a href="<?= e($resumeUrl) ?>" target="_blank">Download the PDF</a> to view it.</p>
                                </iframe>
                            </div>
                        <?php else: ?>
                            <div class="p-5 text-center my-auto">
                                <div class="stat-icon-wrapper bg-light text-muted mx-auto mb-3" style="width:64px;height:64px;font-size:1.75rem;">
                                    <i class="fa-solid fa-file-circle-xmark"></i>
                                </div>
                                <h5 class="fw-bold font-heading">No Resume on Record</h5>
                                <p class="text-muted small mb-0">Use the upload box on the left to attach your official PDF resume.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
