<?php
/**
 * Jobs REST API Endpoint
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

$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];
$jobId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 1. Get Single Job Details
if ($method === 'GET' && $jobId > 0) {
    $stmt = $db->prepare("
        SELECT j.*, c.company_name, c.logo_path, c.website as company_website, c.industry, c.location as company_location, c.description as company_description
        FROM jobs j
        JOIN companies c ON j.company_id = c.id
        WHERE j.id = ?
    ");
    $stmt->execute([$jobId]);
    $job = $stmt->fetch();

    if (!$job) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Job opening not found.']);
        exit;
    }

    // Check student eligibility if student is logged in
    $eligibility = null;
    if (is_logged_in() && has_role('student')) {
        $student = get_student_profile_by_user_id($_SESSION['user_id']);
        if ($student) {
            $eligibility = check_job_eligibility($student, $job);
        }
    }

    echo json_encode([
        'success' => true,
        'job' => $job,
        'eligibility' => $eligibility
    ]);
    exit;
}

// 2. List / Search Jobs
if ($method === 'GET') {
    $search = trim($_GET['search'] ?? '');
    $department = trim($_GET['department'] ?? '');
    $jobType = trim($_GET['type'] ?? '');
    $location = trim($_GET['location'] ?? '');
    $workMode = trim($_GET['mode'] ?? '');
    $limit = min((int)($_GET['limit'] ?? 20), 50);
    $offset = (int)($_GET['offset'] ?? 0);

    $sql = "
        SELECT j.*, c.company_name, c.logo_path, c.industry, c.location as company_location
        FROM jobs j
        JOIN companies c ON j.company_id = c.id
        WHERE j.status = 'active' AND j.approval_status = 'approved'
    ";
    $params = [];

    if (!empty($search)) {
        $sql .= " AND (j.title LIKE ? OR c.company_name LIKE ? OR j.skills_required LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    if (!empty($department)) {
        $sql .= " AND j.eligible_departments LIKE ?";
        $params[] = "%$department%";
    }
    if (!empty($jobType)) {
        $sql .= " AND j.job_type = ?";
        $params[] = $jobType;
    }
    if (!empty($workMode)) {
        $sql .= " AND j.work_mode = ?";
        $params[] = $workMode;
    }

    $sql .= " ORDER BY j.is_featured DESC, j.created_at DESC LIMIT $limit OFFSET $offset";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $jobs = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'count' => count($jobs),
        'jobs' => $jobs
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
