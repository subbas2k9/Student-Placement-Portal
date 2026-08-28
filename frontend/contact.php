<?php
/**
 * Contact & Support Page
 * Student Placement Portal
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Contact Placement Cell | ' . COLLEGE_NAME;
$activeNav = 'contact';

$db = get_db();
$contactSuccess = false;
$contactError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $contactError = 'Session expired. Please refresh and try again.';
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
                $contactError = 'Failed to submit inquiry. Please try again.';
            }
        }
    }
}

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<div class="bg-light py-4 border-bottom">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Contact Placement Cell</li>
            </ol>
        </nav>
        <h2 class="font-heading fw-bold mb-0">Contact & Support</h2>
        <p class="text-muted small mb-0">Get in touch with the Training and Placement Cell coordinators.</p>
    </div>
</div>

<div class="container py-5">
    <div class="row g-5">
        <div class="col-lg-5">
            <div class="portal-card p-4 p-md-5 h-100">
                <h4 class="font-heading fw-bold text-primary mb-3">Placement Office</h4>
                <p class="text-muted small mb-4">Our dedicated team coordinates student readiness, company registration, and on-campus recruitment events.</p>

                <div class="d-flex flex-column gap-4">
                    <div class="d-flex align-items-start gap-3">
                        <div class="stat-icon-wrapper bg-primary-subtle text-primary">
                            <i class="fa-solid fa-location-dot"></i>
                        </div>
                        <div>
                            <div class="fw-bold small">Campus Location</div>
                            <div class="text-muted small"><?= e(COLLEGE_NAME) ?></div>
                            <div class="text-muted small">Training & Placement Center, Block IV, Ground Floor</div>
                            <div class="text-muted small">Bengaluru, Karnataka - 560100</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-3">
                        <div class="stat-icon-wrapper bg-success-subtle text-success">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <div>
                            <div class="fw-bold small">Official Emails</div>
                            <div class="text-muted small">placements@apextech.edu (General Queries)</div>
                            <div class="text-muted small">recruiter.relations@apextech.edu (Corporate Partnerships)</div>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-3">
                        <div class="stat-icon-wrapper bg-warning-subtle text-warning-emphasis">
                            <i class="fa-solid fa-phone"></i>
                        </div>
                        <div>
                            <div class="fw-bold small">Office Helplines</div>
                            <div class="text-muted small">+91 (080) 2899-7700 (Direct Desk)</div>
                            <div class="text-muted small">Mon - Sat: 9:00 AM - 5:30 PM</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="portal-card p-4 p-md-5">
                <h4 class="font-heading fw-bold mb-3">Send Us a Direct Message</h4>

                <?php if ($contactSuccess): ?>
                    <div class="alert alert-success border-success-subtle d-flex align-items-center gap-2 mb-4">
                        <i class="fa-solid fa-circle-check fs-5"></i>
                        <div>Thank you for reaching out! Your message has been sent to our placement officers.</div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($contactError)): ?>
                    <div class="alert alert-danger border-danger-subtle d-flex align-items-center gap-2 mb-4">
                        <i class="fa-solid fa-circle-exclamation fs-5"></i>
                        <div><?= e($contactError) ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <?= csrf_field() ?>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Your Full Name *</label>
                            <input type="text" class="form-control" name="name" placeholder="John Doe" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email Address *</label>
                            <input type="email" class="form-control" name="email" placeholder="name@domain.com" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Subject / Purpose *</label>
                        <input type="text" class="form-control" name="subject" placeholder="e.g. Recruiter Campus Drive Slot Request" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Detailed Message *</label>
                        <textarea class="form-control" name="message" rows="5" placeholder="Write your inquiry or feedback..." required></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2.5 fw-semibold d-flex align-items-center justify-content-center gap-2">
                        <span>Send Message</span> <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
