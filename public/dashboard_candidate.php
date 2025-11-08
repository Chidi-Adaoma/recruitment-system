<?php
// public/dashboard_candidate.php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';

// Only Candidate roles can access this dashboard
require_login();
require_role('candidate', '/jobs.php');

$user_id = $_SESSION['user_id'];
$candidate_name = $_SESSION['user_name'];
$error = '';
$applications = [];

try {
    // Fetch all applications for the current user
    $sql = "
        SELECT 
            a.id, j.title AS job_title, j.location, a.applied_at, a.score, a.status 
        FROM applications a
        JOIN jobs j ON a.job_id = j.id
        WHERE a.candidate_id = ?
        ORDER BY a.applied_at DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $applications = $stmt->fetchAll();

} catch (PDOException $e) {
    $error = "Could not load your applications.";
    error_log("Candidate Dashboard Error: " . $e->getMessage());
}

include __DIR__ . '/../templates/header.php';
?>

<div class="container my-5">
    <h1 class="mb-4">Candidate Dashboard</h1>
    <p class="lead">Welcome, <?= htmlspecialchars($candidate_name) ?>! Track your job applications below.</p>
    <hr>
    
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if (isset($_GET['success_app'])): ?>
        <div class="alert alert-success">✅ Your application was submitted successfully! See the status below.</div>
    <?php endif; ?>

    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Your Application History</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Job Title</th>
                            <th>Location</th>
                            <th>Applied On</th>
                            <th>Initial Score</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($applications)): ?>
                            <tr><td colspan="5" class="text-center">You have not submitted any applications yet. <a href="jobs.php">Browse Jobs</a></td></tr>
                        <?php else: ?>
                            <?php foreach ($applications as $app): ?>
                                <tr>
                                    <td><a href="job_view.php?id=<?= $app['job_id'] ?>"><?= htmlspecialchars($app['job_title']) ?></a></td>
                                    <td><?= htmlspecialchars($app['location']) ?></td>
                                    <td><?= date('M j, Y', strtotime($app['applied_at'])) ?></td>
                                    <td><span class="badge bg-info"><?= number_format($app['score'], 1) ?></span></td>
                                    <td><span class="badge bg-<?= $app['status'] === 'offered' ? 'success' : ($app['status'] === 'rejected' ? 'danger' : 'warning') ?> p-2">
                                        <?= strtoupper($app['status']) ?>
                                    </span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <h2 class="mt-5">Candidate Profile (Future Enhancement)</h2>
    <div class="alert alert-info">
        In a full system, this area would allow you to update your contact information, experience, and education, eliminating the need to re-upload a full profile text for every application.
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>