<?php
// public/login.php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';

// If already logged in, redirect to the appropriate dashboard
if (is_logged_in()) {
    $role = get_user_role();
    if ($role === 'admin' || $role === 'recruiter') {
        header("Location: dashboard_admin.php"); // Placeholder
    } else {
        header("Location: dashboard_candidate.php"); // Placeholder
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Email and password are required.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Login successful: set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];

                // Redirect based on role
                if ($user['role'] === 'admin' || $user['role'] === 'recruiter') {
                    header("Location: dashboard_admin.php"); // Placeholder for staff dashboard
                } else {
                    header("Location: jobs.php"); // Candidate starts on job list
                }
                exit();
            } else {
                $error = "Invalid email or password.";
            }
        } catch (PDOException $e) {
            $error = "A system error occurred during login.";
            error_log("Login Error: " . $e->getMessage());
        }
    }
}
?>
<?php include __DIR__ . '/../templates/header.php'; ?>

<div class="container my-5">
    <h1 class="text-center mb-4">Login to Ogbonnaya Onu Polytechnic Recruitment</h1>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success">Registration successful! Please log in.</div>
    <?php endif; ?>

    <form method="POST" class="col-md-5 mx-auto">
        <div class="mb-3">
            <label for="email" class="form-label">Email Address</label>
            <input type="email" class="form-control" id="email" name="email" required>
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary w-100">Login</button>
        <p class="mt-3 text-center">
            Don't have an account? <a href="register.php">Register as a Candidate</a>
        </p>
    </form>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>