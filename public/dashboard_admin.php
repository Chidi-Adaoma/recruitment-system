<?php
// public/dashboard_admin.php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';

// Only Admin and Recruiter roles can access this dashboard
require_role(['admin', 'recruiter'], '/login.php');

$user_role = get_user_role();

// Fetch summary data for the dashboard (e.g., total jobs, total applications)
try {
    $total_jobs_stmt = $pdo->query("SELECT COUNT(*) FROM jobs");
    $total_jobs = $total_jobs_stmt->fetchColumn();

    $total_apps_stmt = $pdo->query("SELECT COUNT(*) FROM applications");
    $total_applications = $total_apps_stmt->fetchColumn();

    // Fetch recent applications for quick review
    $recent_apps_stmt = $pdo->prepare("
        SELECT 
            a.id, j.title AS job_title, u.name AS candidate_name, a.applied_at, a.status, a.score
        FROM applications a
        JOIN jobs j ON a.job_id = j.id
        JOIN users u ON a.candidate_id = u.id
        ORDER BY a.applied_at DESC
        LIMIT 5
    ");
    $recent_apps_stmt->execute();
    $recent_applications = $recent_apps_stmt->fetchAll();

} catch (PDOException $e) {
    error_log("Admin Dashboard Error: " . $e->getMessage());
    $total_jobs = 'N/A';
    $total_applications = 'N/A';
    $recent_applications = [];
}

include __DIR__ . '/../templates/header.php';
?>

<div class="container my-5">
    <h1 class="mb-4"> <?= ucfirst($user_role) ?> Dashboard</h1>
    <p class="lead">Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?>. Here is an overview of the system.</p>
    <hr>

    <div class="row g-4 mb-5">
        <div class="col-md-4">
            <div class="card text-white bg-primary h-100 shadow">
                <div class="card-body">
                    <h5 class="card-title">Total Jobs Posted</h5>
                    <p class="display-4"><?= $total_jobs ?></p>
                </div>
                <div class="card-footer bg-transparent border-0">
                    <a href="manage_jobs.php" class="text-white">Manage Jobs &rarr;</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-white bg-success h-100 shadow">
                <div class="card-body">
                    <h5 class="card-title">Total Applications Received</h5>
                    <p class="display-4"><?= $total_applications ?></p>
                </div>
                <div class="card-footer bg-transparent border-0">
                    <a href="view_applications.php" class="text-white">Review Applicants &rarr;</a>
                </div>
            </div>
        </div>
        <?php if ($user_role === 'admin'): ?>
            <div class="col-md-4">
                <div class="card text-white bg-danger h-100 shadow">
                    <div class="card-body">
                        <h5 class="card-title">System Users</h5>
                        <p class="display-4">...</p>
                    </div>
                    <div class="card-footer bg-transparent border-0">
                        <a href="manage_users.php" class="text-white">Manage Users & Audit &rarr;</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="card shadow">
        <div class="card-header bg-light">
            <h4 class="mb-0">Recent Applications (Top 5)</h4>
        </div>
        <div class="card-body">
            <?php if (empty($recent_applications)): ?>
                <p class="text-muted text-center">No applications have been submitted yet.</p>
            <?php else: ?>
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Job Title</th>
                            <th>Candidate</th>
                            <th>Applied On</th>
                            <th>Score</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_applications as $app): ?>
                            <tr>
                                <td><?= htmlspecialchars($app['job_title']) ?></td>
                                <td><?= htmlspecialchars($app['candidate_name']) ?></td>
                                <td><?= date('Y-m-d', strtotime($app['applied_at'])) ?></td>
                                <td><span class="badge bg-info"><?= number_format($app['score'], 1) ?></span></td>
                                <td><span class="badge bg-secondary"><?= ucfirst($app['status']) ?></span></td>
                                <td><a href="view_application.php?id=<?= $app['id'] ?>" class="btn btn-sm btn-outline-primary">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>