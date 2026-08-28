<?php
/**
 * Shared Global Footer Component
 * Student Placement Portal
 */
?>

<!-- Public Footer (Only for public pages) -->
<?php if (!isset($isDashboard) || !$isDashboard): ?>
<footer class="bg-dark text-white pt-5 pb-4 mt-auto border-top border-secondary-subtle">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <div class="sidebar-brand-icon" style="width:36px;height:36px;font-size:1.1rem;">
                        <i class="fa-solid fa-graduation-cap"></i>
                    </div>
                    <span class="font-heading fs-5 fw-bold text-white"><?= e(APP_SHORT_NAME) ?></span>
                </div>
                <p class="text-secondary small mb-3">
                    Next-generation college placement and career recruitment platform bridging high-caliber students with industry-leading global employers.
                </p>
                <div class="d-flex gap-3 text-secondary">
                    <a href="#" class="text-secondary hover-primary fs-5"><i class="fa-brands fa-linkedin"></i></a>
                    <a href="#" class="text-secondary hover-primary fs-5"><i class="fa-brands fa-github"></i></a>
                    <a href="#" class="text-secondary hover-primary fs-5"><i class="fa-brands fa-twitter"></i></a>
                    <a href="#" class="text-secondary hover-primary fs-5"><i class="fa-brands fa-youtube"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h6 class="text-white font-heading fw-semibold mb-3">For Students</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2 text-secondary">
                    <li><a href="<?= BASE_URL ?>/jobs.php" class="text-secondary">Browse Jobs</a></li>
                    <li><a href="<?= BASE_URL ?>/auth/register.php?role=student" class="text-secondary">Student Register</a></li>
                    <li><a href="<?= BASE_URL ?>/auth/login.php" class="text-secondary">Student Sign In</a></li>
                    <li><a href="<?= BASE_URL ?>/companies.php" class="text-secondary">Top Companies</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-6 col-6">
                <h6 class="text-white font-heading fw-semibold mb-3">For Recruiters</h6>
                <ul class="list-unstyled small d-flex flex-column gap-2 text-secondary">
                    <li><a href="<?= BASE_URL ?>/auth/register.php?role=recruiter" class="text-secondary">Post a Job</a></li>
                    <li><a href="<?= BASE_URL ?>/auth/register.php?role=recruiter" class="text-secondary">Recruiter Sign Up</a></li>
                    <li><a href="<?= BASE_URL ?>/auth/login.php" class="text-secondary">Recruiter Login</a></li>
                    <li><a href="<?= BASE_URL ?>/contact.php" class="text-secondary">Hiring Partnership</a></li>
                </ul>
            </div>

            <div class="col-lg-4 col-md-6">
                <h6 class="text-white font-heading fw-semibold mb-3">Placement Cell</h6>
                <p class="text-secondary small mb-2"><i class="fa-solid fa-location-dot me-2 text-primary"></i> <?= e(COLLEGE_NAME) ?>, Tech Campus Road, Bengaluru 560100</p>
                <p class="text-secondary small mb-2"><i class="fa-solid fa-envelope me-2 text-primary"></i> placements@apextech.edu</p>
                <p class="text-secondary small mb-3"><i class="fa-solid fa-phone me-2 text-primary"></i> +91 (080) 2899-7700 / +91 (080) 2899-7701</p>
            </div>
        </div>

        <hr class="border-secondary my-4">

        <div class="d-flex flex-column flex-md-row align-items-center justify-content-between text-secondary small">
            <div>
                &copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. All rights reserved.
            </div>
            <div class="d-flex gap-3 mt-2 mt-md-0">
                <a href="<?= BASE_URL ?>/privacy.php" class="text-secondary">Privacy Policy</a>
                <a href="<?= BASE_URL ?>/terms.php" class="text-secondary">Terms of Service</a>
                <a href="<?= BASE_URL ?>/contact.php" class="text-secondary">Support</a>
            </div>
        </div>
    </div>
</footer>
<?php endif; ?>

<!-- Bootstrap 5.3 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>

<!-- Chart.js for analytics -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

<!-- Custom JS -->
<script src="<?= BASE_URL ?>/assets/js/main.js?v=<?= APP_VERSION ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/charts.js?v=<?= APP_VERSION ?>"></script>

</body>
</html>
