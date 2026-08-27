<?php
/**
 * Public Navigation Bar
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/auth.php';

$currentUser = current_user();
$activeNav = $activeNav ?? '';
?>
<nav class="navbar navbar-expand-lg public-navbar sticky-top">
    <div class="container">
        <!-- Brand Logo -->
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/index.php">
            <div class="sidebar-brand-icon" style="width:38px;height:38px;font-size:1.15rem;">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div>
                <span class="font-heading fw-bold fs-5 text-dark"><?= e(APP_SHORT_NAME) ?></span>
                <span class="d-none d-sm-block text-muted" style="font-size:0.68rem;line-height:1;"><?= e(COLLEGE_NAME) ?></span>
            </div>
        </a>

        <!-- Mobile Toggle -->
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Nav Links -->
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1 gap-lg-3">
                <li class="nav-item">
                    <a class="nav-link fw-semibold <?= $activeNav === 'home' ? 'text-primary' : 'text-secondary' ?>" href="<?= BASE_URL ?>/index.php">
                        Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold <?= $activeNav === 'jobs' ? 'text-primary' : 'text-secondary' ?>" href="<?= BASE_URL ?>/jobs.php">
                        Explore Jobs
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold <?= $activeNav === 'companies' ? 'text-primary' : 'text-secondary' ?>" href="<?= BASE_URL ?>/companies.php">
                        Hiring Partners
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold <?= $activeNav === 'about' ? 'text-primary' : 'text-secondary' ?>" href="<?= BASE_URL ?>/about.php">
                        About Portal
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-semibold <?= $activeNav === 'contact' ? 'text-primary' : 'text-secondary' ?>" href="<?= BASE_URL ?>/contact.php">
                        Contact
                    </a>
                </li>
            </ul>

            <!-- Auth Action Buttons -->
            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
                <?php if ($currentUser): ?>
                    <?php $dashboardUrl = get_dashboard_url_for_role($currentUser['role']); ?>
                    <a href="<?= $dashboardUrl ?>" class="btn btn-primary btn-sm px-3 d-flex align-items-center gap-2">
                        <i class="fa-solid fa-gauge-high"></i> My Dashboard
                    </a>
                    <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline-danger btn-sm px-3" title="Sign Out">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-outline-primary btn-sm px-3 fw-semibold">
                        Sign In
                    </a>
                    <div class="dropdown">
                        <button class="btn btn-primary btn-sm px-3 dropdown-toggle fw-semibold" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Register
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 p-2">
                            <li>
                                <a class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" href="<?= BASE_URL ?>/auth/register.php?role=student">
                                    <i class="fa-solid fa-user-graduate text-primary"></i>
                                    <div>
                                        <div class="fw-semibold">Student Registration</div>
                                        <small class="text-muted">Apply for campus jobs</small>
                                    </div>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" href="<?= BASE_URL ?>/auth/register.php?role=recruiter">
                                    <i class="fa-solid fa-building text-success"></i>
                                    <div>
                                        <div class="fw-semibold">Recruiter / Employer</div>
                                        <small class="text-muted">Hire top campus talent</small>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
