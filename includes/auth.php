<?php
/**
 * Authentication & Authorization Middleware
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Check if a user is currently logged in
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current authenticated user array with attached profile details
 */
function current_user(): ?array {
    if (!is_logged_in()) {
        return null;
    }

    static $cachedUser = null;
    if ($cachedUser !== null) {
        return $cachedUser;
    }

    $db = get_db();
    $userId = (int)$_SESSION['user_id'];

    $stmt = $db->prepare("SELECT id, email, role, status, avatar, last_login, created_at FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        logout_user();
        return null;
    }

    // Attach role-specific entity
    if ($user['role'] === 'student') {
        $stmtS = $db->prepare("SELECT * FROM students WHERE user_id = ?");
        $stmtS->execute([$userId]);
        $user['student'] = $stmtS->fetch() ?: [];
    } elseif ($user['role'] === 'recruiter') {
        $stmtC = $db->prepare("SELECT * FROM companies WHERE user_id = ?");
        $stmtC->execute([$userId]);
        $user['company'] = $stmtC->fetch() ?: [];
    }

    $cachedUser = $user;
    return $cachedUser;
}

/**
 * Enforce that the user must be logged in
 */
function require_login(string $redirectPath = '/auth/login.php'): void {
    if (!is_logged_in()) {
        $returnUrl = $_SERVER['REQUEST_URI'] ?? '';
        set_flash_message('warning', 'Please sign in to access this page.');
        header('Location: ' . BASE_URL . $redirectPath . ($returnUrl ? '?redirect=' . urlencode($returnUrl) : ''));
        exit;
    }

    // Check if account status is active
    $user = current_user();
    if ($user && $user['status'] !== 'active') {
        logout_user();
        set_flash_message('error', 'Your account is currently ' . $user['status'] . '. Please contact the placement administrator.');
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

/**
 * Enforce specific role access
 * @param string|array $roles
 */
function require_role($roles, string $unauthorizedPath = '/403.php'): void {
    require_login();
    $user = current_user();
    $allowedRoles = is_array($roles) ? $roles : [$roles];

    if (!in_array($user['role'], $allowedRoles, true)) {
        header('Location: ' . BASE_URL . $unauthorizedPath);
        exit;
    }
}

/**
 * Login a user by setting session and updating last_login
 */
function login_user(array $user): void {
    // Regenerate session ID to prevent fixation attacks
    session_regenerate_id(true);

    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role']    = $user['role'];
    $_SESSION['email']   = $user['email'];
    $_SESSION['status']  = $user['status'];

    // Update last login
    $db = get_db();
    $driver = Database::getDriver();
    $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";
    $stmt = $db->prepare("UPDATE users SET last_login = {$timeSql} WHERE id = ?");
    $stmt->execute([$user['id']]);
}

/**
 * Destroy user session and logout safely
 */
function logout_user(): void {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();
}

/**
 * Generate or get existing CSRF Token
 */
function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render Hidden CSRF Input Field
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify submitted CSRF Token
 */
function verify_csrf_token(?string $token = null): bool {
    $token = $token ?? $_POST['csrf_token'] ?? '';
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Get dashboard URL based on user role
 */
function get_dashboard_url_for_role(?string $role): string {
    return match ($role) {
        'admin'     => BASE_URL . '/admin/dashboard.php',
        'recruiter' => BASE_URL . '/recruiter/dashboard.php',
        'student'   => BASE_URL . '/student/dashboard.php',
        default     => BASE_URL . '/index.php',
    };
}
