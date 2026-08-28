<?php
/**
 * Student Dashboard
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('student');

$user = current_user();
$student = $user['student'];
$studentId = (int)$student['id'];
$isDashboard = true;
$activeTab = 'dashboard';
$pageTitle = 'Student Dashboard';

$db = get_db();

// Calculate Profile Completion
$completion = calculate_profile_completion($studentId);

// Key Metric Counts
$totalAvailableJobs = (int)$db->query("SELECT COUNT(*) FROM jobs WHERE status = 'active' AND approval_status = 'approved'")->fetchColumn();

$stmtApps = $db->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ?");
$stmtApps->execute([$studentId]);
$totalApplications = (int)$stmtApps->fetchColumn();

$stmtShort = $db->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status IN ('Shortlisted', 'Interview')");
$stmtShort->execute([$studentId]);
$totalShortlisted = (int)$stmtShort->fetchColumn();

$stmtSel = $db->prepare("SELECT COUNT(*) FROM applications WHERE student_id = ? AND status = 'Selected'");
$stmtSel->execute([$studentId]);
$totalSelected = (int)$stmtSel->fetchColumn();

// Fetch Recent Applications
$stmtRecentApps = $db->prepare("
    SELECT a.*, j.title as job_title, j.job_type, j.salary_display, c.company_name, c.logo_path
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN companies c ON a.company_id = c.id
    WHERE a.student_id = ?
    ORDER BY a.applied_at DESC
    LIMIT 5
");
$stmtRecentApps->execute([$studentId]);
$recentApplications = $stmtRecentApps->fetchAll();

// Fetch Upcoming Scheduled Interviews
$stmtInterviews = $db->prepare("
    SELECT i.*, j.title as job_title, c.company_name
    FROM interviews i
    JOIN jobs j ON i.job_id = j.id
    JOIN companies c ON i.company_id = c.id
    WHERE i.student_id = ? AND i.status = 'Scheduled' AND i.interview_date >= CURRENT_DATE
    ORDER BY i.interview_date ASC, i.interview_time ASC
    LIMIT 3
");
$stmtInterviews->execute([$studentId]);
$upcomingInterviews = $stmtInterviews->fetchAll();

// Fetch Recommended Jobs for Student's Department & CGPA
$deptParam = "%" . ($student['department'] ?? '') . "%";
$studentCgpa = (float)($student['cgpa'] ?? 0.0);
$stmtRecJobs = $db->prepare("
    SELECT j.*, c.company_name, c.logo_path, c.location as company_location
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    WHERE j.status = 'active' AND j.approval_status = 'approved'
      AND j.min_cgpa <= ?
      AND j.id NOT IN (SELECT job_id FROM applications WHERE student_id = ?)
    ORDER BY j.created_at DESC
    LIMIT 4
");
$stmtRecJobs->execute([$studentCgpa + 0.5, $studentId]);
$recommendedJobs = $stmtRecJobs->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-wrapper">
    <!-- Sidebar -->
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <!-- Topbar -->
        <header class="dashboard-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none" id="sidebarToggle" type="button">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <h5 class="fw-bold font-heading mb-0">Student Workspace</h5>
                    <small class="text-muted"><?= e(COLLEGE_NAME) ?></small>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <a href="<?= BASE_URL ?>/student/notifications.php" class="btn btn-light position-relative" title="Notifications">
                    <i class="fa-solid fa-bell text-secondary"></i>
                    <?php if ($unreadCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size:0.65rem;">
                            <?= $unreadCount ?>
                        </span>
                    <?php endif; ?>
                </a>

                <div class="dropdown">
                    <button class="btn btn-light d-flex align-items-center gap-2 p-1.5 pe-3 rounded-pill border" type="button" data-bs-toggle="dropdown">
                        <div class="sidebar-user-avatar" style="width:32px;height:32px;font-size:0.85rem;">
                            <?= strtoupper(substr($student['full_name'] ?? 'S', 0, 1)) ?>
                        </div>
                        <span class="small fw-semibold text-dark d-none d-sm-inline"><?= e($student['full_name'] ?? 'Student') ?></span>
                        <i class="fa-solid fa-chevron-down text-muted" style="font-size:0.7rem;"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 p-2">
                        <li><a class="dropdown-item py-2 rounded-2" href="<?= BASE_URL ?>/student/profile.php"><i class="fa-solid fa-user me-2 text-primary"></i> My Profile</a></li>
                        <li><a class="dropdown-item py-2 rounded-2" href="<?= BASE_URL ?>/student/resume.php"><i class="fa-solid fa-file-pdf me-2 text-danger"></i> My Resume</a></li>
                        <li><a class="dropdown-item py-2 rounded-2" href="<?= BASE_URL ?>/student/settings.php"><i class="fa-solid fa-gear me-2 text-secondary"></i> Settings</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item py-2 rounded-2 text-danger" href="<?= BASE_URL ?>/auth/logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Sign Out</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Content Area -->
        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <!-- Welcome Banner -->
            <div class="portal-card p-4 p-md-5 mb-4 bg-white border-0 shadow-sm" style="background: linear-gradient(135deg, rgba(37,99,235,0.06), rgba(99,102,241,0.06)); border-left: 5px solid var(--primary) !important;">
                <div class="row align-items-center g-4">
                    <div class="col-lg-8">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1.5 rounded-pill small fw-bold mb-2">
                            <i class="fa-solid fa-graduation-cap me-1"></i> Class of <?= e($student['graduation_year']) ?>
                        </span>
                        <h2 class="font-heading fw-bold mb-1">Welcome back, <?= e($student['full_name']) ?>!</h2>
                        <p class="text-secondary mb-0">
                            <strong><?= e($student['roll_number']) ?></strong> • <?= e($student['department']) ?> • CGPA: <span class="badge bg-light text-dark border fw-bold"><?= number_format($student['cgpa'], 2) ?></span>
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <a href="<?= BASE_URL ?>/student/jobs.php" class="btn btn-primary px-4 py-2.5 fw-semibold shadow-sm">
                            <i class="fa-solid fa-briefcase me-1"></i> Explore New Jobs
                        </a>
                    </div>
                </div>
            </div>

            <!-- Profile Completion Meter Card -->
            <?php if ($completion['percentage'] < 100): ?>
                <div class="portal-card p-4 mb-4 bg-white">
                    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <h6 class="fw-bold font-heading mb-0">Profile Completion: <?= $completion['percentage'] ?>%</h6>
                                <span class="badge bg-primary-subtle text-primary rounded-pill"><?= $completion['completed_count'] ?> of <?= $completion['total_count'] ?> Completed</span>
                            </div>
                            <small class="text-muted">A 100% completed profile receives 3x more interview shortlists from recruiters.</small>
                        </div>
                        <a href="<?= BASE_URL ?>/student/profile.php" class="btn btn-outline-primary btn-sm fw-semibold">
                            Complete Profile <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                    <div class="profile-meter-bar mb-3">
                        <div class="profile-meter-fill" style="width: <?= $completion['percentage'] ?>%;"></div>
                    </div>
                    <div class="row g-2">
                        <?php foreach ($completion['checklist'] as $key => $item): ?>
                            <div class="col-md-4 col-sm-6">
                                <div class="p-2 rounded-2 bg-light d-flex align-items-center gap-2 border <?= $item['completed'] ? 'border-success-subtle' : 'border-warning-subtle' ?>">
                                    <?php if ($item['completed']): ?>
                                        <i class="fa-solid fa-circle-check text-success"></i>
                                    <?php else: ?>
                                        <i class="fa-solid fa-circle-notch text-warning"></i>
                                    <?php endif; ?>
                                    <div class="small text-truncate <?= $item['completed'] ? 'text-secondary' : 'fw-bold text-dark' ?>">
                                        <?= e($item['label']) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Metric KPI Cards -->
            <div class="row g-4 mb-4">
                <div class="col-xl-3 col-sm-6">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Available Jobs</div>
                            <div class="stat-val"><?= $totalAvailableJobs ?></div>
                            <small class="text-muted">Active campus drives</small>
                        </div>
                        <div class="stat-icon-wrapper bg-primary-subtle text-primary">
                            <i class="fa-solid fa-briefcase"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Submitted Applications</div>
                            <div class="stat-val"><?= $totalApplications ?></div>
                            <small class="text-muted">Applied openings</small>
                        </div>
                        <div class="stat-icon-wrapper bg-info-subtle text-info">
                            <i class="fa-solid fa-paper-plane"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Shortlisted / Interviews</div>
                            <div class="stat-val"><?= $totalShortlisted ?></div>
                            <small class="text-muted">In recruitment pipeline</small>
                        </div>
                        <div class="stat-icon-wrapper bg-purple-subtle text-purple">
                            <i class="fa-solid fa-calendar-check"></i>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="stat-card">
                        <div>
                            <div class="stat-label">Placement Offers</div>
                            <div class="stat-val text-success"><?= $totalSelected ?></div>
                            <small class="text-muted">Confirmed selections</small>
                        </div>
                        <div class="stat-icon-wrapper bg-success-subtle text-success">
                            <i class="fa-solid fa-trophy"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Upcoming Interviews Alert (If any) -->
            <?php if (!empty($upcomingInterviews)): ?>
                <div class="portal-card p-4 mb-4 border-primary-subtle bg-white">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h6 class="fw-bold font-heading mb-0 text-primary">
                            <i class="fa-solid fa-calendar-star me-2"></i> Upcoming Scheduled Interviews
                        </h6>
                        <a href="<?= BASE_URL ?>/student/applications.php" class="small fw-semibold text-primary">View Applications</a>
                    </div>
                    <div class="row g-3">
                        <?php foreach ($upcomingInterviews as $iv): ?>
                            <div class="col-md-6">
                                <div class="p-3 rounded-3 bg-light border d-flex flex-column justify-content-between h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark"><?= e($iv['interview_type']) ?></h6>
                                            <small class="text-muted"><?= e($iv['job_title']) ?> • <strong><?= e($iv['company_name']) ?></strong></small>
                                        </div>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= format_date($iv['interview_date']) ?></span>
                                    </div>
                                    <div class="small text-secondary mb-3">
                                        <i class="fa-regular fa-clock me-1 text-primary"></i> <?= format_time($iv['interview_time']) ?>
                                    </div>
                                    <?php if (!empty($iv['location_or_link'])): ?>
                                        <a href="<?= e($iv['location_or_link']) ?>" target="_blank" class="btn btn-primary btn-sm w-100 fw-semibold">
                                            <i class="fa-solid fa-video me-1"></i> Join Interview / Room
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Recent Applications Table -->
                <div class="col-lg-7">
                    <div class="portal-card">
                        <div class="card-header-clean">
                            <h6 class="fw-bold font-heading mb-0">My Recent Applications</h6>
                            <a href="<?= BASE_URL ?>/student/applications.php" class="small fw-semibold text-primary">View All (<?= $totalApplications ?>)</a>
                        </div>
                        <?php if (empty($recentApplications)): ?>
                            <div class="p-4 text-center text-muted">
                                <i class="fa-solid fa-file-circle-question fs-2 mb-2"></i>
                                <p class="small mb-2">You haven't submitted any job applications yet.</p>
                                <a href="<?= BASE_URL ?>/student/jobs.php" class="btn btn-primary btn-sm">Explore Openings</a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-custom">
                                    <thead>
                                        <tr>
                                            <th>Role & Company</th>
                                            <th>Applied Date</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recentApplications as $app): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= e($app['job_title']) ?></div>
                                                    <small class="text-muted"><?= e($app['company_name']) ?> • <?= e($app['salary_display']) ?></small>
                                                </td>
                                                <td>
                                                    <span class="small text-muted"><?= format_date($app['applied_at']) ?></span>
                                                </td>
                                                <td>
                                                    <?= status_badge($app['status']) ?>
                                                </td>
                                                <td>
                                                    <a href="<?= BASE_URL ?>/student/applications.php" class="btn btn-light btn-sm" title="Track Application">
                                                        <i class="fa-solid fa-route text-primary"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recommended Jobs For You -->
                <div class="col-lg-5">
                    <div class="portal-card">
                        <div class="card-header-clean">
                            <h6 class="fw-bold font-heading mb-0"><i class="fa-solid fa-bullseye text-primary me-1"></i> Recommended For You</h6>
                            <a href="<?= BASE_URL ?>/student/jobs.php" class="small fw-semibold text-primary">All Jobs</a>
                        </div>
                        <div class="p-3 d-flex flex-column gap-3">
                            <?php if (empty($recommendedJobs)): ?>
                                <p class="text-muted small text-center my-3">No new recommendations available at the moment.</p>
                            <?php else: ?>
                                <?php foreach ($recommendedJobs as $rec): ?>
                                    <div class="p-3 rounded-3 bg-light border d-flex flex-column justify-content-between">
                                        <div class="d-flex align-items-start justify-content-between mb-2">
                                            <div>
                                                <h6 class="fw-bold mb-0">
                                                    <a href="<?= BASE_URL ?>/job-details.php?id=<?= $rec['id'] ?>" class="text-dark hover-primary">
                                                        <?= e($rec['title']) ?>
                                                    </a>
                                                </h6>
                                                <small class="text-muted"><?= e($rec['company_name']) ?> • <?= e($rec['salary_display']) ?></small>
                                            </div>
                                            <?= job_type_badge($rec['job_type']) ?>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                            <span class="small text-muted"><i class="fa-solid fa-clock me-1"></i> Deadline: <?= format_date($rec['deadline']) ?></span>
                                            <a href="<?= BASE_URL ?>/student/jobs.php?apply=<?= $rec['id'] ?>" class="btn btn-primary btn-sm px-2.5 py-1">
                                                Apply
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
