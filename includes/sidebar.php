<?php
/**
 * Dynamic Role-Based Dashboard Sidebar Component
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$user = current_user();
if (!$user) return;

$role = $user['role'];
$activeTab = $activeTab ?? 'dashboard';
$unreadCount = get_unread_notifications_count($user['id']);

$userName = match($role) {
    'student'   => $user['student']['full_name'] ?? 'Student',
    'recruiter' => $user['company']['company_name'] ?? 'Recruiter',
    'admin'     => 'Placement Officer (Admin)',
    default     => 'User'
};

$userSub = match($role) {
    'student'   => ($user['student']['roll_number'] ?? '') . ' • ' . ($user['student']['department'] ?? 'CSE'),
    'recruiter' => ($user['company']['hr_name'] ?? 'HR Team'),
    'admin'     => 'Placement Administration Cell',
    default     => $user['email']
};
?>
<aside class="dashboard-sidebar">
    <!-- Brand Header -->
    <div class="sidebar-brand">
        <a href="<?= BASE_URL ?>/index.php" class="d-flex align-items-center gap-2 text-decoration-none text-white">
            <div class="sidebar-brand-icon">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div>
                <div class="font-heading fw-bold fs-5 text-white" style="letter-spacing:-0.02em;"><?= e(APP_SHORT_NAME) ?></div>
                <div class="text-white-50 small" style="font-size:0.7rem;text-transform:uppercase;letter-spacing:0.05em;"><?= ucfirst($role) ?> Portal</div>
            </div>
        </a>
    </div>

    <!-- Navigation Links -->
    <div class="sidebar-nav">
        <?php if ($role === 'student'): ?>
            <!-- STUDENT MENU -->
            <div class="nav-section-title">Core</div>
            <a href="<?= BASE_URL ?>/student/dashboard.php" class="sidebar-link <?= $activeTab === 'dashboard' ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i> <span>Dashboard</span>
            </a>
            <a href="<?= BASE_URL ?>/student/profile.php" class="sidebar-link <?= $activeTab === 'profile' ? 'active' : '' ?>">
                <i class="fa-solid fa-user-graduate"></i> <span>My Profile</span>
            </a>
            <a href="<?= BASE_URL ?>/student/resume.php" class="sidebar-link <?= $activeTab === 'resume' ? 'active' : '' ?>">
                <i class="fa-solid fa-file-pdf"></i> <span>My Resume</span>
            </a>

            <div class="nav-section-title">Opportunities</div>
            <a href="<?= BASE_URL ?>/student/jobs.php" class="sidebar-link <?= $activeTab === 'jobs' ? 'active' : '' ?>">
                <i class="fa-solid fa-briefcase"></i> <span>Available Jobs</span>
            </a>
            <a href="<?= BASE_URL ?>/student/applications.php" class="sidebar-link <?= $activeTab === 'applications' ? 'active' : '' ?>">
                <i class="fa-solid fa-paper-plane"></i> <span>My Applications</span>
            </a>
            <a href="<?= BASE_URL ?>/student/placement-status.php" class="sidebar-link <?= $activeTab === 'placement' ? 'active' : '' ?>">
                <i class="fa-solid fa-trophy"></i> <span>Placement Status</span>
            </a>

            <div class="nav-section-title">Account</div>
            <a href="<?= BASE_URL ?>/student/notifications.php" class="sidebar-link <?= $activeTab === 'notifications' ? 'active' : '' ?>">
                <i class="fa-solid fa-bell"></i> <span>Notifications</span>
                <?php if ($unreadCount > 0): ?>
                    <span class="badge bg-danger ms-auto rounded-pill"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>/student/settings.php" class="sidebar-link <?= $activeTab === 'settings' ? 'active' : '' ?>">
                <i class="fa-solid fa-gear"></i> <span>Settings</span>
            </a>

        <?php elseif ($role === 'recruiter'): ?>
            <!-- RECRUITER MENU -->
            <div class="nav-section-title">Recruitment</div>
            <a href="<?= BASE_URL ?>/recruiter/dashboard.php" class="sidebar-link <?= $activeTab === 'dashboard' ? 'active' : '' ?>">
                <i class="fa-solid fa-gauge-high"></i> <span>Dashboard</span>
            </a>
            <a href="<?= BASE_URL ?>/recruiter/profile.php" class="sidebar-link <?= $activeTab === 'profile' ? 'active' : '' ?>">
                <i class="fa-solid fa-building"></i> <span>Company Profile</span>
            </a>
            <a href="<?= BASE_URL ?>/recruiter/create-job.php" class="sidebar-link <?= $activeTab === 'create-job' ? 'active' : '' ?>">
                <i class="fa-solid fa-circle-plus"></i> <span>Post New Job</span>
            </a>
            <a href="<?= BASE_URL ?>/recruiter/jobs.php" class="sidebar-link <?= $activeTab === 'jobs' ? 'active' : '' ?>">
                <i class="fa-solid fa-list-check"></i> <span>Manage Jobs</span>
            </a>

            <div class="nav-section-title">Candidates</div>
            <a href="<?= BASE_URL ?>/recruiter/applications.php" class="sidebar-link <?= $activeTab === 'applications' ? 'active' : '' ?>">
                <i class="fa-solid fa-users-viewfinder"></i> <span>Applications (ATS)</span>
            </a>
            <a href="<?= BASE_URL ?>/recruiter/candidates.php" class="sidebar-link <?= $activeTab === 'candidates' ? 'active' : '' ?>">
                <i class="fa-solid fa-user-astronaut"></i> <span>Search Talent</span>
            </a>
            <a href="<?= BASE_URL ?>/recruiter/interviews.php" class="sidebar-link <?= $activeTab === 'interviews' ? 'active' : '' ?>">
                <i class="fa-solid fa-calendar-days"></i> <span>Interviews</span>
            </a>

            <div class="nav-section-title">Account</div>
            <a href="<?= BASE_URL ?>/recruiter/notifications.php" class="sidebar-link <?= $activeTab === 'notifications' ? 'active' : '' ?>">
                <i class="fa-solid fa-bell"></i> <span>Notifications</span>
                <?php if ($unreadCount > 0): ?>
                    <span class="badge bg-danger ms-auto rounded-pill"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= BASE_URL ?>/recruiter/settings.php" class="sidebar-link <?= $activeTab === 'settings' ? 'active' : '' ?>">
                <i class="fa-solid fa-gear"></i> <span>Settings</span>
            </a>

        <?php elseif ($role === 'admin'): ?>
            <!-- ADMIN MENU -->
            <div class="nav-section-title">Administration</div>
            <a href="<?= BASE_URL ?>/admin/dashboard.php" class="sidebar-link <?= $activeTab === 'dashboard' ? 'active' : '' ?>">
                <i class="fa-solid fa-chart-line"></i> <span>Dashboard</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/students.php" class="sidebar-link <?= $activeTab === 'students' ? 'active' : '' ?>">
                <i class="fa-solid fa-user-graduate"></i> <span>Students</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/companies.php" class="sidebar-link <?= $activeTab === 'companies' ? 'active' : '' ?>">
                <i class="fa-solid fa-building"></i> <span>Companies</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/jobs.php" class="sidebar-link <?= $activeTab === 'jobs' ? 'active' : '' ?>">
                <i class="fa-solid fa-briefcase"></i> <span>Job Openings</span>
            </a>

            <div class="nav-section-title">Placements & Reports</div>
            <a href="<?= BASE_URL ?>/admin/applications.php" class="sidebar-link <?= $activeTab === 'applications' ? 'active' : '' ?>">
                <i class="fa-solid fa-paper-plane"></i> <span>All Applications</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/placements.php" class="sidebar-link <?= $activeTab === 'placements' ? 'active' : '' ?>">
                <i class="fa-solid fa-trophy"></i> <span>Placement Records</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/reports.php" class="sidebar-link <?= $activeTab === 'reports' ? 'active' : '' ?>">
                <i class="fa-solid fa-file-invoice"></i> <span>Analytics & Reports</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/contact-messages.php" class="sidebar-link <?= $activeTab === 'contacts' ? 'active' : '' ?>">
                <i class="fa-solid fa-envelope"></i> <span>Contact Inquiries</span>
            </a>

            <div class="nav-section-title">System</div>
            <a href="<?= BASE_URL ?>/admin/users.php" class="sidebar-link <?= $activeTab === 'users' ? 'active' : '' ?>">
                <i class="fa-solid fa-users-gear"></i> <span>User Management</span>
            </a>
            <a href="<?= BASE_URL ?>/admin/settings.php" class="sidebar-link <?= $activeTab === 'settings' ? 'active' : '' ?>">
                <i class="fa-solid fa-sliders"></i> <span>Portal Settings</span>
            </a>
        <?php endif; ?>
    </div>

    <!-- User Profile & Sign Out Footer -->
    <div class="sidebar-user-card">
        <div class="sidebar-user-avatar">
            <?= strtoupper(substr($userName, 0, 1)) ?>
        </div>
        <div class="flex-grow-1 overflow-hidden">
            <div class="text-white fw-bold small text-truncate"><?= e($userName) ?></div>
            <div class="text-secondary small text-truncate" style="font-size:0.75rem;"><?= e($userSub) ?></div>
        </div>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="text-secondary hover-danger ms-1" title="Sign Out">
            <i class="fa-solid fa-right-from-bracket fs-6"></i>
        </a>
    </div>
</aside>
