<?php
/**
 * Public & Student Job Catalog with Multi-Faceted Filters & Pagination
 * Student Placement Portal
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Explore Campus Job Openings | Placement Portal';
$activeNav = 'jobs';
$currentUser = current_user();

$db = get_db();

// Filter & Search Parameters
$search = trim($_GET['q'] ?? '');
$jobType = trim($_GET['type'] ?? '');
$workMode = trim($_GET['mode'] ?? '');
$location = trim($_GET['location'] ?? '');
$category = trim($_GET['category'] ?? '');
$companyId = (int)($_GET['company_id'] ?? 0);
$sortBy = trim($_GET['sort'] ?? 'newest');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 6;
$offset = ($page - 1) * $perPage;

// Build Query
$where = ["j.status = 'active'", "j.approval_status = 'approved'"];
$params = [];

if (!empty($search)) {
    $where[] = "(j.title LIKE ? OR j.skills_required LIKE ? OR c.company_name LIKE ? OR j.description LIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if (!empty($jobType)) {
    $where[] = "j.job_type = ?";
    $params[] = $jobType;
}

if (!empty($workMode)) {
    $where[] = "j.work_mode = ?";
    $params[] = $workMode;
}

if (!empty($category)) {
    $where[] = "j.category = ?";
    $params[] = $category;
}

if ($companyId > 0) {
    $where[] = "j.company_id = ?";
    $params[] = $companyId;
}

$whereSql = implode(' AND ', $where);

// Sorting
$orderSql = match($sortBy) {
    'deadline' => "j.deadline ASC",
    'salary'   => "j.salary_max DESC",
    'views'    => "j.views_count DESC",
    default    => "j.created_at DESC"
};

// Count Total
$countStmt = $db->prepare("SELECT COUNT(*) FROM jobs j JOIN companies c ON j.company_id = c.id WHERE {$whereSql}");
$countStmt->execute($params);
$totalJobs = (int)$countStmt->fetchColumn();
$totalPages = max(1, ceil($totalJobs / $perPage));

// Fetch Results
$driver = Database::getDriver();
$limitSql = "LIMIT {$perPage} OFFSET {$offset}";

$sql = "
    SELECT j.*, c.company_name, c.logo_path, c.industry, c.location as company_location
    FROM jobs j
    JOIN companies c ON j.company_id = c.id
    WHERE {$whereSql}
    ORDER BY {$orderSql}
    {$limitSql}
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

// Distinct locations and categories for filter dropdowns
$categories = $db->query("SELECT DISTINCT category FROM jobs WHERE status = 'active' AND category IS NOT NULL AND category != ''")->fetchAll(PDO::FETCH_COLUMN);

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
                        <li class="breadcrumb-item active" aria-current="page">Job Openings</li>
                    </ol>
                </nav>
                <h2 class="font-heading fw-bold mb-0">Campus Job Opportunities</h2>
                <p class="text-muted small mb-0">Explore full-time career roles and pre-placement internships from top tier employers.</p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill font-heading">
                    <i class="fa-solid fa-briefcase me-1"></i> <?= $totalJobs ?> Openings Available
                </span>
            </div>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row g-4">

        <!-- FILTERS SIDEBAR -->
        <div class="col-lg-3">
            <div class="portal-card p-4 sticky-top" style="top: 90px;">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="fw-bold mb-0 font-heading"><i class="fa-solid fa-sliders me-1 text-primary"></i> Filter Jobs</h6>
                    <a href="<?= BASE_URL ?>/jobs.php" class="text-muted small text-decoration-none">Reset All</a>
                </div>

                <form method="GET" action="<?= BASE_URL ?>/jobs.php">
                    <!-- Search Input -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Search Keywords</label>
                        <div class="input-group">
                            <input type="text" class="form-control form-control-sm" name="q" value="<?= e($search) ?>" placeholder="Title, skills, company...">
                            <button class="btn btn-primary btn-sm" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                        </div>
                    </div>

                    <!-- Job Type -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Job Type</label>
                        <select class="form-select form-select-sm" name="type" onchange="this.form.submit()">
                            <option value="">All Types</option>
                            <option value="Full-time" <?= $jobType === 'Full-time' ? 'selected' : '' ?>>Full-time</option>
                            <option value="Internship" <?= $jobType === 'Internship' ? 'selected' : '' ?>>Internship</option>
                            <option value="Part-time" <?= $jobType === 'Part-time' ? 'selected' : '' ?>>Part-time</option>
                        </select>
                    </div>

                    <!-- Work Mode -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Work Mode</label>
                        <select class="form-select form-select-sm" name="mode" onchange="this.form.submit()">
                            <option value="">All Modes</option>
                            <option value="Hybrid" <?= $workMode === 'Hybrid' ? 'selected' : '' ?>>Hybrid</option>
                            <option value="On-site" <?= $workMode === 'On-site' ? 'selected' : '' ?>>On-site</option>
                            <option value="Remote" <?= $workMode === 'Remote' ? 'selected' : '' ?>>Remote</option>
                        </select>
                    </div>

                    <!-- Category -->
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Domain / Category</label>
                        <select class="form-select form-select-sm" name="category" onchange="this.form.submit()">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Sort -->
                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Sort By</label>
                        <select class="form-select form-select-sm" name="sort" onchange="this.form.submit()">
                            <option value="newest" <?= $sortBy === 'newest' ? 'selected' : '' ?>>Newest First</option>
                            <option value="deadline" <?= $sortBy === 'deadline' ? 'selected' : '' ?>>Approaching Deadline</option>
                            <option value="salary" <?= $sortBy === 'salary' ? 'selected' : '' ?>>Highest CTC Package</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                        Apply Filters
                    </button>
                </form>
            </div>
        </div>

        <!-- JOBS LISTING -->
        <div class="col-lg-9">
            <?php if (empty($jobs)): ?>
                <div class="portal-card p-5 text-center">
                    <div class="stat-icon-wrapper bg-light text-muted mx-auto mb-3" style="width:64px;height:64px;font-size:1.75rem;">
                        <i class="fa-solid fa-briefcase"></i>
                    </div>
                    <h5 class="fw-bold font-heading">No Matching Job Openings Found</h5>
                    <p class="text-muted small mb-3">Try adjusting your keyword search or filter criteria to view more opportunities.</p>
                    <a href="<?= BASE_URL ?>/jobs.php" class="btn btn-outline-primary btn-sm">Clear All Filters</a>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($jobs as $job): ?>
                        <div class="portal-card p-4">
                            <div class="row align-items-center g-3">
                                <div class="col-md-8">
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <?= job_type_badge($job['job_type']) ?>
                                        <?= work_mode_badge($job['work_mode']) ?>
                                        <span class="text-muted small">• Posted <?= time_ago($job['created_at']) ?></span>
                                    </div>

                                    <h5 class="fw-bold font-heading mb-1">
                                        <a href="<?= BASE_URL ?>/job-details.php?id=<?= $job['id'] ?>" class="text-dark hover-primary">
                                            <?= e($job['title']) ?>
                                        </a>
                                    </h5>

                                    <div class="text-muted small mb-2">
                                        <span class="fw-semibold text-dark"><i class="fa-solid fa-building me-1 text-primary"></i> <?= e($job['company_name']) ?></span>
                                        <span class="mx-2">•</span>
                                        <span><i class="fa-solid fa-location-dot me-1"></i> <?= e($job['location']) ?></span>
                                    </div>

                                    <p class="text-muted small line-clamp-2 mb-2">
                                        <?= e(substr($job['description'], 0, 150)) ?>...
                                    </p>

                                    <!-- Eligibility Tags -->
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="badge bg-light text-secondary border">Min. CGPA: <?= number_format($job['min_cgpa'], 2) ?></span>
                                        <span class="badge bg-light text-secondary border"><i class="fa-solid fa-users me-1"></i> <?= $job['openings_count'] ?> Vacancies</span>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                            <i class="fa-solid fa-clock me-1"></i> Deadline: <?= format_date($job['deadline']) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="col-md-4 text-md-end border-top border-md-top-0 pt-3 pt-md-0 d-flex flex-md-column justify-content-between align-items-end h-100">
                                    <div>
                                        <div class="text-muted small">Offered CTC</div>
                                        <div class="fs-5 fw-extrabold text-primary font-heading mb-2">
                                            <?= e($job['salary_display']) ?>
                                        </div>
                                    </div>

                                    <div class="d-flex gap-2">
                                        <a href="<?= BASE_URL ?>/job-details.php?id=<?= $job['id'] ?>" class="btn btn-outline-primary btn-sm px-3">
                                            Details
                                        </a>
                                        <?php if ($currentUser && $currentUser['role'] === 'student'): ?>
                                            <a href="<?= BASE_URL ?>/student/jobs.php?apply=<?= $job['id'] ?>" class="btn btn-primary btn-sm px-3">
                                                Apply
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= BASE_URL ?>/job-details.php?id=<?= $job['id'] ?>" class="btn btn-primary btn-sm px-3">
                                                Apply
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- PAGINATION -->
                <?php if ($totalPages > 1): ?>
                    <nav class="mt-4 d-flex justify-content-center" aria-label="Job pagination">
                        <ul class="pagination pagination-sm">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">Previous</a>
                            </li>
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>"><?= $p ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
