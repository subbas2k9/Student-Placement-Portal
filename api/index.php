<?php
/**
 * Master Vercel Serverless Function Router
 * Student Placement Portal
 */

$root = dirname(__DIR__);
$uri = $_SERVER['REQUEST_URI'] ?? '/';
$uriPath = parse_url($uri, PHP_URL_PATH);
$uriPath = urldecode($uriPath);
$cleanPath = '/' . ltrim($uriPath, '/');

// 1. API Endpoints
if (str_starts_with($cleanPath, '/api/')) {
    $apiFile = substr($cleanPath, strlen('/api/'));
    if (!str_ends_with($apiFile, '.php')) {
        $apiFile .= '.php';
    }
    if (file_exists($root . '/backend/api/' . $apiFile)) {
        require $root . '/backend/api/' . $apiFile;
        exit;
    }
    if (file_exists(__DIR__ . '/' . $apiFile)) {
        require __DIR__ . '/' . $apiFile;
        exit;
    }
}

// 2. Module routes: /admin, /student, /recruiter, /auth
foreach (['admin', 'student', 'recruiter', 'auth'] as $mod) {
    if (str_starts_with($cleanPath, "/$mod/")) {
        $sub = substr($cleanPath, strlen("/$mod/"));
        if (!str_ends_with($sub, '.php')) {
            $sub .= '.php';
        }
        $target = $root . "/frontend/$mod/$sub";
        if (file_exists($target)) {
            require $target;
            exit;
        }
    }
}

// 3. Public Views Mapping
$cleanTrim = rtrim($cleanPath, '/');
if ($cleanTrim === '' || $cleanTrim === '/index' || $cleanTrim === '/index.php') {
    require $root . '/frontend/index.php';
    exit;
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

if (isset($pageMap[$cleanTrim])) {
    require $root . $pageMap[$cleanTrim];
    exit;
}

if (file_exists($root . '/frontend' . $cleanPath)) {
    require $root . '/frontend' . $cleanPath;
    exit;
}

// 404 Fallback
http_response_code(404);
require $root . '/frontend/404.php';
exit;
