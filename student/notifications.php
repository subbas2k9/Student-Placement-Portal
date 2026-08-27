<?php
/**
 * Student Notifications Center
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$user = current_user();
$userId = (int)$user['id'];
$isDashboard = true;
$activeTab = 'notifications';
$pageTitle = 'Notifications';

$db = get_db();

// Handle Mark All Read
if (isset($_GET['mark_all_read'])) {
    $db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$userId]);
    redirect_with_message(BASE_URL . '/student/notifications.php', 'success', 'All notifications marked as read.');
}

// Fetch Notifications
$stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

// Mark them as read upon viewing
$db->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$userId]);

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
                <div>
                    <h5 class="fw-bold font-heading mb-0">Notifications</h5>
                    <small class="text-muted">Updates regarding applications, interviews, and drives</small>
                </div>
            </div>
            <a href="?mark_all_read=1" class="btn btn-outline-secondary btn-sm">
                <i class="fa-solid fa-check-double me-1"></i> Mark All as Read
            </a>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <div class="portal-card p-4">
                <?php if (empty($notifications)): ?>
                    <div class="p-5 text-center text-muted">
                        <i class="fa-solid fa-bell-slash fs-1 mb-3"></i>
                        <h5 class="fw-bold font-heading">No Notifications</h5>
                        <p class="small mb-0">You're all caught up! Updates regarding your applications will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($notifications as $notif): 
                            $icon = match($notif['type']) {
                                'success' => 'fa-circle-check text-success',
                                'warning' => 'fa-triangle-exclamation text-warning',
                                'danger'  => 'fa-circle-xmark text-danger',
                                default   => 'fa-circle-info text-primary',
                            };
                        ?>
                            <div class="p-3.5 rounded-3 bg-light border d-flex align-items-start gap-3">
                                <i class="fa-solid <?= $icon ?> fs-4 mt-1"></i>
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <h6 class="fw-bold mb-0 text-dark"><?= e($notif['title']) ?></h6>
                                        <span class="small text-muted"><?= time_ago($notif['created_at']) ?></span>
                                    </div>
                                    <p class="text-secondary small mb-2"><?= e($notif['message']) ?></p>
                                    <?php if (!empty($notif['link'])): ?>
                                        <a href="<?= BASE_URL ?>/<?= e(ltrim($notif['link'], '/')) ?>" class="small fw-bold text-primary">
                                            View Related Details <i class="fa-solid fa-arrow-right ms-1"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
