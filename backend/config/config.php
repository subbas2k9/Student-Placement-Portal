<?php
/**
 * Application Configuration
 * Student Placement Portal - Backend Config
 */

// Prevent multiple inclusions
if (!defined('APP_INIT')) {
    define('APP_INIT', true);

    // Simple .env parser to support local & cloud environment variables
    $envDirs = [dirname(__DIR__, 2), dirname(__DIR__), __DIR__];
    foreach ($envDirs as $envDir) {
        $envFile = $envDir . '/.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) continue;
                $parts = explode('=', $line, 2);
                if (count($parts) === 2) {
                    $key = trim($parts[0]);
                    $val = trim($parts[1]);
                    // Strip quotes if wrapped
                    if ((str_starts_with($val, '"') && str_ends_with($val, '"')) || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
                        $val = substr($val, 1, -1);
                    }
                    if (!isset($_ENV[$key])) {
                        $_ENV[$key] = $val;
                        putenv("$key=$val");
                    }
                }
            }
            break;
        }
    }

    // Error reporting
    $isDev = (getenv('APP_ENV') ?: ($_ENV['APP_ENV'] ?? 'production')) === 'development';
    if ($isDev) {
        error_reporting(E_ALL);
        ini_set('display_errors', '1');
    } else {
        error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
    }

    // App Information
    define('APP_NAME', getenv('APP_NAME') ?: ($_ENV['APP_NAME'] ?? 'NextGen Campus Placement Portal'));
    define('APP_SHORT_NAME', 'PlacementPortal');
    define('APP_VERSION', '1.0.0');
    define('COLLEGE_NAME', getenv('COLLEGE_NAME') ?: ($_ENV['COLLEGE_NAME'] ?? 'Apex Institute of Technology & Management'));
    define('PORTAL_TAGLINE', 'Connecting Brilliant Minds with Global Opportunities');

    // Base URL resolution
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    
    // Find project root relative to current script
    $projectRoot = $scriptDir;
    $subfolders = ['/auth', '/student', '/recruiter', '/admin', '/api', '/includes', '/config', '/database', '/frontend', '/backend'];
    foreach ($subfolders as $sub) {
        if (str_ends_with($projectRoot, $sub)) {
            $projectRoot = substr($projectRoot, 0, -strlen($sub));
        }
    }
    $projectRoot = rtrim($projectRoot, '/');

    // Root paths
    $rootDir = dirname(__DIR__, 2);
    if (!file_exists($rootDir . '/backend') && file_exists(dirname(__DIR__) . '/config.php')) {
        $rootDir = dirname(__DIR__);
    }
    define('BASE_PATH', str_replace('\\', '/', $rootDir));
    define('BACKEND_PATH', file_exists(BASE_PATH . '/backend') ? BASE_PATH . '/backend' : BASE_PATH);
    define('FRONTEND_PATH', file_exists(BASE_PATH . '/frontend') ? BASE_PATH . '/frontend' : BASE_PATH);

    define('BASE_URL', $protocol . $host . $projectRoot);

    // Upload Paths - support serverless / Vercel read-only filesystem
    $isVercel = (getenv('VERCEL') !== false || isset($_ENV['VERCEL']));
    $defaultUploadDir = BACKEND_PATH . '/uploads';

    if ($isVercel || (!is_dir($defaultUploadDir) && !@mkdir($defaultUploadDir, 0777, true)) || !is_writable($defaultUploadDir)) {
        $uploadBase = sys_get_temp_dir() . '/placement_portal_uploads';
    } else {
        $uploadBase = $defaultUploadDir;
    }

    define('UPLOAD_PATH', str_replace('\\', '/', $uploadBase));
    define('UPLOAD_URL', BASE_URL . '/uploads');
    define('RESUME_UPLOAD_PATH', UPLOAD_PATH . '/resumes');
    define('LOGO_UPLOAD_PATH', UPLOAD_PATH . '/logos');
    define('OFFER_UPLOAD_PATH', UPLOAD_PATH . '/offers');
    define('AVATAR_UPLOAD_PATH', UPLOAD_PATH . '/avatars');

    // Ensure subdirectories exist
    foreach ([UPLOAD_PATH, RESUME_UPLOAD_PATH, LOGO_UPLOAD_PATH, OFFER_UPLOAD_PATH, AVATAR_UPLOAD_PATH] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
    }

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
        @session_start();
    }

    // Timezone
    date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Asia/Kolkata');
}
