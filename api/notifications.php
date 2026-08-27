<?php
/**
 * Notifications API Endpoint
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$user = current_user();
$userId = (int)$user['id'];
$db = get_db();
$action = $_GET['action'] ?? 'get_count';

if ($action === 'get_count') {
    $count = get_unread_notifications_count($userId);
    echo json_encode(['success' => true, 'unread_count' => $count]);
    exit;
}

if ($action === 'mark_read') {
    $notifId = (int)($_GET['id'] ?? 0);
    if ($notifId > 0) {
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notifId, $userId]);
    } else {
        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$userId]);
    }
    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Invalid action']);
