<?php
/**
 * Recruiter ATS (Applicant Tracking System) & Candidate Pipeline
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
$activeTab = 'applications';
$pageTitle = 'Candidate Applications (ATS)';

$db = get_db();
$driver = Database::getDriver();

// Handle Status Update Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired. Please try again.');
    } else {
        $appId = (int)$_POST['application_id'];
        $newStatus = $_POST['new_status'] ?? 'Applied';
        $recNotes = trim($_POST['recruiter_notes'] ?? '');

        // Verify application belongs to this company
        $stmtVer = $db->prepare("
            SELECT a.*, s.user_id as student_user_id, s.full_name, j.title as job_title
            FROM applications a
            JOIN students s ON a.student_id = s.id
            JOIN jobs j ON a.job_id = j.id
            WHERE a.id = ? AND a.company_id = ?
        ");
        $stmtVer->execute([$appId, $companyId]);
        $app = $stmtVer->fetch();

        if ($app) {
            $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";
            $stmtUp = $db->prepare("UPDATE applications SET status = ?, recruiter_notes = ?, updated_at = {$timeSql} WHERE id = ?");
            $stmtUp->execute([$newStatus, $recNotes, $appId]);

            // If selected, record placement if not already recorded
            if ($newStatus === 'Selected') {
                $stmtCheckPlace = $db->prepare("SELECT id FROM placements WHERE application_id = ?");
                $stmtCheckPlace->execute([$appId]);
                if (!$stmtCheckPlace->fetch()) {
                    $stmtJobSal = $db->prepare("SELECT salary_max, salary_display FROM jobs WHERE id = ?");
                    $stmtJobSal->execute([$app['job_id']]);
                    $jobInfo = $stmtJobSal->fetch();

                    $packageOffered = (float)($jobInfo['salary_max'] ?? 1200000);
                    $packageDisplay = $jobInfo['salary_display'] ?? '12.0 LPA';

                    $stmtInsPlace = $db->prepare("
                        INSERT INTO placements (student_id, company_id, job_id, application_id, package_offered, package_display, placement_date, academic_year, status, remarks, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, " . (($driver === 'sqlite') ? "date('now')" : "CURDATE()") . ", '2025-2026', 'Accepted', 'Selected via campus drive', {$timeSql})
                    ");
                    $stmtInsPlace->execute([$app['student_id'], $companyId, $app['job_id'], $appId, $packageOffered, $packageDisplay]);

                    // Update student placement status
                    $db->prepare("UPDATE students SET placement_status = 'Placed' WHERE id = ?")->execute([$app['student_id']]);
                }
            }

            // Automated Notification to Student
            $notifType = match($newStatus) {
                'Selected'    => 'success',
                'Shortlisted' => 'info',
                'Interview'   => 'info',
                'Rejected'    => 'danger',
                default       => 'info'
            };
            $notifTitle = "Application Status Update: {$app['job_title']}";
            $notifMsg = "Your application status for {$app['job_title']} at {$company['company_name']} is now: {$newStatus}.";
            send_notification((int)$app['student_user_id'], $notifTitle, $notifMsg, $notifType, 'student/applications.php');

            set_flash_message('success', "Candidate status updated to '{$newStatus}' and student was notified.");
        }
        header('Location: ' . BASE_URL . '/recruiter/applications.php?' . http_build_query($_GET));
        exit;
    }
}

// Handle Schedule Interview Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_interview'])) {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired. Please try again.');
    } else {
        $appId = (int)$_POST['application_id'];
        $interviewType = $_POST['interview_type'] ?? 'Technical Round 1';
        $intDate = $_POST['interview_date'] ?? date('Y-m-d', strtotime('+2 days'));
        $intTime = $_POST['interview_time'] ?? '14:00';
        $locationOrLink = trim($_POST['location_or_link'] ?? '');
        $instructions = trim($_POST['instructions'] ?? '');

        // Verify application
        $stmtVer = $db->prepare("
            SELECT a.*, s.user_id as student_user_id, s.full_name, j.title as job_title
            FROM applications a
            JOIN students s ON a.student_id = s.id
            JOIN jobs j ON a.job_id = j.id
            WHERE a.id = ? AND a.company_id = ?
        ");
        $stmtVer->execute([$appId, $companyId]);
        $app = $stmtVer->fetch();

        if ($app) {
            $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";

            // Insert Interview Record
            $stmtIns = $db->prepare("
                INSERT INTO interviews (application_id, job_id, student_id, company_id, interview_type, interview_date, interview_time, location_or_link, instructions, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Scheduled', {$timeSql})
            ");
            $stmtIns->execute([$appId, $app['job_id'], $app['student_id'], $companyId, $interviewType, $intDate, $intTime, $locationOrLink, $instructions]);

            // Update Application status to Interview
            $db->prepare("UPDATE applications SET status = 'Interview', updated_at = {$timeSql} WHERE id = ?")->execute([$appId]);

            // Send notification to student
            $intTimeFormatted = format_time($intTime);
            $notifMsg = "{$company['company_name']} scheduled your {$interviewType} on " . format_date($intDate) . " at {$intTimeFormatted}.";
            send_notification((int)$app['student_user_id'], "📅 Interview Scheduled: {$app['job_title']}", $notifMsg, 'info', 'student/applications.php');

            set_flash_message('success', "Interview scheduled successfully for {$app['full_name']} and invitation sent.");
        }
        header('Location: ' . BASE_URL . '/recruiter/applications.php?' . http_build_query($_GET));
        exit;
    }
}

// Filter Parameters
$filterJobId = (int)($_GET['job_id'] ?? 0);
$filterStatus = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

// Build Query
$where = ["a.company_id = ?"];
$params = [$companyId];

if ($filterJobId > 0) {
    $where[] = "a.job_id = ?";
    $params[] = $filterJobId;
}

if (!empty($filterStatus)) {
    $where[] = "a.status = ?";
    $params[] = $filterStatus;
}

if (!empty($search)) {
    $where[] = "(s.full_name LIKE ? OR s.roll_number LIKE ? OR s.department LIKE ?)";
    $s = "%{$search}%";
    $params[] = $s; $params[] = $s; $params[] = $s;
}

$whereSql = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT a.*, s.full_name, s.roll_number, s.department, s.cgpa, s.phone, s.graduation_year, s.resume_path as student_resume,
           j.title as job_title, j.salary_display,
           (SELECT COUNT(*) FROM interviews WHERE application_id = a.id) as interview_count
    FROM applications a
    JOIN students s ON a.student_id = s.id
    JOIN jobs j ON a.job_id = j.id
    WHERE {$whereSql}
    ORDER BY a.applied_at DESC
");
$stmt->execute($params);
$candidates = $stmt->fetchAll();

// Recruiter's jobs list for dropdown
$stmtJobsList = $db->prepare("SELECT id, title FROM jobs WHERE company_id = ? ORDER BY title ASC");
$stmtJobsList->execute([$companyId]);
$recruiterJobs = $stmtJobsList->fetchAll();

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
                    <h5 class="fw-bold font-heading mb-0">Candidate ATS & Application Pipeline</h5>
                    <small class="text-muted">Total Applicants: <?= count($candidates) ?></small>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/recruiter/interviews.php" class="btn btn-outline-primary btn-sm px-3">
                <i class="fa-solid fa-calendar-days me-1"></i> Interview Schedule
            </a>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Filter Card -->
            <div class="portal-card p-4 mb-4">
                <form method="GET" action="" class="row g-3 align-items-end">
                    <div class="col-lg-4 col-md-4">
                        <label class="form-label small fw-semibold">Search Candidate</label>
                        <input type="text" class="form-control form-control-sm" name="q" value="<?= e($search) ?>" placeholder="Name, roll number, branch...">
                    </div>
                    <div class="col-lg-3 col-md-3 col-6">
                        <label class="form-label small fw-semibold">Filter by Job Opening</label>
                        <select class="form-select form-select-sm" name="job_id">
                            <option value="">All Job Openings</option>
                            <?php foreach ($recruiterJobs as $rj): ?>
                                <option value="<?= $rj['id'] ?>" <?= ($filterJobId === (int)$rj['id']) ? 'selected' : '' ?>><?= e($rj['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-3 col-md-3 col-6">
                        <label class="form-label small fw-semibold">Pipeline Status</label>
                        <select class="form-select form-select-sm" name="status">
                            <option value="">All Statuses</option>
                            <option value="Applied" <?= $filterStatus === 'Applied' ? 'selected' : '' ?>>Applied</option>
                            <option value="Under Review" <?= $filterStatus === 'Under Review' ? 'selected' : '' ?>>Under Review</option>
                            <option value="Shortlisted" <?= $filterStatus === 'Shortlisted' ? 'selected' : '' ?>>Shortlisted</option>
                            <option value="Interview" <?= $filterStatus === 'Interview' ? 'selected' : '' ?>>Interview</option>
                            <option value="Selected" <?= $filterStatus === 'Selected' ? 'selected' : '' ?>>Selected (Offered)</option>
                            <option value="Rejected" <?= $filterStatus === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                        </select>
                    </div>
                    <div class="col-lg-2 col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Filter</button>
                        <a href="<?= BASE_URL ?>/recruiter/applications.php" class="btn btn-light btn-sm" title="Reset"><i class="fa-solid fa-arrow-rotate-left"></i></a>
                    </div>
                </form>
            </div>

            <!-- Candidates Table -->
            <div class="portal-card">
                <div class="card-header-clean">
                    <h6 class="fw-bold font-heading mb-0">Candidate Pipeline</h6>
                    <div class="w-250px">
                        <input type="text" class="form-control form-control-sm" placeholder="Search table..." data-table-search="atsCandidatesTable">
                    </div>
                </div>

                <?php if (empty($candidates)): ?>
                    <div class="p-5 text-center text-muted">
                        <i class="fa-solid fa-users-slash fs-1 mb-3"></i>
                        <h5 class="fw-bold font-heading">No Candidates Found</h5>
                        <p class="small mb-0">Try changing your filters or check back after students apply.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-custom" id="atsCandidatesTable">
                            <thead>
                                <tr>
                                    <th>Candidate Name</th>
                                    <th>Job Role</th>
                                    <th>Department</th>
                                    <th>CGPA</th>
                                    <th>Applied Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($candidates as $cd): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark">
                                                <a href="<?= BASE_URL ?>/recruiter/candidate-detail.php?id=<?= $cd['student_id'] ?>&app_id=<?= $cd['id'] ?>" class="text-dark hover-primary">
                                                    <?= e($cd['full_name']) ?>
                                                </a>
                                            </div>
                                            <small class="text-muted"><?= e($cd['roll_number']) ?></small>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold"><?= e($cd['job_title']) ?></div>
                                            <small class="text-muted"><?= e($cd['salary_display']) ?></small>
                                        </td>
                                        <td>
                                            <span class="small text-secondary"><?= e($cd['department']) ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?= number_format($cd['cgpa'], 2) ?></span>
                                        </td>
                                        <td>
                                            <span class="small text-muted"><?= format_date($cd['applied_at']) ?></span>
                                        </td>
                                        <td>
                                            <?= status_badge($cd['status']) ?>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1">
                                                <!-- Dossier View -->
                                                <a href="<?= BASE_URL ?>/recruiter/candidate-detail.php?id=<?= $cd['student_id'] ?>&app_id=<?= $cd['id'] ?>" class="btn btn-outline-primary btn-sm px-2.5" title="View Full Dossier">
                                                    <i class="fa-solid fa-id-badge"></i>
                                                </a>

                                                <!-- Resume Download -->
                                                <?php $resume = $cd['resume_path'] ?: $cd['student_resume']; ?>
                                                <?php if (!empty($resume)): ?>
                                                    <a href="<?= UPLOAD_URL ?>/<?= e($resume) ?>" target="_blank" class="btn btn-light btn-sm text-danger" title="Download Resume">
                                                        <i class="fa-solid fa-file-pdf"></i>
                                                    </a>
                                                <?php endif; ?>

                                                <!-- Schedule Interview Button -->
                                                <button type="button" class="btn btn-light btn-sm text-primary" data-bs-toggle="modal" data-bs-target="#scheduleModal<?= $cd['id'] ?>" title="Schedule Interview">
                                                    <i class="fa-solid fa-calendar-plus"></i>
                                                </button>

                                                <!-- Quick Status Modal Trigger -->
                                                <button type="button" class="btn btn-light btn-sm text-secondary" data-bs-toggle="modal" data-bs-target="#statusModal<?= $cd['id'] ?>" title="Change Status">
                                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- STATUS UPDATE MODAL -->
                                    <div class="modal fade" id="statusModal<?= $cd['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow-lg rounded-4">
                                                <form method="POST" action="">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="update_status" value="1">
                                                    <input type="hidden" name="application_id" value="<?= $cd['id'] ?>">

                                                    <div class="modal-header border-bottom">
                                                        <h5 class="modal-title font-heading fw-bold">Update Candidate Status</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>

                                                    <div class="modal-body p-4">
                                                        <div class="mb-3">
                                                            <div class="small fw-bold text-dark mb-1">Candidate: <?= e($cd['full_name']) ?></div>
                                                            <div class="small text-muted">Role: <?= e($cd['job_title']) ?></div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">New Pipeline Status *</label>
                                                            <select class="form-select" name="new_status" required>
                                                                <option value="Applied" <?= $cd['status'] === 'Applied' ? 'selected' : '' ?>>Applied</option>
                                                                <option value="Under Review" <?= $cd['status'] === 'Under Review' ? 'selected' : '' ?>>Under Review</option>
                                                                <option value="Shortlisted" <?= $cd['status'] === 'Shortlisted' ? 'selected' : '' ?>>Shortlisted</option>
                                                                <option value="Interview" <?= $cd['status'] === 'Interview' ? 'selected' : '' ?>>Interview</option>
                                                                <option value="Selected" <?= $cd['status'] === 'Selected' ? 'selected' : '' ?>>Selected (Offer Issued)</option>
                                                                <option value="Rejected" <?= $cd['status'] === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                                                            </select>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Recruiter Notes / Feedback</label>
                                                            <textarea class="form-control" name="recruiter_notes" rows="3" placeholder="Feedback or next round instructions..."><?= e($cd['recruiter_notes']) ?></textarea>
                                                        </div>
                                                    </div>

                                                    <div class="modal-footer border-top">
                                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary">Save & Notify Student</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SCHEDULE INTERVIEW MODAL -->
                                    <div class="modal fade" id="scheduleModal<?= $cd['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow-lg rounded-4">
                                                <form method="POST" action="">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="schedule_interview" value="1">
                                                    <input type="hidden" name="application_id" value="<?= $cd['id'] ?>">

                                                    <div class="modal-header border-bottom">
                                                        <h5 class="modal-title font-heading fw-bold">Schedule Interview</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>

                                                    <div class="modal-body p-4">
                                                        <div class="mb-3">
                                                            <div class="small fw-bold text-dark">Candidate: <?= e($cd['full_name']) ?> (<?= e($cd['roll_number']) ?>)</div>
                                                            <div class="small text-muted">Role: <?= e($cd['job_title']) ?></div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Interview Round Type *</label>
                                                            <select class="form-select" name="interview_type" required>
                                                                <option value="Technical Round 1">Technical Round 1</option>
                                                                <option value="Technical Round 2">Technical Round 2</option>
                                                                <option value="Coding Assessment">Coding Assessment</option>
                                                                <option value="HR Round">HR Round</option>
                                                                <option value="Group Discussion">Group Discussion</option>
                                                                <option value="Final Management Round">Final Management Round</option>
                                                            </select>
                                                        </div>

                                                        <div class="row g-2 mb-3">
                                                            <div class="col-6">
                                                                <label class="form-label small fw-semibold">Interview Date *</label>
                                                                <input type="date" class="form-control" name="interview_date" value="<?= date('Y-m-d', strtotime('+2 days')) ?>" required>
                                                            </div>
                                                            <div class="col-6">
                                                                <label class="form-label small fw-semibold">Interview Time *</label>
                                                                <input type="time" class="form-control" name="interview_time" value="14:00" required>
                                                            </div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Meeting Video Link / Campus Venue *</label>
                                                            <input type="text" class="form-control" name="location_or_link" placeholder="https://meet.google.com/... or Block 4 Room 201" required>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Instructions for Candidate</label>
                                                            <textarea class="form-control" name="instructions" rows="3" placeholder="Topics to prepare, IDE requirements, or ID cards..."></textarea>
                                                        </div>
                                                    </div>

                                                    <div class="modal-footer border-top">
                                                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-primary">Schedule & Dispatch Invite</button>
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
