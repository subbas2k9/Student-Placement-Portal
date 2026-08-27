<?php
/**
 * Edit Existing Job Opening
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('recruiter');

$user = current_user();
$company = $user['company'];
$companyId = (int)$company['id'];
$jobId = (int)($_GET['id'] ?? 0);
$isDashboard = true;
$activeTab = 'jobs';
$pageTitle = 'Edit Job Opening';

$db = get_db();

$stmt = $db->prepare("SELECT * FROM jobs WHERE id = ? AND company_id = ?");
$stmt->execute([$jobId, $companyId]);
$job = $stmt->fetch();

if (!$job) {
    redirect_with_message(BASE_URL . '/recruiter/jobs.php', 'error', 'Job posting not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired. Please try again.');
    } else {
        $title = trim($_POST['title'] ?? '');
        $jobType = $_POST['job_type'] ?? 'Full-time';
        $category = trim($_POST['category'] ?? 'Software Engineering');
        $location = trim($_POST['location'] ?? '');
        $workMode = $_POST['work_mode'] ?? 'Hybrid';
        $salaryDisplay = trim($_POST['salary_display'] ?? '');
        $minCgpa = (float)($_POST['min_cgpa'] ?? 6.50);
        $openingsCount = (int)($_POST['openings_count'] ?? 5);
        $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : $job['deadline'];
        $skillsRequired = trim($_POST['skills_required'] ?? '');
        $eligibleDepartments = trim($_POST['eligible_departments'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $responsibilities = trim($_POST['responsibilities'] ?? '');
        $requirements = trim($_POST['requirements'] ?? '');
        $status = $_POST['status'] ?? 'active';

        if (empty($title) || empty($description)) {
            set_flash_message('error', 'Job Title and Description are required.');
        } else {
            $stmtUp = $db->prepare("
                UPDATE jobs SET
                    title = ?, job_type = ?, category = ?, location = ?, work_mode = ?,
                    salary_display = ?, min_cgpa = ?, openings_count = ?, deadline = ?,
                    skills_required = ?, eligible_departments = ?, description = ?,
                    responsibilities = ?, requirements = ?, status = ?
                WHERE id = ? AND company_id = ?
            ");
            $stmtUp->execute([
                $title, $jobType, $category, $location, $workMode,
                $salaryDisplay, $minCgpa, $openingsCount, $deadline,
                $skillsRequired, $eligibleDepartments, $description,
                $responsibilities, $requirements, $status,
                $jobId, $companyId
            ]);

            redirect_with_message(BASE_URL . '/recruiter/jobs.php', 'success', 'Job posting updated successfully.');
        }
    }
}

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
                <h5 class="fw-bold font-heading mb-0">Edit Job: <?= e($job['title']) ?></h5>
            </div>
            <a href="<?= BASE_URL ?>/recruiter/jobs.php" class="btn btn-outline-secondary btn-sm px-3">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Jobs
            </a>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <div class="portal-card p-4 p-md-5">
                <form method="POST" action="">
                    <?= csrf_field() ?>

                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Job Title *</label>
                            <input type="text" class="form-control" name="title" value="<?= e($job['title']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Status</label>
                            <select class="form-select" name="status">
                                <option value="active" <?= $job['status'] === 'active' ? 'selected' : '' ?>>Active (Accepting Applications)</option>
                                <option value="closed" <?= $job['status'] === 'closed' ? 'selected' : '' ?>>Closed (Paused)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Employment Type</label>
                            <select class="form-select" name="job_type">
                                <option value="Full-time" <?= $job['job_type'] === 'Full-time' ? 'selected' : '' ?>>Full-time</option>
                                <option value="Internship" <?= $job['job_type'] === 'Internship' ? 'selected' : '' ?>>Internship</option>
                                <option value="Part-time" <?= $job['job_type'] === 'Part-time' ? 'selected' : '' ?>>Part-time</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Work Mode</label>
                            <select class="form-select" name="work_mode">
                                <option value="Hybrid" <?= $job['work_mode'] === 'Hybrid' ? 'selected' : '' ?>>Hybrid</option>
                                <option value="On-site" <?= $job['work_mode'] === 'On-site' ? 'selected' : '' ?>>On-site</option>
                                <option value="Remote" <?= $job['work_mode'] === 'Remote' ? 'selected' : '' ?>>Remote</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Package Display</label>
                            <input type="text" class="form-control" name="salary_display" value="<?= e($job['salary_display']) ?>" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Min. CGPA Cutoff</label>
                            <input type="number" step="0.01" min="0" max="10" class="form-control" name="min_cgpa" value="<?= e($job['min_cgpa']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Vacancies</label>
                            <input type="number" min="1" class="form-control" name="openings_count" value="<?= e($job['openings_count']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Application Deadline</label>
                            <input type="date" class="form-control" name="deadline" value="<?= e($job['deadline']) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Eligible Departments</label>
                        <input type="text" class="form-control" name="eligible_departments" value="<?= e($job['eligible_departments']) ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Required Technical Skills</label>
                        <input type="text" class="form-control" name="skills_required" value="<?= e($job['skills_required']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Job Description</label>
                        <textarea class="form-control" name="description" rows="4" required><?= e($job['description']) ?></textarea>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Key Responsibilities</label>
                            <textarea class="form-control" name="responsibilities" rows="4"><?= e($job['responsibilities']) ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Candidate Requirements</label>
                            <textarea class="form-control" name="requirements" rows="4"><?= e($job['requirements']) ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <button type="submit" class="btn btn-primary px-4 py-2.5 fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Update Job Posting
                        </button>
                        <a href="<?= BASE_URL ?>/recruiter/jobs.php" class="btn btn-light px-4 py-2.5">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
