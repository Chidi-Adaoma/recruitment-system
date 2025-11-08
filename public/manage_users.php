<?php
// public/manage_users.php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';

// ONLY ADMIN can manage users and view the full audit trail
require_role('admin', '/dashboard_admin.php');

$error = '';
$message = '';
$users = [];
$audit_logs = [];

$valid_staff_roles = ['admin', 'recruiter'];

// --- Handle User Creation/Update/Deletion ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

    try {
        if ($action === 'delete_user' && $user_id) {
            // Prevent deleting the currently logged-in admin
            if ($user_id === $_SESSION['user_id']) {
                throw new Exception("Cannot delete your own active admin account.");
            }
            
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role IN ('admin', 'recruiter')");
            $stmt->execute([$user_id]);

            if ($stmt->rowCount()) {
                log_audit($pdo, 'STAFF_USER_DELETED', ['deleted_user_id' => $user_id], $_SESSION['user_id']);
                $message = "Staff user ID {$user_id} deleted successfully.";
            } else {
                $error = "User not found or deletion restricted.";
            }
            
        } elseif ($action === 'create_or_update') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role = trim($_POST['role'] ?? '');
            $password = $_POST['password'] ?? '';
            
            if (empty($name) || empty($email) || !in_array($role, $valid_staff_roles)) {
                throw new Exception("Name, Email, and a valid Staff Role are required.");
            }
            
            if ($user_id) {
                // Update existing user
                $sql = "UPDATE users SET name = ?, email = ?, role = ?";
                $params = [$name, $email, $role];
                if (!empty($password)) {
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                    $sql .= ", password = ?";
                    $params[] = $hashed_password;
                }
                $sql .= " WHERE id = ?";
                $params[] = $user_id;
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                
                log_audit($pdo, 'STAFF_USER_UPDATED', ['updated_user_id' => $user_id], $_SESSION['user_id']);
                $message = "Staff user updated successfully.";
                
            } else {
                // Create new user
                if (empty($password)) {
                    throw new Exception("Password is required for new staff accounts.");
                }
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $hashed_password, $role]);
                
                log_audit($pdo, 'STAFF_USER_CREATED', ['new_user_id' => $pdo->lastInsertId(), 'role' => $role], $_SESSION['user_id']);
                $message = "New staff user created successfully.";
            }
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log("User Management Error: " . $e->getMessage());
    }
}

// --- Fetch all staff users ---
try {
    $stmt = $pdo->query("SELECT id, name, email, role, created_at FROM users WHERE role IN ('admin', 'recruiter') ORDER BY role, name");
    $users = $stmt->fetchAll();

    // --- Fetch audit logs ---
    $stmt_logs = $pdo->query("SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id ORDER BY created_at DESC LIMIT 50");
    $audit_logs = $stmt_logs->fetchAll();
    
} catch (PDOException $e) {
    $error = "Failed to load system data: " . $e->getMessage();
}

include __DIR__ . '/../templates/header.php';
?>

<div class="container my-5">
    <h1 class="mb-4">Admin: Manage Staff Users & Audit</h1>
    <a href="dashboard_admin.php" class="btn btn-secondary mb-3">&larr; Dashboard</a>
    
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Staff Account Management</h5>
                </div>
                <div class="card-body">
                    <h6 class="border-bottom pb-2" id="userFormTitle">Create New Staff User</h6>
                    <form id="staffForm" method="POST" class="needs-validation" novalidate>
                        <input type="hidden" name="action" value="create_or_update">
                        <input type="hidden" name="user_id" id="form_user_id" value="">
                        
                        <div class="mb-3">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="role" class="form-label">Role</label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="">Select Role</option>
                                <option value="admin">Admin</option>
                                <option value="recruiter">Recruiter</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password (Leave blank to keep existing)</label>
                            <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                            <div class="form-text" id="password_help">Required for new users.</div>
                        </div>
                        
                        <button type="submit" class="btn btn-success" id="submitBtn">Create User</button>
                        <button type="button" class="btn btn-outline-secondary" onclick="resetForm()">Cancel/New</button>
                    </form>
                    
                    <hr class="mt-4">
                    
                    <h6>Existing Staff</h6>
                    <ul class="list-group">
                        <?php foreach ($users as $user): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    **<?= htmlspecialchars($user['name']) ?>** (<?= htmlspecialchars($user['email']) ?>)<br>
                                    <span class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : 'warning' ?>"><?= ucfirst($user['role']) ?></span>
                                </div>
                                <div>
                                    <button class="btn btn-sm btn-info text-white me-2 edit-btn" 
                                        data-id="<?= $user['id'] ?>" data-name="<?= htmlspecialchars($user['name']) ?>" 
                                        data-email="<?= htmlspecialchars($user['email']) ?>" data-role="<?= htmlspecialchars($user['role']) ?>">Edit</button>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('WARNING: Are you sure you want to delete staff user <?= $user['name'] ?>?');">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" <?= ($user['id'] === $_SESSION['user_id']) ? 'disabled' : '' ?>>Delete</button>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0">System Audit Logs (Recent 50)</h5>
                </div>
                <div class="card-body" style="font-size: 0.9rem;">
                    <?php if (empty($audit_logs)): ?>
                        <p class="text-muted text-center">No system actions logged yet.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($audit_logs as $log): ?>
                                <li class="list-group-item">
                                    <small class="text-muted"><?= date('M d, Y H:i:s', strtotime($log['created_at'])) ?></small><br>
                                    **<?= htmlspecialchars($log['action']) ?>** by *<?= htmlspecialchars($log['user_name'] ?? 'System/Unknown') ?>* (ID: <?= $log['user_id'] ?? 'N/A' ?>)
                                    <pre class="bg-light p-2 mt-1 rounded text-wrap" style="max-height: 100px; overflow-y: auto; font-size: 0.8rem;"><?= htmlspecialchars(json_encode(json_decode($log['meta'], true), JSON_PRETTY_PRINT)) ?></pre>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // JavaScript for dynamic form loading
    document.addEventListener('DOMContentLoaded', function() {
        const staffForm = document.getElementById('staffForm');
        const formTitle = document.getElementById('userFormTitle');
        const submitBtn = document.getElementById('submitBtn');
        const passwordInput = document.getElementById('password');
        const passwordHelp = document.getElementById('password_help');
        
        document.querySelectorAll('.edit-btn').forEach(button => {
            button.addEventListener('click', function() {
                // Load data into form fields
                staffForm.querySelector('#form_user_id').value = this.dataset.id;
                staffForm.querySelector('#name').value = this.dataset.name;
                staffForm.querySelector('#email').value = this.dataset.email;
                staffForm.querySelector('#role').value = this.dataset.role;

                // Update UI text
                formTitle.textContent = 'Edit Staff User (ID: ' + this.dataset.id + ')';
                submitBtn.textContent = 'Update User';
                
                // Adjust password field for update
                passwordInput.removeAttribute('required');
                passwordInput.value = '';
                passwordHelp.textContent = 'Leave blank to keep current password.';

                // Scroll to form
                staffForm.scrollIntoView({ behavior: 'smooth' });
            });
        });
    });

    function resetForm() {
        const staffForm = document.getElementById('staffForm');
        const passwordInput = document.getElementById('password');
        const passwordHelp = document.getElementById('password_help');
        
        staffForm.reset();
        staffForm.querySelector('#form_user_id').value = '';
        document.getElementById('userFormTitle').textContent = 'Create New Staff User';
        document.getElementById('submitBtn').textContent = 'Create User';
        
        // Reset password field for creation
        passwordInput.setAttribute('required', 'required');
        passwordHelp.textContent = 'Required for new users.';
    }
</script>

<?php include __DIR__ . '/../templates/footer.php'; ?>