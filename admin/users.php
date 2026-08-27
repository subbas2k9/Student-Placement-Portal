<?php
/**
 * Admin User Credentials & Role Management
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

$db = get_db();

// Handle User Status & Role Changes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired. Please try again.');
    } else {
        $targetId = (int)$_POST['user_id'];
        $role = $_POST['role'] ?? 'student';
        $status = $_POST['status'] ?? 'active';

        $db->prepare("UPDATE users SET role = ?, status = ? WHERE id = ?")->execute([$role, $status, $targetId]);
        set_flash_message('success', 'User account updated successfully.');
        header('Location: ' . BASE_URL . '/admin/users.php');
        exit;
    }
}

// Handle Add New User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    if (!verify_csrf_token()) {
        set_flash_message('error', 'Session expired. Please try again.');
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'student';

        if (empty($email) || empty($password)) {
            set_flash_message('error', 'Email and password are required.');
        } else {
            $stmtEx = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmtEx->execute([$email]);
            if ($stmtEx->fetch()) {
                set_flash_message('error', 'An account with this email already exists.');
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $driver = Database::getDriver();
                $timeSql = ($driver === 'sqlite') ? "datetime('now')" : "NOW()";
                $db->prepare("INSERT INTO users (email, password, role, status, created_at) VALUES (?, ?, ?, 'active', {$timeSql})")->execute([$email, $hash, $role]);
                set_flash_message('success', "New {$role} user account created.");
            }
        }
        header('Location: ' . BASE_URL . '/admin/users.php');
        exit;
    }
}

$isDashboard = true;
$activeTab = 'users';
$pageTitle = 'Manage System Users';

$stmt = $db->query("SELECT * FROM users ORDER BY created_at DESC");
$usersList = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-wrapper">
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <header class="dashboard-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light d-lg-none" id="sidebarToggle" type="button">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <h5 class="fw-bold font-heading mb-0">System User Administration</h5>
                    <small class="text-muted">Manage authentication credentials and role permissions</small>
                </div>
            </div>
            <button type="button" class="btn btn-primary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#createUserModal">
                <i class="fa-solid fa-user-plus me-1"></i> Create User
            </button>
        </header>

        <div class="dashboard-content">
            <?= render_flash_messages() ?>

            <div class="portal-card">
                <div class="card-header-clean">
                    <h6 class="fw-bold font-heading mb-0">Registered User Accounts</h6>
                    <div class="w-250px">
                        <input type="text" class="form-control form-control-sm" placeholder="Search users..." data-table-search="adminUsersTable">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-custom" id="adminUsersTable">
                        <thead>
                            <tr>
                                <th>User ID</th>
                                <th>Email Address</th>
                                <th>Role</th>
                                <th>Account Status</th>
                                <th>Last Login</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usersList as $u): ?>
                                <tr>
                                    <td>
                                        <span class="font-monospace small text-muted">#USR-<?= str_pad($u['id'], 4, '0', STR_PAD_LEFT) ?></span>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark"><?= e($u['email']) ?></div>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary text-uppercase"><?= e($u['role']) ?></span>
                                    </td>
                                    <td>
                                        <span class="badge <?= ($u['status'] === 'active') ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> border">
                                            <?= ucfirst($u['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="small text-muted"><?= $u['last_login'] ? time_ago($u['last_login']) : 'Never' ?></span>
                                    </td>
                                    <td>
                                        <span class="small text-muted"><?= format_date($u['created_at']) ?></span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#editUserModal<?= $u['id'] ?>" title="Edit User Roles">
                                            <i class="fa-solid fa-pen text-secondary"></i>
                                        </button>
                                    </td>
                                </tr>

                                <!-- EDIT USER MODAL -->
                                <div class="modal fade" id="editUserModal<?= $u['id'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content border-0 shadow-lg rounded-4">
                                            <form method="POST" action="">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="update_user" value="1">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">

                                                <div class="modal-header border-bottom">
                                                    <h5 class="modal-title font-heading fw-bold">Edit User Account: <?= e($u['email']) ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>

                                                <div class="modal-body p-4">
                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Account Role *</label>
                                                        <select class="form-select" name="role">
                                                            <option value="student" <?= ($u['role'] === 'student') ? 'selected' : '' ?>>Student</option>
                                                            <option value="recruiter" <?= ($u['role'] === 'recruiter') ? 'selected' : '' ?>>Recruiter / Employer</option>
                                                            <option value="admin" <?= ($u['role'] === 'admin') ? 'selected' : '' ?>>Placement Officer (Admin)</option>
                                                        </select>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label small fw-semibold">Account Status *</label>
                                                        <select class="form-select" name="status">
                                                            <option value="active" <?= ($u['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                                                            <option value="pending" <?= ($u['status'] === 'pending') ? 'selected' : '' ?>>Pending Verification</option>
                                                            <option value="suspended" <?= ($u['status'] === 'suspended') ? 'selected' : '' ?>>Suspended</option>
                                                            <option value="rejected" <?= ($u['status'] === 'rejected') ? 'selected' : '' ?>>Rejected</option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <div class="modal-footer border-top">
                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-primary">Save Changes</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- CREATE USER MODAL -->
<div class="modal fade" id="createUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form method="POST" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="create_user" value="1">

                <div class="modal-header border-bottom">
                    <h5 class="modal-title font-heading fw-bold">Create System User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email Address *</label>
                        <input type="email" class="form-control" name="email" placeholder="name@domain.com" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Initial Password *</label>
                        <input type="password" class="form-control" name="password" placeholder="Min. 6 characters" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Role *</label>
                        <select class="form-select" name="role">
                            <option value="student">Student</option>
                            <option value="recruiter">Recruiter / Employer</option>
                            <option value="admin">Placement Officer (Admin)</option>
                        </select>
                    </div>
                </div>

                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create User Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
