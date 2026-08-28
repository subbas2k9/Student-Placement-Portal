<?php
/**
 * Create New Campus Job Opening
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
$isDashboard = true;
$activeTab = 'create-job';
$pageTitle = 'Post New Job Opening';

$db = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired. Please try again.');
    } else {
        $title = trim($_POST['title'] ?? '');
        $jobType = $_POST['job_type'] ?? 'Full-time';
        $category = trim($_POST['category'] ?? 'Software Engineering');
        $location = trim($_POST['location'] ?? 'Bengaluru, India');
        $workMode = $_POST['work_mode'] ?? 'Hybrid';
        $salaryDisplay = trim($_POST['salary_display'] ?? '12 - 16 LPA');
        $salaryMin = (float)($_POST['salary_min'] ?? 0);
        $salaryMax = (float)($_POST['salary_max'] ?? 0);
        $experienceLevel = trim($_POST['experience_level'] ?? 'Freshers / Entry Level (0-1 yr)');
        $minCgpa = (float)($_POST['min_cgpa'] ?? 6.50);
        $openingsCount = (int)($_POST['openings_count'] ?? 5);
        $deadline = !empty($_POST['deadline']) ? $_POST['deadline'] : date('Y-m-d', strtotime('+30 days'));

        // Handle Eligible Departments checkboxes/text
        $depts = $_POST['eligible_depts'] ?? [];
        $eligibleDepartments = is_array($depts) ? implode(', ', $depts) : trim($_POST['eligible_departments_text'] ?? 'Computer Science, Information Technology');
        if (empty($eligibleDepartments)) {
            $eligibleDepartments = 'Computer Science & Engineering, Information Technology, Electronics & Communication';
        }

        $skillsRequired = trim($_POST['skills_required'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $responsibilities = trim($_POST['responsibilities'] ?? '');
        $requirements = trim($_POST['requirements'] ?? '');

        if (empty($title) || empty($description) || empty($skillsRequired)) {
            set_flash_message('error', 'Please fill in the Job Title, Skills Required, and Job Description.');
        } else {
            $driver = Database::getDriver();
            $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";

            $stmt = $db->prepare("
                INSERT INTO jobs (
                    company_id, title, job_type, category, location, work_mode,
                    salary_min, salary_max, salary_display, experience_level,
                    min_cgpa, eligible_departments, skills_required,
                    description, responsibilities, requirements,
                    openings_count, deadline, status, approval_status, is_featured, views_count, created_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?,
                    ?, ?, ?,
                    ?, ?, 'active', 'approved', 0, 0, {$timeSql}
                )
            ");
            $stmt->execute([
                $companyId, $title, $jobType, $category, $location, $workMode,
                $salaryMin, $salaryMax, $salaryDisplay, $experienceLevel,
                $minCgpa, $eligibleDepartments, $skillsRequired,
                $description, $responsibilities, $requirements,
                $openingsCount, $deadline
            ]);
            $jobId = (int)$db->lastInsertId();

            // Notify Admins
            $stmtAdmins = $db->query("SELECT id FROM users WHERE role = 'admin'");
            while ($adminId = $stmtAdmins->fetchColumn()) {
                send_notification((int)$adminId, '💼 New Job Opening Created', "{$company['company_name']} posted a new role: {$title}", 'info', 'admin/jobs.php');
            }

            redirect_with_message(BASE_URL . '/recruiter/jobs.php', 'success', 'Job opening published successfully! Candidates can now apply.');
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
                <div>
                    <h5 class="fw-bold font-heading mb-0">Post New Job Opening</h5>
                    <small class="text-muted">Create a campus recruitment opportunity</small>
                </div>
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

                    <h5 class="fw-bold font-heading text-primary mb-3"><i class="fa-solid fa-briefcase me-1"></i> Position Details</h5>

                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Job Title / Role *</label>
                            <input type="text" class="form-control" name="title" placeholder="e.g. Associate Software Engineer - Backend" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Employment Type *</label>
                            <select class="form-select" name="job_type">
                                <option value="Full-time" selected>Full-time</option>
                                <option value="Internship">Internship</option>
                                <option value="Part-time">Part-time</option>
                                <option value="Contract">Contract</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Category / Domain</label>
                            <input type="text" class="form-control" name="category" placeholder="e.g. Software Development, Cloud, AI" value="Software Development">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Job Location *</label>
                            <input type="text" class="form-control" name="location" placeholder="e.g. Bengaluru / Hyderabad" value="Bengaluru, India" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Work Mode</label>
                            <select class="form-select" name="work_mode">
                                <option value="Hybrid" selected>Hybrid</option>
                                <option value="On-site">On-site</option>
                                <option value="Remote">Remote</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Offered Package Display *</label>
                            <input type="text" class="form-control" name="salary_display" placeholder="e.g. 14 - 18 LPA or ₹40,000 / mo" value="12 - 16 LPA" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Number of Openings / Vacancies *</label>
                            <input type="number" min="1" class="form-control" name="openings_count" value="5" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Application Deadline *</label>
                            <input type="date" class="form-control" name="deadline" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
                        </div>
                    </div>

                    <h5 class="fw-bold font-heading text-primary mt-4 mb-3"><i class="fa-solid fa-user-check me-1"></i> Eligibility & Requirements</h5>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Minimum CGPA Cutoff *</label>
                            <input type="number" step="0.01" min="0" max="10" class="form-control" name="min_cgpa" value="7.00" required>
                            <div class="form-text small">Students with CGPA below this cutoff cannot apply.</div>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Required Technical Skills (Comma separated) *</label>
                            <input type="text" class="form-control" name="skills_required" placeholder="e.g. Java, Python, Spring Boot, MySQL, Git, Docker" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Eligible Engineering Branches / Departments</label>
                        <div class="d-flex flex-wrap gap-3 p-3 bg-light rounded-3 border">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="eligible_depts[]" value="Computer Science & Engineering" id="deptCSE" checked>
                                <label class="form-check-label small" for="deptCSE">Computer Science & Engg</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="eligible_depts[]" value="Information Technology" id="deptIT" checked>
                                <label class="form-check-label small" for="deptIT">Information Technology</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="eligible_depts[]" value="Electronics & Communication" id="deptECE" checked>
                                <label class="form-check-label small" for="deptECE">Electronics & Comm (ECE)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="eligible_depts[]" value="Mechanical Engineering" id="deptMECH">
                                <label class="form-check-label small" for="deptMECH">Mechanical Engg</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="eligible_depts[]" value="Electrical & Electronics" id="deptEEE">
                                <label class="form-check-label small" for="deptEEE">Electrical & Electronics</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="eligible_depts[]" value="Civil Engineering" id="deptCIVIL">
                                <label class="form-check-label small" for="deptCIVIL">Civil Engg</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="eligible_depts[]" value="MBA" id="deptMBA">
                                <label class="form-check-label small" for="deptMBA">MBA / Management</label>
                            </div>
                        </div>
                    </div>

                    <h5 class="fw-bold font-heading text-primary mt-4 mb-3"><i class="fa-solid fa-file-lines me-1"></i> Job Description & Details</h5>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Role Overview & Job Description *</label>
                        <textarea class="form-control" name="description" rows="4" placeholder="Comprehensive description of the team, role, and what the candidate will work on..." required></textarea>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Key Responsibilities</label>
                            <textarea class="form-control" name="responsibilities" rows="4" placeholder="• Design and build scalable microservices&#10;• Write clean, testable code&#10;• Collaborate with cross-functional teams"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Candidate Qualifications & Requirements</label>
                            <textarea class="form-control" name="requirements" rows="4" placeholder="• Strong foundation in Data Structures and Algorithms&#10;• Excellent problem solving and debugging abilities&#10;• Strong communication skills"></textarea>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <button type="submit" class="btn btn-primary px-4 py-2.5 fw-semibold">
                            <i class="fa-solid fa-check-circle me-1"></i> Publish Job Opening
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
