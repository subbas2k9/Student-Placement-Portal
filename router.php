<?php
/**
 * Local Development Server Router
 * Student Placement Portal
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Serve static assets directly
if (preg_match('#^/assets/(.*)$#', $uri, $matches)) {
    $filePath = __DIR__ . '/frontend/assets/' . $matches[1];
    if (file_exists($filePath) && !is_dir($filePath)) {
        $mime = mime_content_type($filePath);
        if (str_ends_with($filePath, '.css')) $mime = 'text/css';
        if (str_ends_with($filePath, '.js')) $mime = 'application/javascript';
        if (str_ends_with($filePath, '.svg')) $mime = 'image/svg+xml';
        header("Content-Type: $mime");
        readfile($filePath);
        return true;
    }
}

// Serve uploads
if (preg_match('#^/uploads/(.*)$#', $uri, $matches)) {
    $filePath = __DIR__ . '/backend/uploads/' . $matches[1];
    if (file_exists($filePath) && !is_dir($filePath)) {
        $mime = mime_content_type($filePath);
        header("Content-Type: $mime");
        readfile($filePath);
        return true;
    }
}

// API Routes
if (preg_match('#^/api/(.*)$#', $uri, $matches)) {
    $apiFile = __DIR__ . '/backend/api/' . $matches[1];
    if (file_exists($apiFile)) {
        require $apiFile;
        return true;
    }
}

// Module views (admin, student, recruiter, auth)
foreach (['admin', 'student', 'recruiter', 'auth'] as $folder) {
    if (str_starts_with($uri, "/$folder/")) {
        $subPath = substr($uri, strlen("/$folder/"));
        if (!str_ends_with($subPath, '.php')) {
            $subPath .= '.php';
        }
        $target = __DIR__ . "/frontend/$folder/$subPath";
        if (file_exists($target)) {
            require $target;
            return true;
        }
    }
}

// Public Page Mapping
$cleanUri = rtrim($uri, '/');
if ($cleanUri === '' || $cleanUri === '/index' || $cleanUri === '/index.php') {
    require __DIR__ . '/frontend/index.php';
    return true;
}

$pageMap = [
    '/jobs' => '/frontend/jobs.php',
    '/jobs.php' => '/frontend/jobs.php',
    '/job-details' => '/frontend/job-details.php',
    '/job-details.php' => '/frontend/job-details.php',
    '/companies' => '/frontend/companies.php',
    '/companies.php' => '/frontend/companies.php',
    '/about' => '/frontend/about.php',
    '/about.php' => '/frontend/about.php',
    '/contact' => '/frontend/contact.php',
    '/contact.php' => '/frontend/contact.php',
    '/install' => '/frontend/install.php',
    '/install.php' => '/frontend/install.php',
    '/403' => '/frontend/403.php',
    '/403.php' => '/frontend/403.php',
    '/404' => '/frontend/404.php',
    '/404.php' => '/frontend/404.php',
];

if (isset($pageMap[$cleanUri])) {
    require __DIR__ . $pageMap[$cleanUri];
    return true;
}

if (file_exists(__DIR__ . '/frontend' . $uri)) {
    require __DIR__ . '/frontend' . $uri;
    return true;
}

// 404 Fallback
http_response_code(404);
require __DIR__ . '/frontend/404.php';
return true;
