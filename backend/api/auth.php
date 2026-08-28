<?php
/**
 * Authentication REST API Endpoint
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

// Handle CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$db = get_db();

// 1. Current Session / User Info
if ($action === 'me' || ($_SERVER['REQUEST_METHOD'] === 'GET' && empty($action))) {
    if (is_logged_in()) {
        $user = current_user();
        unset($user['password'], $user['reset_token'], $user['reset_expires']);
        echo json_encode([
            'success' => true,
            'authenticated' => true,
            'user' => $user,
            'dashboard_url' => get_dashboard_url_for_role($user['role'] ?? '')
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'authenticated' => false,
            'user' => null
        ]);
    }
    exit;
}

// 2. Login Endpoint
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $email = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';

    if (empty($email) || empty($password)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Please provide both email and password.']);
        exit;
    }

    $loginResult = login_user($email, $password);
    if ($loginResult['success']) {
        $user = current_user();
        unset($user['password'], $user['reset_token'], $user['reset_expires']);
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'user' => $user,
            'redirect' => get_dashboard_url_for_role($user['role'] ?? '')
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => $loginResult['error']]);
    }
    exit;
}

// 3. Logout Endpoint
if ($action === 'logout') {
    logout_user();
    echo json_encode(['success' => true, 'message' => 'Logged out successfully.']);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid action or request method.']);
