<?php
/**
 * Students REST API Endpoint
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

// 1. Get Current Student Profile
if ($method === 'GET' && ($user['role'] === 'student' || $user['role'] === 'admin')) {
    $studentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($studentId > 0 && ($user['role'] === 'admin' || $user['role'] === 'recruiter')) {
        $stmt = $db->prepare("SELECT s.*, u.email, u.avatar FROM students s JOIN users u ON s.user_id = u.id WHERE s.id = ?");
        $stmt->execute([$studentId]);
    } else {
        $stmt = $db->prepare("SELECT s.*, u.email, u.avatar FROM students s JOIN users u ON s.user_id = u.id WHERE s.user_id = ?");
        $stmt->execute([$user['id']]);
    }

    $student = $stmt->fetch();
    if (!$student) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Student record not found.']);
        exit;
    }

    // Fetch skills
    $stmtSkills = $db->prepare("SELECT * FROM student_skills WHERE student_id = ?");
    $stmtSkills->execute([$student['id']]);
    $skills = $stmtSkills->fetchAll();

    // Fetch projects
    $stmtProj = $db->prepare("SELECT * FROM student_projects WHERE student_id = ?");
    $stmtProj->execute([$student['id']]);
    $projects = $stmtProj->fetchAll();

    echo json_encode([
        'success' => true,
        'student' => $student,
        'skills' => $skills,
        'projects' => $projects
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
