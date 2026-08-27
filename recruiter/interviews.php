<?php
/**
 * Recruiter Interview Schedule & Management
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('recruiter');

$user = current_user();
$company = $user['company'];
$companyId = (int)$company['id'];
$isDashboard = true;
$activeTab = 'interviews';
$pageTitle = 'Scheduled Interviews';

$db = get_db();

// Handle Interview Status Update (e.g. Completed, Cancelled)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_interview_status'])) {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired. Please try again.');
    } else {
        $intId = (int)$_POST['interview_id'];
        $newIntStatus = $_POST['interview_status'] ?? 'Scheduled';
        $feedback = trim($_POST['feedback'] ?? '');

        $stmtUp = $db->prepare("UPDATE interviews SET status = ?, feedback = ? WHERE id = ? AND company_id = ?");
        $stmtUp->execute([$newIntStatus, $feedback, $intId, $companyId]);
        set_flash_message('success', "Interview marked as '{$newIntStatus}'.");
        header('Location: ' . BASE_URL . '/recruiter/interviews.php');
        exit;
    }
}

// Fetch Interviews
$stmt = $db->prepare("
    SELECT i.*, s.full_name, s.roll_number, s.department, s.phone, s.cgpa, j.title as job_title
    FROM interviews i
    JOIN students s ON i.student_id = s.id
    JOIN jobs j ON i.job_id = j.id
    WHERE i.company_id = ?
    ORDER BY i.interview_date ASC, i.interview_time ASC
");
$stmt->execute([$companyId]);
$interviews = $stmt->fetchAll();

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
                    <h5 class="fw-bold font-heading mb-0">Scheduled Candidate Interviews</h5>
                    <small class="text-muted">Total Scheduled: <?= count($interviews) ?></small>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/recruiter/applications.php" class="btn btn-primary btn-sm px-3">
                <i class="fa-solid fa-users-viewfinder me-1"></i> Go to ATS Pipeline
            </a>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <div class="portal-card">
                <div class="card-header-clean">
                    <h6 class="fw-bold font-heading mb-0">Interview Calendar & List</h6>
                    <div class="w-250px">
                        <input type="text" class="form-control form-control-sm" placeholder="Filter interviews..." data-table-search="recruiterInterviewsTable">
                    </div>
                </div>

                <?php if (empty($interviews)): ?>
                    <div class="p-5 text-center text-muted">
                        <i class="fa-solid fa-calendar-xmark fs-1 mb-3"></i>
                        <h5 class="fw-bold font-heading">No Scheduled Interviews</h5>
                        <p class="small mb-3">Schedule candidate interviews directly from the Applications ATS table.</p>
                        <a href="<?= BASE_URL ?>/recruiter/applications.php" class="btn btn-primary btn-sm">View Applications</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom" id="recruiterInterviewsTable">
                            <thead>
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Candidate</th>
                                    <th>Job Role</th>
                                    <th>Round Type</th>
                                    <th>Meeting Link / Venue</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($interviews as $iv): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark"><?= format_date($iv['interview_date']) ?></div>
                                            <small class="text-primary fw-semibold"><i class="fa-regular fa-clock me-1"></i> <?= format_time($iv['interview_time']) ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= e($iv['full_name']) ?></div>
                                            <small class="text-muted"><?= e($iv['roll_number']) ?> • <?= e($iv['department']) ?></small>
                                        </td>
                                        <td>
                                            <span class="small fw-semibold"><?= e($iv['job_title']) ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-purple-subtle text-purple border border-purple-subtle"><?= e($iv['interview_type']) ?></span>
                                        </td>
                                        <td>
                                            <?php if (filter_var($iv['location_or_link'], FILTER_VALIDATE_URL)): ?>
                                                <a href="<?= e($iv['location_or_link']) ?>" target="_blank" class="btn btn-outline-primary btn-sm py-1 px-2.5">
                                                    <i class="fa-solid fa-video me-1"></i> Join Meeting
                                                </a>
                                            <?php else: ?>
                                                <span class="small text-secondary"><?= e($iv['location_or_link']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= status_badge($iv['status']) ?>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#editInterviewModal<?= $iv['id'] ?>" title="Update Outcome">
                                                <i class="fa-solid fa-pen-to-square text-secondary"></i>
                                            </button>
                                        </td>
                                    </tr>

                                    <!-- EDIT OUTCOME MODAL -->
                                    <div class="modal fade" id="editInterviewModal<?= $iv['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow-lg rounded-4">
                                                <form method="POST" action="">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="update_interview_status" value="1">
                                                    <input type="hidden" name="interview_id" value="<?= $iv['id'] ?>">

                                                    <div class="modal-header border-bottom">
                                                        <h5 class="modal-title font-heading fw-bold">Update Interview Outcome</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>

                                                    <div class="modal-body p-4">
                                                        <div class="mb-3">
                                                            <div class="small fw-bold text-dark">Candidate: <?= e($iv['full_name']) ?></div>
                                                            <div class="small text-muted">Round: <?= e($iv['interview_type']) ?> (<?= format_date($iv['interview_date']) ?>)</div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Interview Status *</label>
                                                            <select class="form-select" name="interview_status">
                                                                <option value="Scheduled" <?= $iv['status'] === 'Scheduled' ? 'selected' : '' ?>>Scheduled</option>
                                                                <option value="Completed" <?= $iv['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                                                <option value="Cancelled" <?= $iv['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                                                <option value="Rescheduled" <?= $iv['status'] === 'Rescheduled' ? 'selected' : '' ?>>Rescheduled</option>
                                                            </select>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Interviewer Feedback / Rating</label>
                                                            <textarea class="form-control" name="feedback" rows="3" placeholder="Technical evaluation, strengths, areas for improvement..."><?= e($iv['feedback']) ?></textarea>
                                                        </div>
                                                    </div>

                                                    <div class="modal-footer border-top">
                                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary">Save Outcome</button>
                                                    </div>
                                                </form>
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
