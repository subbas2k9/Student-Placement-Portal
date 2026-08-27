<?php
/**
 * Admin Contact Inquiries & Feedback Inbox
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$db = get_db();

// Handle Actions (Toggle Read, Delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $msgId = (int)$_GET['id'];
    $act = $_GET['action'];

    if ($act === 'toggle_read') {
        $curr = $db->query("SELECT is_read FROM contact_messages WHERE id = {$msgId}")->fetchColumn();
        $newRead = $curr ? 0 : 1;
        $db->prepare("UPDATE contact_messages SET is_read = ? WHERE id = ?")->execute([$newRead, $msgId]);
        set_flash_message('success', 'Message status updated.');
    } elseif ($act === 'delete') {
        $db->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$msgId]);
        set_flash_message('success', 'Inquiry deleted.');
    }
    header('Location: ' . BASE_URL . '/admin/contact-messages.php');
    exit;
}

$isDashboard = true;
$activeTab = 'contacts';
$pageTitle = 'Contact Inquiries';

$stmt = $db->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
$messages = $stmt->fetchAll();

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
                    <h5 class="fw-bold font-heading mb-0">Contact Inquiries & Messages</h5>
                    <small class="text-muted">Total Submissions: <?= count($messages) ?></small>
                </div>
            </div>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <div class="portal-card">
                <div class="card-header-clean">
                    <h6 class="fw-bold font-heading mb-0">Inquiry Inbox</h6>
                    <div class="w-250px">
                        <input type="text" class="form-control form-control-sm" placeholder="Search inquiries..." data-table-search="adminContactsTable">
                    </div>
                </div>

                <?php if (empty($messages)): ?>
                    <div class="p-5 text-center text-muted">
                        <i class="fa-solid fa-envelope-open fs-1 mb-3"></i>
                        <h5 class="fw-bold font-heading">No Inquiries Recorded</h5>
                        <p class="small mb-0">Messages submitted via the public contact form will appear here.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom" id="adminContactsTable">
                            <thead>
                                <tr>
                                    <th>Sender Name</th>
                                    <th>Email</th>
                                    <th>Subject</th>
                                    <th>Received Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($messages as $msg): ?>
                                    <tr class="<?= $msg['is_read'] ? '' : 'table-primary bg-primary-subtle' ?>">
                                        <td>
                                            <div class="fw-bold text-dark"><?= e($msg['name']) ?></div>
                                        </td>
                                        <td>
                                            <a href="mailto:<?= e($msg['email']) ?>" class="text-primary small"><?= e($msg['email']) ?></a>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= e($msg['subject']) ?></div>
                                            <small class="text-muted line-clamp-1"><?= e($msg['message']) ?></small>
                                        </td>
                                        <td>
                                            <span class="small text-muted"><?= format_date($msg['created_at']) ?></span>
                                        </td>
                                        <td>
                                            <span class="badge <?= $msg['is_read'] ? 'bg-secondary-subtle text-secondary' : 'bg-primary text-white' ?>">
                                                <?= $msg['is_read'] ? 'Read' : 'New Message' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1">
                                                <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#viewMsgModal<?= $msg['id'] ?>" title="Read Full Message">
                                                    <i class="fa-solid fa-eye text-primary"></i>
                                                </button>
                                                <a href="?action=toggle_read&id=<?= $msg['id'] ?>" class="btn btn-light btn-sm" title="Toggle Read Status">
                                                    <i class="fa-solid <?= $msg['is_read'] ? 'fa-envelope text-secondary' : 'fa-envelope-open text-success' ?>"></i>
                                                </a>
                                                <a href="?action=delete&id=<?= $msg['id'] ?>" class="btn btn-light btn-sm text-danger" title="Delete Inquiry" data-confirm="Delete this message?">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- VIEW MESSAGE MODAL -->
                                    <div class="modal fade" id="viewMsgModal<?= $msg['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow-lg rounded-4">
                                                <div class="modal-header border-bottom">
                                                    <h5 class="modal-title font-heading fw-bold"><?= e($msg['subject']) ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="mb-3 pb-2 border-bottom">
                                                        <div class="small fw-bold text-dark">From: <?= e($msg['name']) ?> &lt;<?= e($msg['email']) ?>&gt;</div>
                                                        <small class="text-muted">Received on <?= format_date($msg['created_at']) ?> (<?= time_ago($msg['created_at']) ?>)</small>
                                                    </div>
                                                    <p class="text-secondary" style="line-height:1.7;"><?= nl2br(e($msg['message'])) ?></p>
                                                </div>
                                                <div class="modal-footer border-top">
                                                    <a href="mailto:<?= e($msg['email']) ?>?subject=Re: <?= urlencode($msg['subject']) ?>" class="btn btn-primary btn-sm">
                                                        <i class="fa-solid fa-reply me-1"></i> Reply via Email
                                                    </a>
                                                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
