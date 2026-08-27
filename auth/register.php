<?php
/**
 * User Registration Page (Student & Recruiter)
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    $user = current_user();
    header('Location: ' . get_dashboard_url_for_role($user['role'] ?? ''));
    exit;
}

$pageTitle = 'Register Account | Placement Portal';
$activeRole = $_GET['role'] ?? 'student';
$activeRole = in_array($activeRole, ['student', 'recruiter']) ? $activeRole : 'student';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $error = 'Security session expired. Please refresh the page and try again.';
    } else {
        $db = get_db();
        $role = $_POST['reg_role'] ?? 'student';
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters in length.';
        } elseif ($password !== $passwordConfirm) {
            $error = 'The two passwords entered do not match.';
        } else {
            // Check if email already exists
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'An account with this email address already exists. Please sign in instead.';
            } else {
                $passHash = password_hash($password, PASSWORD_BCRYPT);
                $driver = Database::getDriver();

                if ($role === 'student') {
                    $fullName = trim($_POST['full_name'] ?? '');
                    $rollNumber = trim($_POST['roll_number'] ?? '');
                    $phone = trim($_POST['phone'] ?? '');
                    $department = trim($_POST['department'] ?? '');
                    $course = trim($_POST['course'] ?? 'B.Tech');
                    $currentSemester = (int)($_POST['current_semester'] ?? 7);
                    $cgpa = (float)($_POST['cgpa'] ?? 0.0);
                    $graduationYear = (int)($_POST['graduation_year'] ?? 2026);

                    // Check roll number uniqueness
                    $stmtRoll = $db->prepare("SELECT id FROM students WHERE roll_number = ?");
                    $stmtRoll->execute([$rollNumber]);
                    if ($stmtRoll->fetch()) {
                        $error = 'A student with this University Roll Number is already registered.';
                    } elseif (empty($fullName) || empty($rollNumber) || empty($department)) {
                        $error = 'Please fill in all required academic fields.';
                    } else {
                        try {
                            $db->beginTransaction();

                            $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";
                            $stmtU = $db->prepare("INSERT INTO users (email, password, role, status, created_at) VALUES (?, ?, 'student', 'active', {$timeSql})");
                            $stmtU->execute([$email, $passHash]);
                            $userId = (int)$db->lastInsertId();

                            $stmtS = $db->prepare("INSERT INTO students (user_id, full_name, roll_number, phone, department, course, current_semester, cgpa, graduation_year, placement_status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Unplaced', {$timeSql})");
                            $stmtS->execute([$userId, $fullName, $rollNumber, $phone, $department, $course, $currentSemester, $cgpa, $graduationYear]);

                            // Send welcome notification
                            send_notification($userId, '👋 Welcome to Apex Placement Portal', 'Your student account is now active. Please complete your profile and upload your resume to start applying for jobs.', 'success', 'student/profile.php');

                            $db->commit();

                            // Auto login
                            $stmtFetch = $db->prepare("SELECT * FROM users WHERE id = ?");
                            $stmtFetch->execute([$userId]);
                            login_user($stmtFetch->fetch());

                            redirect_with_message(BASE_URL . '/student/dashboard.php', 'success', 'Registration successful! Welcome to your student dashboard.');
                        } catch (Exception $e) {
                            if ($db->inTransaction()) $db->rollBack();
                            $error = 'An error occurred during registration: ' . $e->getMessage();
                        }
                    }
                } elseif ($role === 'recruiter') {
                    $companyName = trim($_POST['company_name'] ?? '');
                    $companyType = trim($_POST['company_type'] ?? 'Product MNC');
                    $industry = trim($_POST['industry'] ?? 'Information Technology');
                    $website = trim($_POST['website'] ?? '');
                    $location = trim($_POST['location'] ?? 'Bengaluru');
                    $hrName = trim($_POST['hr_name'] ?? '');
                    $hrDesignation = trim($_POST['hr_designation'] ?? 'Talent Lead');
                    $contactPhone = trim($_POST['contact_phone'] ?? '');

                    if (empty($companyName) || empty($hrName)) {
                        $error = 'Please fill in the Company Name and HR Contact Name.';
                    } else {
                        try {
                            $db->beginTransaction();
                            $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";

                            $stmtU = $db->prepare("INSERT INTO users (email, password, role, status, created_at) VALUES (?, ?, 'recruiter', 'active', {$timeSql})");
                            $stmtU->execute([$email, $passHash]);
                            $userId = (int)$db->lastInsertId();

                            $stmtC = $db->prepare("INSERT INTO companies (user_id, company_name, company_type, industry, website, location, hr_name, hr_designation, contact_email, contact_phone, approval_status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved', {$timeSql})");
                            $stmtC->execute([$userId, $companyName, $companyType, $industry, $website, $location, $hrName, $hrDesignation, $email, $contactPhone]);

                            // Send welcome notification
                            send_notification($userId, '🏢 Welcome to Employer Portal', 'Your company profile is active. You can now post campus job openings and review candidate applications.', 'success', 'recruiter/create-job.php');

                            $db->commit();

                            $stmtFetch = $db->prepare("SELECT * FROM users WHERE id = ?");
                            $stmtFetch->execute([$userId]);
                            login_user($stmtFetch->fetch());

                            redirect_with_message(BASE_URL . '/recruiter/dashboard.php', 'success', 'Company account created successfully! Welcome to the recruiter portal.');
                        } catch (Exception $e) {
                            if ($db->inTransaction()) $db->rollBack();
                            $error = 'An error occurred during company registration: ' . $e->getMessage();
                        }
                    }
                }
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/navbar.php';
?>

<div class="py-5 bg-body">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-md-10">

                <div class="portal-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="sidebar-brand-icon mx-auto mb-3" style="width:48px;height:48px;font-size:1.35rem;">
                            <i class="fa-solid fa-user-plus"></i>
                        </div>
                        <h3 class="font-heading fw-bold">Create an Account</h3>
                        <p class="text-muted small">Join the Apex Campus Placement network</p>
                    </div>

                    <?= render_flash_messages() ?>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger border-danger-subtle d-flex align-items-center gap-2 mb-4">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <div><?= e($error) ?></div>
                        </div>
                    <?php endif; ?>

                    <!-- Role Switcher Tabs -->
                    <ul class="nav nav-pills nav-fill bg-light p-1 rounded-3 mb-4 border" id="regTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-semibold <?= $activeRole === 'student' ? 'active' : '' ?>" id="student-tab" data-bs-toggle="tab" data-bs-target="#student-panel" type="button" role="tab" onclick="document.getElementById('reg_role_input').value='student'">
                                <i class="fa-solid fa-user-graduate me-1"></i> I'm a Student
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-semibold <?= $activeRole === 'recruiter' ? 'active' : '' ?>" id="recruiter-tab" data-bs-toggle="tab" data-bs-target="#recruiter-panel" type="button" role="tab" onclick="document.getElementById('reg_role_input').value='recruiter'">
                                <i class="fa-solid fa-building me-1"></i> I'm an Employer / Recruiter
                            </button>
                        </li>
                    </ul>

                    <form method="POST" action="" class="needs-validation">
                        <?= csrf_field() ?>
                        <input type="hidden" name="reg_role" id="reg_role_input" value="<?= e($activeRole) ?>">

                        <div class="tab-content" id="regTabContent">

                            <!-- STUDENT TAB -->
                            <div class="tab-pane fade <?= $activeRole === 'student' ? 'show active' : '' ?>" id="student-panel" role="tabpanel">
                                <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-id-card me-1"></i> Student Academic & Personal Details</h6>
                                
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Full Name *</label>
                                        <input type="text" class="form-control" name="full_name" placeholder="e.g. Rohan Sharma" value="<?= e($_POST['full_name'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">University Roll / Reg Number *</label>
                                        <input type="text" class="form-control" name="roll_number" placeholder="e.g. 2022CSE105" value="<?= e($_POST['roll_number'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Department / Branch *</label>
                                        <select class="form-select" name="department">
                                            <option value="">-- Select Department --</option>
                                            <option value="Computer Science & Engineering">Computer Science & Engineering</option>
                                            <option value="Information Technology">Information Technology</option>
                                            <option value="Electronics & Communication">Electronics & Communication</option>
                                            <option value="Mechanical Engineering">Mechanical Engineering</option>
                                            <option value="Electrical & Electronics">Electrical & Electronics</option>
                                            <option value="Civil Engineering">Civil Engineering</option>
                                            <option value="Master of Business Administration (MBA)">MBA / Management</option>
                                            <option value="Master of Computer Applications (MCA)">MCA</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <label class="form-label small fw-semibold">Current CGPA *</label>
                                        <input type="number" step="0.01" min="0" max="10" class="form-control" name="cgpa" placeholder="e.g. 8.75" value="<?= e($_POST['cgpa'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <label class="form-label small fw-semibold">Graduation Year *</label>
                                        <select class="form-select" name="graduation_year">
                                            <option value="2026" selected>2026</option>
                                            <option value="2027">2027</option>
                                            <option value="2025">2025</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Phone Number</label>
                                        <input type="tel" class="form-control" name="phone" placeholder="+91 98765 43210" value="<?= e($_POST['phone'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Course / Degree</label>
                                        <input type="text" class="form-control" name="course" value="B.Tech / B.E.">
                                    </div>
                                </div>
                            </div>

                            <!-- RECRUITER TAB -->
                            <div class="tab-pane fade <?= $activeRole === 'recruiter' ? 'show active' : '' ?>" id="recruiter-panel" role="tabpanel">
                                <h6 class="fw-bold text-success mb-3"><i class="fa-solid fa-building me-1"></i> Company & Recruiter Profile</h6>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Company / Organization Name *</label>
                                        <input type="text" class="form-control" name="company_name" placeholder="e.g. NovaTech Global" value="<?= e($_POST['company_name'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Industry / Domain</label>
                                        <input type="text" class="form-control" name="industry" placeholder="e.g. Cloud SaaS, AI, Fintech" value="<?= e($_POST['industry'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">HR Contact Full Name *</label>
                                        <input type="text" class="form-control" name="hr_name" placeholder="e.g. Priya Nair" value="<?= e($_POST['hr_name'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Designation</label>
                                        <input type="text" class="form-control" name="hr_designation" placeholder="e.g. Campus Talent Lead" value="<?= e($_POST['hr_designation'] ?? '') ?>">
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Company Website</label>
                                        <input type="url" class="form-control" name="website" placeholder="https://example.com" value="<?= e($_POST['website'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Office Location / City</label>
                                        <input type="text" class="form-control" name="location" placeholder="e.g. Bengaluru, Hyderabad" value="<?= e($_POST['location'] ?? '') ?>">
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- Common Account Credentials -->
                        <div class="border-top pt-3 mt-3">
                            <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-shield-halved me-1"></i> Account Credentials</h6>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Official / College Email Address *</label>
                                <input type="email" class="form-control" name="email" placeholder="name@domain.com" value="<?= e($_POST['email'] ?? '') ?>" required>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Password *</label>
                                    <input type="password" class="form-control" name="password" placeholder="Min. 6 characters" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Confirm Password *</label>
                                    <input type="password" class="form-control" name="password_confirm" placeholder="Re-enter password" required>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2.5 fw-semibold d-flex align-items-center justify-content-center gap-2">
                            <span>Create Account</span> <i class="fa-solid fa-user-check"></i>
                        </button>
                    </form>

                    <div class="text-center mt-4 pt-3 border-top">
                        <span class="text-muted small">Already have an account? </span>
                        <a href="<?= BASE_URL ?>/auth/login.php" class="small fw-bold text-primary">Sign In</a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
