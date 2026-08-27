<?php
/**
 * Public Homepage / Landing Page
 * Student Placement Portal
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Campus Placement Portal | Connect Students with Global Careers';
$activeNav = 'home';

$db = get_db();

// Handle Contact Form Submission
$contactSuccess = false;
$contactError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    if (!verify_csrf_token()) {
        $contactError = 'Session expired. Please try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (empty($name) || empty($email) || empty($subject) || empty($message)) {
            $contactError = 'Please complete all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $contactError = 'Please provide a valid email address.';
        } else {
            $driver = Database::getDriver();
            $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";
            $stmtC = $db->prepare("INSERT INTO contact_messages (name, email, subject, message, is_read, created_at) VALUES (?, ?, ?, ?, 0, {$timeSql})");
            if ($stmtC->execute([$name, $email, $subject, $message])) {
                $contactSuccess = true;
            } else {
                $contactError = 'Could not send your message. Please try again.';
            }
        }
    }
}

// Fetch Featured Jobs
$stmtJobs = $db->query("
    SELECT j.*, c.company_name, c.logo_path, c.industry, c.location as company_location
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    WHERE j.status = 'active' AND j.approval_status = 'approved'
    ORDER BY j.is_featured DESC, j.created_at DESC
    LIMIT 6
");
$featuredJobs = $stmtJobs->fetchAll();

// Fetch Partner Companies
$stmtComp = $db->query("
    SELECT c.*, COUNT(j.id) as active_jobs_count
    FROM companies c
    LEFT JOIN jobs j ON c.id = j.company_id AND j.status = 'active'
    WHERE c.approval_status = 'approved'
    GROUP BY c.id
    LIMIT 6
");
$partnerCompanies = $stmtComp->fetchAll();

// Fetch Placement Statistics
$totalPlaced = (int)$db->query("SELECT COUNT(*) FROM placements WHERE status = 'Accepted'")->fetchColumn();
$totalCompanies = (int)$db->query("SELECT COUNT(*) FROM companies WHERE approval_status = 'approved'")->fetchColumn();
$totalJobs = (int)$db->query("SELECT COUNT(*) FROM jobs WHERE status = 'active'")->fetchColumn();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<!-- 1. HERO SECTION -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <div class="d-inline-flex align-items-center gap-2 px-3 py-1.5 rounded-pill bg-primary-subtle border border-primary-subtle text-primary small fw-bold mb-3">
                    <i class="fa-solid fa-sparkles"></i> Campus Placement Season 2025-2026 Live
                </div>
                <h1 class="display-4 fw-extrabold font-heading mb-3" style="line-height: 1.15;">
                    Connecting Students with <span class="gradient-text">Career Opportunities</span>
                </h1>
                <p class="lead text-secondary mb-4" style="font-size: 1.15rem;">
                    A centralized campus placement management platform for <?= e(COLLEGE_NAME) ?>. Discover high-paying engineering roles, apply seamlessly, and launch your dream career.
                </p>

                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="<?= BASE_URL ?>/jobs.php" class="btn btn-primary btn-lg px-4 py-3 shadow d-flex align-items-center gap-2">
                        <i class="fa-solid fa-briefcase"></i> Explore Available Jobs
                    </a>
                    <a href="<?= BASE_URL ?>/auth/register.php?role=student" class="btn btn-outline-secondary btn-lg px-4 py-3">
                        Student Registration
                    </a>
                </div>

                <!-- Quick Stats Pill -->
                <div class="d-flex align-items-center gap-4 pt-3 border-top">
                    <div>
                        <div class="font-heading fw-bold fs-4 text-dark">36.0 LPA</div>
                        <div class="text-muted small">Highest CTC</div>
                    </div>
                    <div class="border-start ps-4">
                        <div class="font-heading fw-bold fs-4 text-primary">94.8%</div>
                        <div class="text-muted small">Placement Rate</div>
                    </div>
                    <div class="border-start ps-4">
                        <div class="font-heading fw-bold fs-4 text-success">150+</div>
                        <div class="text-muted small">Hiring Partners</div>
                    </div>
                </div>
            </div>

            <!-- Hero Illustration Card -->
            <div class="col-lg-6">
                <div class="position-relative">
                    <div class="portal-card p-4 p-md-5 bg-white shadow-xl position-relative z-2">
                        <div class="d-flex align-items-center justify-content-between mb-4">
                            <div class="d-flex align-items-center gap-3">
                                <div class="sidebar-brand-icon" style="width:48px;height:48px;">
                                    <i class="fa-solid fa-trophy text-white"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0">Placement Drive Feed</h5>
                                    <small class="text-muted">Live recruitment updates</small>
                                </div>
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5 rounded-pill">
                                <i class="fa-solid fa-circle text-success me-1" style="font-size:0.55rem;"></i> Active Now
                            </span>
                        </div>

                        <!-- Sample Live Placement Cards -->
                        <div class="d-flex flex-column gap-3">
                            <div class="p-3 rounded-3 bg-light border d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-3 bg-primary text-white d-flex align-items-center justify-content-center" style="width:40px;height:40px;">
                                        <i class="fa-brands fa-microsoft"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold small">Microsoft Corporation</div>
                                        <div class="text-muted" style="font-size:0.78rem;">Priya Sharma (IT) • Selected</div>
                                    </div>
                                </div>
                                <span class="badge bg-primary-subtle text-primary font-heading fw-bold">30.0 LPA</span>
                            </div>

                            <div class="p-3 rounded-3 bg-light border d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-3 bg-dark text-white d-flex align-items-center justify-content-center" style="width:40px;height:40px;">
                                        <i class="fa-brands fa-aws"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold small">Amazon Web Services</div>
                                        <div class="text-muted" style="font-size:0.78rem;">Ananya Iyer (CSE) • Selected</div>
                                    </div>
                                </div>
                                <span class="badge bg-success-subtle text-success font-heading fw-bold">34.0 LPA</span>
                            </div>

                            <div class="p-3 rounded-3 bg-light border d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-3 bg-info text-white d-flex align-items-center justify-content-center" style="width:40px;height:40px;">
                                        <i class="fa-solid fa-code"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold small">InnovateTech Solutions</div>
                                        <div class="text-muted" style="font-size:0.78rem;">Aarav Patel (CSE) • Selected</div>
                                    </div>
                                </div>
                                <span class="badge bg-purple-subtle text-purple font-heading fw-bold">15.0 LPA</span>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top text-center">
                            <a href="<?= BASE_URL ?>/jobs.php" class="small fw-bold text-primary">
                                View all current openings <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Floating Badge -->
                    <div class="floating-badge position-absolute" style="bottom: -20px; left: -20px; z-index: 3;">
                        <i class="fa-solid fa-shield-check text-success fs-4"></i>
                        <div>
                            <div class="fw-bold small">100% Verified Recruiters</div>
                            <div class="text-muted" style="font-size:0.72rem;">Strictly vetted campus drives</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. HOW IT WORKS -->
<section class="py-5 bg-white border-top border-bottom">
    <div class="container py-4">
        <div class="text-center max-w-700 mx-auto mb-5">
            <span class="badge bg-primary-subtle text-primary px-3 py-1.5 rounded-pill fw-bold text-uppercase" style="font-size:0.75rem;">Seamless Process</span>
            <h2 class="display-6 fw-bold font-heading mt-2">How The Placement Portal Works</h2>
            <p class="text-muted">A streamlined end-to-end recruitment pipeline designed for students and employers.</p>
        </div>

        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <div class="portal-card p-4 h-100 text-center">
                    <div class="stat-icon-wrapper bg-primary-subtle text-primary mx-auto mb-3">
                        <i class="fa-solid fa-user-pen"></i>
                    </div>
                    <h5 class="fw-bold mb-2">1. Build Your Profile</h5>
                    <p class="text-muted small mb-0">Fill in academic CGPA, verified technical skills, certifications, and GitHub project portfolio.</p>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="portal-card p-4 h-100 text-center">
                    <div class="stat-icon-wrapper bg-success-subtle text-success mx-auto mb-3">
                        <i class="fa-solid fa-file-arrow-up"></i>
                    </div>
                    <h5 class="fw-bold mb-2">2. Upload Resume</h5>
                    <p class="text-muted small mb-0">Upload your PDF resume with integrated in-browser preview and automated recruiter formatting.</p>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="portal-card p-4 h-100 text-center">
                    <div class="stat-icon-wrapper bg-info-subtle text-info mx-auto mb-3">
                        <i class="fa-solid fa-magnifying-glass-chart"></i>
                    </div>
                    <h5 class="fw-bold mb-2">3. Apply & Track</h5>
                    <p class="text-muted small mb-0">Apply with 1-click eligibility check and monitor real-time ATS status from Shortlist to Interview.</p>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="portal-card p-4 h-100 text-center">
                    <div class="stat-icon-wrapper bg-purple-subtle text-purple mx-auto mb-3">
                        <i class="fa-solid fa-handshake"></i>
                    </div>
                    <h5 class="fw-bold mb-2">4. Receive Offer</h5>
                    <p class="text-muted small mb-0">Attend interviews, receive official placement offers, and download verified institution offer letters.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3. FEATURED JOB OPENINGS -->
<section class="py-5 bg-body">
    <div class="container py-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4">
            <div>
                <span class="badge bg-primary-subtle text-primary px-3 py-1.5 rounded-pill fw-bold text-uppercase" style="font-size:0.75rem;">Career Openings</span>
                <h2 class="display-6 fw-bold font-heading mt-1">Featured Campus Drives</h2>
            </div>
            <a href="<?= BASE_URL ?>/jobs.php" class="btn btn-outline-primary mt-3 mt-md-0 fw-semibold">
                View All Jobs <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($featuredJobs as $job): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="portal-card p-4 h-100 d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center fw-bold text-primary font-heading" style="width:48px;height:48px;font-size:1.2rem;">
                                    <?= strtoupper(substr($job['company_name'], 0, 2)) ?>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark"><?= e($job['company_name']) ?></h6>
                                    <small class="text-muted"><i class="fa-solid fa-location-dot me-1"></i> <?= e($job['location']) ?></small>
                                </div>
                            </div>
                            <?= job_type_badge($job['job_type']) ?>
                        </div>

                        <h5 class="fw-bold font-heading mb-2">
                            <a href="<?= BASE_URL ?>/job-details.php?id=<?= $job['id'] ?>" class="text-dark hover-primary">
                                <?= e($job['title']) ?>
                            </a>
                        </h5>

                        <p class="text-muted small line-clamp-2 mb-3">
                            <?= e(substr($job['description'], 0, 120)) ?>...
                        </p>

                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <?php 
                            $skills = array_slice(explode(',', $job['skills_required']), 0, 3);
                            foreach ($skills as $sk): 
                            ?>
                                <span class="badge bg-light text-secondary border"><?= e(trim($sk)) ?></span>
                            <?php endforeach; ?>
                        </div>

                        <div class="mt-auto pt-3 border-top d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-muted" style="font-size:0.75rem;">Package (CTC)</div>
                                <div class="fw-extrabold text-primary font-heading"><?= e($job['salary_display']) ?></div>
                            </div>
                            <a href="<?= BASE_URL ?>/job-details.php?id=<?= $job['id'] ?>" class="btn btn-primary btn-sm px-3">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 4. TOP RECRUITING PARTNERS -->
<section class="py-5 bg-white border-top">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="badge bg-success-subtle text-success px-3 py-1.5 rounded-pill fw-bold text-uppercase" style="font-size:0.75rem;">Top Employers</span>
            <h2 class="display-6 fw-bold font-heading mt-2">Our Leading Recruitment Partners</h2>
            <p class="text-muted">Global technology giants and high-growth startups actively hiring from our campus.</p>
        </div>

        <div class="row g-4">
            <?php foreach ($partnerCompanies as $comp): ?>
                <div class="col-lg-3 col-md-6">
                    <div class="portal-card p-4 text-center h-100">
                        <div class="rounded-circle bg-primary-subtle text-primary mx-auto mb-3 d-flex align-items-center justify-content-center font-heading fw-bold" style="width:64px;height:64px;font-size:1.5rem;">
                            <?= strtoupper(substr($comp['company_name'], 0, 2)) ?>
                        </div>
                        <h5 class="fw-bold mb-1"><?= e($comp['company_name']) ?></h5>
                        <p class="text-muted small mb-2"><?= e($comp['industry']) ?></p>
                        <div class="badge bg-light text-dark border px-3 py-1.5 rounded-pill mb-3">
                            <i class="fa-solid fa-briefcase text-primary me-1"></i> <?= (int)$comp['active_jobs_count'] ?> Active Openings
                        </div>
                        <div>
                            <a href="<?= BASE_URL ?>/jobs.php?company_id=<?= $comp['id'] ?>" class="small fw-semibold text-primary">
                                View Openings <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 5. CONTACT & INQUIRY SECTION -->
<section class="py-5 bg-body border-top" id="contact">
    <div class="container py-4">
        <div class="row g-5 justify-content-center">
            <div class="col-lg-5">
                <span class="badge bg-primary-subtle text-primary px-3 py-1.5 rounded-pill fw-bold text-uppercase" style="font-size:0.75rem;">Get In Touch</span>
                <h2 class="display-6 fw-bold font-heading mt-2">Training & Placement Cell</h2>
                <p class="text-muted mb-4">
                    Have questions about the campus recruitment schedule, eligibility norms, or recruiter partnerships? Send us a message and our placement officers will assist you promptly.
                </p>

                <div class="d-flex flex-column gap-3">
                    <div class="d-flex align-items-start gap-3">
                        <div class="stat-icon-wrapper bg-primary-subtle text-primary" style="width:44px;height:44px;font-size:1.1rem;">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <div>
                            <div class="fw-bold small">Campus Address</div>
                            <div class="text-muted small"><?= e(COLLEGE_NAME) ?>, Academic Block IV, Bengaluru</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-3">
                        <div class="stat-icon-wrapper bg-success-subtle text-success" style="width:44px;height:44px;font-size:1.1rem;">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <div>
                            <div class="fw-bold small">Official Email</div>
                            <div class="text-muted small">placements@apextech.edu</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-3">
                        <div class="stat-icon-wrapper bg-warning-subtle text-warning-emphasis" style="width:44px;height:44px;font-size:1.1rem;">
                            <i class="fa-solid fa-phone"></i>
                        </div>
                        <div>
                            <div class="fw-bold small">Direct Helpline</div>
                            <div class="text-muted small">+91 (080) 2899-7700 / 7701</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="portal-card p-4 p-md-5">
                    <h4 class="fw-bold font-heading mb-3">Send Inquiry</h4>

                    <?php if ($contactSuccess): ?>
                        <div class="alert alert-success border-success-subtle d-flex align-items-center gap-2 mb-4">
                            <i class="fa-solid fa-circle-check fs-5"></i>
                            <div>Thank you! Your message has been recorded. Our placement coordinator will get back to you shortly.</div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($contactError)): ?>
                        <div class="alert alert-danger border-danger-subtle d-flex align-items-center gap-2 mb-4">
                            <i class="fa-solid fa-circle-exclamation fs-5"></i>
                            <div><?= e($contactError) ?></div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="#contact">
                        <?= csrf_field() ?>
                        <input type="hidden" name="contact_submit" value="1">

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Your Name *</label>
                                <input type="text" class="form-control" name="name" placeholder="John Doe" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Your Email *</label>
                                <input type="email" class="form-control" name="email" placeholder="name@domain.com" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Subject *</label>
                            <input type="text" class="form-control" name="subject" placeholder="e.g. Placement Drive Schedule / Recruitment Query" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Message *</label>
                            <textarea class="form-control" name="message" rows="4" placeholder="How can our placement cell assist you?" required></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2.5 fw-semibold d-flex align-items-center justify-content-center gap-2">
                            <span>Submit Message</span> <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
