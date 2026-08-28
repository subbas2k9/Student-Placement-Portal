<?php
/**
 * Global Helper Functions & Utilities
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * HTML Escaper Shorthand
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Shorthand to retrieve PDO Database instance
 */
function get_db(): PDO {
    return Database::getConnection();
}

/**
 * Format standard date
 */
function format_date(?string $date, string $format = 'd M Y'): string {
    if (!$date) return 'N/A';
    try {
        $dt = new DateTime($date);
        return $dt->format($format);
    } catch (Exception $e) {
        return $date;
    }
}

/**
 * Format standard time
 */
function format_time(?string $time): string {
    if (!$time) return 'N/A';
    try {
        $dt = new DateTime($time);
        return $dt->format('h:i A');
    } catch (Exception $e) {
        return $time;
    }
}

/**
 * Format relative time (e.g., 2 hours ago)
 */
function time_ago(?string $datetime): string {
    if (!$datetime) return 'Just now';
    try {
        $time = strtotime($datetime);
        $diff = time() - $time;
        if ($diff < 60) return 'Just now';
        if ($diff < 3600) return floor($diff / 60) . ' mins ago';
        if ($diff < 86400) return floor($diff / 3600) . ' hrs ago';
        if ($diff < 604800) return floor($diff / 86400) . ' days ago';
        return date('d M Y', $time);
    } catch (Exception $e) {
        return $datetime;
    }
}

/**
 * Generate UI Badge for Application & Approval Statuses
 */
function status_badge(string $status): string {
    $statusMap = [
        'Applied'       => ['class' => 'bg-primary-subtle text-primary border border-primary-subtle', 'icon' => 'fa-paper-plane'],
        'Under Review'  => ['class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle', 'icon' => 'fa-hourglass-half'],
        'Shortlisted'   => ['class' => 'bg-info-subtle text-info-emphasis border border-info-subtle', 'icon' => 'fa-star'],
        'Interview'     => ['class' => 'bg-purple-subtle text-purple border border-purple-subtle', 'icon' => 'fa-calendar-check'],
        'Selected'      => ['class' => 'bg-success-subtle text-success border border-success-subtle', 'icon' => 'fa-circle-check'],
        'Rejected'      => ['class' => 'bg-danger-subtle text-danger border border-danger-subtle', 'icon' => 'fa-circle-xmark'],
        'approved'      => ['class' => 'bg-success-subtle text-success border border-success-subtle', 'icon' => 'fa-check'],
        'pending'       => ['class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle', 'icon' => 'fa-clock'],
        'rejected'      => ['class' => 'bg-danger-subtle text-danger border border-danger-subtle', 'icon' => 'fa-ban'],
        'active'        => ['class' => 'bg-success-subtle text-success border border-success-subtle', 'icon' => 'fa-circle-dot'],
        'closed'        => ['class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle', 'icon' => 'fa-lock'],
        'draft'         => ['class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle', 'icon' => 'fa-pen'],
        'Placed'        => ['class' => 'bg-success-subtle text-success border border-success-subtle', 'icon' => 'fa-trophy'],
        'Unplaced'      => ['class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle', 'icon' => 'fa-user-clock'],
        'Accepted'      => ['class' => 'bg-success-subtle text-success border border-success-subtle', 'icon' => 'fa-thumbs-up'],
        'Scheduled'     => ['class' => 'bg-primary-subtle text-primary border border-primary-subtle', 'icon' => 'fa-calendar'],
        'Completed'     => ['class' => 'bg-success-subtle text-success border border-success-subtle', 'icon' => 'fa-check-double'],
        'Cancelled'     => ['class' => 'bg-danger-subtle text-danger border border-danger-subtle', 'icon' => 'fa-times'],
    ];

    $config = $statusMap[$status] ?? ['class' => 'bg-secondary-subtle text-secondary', 'icon' => 'fa-info-circle'];
    return sprintf(
        '<span class="badge rounded-pill px-2.5 py-1.5 %s d-inline-flex align-items-center gap-1 font-medium"><i class="fa-solid %s"></i> %s</span>',
        $config['class'],
        $config['icon'],
        e($status)
    );
}

/**
 * Generate UI Badge for Job Type
 */
function job_type_badge(string $type): string {
    $colors = [
        'Full-time'  => 'bg-blue-100 text-blue-700',
        'Internship' => 'bg-emerald-100 text-emerald-700',
        'Part-time'  => 'bg-amber-100 text-amber-700',
        'Contract'   => 'bg-indigo-100 text-indigo-700',
    ];
    $cls = $colors[$type] ?? 'bg-gray-100 text-gray-700';
    return sprintf('<span class="badge %s px-2.5 py-1 rounded-pill font-semibold">%s</span>', $cls, e($type));
}

/**
 * Generate UI Badge for Work Mode
 */
function work_mode_badge(string $mode): string {
    $icons = [
        'On-site' => 'fa-building',
        'Remote'  => 'fa-house-laptop',
        'Hybrid'  => 'fa-network-wired',
    ];
    $icon = $icons[$mode] ?? 'fa-briefcase';
    return sprintf('<span class="text-muted small d-inline-flex align-items-center gap-1"><i class="fa-solid %s text-primary"></i> %s</span>', $icon, e($mode));
}

/**
 * Flash Message Management
 */
function set_flash_message(string $type, string $message): void {
    $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
}

function get_flash_messages(): array {
    $msgs = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $msgs;
}

function render_flash_messages(): string {
    $msgs = get_flash_messages();
    if (empty($msgs)) return '';

    $html = '<div class="flash-messages-container mb-4">';
    foreach ($msgs as $m) {
        $type = $m['type'];
        // Map types to bootstrap alert classes
        $alertClass = match($type) {
            'success' => 'alert-success border-success-subtle',
            'error', 'danger' => 'alert-danger border-danger-subtle',
            'warning' => 'alert-warning border-warning-subtle',
            default => 'alert-info border-info-subtle',
        };
        $icon = match($type) {
            'success' => 'fa-circle-check text-success',
            'error', 'danger' => 'fa-circle-exclamation text-danger',
            'warning' => 'fa-triangle-exclamation text-warning',
            default => 'fa-circle-info text-info',
        };

        $html .= sprintf(
            '<div class="alert %s alert-dismissible fade show shadow-sm d-flex align-items-center gap-2" role="alert">
                <i class="fa-solid %s fs-5"></i>
                <div class="flex-grow-1">%s</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>',
            $alertClass,
            $icon,
            e($m['message'])
        );
    }
    $html .= '</div>';
    return $html;
}

function redirect_with_message(string $url, string $type, string $message): void {
    set_flash_message($type, $message);
    header("Location: " . $url);
    exit;
}

/**
 * Calculate Student Profile Completion Percentage & Checklist
 */
function calculate_profile_completion(int $studentId): array {
    $db = get_db();
    
    // Fetch student data
    $stmt = $db->prepare("SELECT * FROM students WHERE id = ?");
    $stmt->execute([$studentId]);
    $student = $stmt->fetch();
    if (!$student) {
        return ['percentage' => 0, 'checklist' => [], 'completed_count' => 0, 'total_count' => 6];
    }

    // Skills count
    $stmtSkills = $db->prepare("SELECT COUNT(*) FROM student_skills WHERE student_id = ?");
    $stmtSkills->execute([$studentId]);
    $skillsCount = (int)$stmtSkills->fetchColumn();

    // Projects count
    $stmtProjects = $db->prepare("SELECT COUNT(*) FROM projects WHERE student_id = ?");
    $stmtProjects->execute([$studentId]);
    $projectsCount = (int)$stmtProjects->fetchColumn();

    // Certifications count
    $stmtCerts = $db->prepare("SELECT COUNT(*) FROM certifications WHERE student_id = ?");
    $stmtCerts->execute([$studentId]);
    $certsCount = (int)$stmtCerts->fetchColumn();

    $checklist = [
        'personal' => [
            'label' => 'Personal & Contact Info',
            'desc'  => 'Name, phone, date of birth, address',
            'completed' => !empty($student['full_name']) && !empty($student['phone']) && !empty($student['dob']) && !empty($student['address']),
            'weight' => 20
        ],
        'academic' => [
            'label' => 'Academic Information',
            'desc'  => 'Roll number, department, CGPA, graduation year',
            'completed' => !empty($student['roll_number']) && !empty($student['department']) && ($student['cgpa'] > 0),
            'weight' => 20
        ],
        'resume' => [
            'label' => 'PDF Resume Uploaded',
            'desc'  => 'Official PDF resume for recruiters',
            'completed' => !empty($student['resume_path']),
            'weight' => 25
        ],
        'skills' => [
            'label' => 'Technical Skills Added',
            'desc'  => 'At least 3 core skills with proficiency',
            'completed' => ($skillsCount >= 3),
            'weight' => 15
        ],
        'projects' => [
            'label' => 'Projects Showcase',
            'desc'  => 'At least 1 project with GitHub / live URL',
            'completed' => ($projectsCount >= 1),
            'weight' => 10
        ],
        'certifications' => [
            'label' => 'Certifications or Socials',
            'desc'  => 'LinkedIn URL, GitHub, or Verified Certifications',
            'completed' => ($certsCount >= 1) || !empty($student['linkedin_url']) || !empty($student['github_url']),
            'weight' => 10
        ]
    ];

    $percentage = 0;
    $completedCount = 0;
    foreach ($checklist as $item) {
        if ($item['completed']) {
            $percentage += $item['weight'];
            $completedCount++;
        }
    }

    return [
        'percentage'      => min(100, $percentage),
        'checklist'       => $checklist,
        'completed_count' => $completedCount,
        'total_count'     => count($checklist)
    ];
}

/**
 * Check Student Eligibility for a Job
 */
function check_student_eligibility(array $student, array $job): array {
    $eligible = true;
    $reasons = [];

    // CGPA check
    $minCgpa = (float)($job['min_cgpa'] ?? 0);
    $studentCgpa = (float)($student['cgpa'] ?? 0);
    if ($studentCgpa < $minCgpa) {
        $eligible = false;
        $reasons[] = sprintf('Requires minimum CGPA of %.2f (Your CGPA: %.2f)', $minCgpa, $studentCgpa);
    }

    // Eligible Departments check
    $eligibleDepts = array_map('trim', explode(',', strtolower($job['eligible_departments'] ?? '')));
    $studentDept = strtolower(trim($student['department'] ?? ''));
    if (!empty($job['eligible_departments']) && !empty($studentDept)) {
        $deptMatch = false;
        foreach ($eligibleDepts as $d) {
            if ($d && (str_contains($studentDept, $d) || str_contains($d, $studentDept))) {
                $deptMatch = true;
                break;
            }
        }
        if (!$deptMatch && count($eligibleDepts) > 0) {
            $eligible = false;
            $reasons[] = 'Your department (' . e($student['department']) . ') is not in the eligible departments list for this role.';
        }
    }

    // Deadline check
    if (!empty($job['deadline']) && strtotime($job['deadline']) < strtotime(date('Y-m-d'))) {
        $eligible = false;
        $reasons[] = 'The application deadline has passed (' . format_date($job['deadline']) . ').';
    }

    // Job Status check
    if (($job['status'] ?? '') !== 'active' || ($job['approval_status'] ?? '') !== 'approved') {
        $eligible = false;
        $reasons[] = 'This job opening is currently not accepting new applications.';
    }

    return [
        'eligible' => $eligible,
        'reasons'  => $reasons
    ];
}

/**
 * Check if a student has already applied to a job
 */
function has_student_applied(int $studentId, int $jobId): ?array {
    $db = get_db();
    $stmt = $db->prepare("SELECT * FROM applications WHERE student_id = ? AND job_id = ?");
    $stmt->execute([$studentId, $jobId]);
    $res = $stmt->fetch();
    return $res ? $res : null;
}

/**
 * Send System Notification
 */
function send_notification(int $userId, string $title, string $message, string $type = 'info', ?string $link = null): bool {
    try {
        $db = get_db();
        $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type, link, is_read, created_at) VALUES (?, ?, ?, ?, ?, 0, " . (Database::getDriver() === 'sqlite' ? "datetime('now')" : "NOW()") . ")");
        return $stmt->execute([$userId, $title, $message, $type, $link]);
    } catch (Exception $e) {
        return false;
    }
}

/**
 * Get Unread Notification Count
 */
function get_unread_notifications_count(int $userId): int {
    try {
        $db = get_db();
        $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Secure File Upload Handler
 */
function upload_file(array $file, string $targetDir, array $allowedMimeTypes, int $maxSizeBytes, string $prefix = 'file'): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'error' => 'Invalid file parameter.'];
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return ['success' => false, 'error' => 'No file was uploaded.'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['success' => false, 'error' => 'Uploaded file exceeds size limit.'];
        default:
            return ['success' => false, 'error' => 'Unknown upload error occurred.'];
    }

    if ($file['size'] > $maxSizeBytes) {
        $maxMb = round($maxSizeBytes / (1024 * 1024), 1);
        return ['success' => false, 'error' => "File size exceeds limit of {$maxMb}MB."];
    }

    // Verify MIME type using fileinfo
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowedMimeTypes)) {
        return ['success' => false, 'error' => 'Invalid file format. Allowed formats: ' . implode(', ', $allowedMimeTypes)];
    }

    // Generate safe unique filename
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $safeExt = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $ext));
    if (empty($safeExt)) {
        $safeExt = ($mime === 'application/pdf') ? 'pdf' : 'jpg';
    }

    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0755, true);
    }

    $fileName = sprintf('%s_%s_%s.%s', $prefix, uniqid(), bin2hex(random_bytes(4)), $safeExt);
    $destination = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $fileName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'error' => 'Failed to save uploaded file to storage.'];
    }

    return [
        'success'   => true,
        'file_name' => $fileName,
        'file_path' => $destination,
        'mime_type' => $mime,
        'size'      => $file['size']
    ];
}
