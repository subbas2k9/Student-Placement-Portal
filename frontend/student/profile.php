<?php
/**
 * Student Profile Management (Personal, Academic, Skills, Projects, Certifications)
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
$activeTab = 'profile';
$pageTitle = 'My Profile & Portfolio';

$db = get_db();
$driver = Database::getDriver();
$activeSubTab = $_GET['tab'] ?? 'personal';

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired. Please try again.');
        header('Location: ' . BASE_URL . '/student/profile.php?tab=' . $activeSubTab);
        exit;
    }

    $action = $_POST['action'] ?? '';

    // 1. Update Personal & Contact Info
    if ($action === 'update_personal') {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $dob = !empty($_POST['dob']) ? $_POST['dob'] : null;
        $gender = $_POST['gender'] ?? null;
        $address = trim($_POST['address'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $linkedinUrl = trim($_POST['linkedin_url'] ?? '');
        $githubUrl = trim($_POST['github_url'] ?? '');
        $portfolioUrl = trim($_POST['portfolio_url'] ?? '');

        if (empty($fullName)) {
            set_flash_message('error', 'Full Name cannot be empty.');
        } else {
            $stmt = $db->prepare("
                UPDATE students SET
                    full_name = ?, phone = ?, dob = ?, gender = ?,
                    address = ?, bio = ?, linkedin_url = ?, github_url = ?, portfolio_url = ?
                WHERE id = ?
            ");
            $stmt->execute([$fullName, $phone, $dob, $gender, $address, $bio, $linkedinUrl, $githubUrl, $portfolioUrl, $studentId]);
            set_flash_message('success', 'Personal information updated successfully.');
        }
        header('Location: ' . BASE_URL . '/student/profile.php?tab=personal');
        exit;
    }

    // 2. Update Academic Information
    if ($action === 'update_academic') {
        $department = trim($_POST['department'] ?? '');
        $course = trim($_POST['course'] ?? 'B.Tech');
        $currentSemester = (int)($_POST['current_semester'] ?? 7);
        $cgpa = (float)($_POST['cgpa'] ?? 0.0);
        $graduationYear = (int)($_POST['graduation_year'] ?? 2026);
        $rollNumber = trim($_POST['roll_number'] ?? '');

        if (empty($department) || empty($rollNumber)) {
            set_flash_message('error', 'Department and Roll Number are required.');
        } else {
            $stmt = $db->prepare("
                UPDATE students SET
                    roll_number = ?, department = ?, course = ?,
                    current_semester = ?, cgpa = ?, graduation_year = ?
                WHERE id = ?
            ");
            $stmt->execute([$rollNumber, $department, $course, $currentSemester, $cgpa, $graduationYear, $studentId]);
            set_flash_message('success', 'Academic records updated successfully.');
        }
        header('Location: ' . BASE_URL . '/student/profile.php?tab=academic');
        exit;
    }

    // 3. Add Technical Skill
    if ($action === 'add_skill') {
        $skillName = trim($_POST['skill_name'] ?? '');
        $proficiency = $_POST['proficiency'] ?? 'Intermediate';

        if (!empty($skillName)) {
            $stmt = $db->prepare("INSERT INTO student_skills (student_id, skill_name, proficiency) VALUES (?, ?, ?)");
            $stmt->execute([$studentId, $skillName, $proficiency]);
            set_flash_message('success', "Added skill '{$skillName}'.");
        }
        header('Location: ' . BASE_URL . '/student/profile.php?tab=skills');
        exit;
    }

    // 4. Delete Skill
    if ($action === 'delete_skill') {
        $skillId = (int)($_POST['skill_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM student_skills WHERE id = ? AND student_id = ?");
        $stmt->execute([$skillId, $studentId]);
        set_flash_message('success', 'Skill removed.');
        header('Location: ' . BASE_URL . '/student/profile.php?tab=skills');
        exit;
    }

    // 5. Add Project
    if ($action === 'add_project') {
        $title = trim($_POST['title'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $tech = trim($_POST['technologies'] ?? '');
        $projectUrl = trim($_POST['project_url'] ?? '');
        $repoUrl = trim($_POST['repo_url'] ?? '');

        if (empty($title) || empty($desc)) {
            set_flash_message('error', 'Project title and description are required.');
        } else {
            $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";
            $stmt = $db->prepare("INSERT INTO projects (student_id, title, description, technologies, project_url, repo_url, created_at) VALUES (?, ?, ?, ?, ?, ?, {$timeSql})");
            $stmt->execute([$studentId, $title, $desc, $tech, $projectUrl, $repoUrl]);
            set_flash_message('success', 'Project added successfully.');
        }
        header('Location: ' . BASE_URL . '/student/profile.php?tab=projects');
        exit;
    }

    // 6. Delete Project
    if ($action === 'delete_project') {
        $projId = (int)($_POST['project_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM projects WHERE id = ? AND student_id = ?");
        $stmt->execute([$projId, $studentId]);
        set_flash_message('success', 'Project removed.');
        header('Location: ' . BASE_URL . '/student/profile.php?tab=projects');
        exit;
    }

    // 7. Add Certification
    if ($action === 'add_certification') {
        $certName = trim($_POST['certificate_name'] ?? '');
        $issuer = trim($_POST['issuing_organization'] ?? '');
        $issueDate = !empty($_POST['issue_date']) ? $_POST['issue_date'] : null;
        $credId = trim($_POST['credential_id'] ?? '');
        $credUrl = trim($_POST['credential_url'] ?? '');

        if (empty($certName) || empty($issuer)) {
            set_flash_message('error', 'Certificate name and issuing organization are required.');
        } else {
            $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";
            $stmt = $db->prepare("INSERT INTO certifications (student_id, certificate_name, issuing_organization, issue_date, credential_id, credential_url, created_at) VALUES (?, ?, ?, ?, ?, ?, {$timeSql})");
            $stmt->execute([$studentId, $certName, $issuer, $issueDate, $credId, $credUrl]);
            set_flash_message('success', 'Certification added.');
        }
        header('Location: ' . BASE_URL . '/student/profile.php?tab=certifications');
        exit;
    }

    // 8. Delete Certification
    if ($action === 'delete_certification') {
        $certId = (int)($_POST['cert_id'] ?? 0);
        $stmt = $db->prepare("DELETE FROM certifications WHERE id = ? AND student_id = ?");
        $stmt->execute([$certId, $studentId]);
        set_flash_message('success', 'Certification removed.');
        header('Location: ' . BASE_URL . '/student/profile.php?tab=certifications');
        exit;
    }
}

// Fetch Fresh Data
$stmtStudent = $db->prepare("SELECT * FROM students WHERE id = ?");
$stmtStudent->execute([$studentId]);
$student = $stmtStudent->fetch();

$stmtSkills = $db->prepare("SELECT * FROM student_skills WHERE student_id = ? ORDER BY id ASC");
$stmtSkills->execute([$studentId]);
$skillsList = $stmtSkills->fetchAll();

$stmtProjects = $db->prepare("SELECT * FROM projects WHERE student_id = ? ORDER BY id DESC");
$stmtProjects->execute([$studentId]);
$projectsList = $stmtProjects->fetchAll();

$stmtCerts = $db->prepare("SELECT * FROM certifications WHERE student_id = ? ORDER BY id DESC");
$stmtCerts->execute([$studentId]);
$certsList = $stmtCerts->fetchAll();

$completion = calculate_profile_completion($studentId);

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
                <h5 class="fw-bold font-heading mb-0">Student Profile & Career Portfolio</h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill font-heading">
                    Completion: <?= $completion['percentage'] ?>%
                </span>
            </div>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Navigation Tabs -->
            <ul class="nav nav-pills bg-white p-1.5 rounded-4 shadow-sm border mb-4" id="profileTab" role="tablist">
                <li class="nav-item">
                    <a class="nav-link fw-semibold <?= $activeSubTab === 'personal' ? 'active' : '' ?>" href="?tab=personal">
                        <i class="fa-solid fa-user me-1"></i> Personal Info
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold <?= $activeSubTab === 'academic' ? 'active' : '' ?>" href="?tab=academic">
                        <i class="fa-solid fa-graduation-cap me-1"></i> Academics
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold <?= $activeSubTab === 'skills' ? 'active' : '' ?>" href="?tab=skills">
                        <i class="fa-solid fa-code me-1"></i> Technical Skills (<?= count($skillsList) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold <?= $activeSubTab === 'projects' ? 'active' : '' ?>" href="?tab=projects">
                        <i class="fa-solid fa-diagram-project me-1"></i> Projects (<?= count($projectsList) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold <?= $activeSubTab === 'certifications' ? 'active' : '' ?>" href="?tab=certifications">
                        <i class="fa-solid fa-certificate me-1"></i> Certifications (<?= count($certsList) ?>)
                    </a>
                </li>
            </ul>

            <div class="tab-content">
                <!-- 1. PERSONAL INFORMATION TAB -->
                <?php if ($activeSubTab === 'personal'): ?>
                    <div class="portal-card p-4 p-md-5">
                        <h5 class="fw-bold font-heading mb-4"><i class="fa-solid fa-id-card text-primary me-2"></i> Personal & Contact Details</h5>

                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_personal">

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Full Legal Name *</label>
                                    <input type="text" class="form-control" name="full_name" value="<?= e($student['full_name']) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Primary Email Address</label>
                                    <input type="email" class="form-control bg-light" value="<?= e($user['email']) ?>" readonly disabled>
                                    <small class="text-muted" style="font-size:0.75rem;">Contact placement admin to modify institutional email.</small>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Phone Number</label>
                                    <input type="tel" class="form-control" name="phone" value="<?= e($student['phone']) ?>" placeholder="+91 9876543210">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Date of Birth</label>
                                    <input type="date" class="form-control" name="dob" value="<?= e($student['dob']) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Gender</label>
                                    <select class="form-select" name="gender">
                                        <option value="">-- Select --</option>
                                        <option value="Male" <?= ($student['gender'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
                                        <option value="Female" <?= ($student['gender'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
                                        <option value="Other" <?= ($student['gender'] ?? '') === 'Other' ? 'selected' : '' ?>>Other</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Residential / Correspondence Address</label>
                                <textarea class="form-control" name="address" rows="2" placeholder="Full permanent address..."><?= e($student['address']) ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Professional Bio / Summary</label>
                                <textarea class="form-control" name="bio" rows="3" placeholder="A short 2-3 sentence overview of your career aspirations and technical interests..."><?= e($student['bio']) ?></textarea>
                            </div>

                            <h6 class="fw-bold font-heading text-primary mt-4 mb-3"><i class="fa-solid fa-link me-1"></i> Professional Online Presence</h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold"><i class="fa-brands fa-linkedin text-primary me-1"></i> LinkedIn Profile URL</label>
                                    <input type="url" class="form-control" name="linkedin_url" value="<?= e($student['linkedin_url']) ?>" placeholder="https://linkedin.com/in/username">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold"><i class="fa-brands fa-github text-dark me-1"></i> GitHub Profile URL</label>
                                    <input type="url" class="form-control" name="github_url" value="<?= e($student['github_url']) ?>" placeholder="https://github.com/username">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold"><i class="fa-solid fa-globe text-success me-1"></i> Portfolio Website URL</label>
                                    <input type="url" class="form-control" name="portfolio_url" value="<?= e($student['portfolio_url']) ?>" placeholder="https://myportfolio.dev">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- 2. ACADEMIC INFORMATION TAB -->
                <?php if ($activeSubTab === 'academic'): ?>
                    <div class="portal-card p-4 p-md-5">
                        <h5 class="fw-bold font-heading mb-4"><i class="fa-solid fa-graduation-cap text-primary me-2"></i> Academic Records & Eligibility</h5>

                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_academic">

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">College / Institution</label>
                                    <input type="text" class="form-control bg-light" value="<?= e($student['college_name'] ?? COLLEGE_NAME) ?>" readonly disabled>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">University Roll / Reg Number *</label>
                                    <input type="text" class="form-control" name="roll_number" value="<?= e($student['roll_number']) ?>" required>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Department / Engineering Branch *</label>
                                    <select class="form-select" name="department" required>
                                        <option value="Computer Science & Engineering" <?= $student['department'] === 'Computer Science & Engineering' ? 'selected' : '' ?>>Computer Science & Engineering</option>
                                        <option value="Information Technology" <?= $student['department'] === 'Information Technology' ? 'selected' : '' ?>>Information Technology</option>
                                        <option value="Electronics & Communication" <?= $student['department'] === 'Electronics & Communication' ? 'selected' : '' ?>>Electronics & Communication</option>
                                        <option value="Mechanical Engineering" <?= $student['department'] === 'Mechanical Engineering' ? 'selected' : '' ?>>Mechanical Engineering</option>
                                        <option value="Electrical & Electronics" <?= $student['department'] === 'Electrical & Electronics' ? 'selected' : '' ?>>Electrical & Electronics</option>
                                        <option value="Civil Engineering" <?= $student['department'] === 'Civil Engineering' ? 'selected' : '' ?>>Civil Engineering</option>
                                        <option value="Master of Business Administration (MBA)" <?= str_contains($student['department'], 'MBA') ? 'selected' : '' ?>>MBA / Management</option>
                                        <option value="Master of Computer Applications (MCA)" <?= str_contains($student['department'], 'MCA') ? 'selected' : '' ?>>MCA</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Degree / Program</label>
                                    <input type="text" class="form-control" name="course" value="<?= e($student['course'] ?? 'B.Tech / B.E.') ?>">
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Current Semester</label>
                                    <select class="form-select" name="current_semester">
                                        <?php for ($sem = 1; $sem <= 8; $sem++): ?>
                                            <option value="<?= $sem ?>" <?= ((int)$student['current_semester'] === $sem) ? 'selected' : '' ?>>Semester <?= $sem ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Cumulative CGPA (out of 10) *</label>
                                    <input type="number" step="0.01" min="0" max="10" class="form-control" name="cgpa" value="<?= e($student['cgpa']) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-semibold">Year of Graduation *</label>
                                    <select class="form-select" name="graduation_year">
                                        <option value="2026" <?= (int)$student['graduation_year'] === 2026 ? 'selected' : '' ?>>2026</option>
                                        <option value="2027" <?= (int)$student['graduation_year'] === 2027 ? 'selected' : '' ?>>2027</option>
                                        <option value="2025" <?= (int)$student['graduation_year'] === 2025 ? 'selected' : '' ?>>2025</option>
                                    </select>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Save Academic Information
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- 3. TECHNICAL SKILLS TAB -->
                <?php if ($activeSubTab === 'skills'): ?>
                    <div class="row g-4">
                        <div class="col-lg-4">
                            <div class="portal-card p-4">
                                <h5 class="fw-bold font-heading mb-3"><i class="fa-solid fa-plus-circle text-primary me-1"></i> Add New Skill</h5>
                                <form method="POST" action="">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="add_skill">

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Skill Name</label>
                                        <input type="text" class="form-control" name="skill_name" placeholder="e.g. Python, Docker, Spring Boot" required>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label small fw-semibold">Proficiency Level</label>
                                        <select class="form-select" name="proficiency">
                                            <option value="Beginner">Beginner</option>
                                            <option value="Intermediate" selected>Intermediate</option>
                                            <option value="Advanced">Advanced</option>
                                            <option value="Expert">Expert</option>
                                        </select>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                                        <i class="fa-solid fa-plus me-1"></i> Add Skill
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="col-lg-8">
                            <div class="portal-card p-4">
                                <h5 class="fw-bold font-heading mb-3">Your Technical Skills (<?= count($skillsList) ?>)</h5>
                                <?php if (empty($skillsList)): ?>
                                    <p class="text-muted small text-center my-4">No technical skills added yet. Add at least 3 skills to reach 100% profile score.</p>
                                <?php else: ?>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php foreach ($skillsList as $sk): ?>
                                            <div class="skill-pill">
                                                <span><?= e($sk['skill_name']) ?></span>
                                                <span class="badge bg-white text-primary border" style="font-size:0.7rem;"><?= e($sk['proficiency']) ?></span>
                                                <form method="POST" action="" class="d-inline" onsubmit="return confirm('Remove skill?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete_skill">
                                                    <input type="hidden" name="skill_id" value="<?= $sk['id'] ?>">
                                                    <button type="submit" class="remove-skill-btn"><i class="fa-solid fa-xmark"></i></button>
                                                </form>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- 4. PROJECTS TAB -->
                <?php if ($activeSubTab === 'projects'): ?>
                    <div class="row g-4">
                        <div class="col-lg-5">
                            <div class="portal-card p-4">
                                <h5 class="fw-bold font-heading mb-3"><i class="fa-solid fa-circle-plus text-primary me-1"></i> Add Portfolio Project</h5>
                                <form method="POST" action="">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="add_project">

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Project Title *</label>
                                        <input type="text" class="form-control" name="title" placeholder="e.g. Distributed Task Queue" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Technologies Used</label>
                                        <input type="text" class="form-control" name="technologies" placeholder="e.g. Java, Redis, Docker, React">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Description *</label>
                                        <textarea class="form-control" name="description" rows="3" placeholder="Describe problem solved, architecture, and key achievements..." required></textarea>
                                    </div>

                                    <div class="row g-2 mb-4">
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold">GitHub Repo URL</label>
                                            <input type="url" class="form-control form-control-sm" name="repo_url" placeholder="https://github.com/...">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold">Live Demo URL</label>
                                            <input type="url" class="form-control form-control-sm" name="project_url" placeholder="https://demo.app">
                                        </div>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                                        <i class="fa-solid fa-plus me-1"></i> Add Project
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="col-lg-7">
                            <div class="portal-card p-4">
                                <h5 class="fw-bold font-heading mb-3">Showcased Projects (<?= count($projectsList) ?>)</h5>
                                <?php if (empty($projectsList)): ?>
                                    <p class="text-muted small text-center my-4">No projects added yet.</p>
                                <?php else: ?>
                                    <div class="d-flex flex-column gap-3">
                                        <?php foreach ($projectsList as $pj): ?>
                                            <div class="p-3 bg-light rounded-3 border">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 class="fw-bold mb-0 text-dark"><?= e($pj['title']) ?></h6>
                                                    <form method="POST" action="" onsubmit="return confirm('Delete project?');">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="action" value="delete_project">
                                                        <input type="hidden" name="project_id" value="<?= $pj['id'] ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Delete"><i class="fa-solid fa-trash-can"></i></button>
                                                    </form>
                                                </div>
                                                <p class="text-secondary small mb-2"><?= nl2br(e($pj['description'])) ?></p>
                                                <?php if (!empty($pj['technologies'])): ?>
                                                    <div class="small text-muted mb-2">
                                                        <i class="fa-solid fa-wrench text-primary me-1"></i> Tech: <strong><?= e($pj['technologies']) ?></strong>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="d-flex gap-3 small">
                                                    <?php if (!empty($pj['repo_url'])): ?>
                                                        <a href="<?= e($pj['repo_url']) ?>" target="_blank" class="fw-semibold text-dark"><i class="fa-brands fa-github me-1"></i> Source Code</a>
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
                        </div>
                    </div>
                <?php endif; ?>

                <!-- 5. CERTIFICATIONS TAB -->
                <?php if ($activeSubTab === 'certifications'): ?>
                    <div class="row g-4">
                        <div class="col-lg-5">
                            <div class="portal-card p-4">
                                <h5 class="fw-bold font-heading mb-3"><i class="fa-solid fa-award text-primary me-1"></i> Add Certification</h5>
                                <form method="POST" action="">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="add_certification">

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Certificate Name *</label>
                                        <input type="text" class="form-control" name="certificate_name" placeholder="e.g. AWS Certified Solutions Architect" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Issuing Organization *</label>
                                        <input type="text" class="form-control" name="issuing_organization" placeholder="e.g. Amazon Web Services, Oracle, Google" required>
                                    </div>

                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold">Issue Date</label>
                                            <input type="date" class="form-control form-control-sm" name="issue_date">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small fw-semibold">Credential ID</label>
                                            <input type="text" class="form-control form-control-sm" name="credential_id" placeholder="ID or License #">
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label class="form-label small fw-semibold">Verification URL</label>
                                        <input type="url" class="form-control" name="credential_url" placeholder="https://verify.issuer.com/...">
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                                        <i class="fa-solid fa-plus me-1"></i> Add Certificate
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="col-lg-7">
                            <div class="portal-card p-4">
                                <h5 class="fw-bold font-heading mb-3">Verified Certifications (<?= count($certsList) ?>)</h5>
                                <?php if (empty($certsList)): ?>
                                    <p class="text-muted small text-center my-4">No certifications added yet.</p>
                                <?php else: ?>
                                    <div class="d-flex flex-column gap-3">
                                        <?php foreach ($certsList as $ct): ?>
                                            <div class="p-3 bg-light rounded-3 border d-flex align-items-center justify-content-between">
                                                <div>
                                                    <h6 class="fw-bold mb-0 text-dark"><?= e($ct['certificate_name']) ?></h6>
                                                    <div class="small text-muted">
                                                        <span>Issued by <strong><?= e($ct['issuing_organization']) ?></strong></span>
                                                        <?php if (!empty($ct['issue_date'])): ?>
                                                            <span> • <?= format_date($ct['issue_date']) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php if (!empty($ct['credential_url'])): ?>
                                                        <a href="<?= e($ct['credential_url']) ?>" target="_blank" class="small text-primary fw-semibold"><i class="fa-solid fa-badge-check me-1"></i> Verify Credential</a>
                                                    <?php endif; ?>
                                                </div>
                                                <form method="POST" action="" onsubmit="return confirm('Delete certificate?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="action" value="delete_certification">
                                                    <input type="hidden" name="cert_id" value="<?= $ct['id'] ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2" title="Delete"><i class="fa-solid fa-trash-can"></i></button>
                                                </form>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
