<?php
/**
 * Student Application Submission Processor
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/student/jobs.php');
    exit;
}

if (!verify_csrf_token()) {
    redirect_with_message(BASE_URL . '/student/jobs.php', 'error', 'Session expired. Please try submitting again.');
}

$user = current_user();
$student = $user['student'];
$studentId = (int)$student['id'];
$jobId = (int)($_POST['job_id'] ?? 0);
$coverLetter = trim($_POST['cover_letter'] ?? '');

$db = get_db();

// Fetch Job
$stmtJ = $db->prepare("SELECT * FROM jobs WHERE id = ? AND status = 'active' AND approval_status = 'approved'");
$stmtJ->execute([$jobId]);
$job = $stmtJ->fetch();

if (!$job) {
    redirect_with_message(BASE_URL . '/student/jobs.php', 'error', 'The requested job opening is no longer active.');
}

// Check Duplicate Application
$existingApp = has_student_applied($studentId, $jobId);
if ($existingApp) {
    redirect_with_message(BASE_URL . '/student/applications.php', 'warning', 'You have already applied for this opening.');
}

// Check Eligibility
$eligibility = check_student_eligibility($student, $job);
if (!$eligibility['eligible']) {
    redirect_with_message(BASE_URL . '/student/jobs.php', 'error', 'You do not meet the criteria for this opening: ' . implode(', ', $eligibility['reasons']));
}

// Check Resume
if (empty($student['resume_path'])) {
    redirect_with_message(BASE_URL . '/student/resume.php', 'warning', 'Please upload your PDF resume before applying to campus positions.');
}

try {
    $driver = Database::getDriver();
    $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";

    $stmt = $db->prepare("
        INSERT INTO applications (job_id, student_id, company_id, resume_path, cover_letter, status, applied_at)
        VALUES (?, ?, ?, ?, ?, 'Applied', {$timeSql})
    ");
    $stmt->execute([$jobId, $studentId, $job['company_id'], $student['resume_path'], $coverLetter]);

    // Notify Student
    send_notification($user['id'], '📄 Application Submitted: ' . $job['title'], "Your application for {$job['title']} was received and sent to recruiter.", 'success', 'student/applications.php');

    // Notify Recruiter
    $stmtRecUser = $db->prepare("SELECT user_id FROM companies WHERE id = ?");
    $stmtRecUser->execute([$job['company_id']]);
    $recUserId = (int)$stmtRecUser->fetchColumn();
    if ($recUserId > 0) {
        send_notification($recUserId, '📥 New Candidate Application', "{$student['full_name']} applied for {$job['title']}", 'info', 'recruiter/applications.php');
    }

    redirect_with_message(BASE_URL . '/student/applications.php', 'success', 'Application for ' . $job['title'] . ' submitted successfully!');
} catch (Exception $e) {
    redirect_with_message(BASE_URL . '/student/jobs.php', 'error', 'Failed to submit application: ' . $e->getMessage());
}
