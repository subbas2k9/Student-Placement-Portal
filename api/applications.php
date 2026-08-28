<?php
/**
 * Applications REST API Endpoint
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required.']);
    exit;
}

$user = current_user();
$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];

// 1. Get Applications (Role-based)
if ($method === 'GET') {
    if ($user['role'] === 'student') {
        $student = get_student_profile_by_user_id($user['id']);
        if (!$student) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Student profile not found.']);
            exit;
        }

        $stmt = $db->prepare("
            SELECT a.*, j.title as job_title, j.job_type, j.salary_display, j.location as job_location,
                   c.company_name, c.logo_path
            FROM applications a
            JOIN jobs j ON a.job_id = j.id
            JOIN companies c ON a.company_id = c.id
            WHERE a.student_id = ?
            ORDER BY a.applied_at DESC
        ");
        $stmt->execute([$student['id']]);
        $applications = $stmt->fetchAll();

        echo json_encode(['success' => true, 'applications' => $applications]);
        exit;
    }

    if ($user['role'] === 'recruiter') {
        $company = get_company_profile_by_user_id($user['id']);
        if (!$company) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Recruiter profile not found.']);
            exit;
        }

        $jobId = isset($_GET['job_id']) ? (int)$_GET['job_id'] : 0;
        $sql = "
            SELECT a.*, s.full_name, s.roll_number, s.department, s.cgpa, s.graduation_year,
                   j.title as job_title
            FROM applications a
            JOIN students s ON a.student_id = s.id
            JOIN jobs j ON a.job_id = j.id
            WHERE a.company_id = ?
        ";
        $params = [$company['id']];
        if ($jobId > 0) {
            $sql .= " AND a.job_id = ?";
            $params[] = $jobId;
        }
        $sql .= " ORDER BY a.applied_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $applications = $stmt->fetchAll();

        echo json_encode(['success' => true, 'applications' => $applications]);
        exit;
    }

    if ($user['role'] === 'admin') {
        $stmt = $db->query("
            SELECT a.*, s.full_name, s.roll_number, s.department, s.cgpa,
                   j.title as job_title, c.company_name
            FROM applications a
            JOIN students s ON a.student_id = s.id
            JOIN jobs j ON a.job_id = j.id
            JOIN companies c ON a.company_id = c.id
            ORDER BY a.applied_at DESC
            LIMIT 50
        ");
        echo json_encode(['success' => true, 'applications' => $stmt->fetchAll()]);
        exit;
    }
}

// 2. Submit Application (Student)
if ($method === 'POST' && $user['role'] === 'student') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $jobId = (int)($input['job_id'] ?? 0);
    $coverLetter = trim($input['cover_letter'] ?? '');

    $student = get_student_profile_by_user_id($user['id']);
    if (!$student) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Student profile incomplete.']);
        exit;
    }

    $stmtJob = $db->prepare("SELECT * FROM jobs WHERE id = ? AND status = 'active' AND approval_status = 'approved'");
    $stmtJob->execute([$jobId]);
    $job = $stmtJob->fetch();

    if (!$job) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Job opening not found or closed.']);
        exit;
    }

    // Check duplicate
    $stmtCheck = $db->prepare("SELECT id FROM applications WHERE student_id = ? AND job_id = ?");
    $stmtCheck->execute([$student['id'], $jobId]);
    if ($stmtCheck->fetch()) {
        http_response_code(409);
        echo json_encode(['success' => false, 'error' => 'You have already applied for this opening.']);
        exit;
    }

    $resumePath = $student['resume_path'] ?? null;
    $driver = Database::getDriver();
    $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";

    $stmtInsert = $db->prepare("
        INSERT INTO applications (job_id, student_id, company_id, resume_path, cover_letter, status, applied_at)
        VALUES (?, ?, ?, ?, ?, 'Applied', {$timeSql})
    ");

    if ($stmtInsert->execute([$jobId, $student['id'], $job['company_id'], $resumePath, $coverLetter])) {
        // Create notification for recruiter
        $stmtCompany = $db->prepare("SELECT user_id FROM companies WHERE id = ?");
        $stmtCompany->execute([$job['company_id']]);
        $recruiterUser = $stmtCompany->fetch();
        if ($recruiterUser) {
            create_notification(
                $recruiterUser['user_id'],
                '📥 New Application Received',
                sprintf('%s applied for %s.', $student['full_name'], $job['title']),
                'info',
                'recruiter/applications.php'
            );
        }

        echo json_encode(['success' => true, 'message' => 'Application submitted successfully!']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Failed to submit application.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
