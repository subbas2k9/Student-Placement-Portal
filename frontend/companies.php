<?php
/**
 * Hiring Partners & Companies Directory
 * Student Placement Portal
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Recruiting Partners | Placement Portal';
$activeNav = 'companies';

$db = get_db();
$search = trim($_GET['q'] ?? '');

$where = ["c.approval_status = 'approved'"];
$params = [];

if (!empty($search)) {
    $where[] = "(c.company_name LIKE ? OR c.industry LIKE ? OR c.location LIKE ?)";
    $s = "%{$search}%";
    $params[] = $s;
    $params[] = $s;
    $params[] = $s;
}

$whereSql = implode(' AND ', $where);

$stmt = $db->prepare("
    SELECT c.*, COUNT(j.id) as active_jobs_count
    FROM companies c
    LEFT JOIN jobs j ON c.id = j.company_id AND j.status = 'active'
    WHERE {$whereSql}
    GROUP BY c.id
    ORDER BY c.company_name ASC
");
$stmt->execute($params);
$companies = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/navbar.php';
?>

<div class="bg-light py-4 border-bottom">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1 small">
                        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Hiring Partners</li>
                    </ol>
                </nav>
                <h2 class="font-heading fw-bold mb-0">Our Recruitment Partners</h2>
                <p class="text-muted small mb-0">Discover industry leaders and visionary tech companies recruiting directly from our campus.</p>
            </div>
            <div class="col-md-4 mt-3 mt-md-0">
                <form method="GET" action="">
                    <div class="input-group">
                        <input type="text" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Search company or industry...">
                        <button class="btn btn-primary" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">
        <?php if (empty($companies)): ?>
            <div class="col-12">
                <div class="portal-card p-5 text-center">
                    <i class="fa-solid fa-building-circle-exclamation fs-1 text-muted mb-3"></i>
                    <h5 class="fw-bold font-heading">No Recruiting Partners Found</h5>
                    <p class="text-muted small">Try searching with different keywords.</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($companies as $comp): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="portal-card p-4 h-100 d-flex flex-column">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center font-heading fw-bold" style="width:54px;height:54px;font-size:1.35rem;">
                                <?= strtoupper(substr($comp['company_name'], 0, 2)) ?>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 font-heading text-dark"><?= e($comp['company_name']) ?></h5>
                                <span class="badge bg-light text-secondary border"><?= e($comp['industry']) ?></span>
                            </div>
                        </div>

                        <p class="text-muted small line-clamp-3 mb-3">
                            <?= e($comp['description'] ?? 'Global technology employer actively participating in campus hiring rounds.') ?>
                        </p>

                        <div class="d-flex flex-column gap-1 small text-muted mb-4">
                            <div><i class="fa-solid fa-location-dot me-2 text-primary"></i> <?= e($comp['location']) ?></div>
                            <?php if (!empty($comp['website'])): ?>
                                <div><i class="fa-solid fa-globe me-2 text-primary"></i> <a href="<?= e($comp['website']) ?>" target="_blank" class="text-muted"><?= parse_url($comp['website'], PHP_URL_HOST) ?: 'Company Website' ?></a></div>
                            <?php endif; ?>
                        </div>

                        <div class="mt-auto pt-3 border-top d-flex align-items-center justify-content-between">
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 rounded-pill">
                                <i class="fa-solid fa-briefcase me-1"></i> <?= (int)$comp['active_jobs_count'] ?> Active Jobs
                            </span>
                            <a href="<?= BASE_URL ?>/jobs.php?company_id=<?= $comp['id'] ?>" class="btn btn-outline-primary btn-sm px-3">
                                View Openings <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
