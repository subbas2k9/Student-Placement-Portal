<?php
/**
 * Application Configuration
 * Student Placement Portal
 */

// Prevent multiple inclusions
if (!defined('APP_INIT')) {
    define('APP_INIT', true);

    // Error reporting (development vs production)
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
    ini_set('display_errors', '0'); // Safe for production; errors logged internally
    ini_set('log_errors', '1');

    // App Information
    define('APP_NAME', 'NextGen Campus Placement Portal');
    define('APP_SHORT_NAME', 'PlacementPortal');
    define('APP_VERSION', '1.0.0');
    define('COLLEGE_NAME', 'Apex Institute of Technology & Management');
    define('PORTAL_TAGLINE', 'Connecting Brilliant Minds with Global Opportunities');

    // Base URL resolution
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    
    // Find project root relative to current script
    $projectRoot = $scriptDir;
    // Strip subdirectories if script is inside auth, student, recruiter, admin, api, etc.
    $subfolders = ['/auth', '/student', '/recruiter', '/admin', '/api', '/includes', '/config', '/database'];
    foreach ($subfolders as $sub) {
        if (str_ends_with($projectRoot, $sub)) {
            $projectRoot = substr($projectRoot, 0, -strlen($sub));
        }
    }
    $projectRoot = rtrim($projectRoot, '/');

    define('BASE_URL', $protocol . $host . $projectRoot);
    define('BASE_PATH', str_replace('\\', '/', dirname(__DIR__)));

    // Upload Paths
    define('UPLOAD_PATH', BASE_PATH . '/uploads');
    define('UPLOAD_URL', BASE_URL . '/uploads');
    define('RESUME_UPLOAD_PATH', UPLOAD_PATH . '/resumes');
    define('LOGO_UPLOAD_PATH', UPLOAD_PATH . '/logos');
    define('OFFER_UPLOAD_PATH', UPLOAD_PATH . '/offers');
    define('AVATAR_UPLOAD_PATH', UPLOAD_PATH . '/avatars');

    // Upload Constraints
    define('MAX_RESUME_SIZE', 5 * 1024 * 1024); // 5 MB
    define('MAX_LOGO_SIZE', 2 * 1024 * 1024);   // 2 MB
    define('ALLOWED_RESUME_TYPES', ['application/pdf']);
    define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml']);

    // Session Configuration
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_samesite', 'Lax');
        session_name('PLACEMENT_PORTAL_SESS');
        session_start();
    }

    // Timezone
    date_default_timezone_set('Asia/Kolkata');
}
