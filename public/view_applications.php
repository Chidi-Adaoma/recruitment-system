<?php
// public/view_applications.php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';

// Only Admin and Recruiter roles can view applications
require_role(['admin', 'recruiter'], '/dashboard_admin.php');

$job_id = filter_input(INPUT_GET, 'job_id', FILTER_VALIDATE_INT);
$job_title = "All Applications";
$error = '';
$applications = [];

try {
    // Start SQL query
    $sql = "
        SELECT 
            a.id, u.name AS candidate_name, j.title AS job_title, a.applied_at, a.score, a.status, a.resume_path
        FROM applications a
        JOIN users u ON a.candidate_id = u.id
        JOIN jobs j ON a.job_id = j.id
    ";
    $params = [];
    $where_clauses = [];

    // Filter by specific job if job_id is provided
    if ($job_id) {
        // Verify job ownership for Recruiters
        $job_stmt = $pdo->prepare("SELECT title, recruiter_id FROM jobs WHERE id = ?");
        $job_stmt->execute([$job_id]);
        $job = $job_stmt->fetch();

        if (!$job) {
            throw new Exception("Job not found.");
        }
        $job_title = "Applicants for: " . $job['title'];
        $where_clauses[] = "a.job_id = ?";
        $params[] = $job_id;

        // Recruiters can only see applications for their jobs
        if (get_user_role() === 'recruiter' && $job['recruiter_id'] !== $_SESSION['user_id']) {
            throw new Exception("You do not have permission to view applications for this job.");
        }
    }
    
    // Finalize SQL and fetch
    if (!empty($where_clauses)) {
        $sql .= " WHERE " . implode(' AND ', $where_clauses);
    }
    $sql .= " ORDER BY a.score DESC, a.applied_at ASC"; // Prioritize high scores

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $applications = $stmt->fetchAll();

} catch (Exception $e) {
    $error = $e->getMessage();
}

include __DIR__ . '/../templates/header.php';
?>

<div class="container my-5">
    <h1 class="mb-4"><?= htmlspecialchars($job_title) ?></h1>
    <a href="dashboard_admin.php" class="btn btn-secondary mb-3">&larr; Dashboard</a>
    
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Applicant List (Sorted by Score)</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <?php if (!$job_id): ?><th>Job Title</th><?php endif; ?>
                            <th>Score</th>
                            <th>Status</th>
                            <th>Applied On</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($applications)): ?>
                            <tr><td colspan="<?= $job_id ? 5 : 6 ?>" class="text-center">No applications found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($applications as $app): ?>
                                <tr>
                                    <td><?= htmlspecialchars($app['candidate_name']) ?></td>
                                    <?php if (!$job_id): ?><td><?= htmlspecialchars($app['job_title']) ?></td><?php endif; ?>
                                    <td><span class="badge bg-info p-2"><?= number_format($app['score'], 1) ?></span></td>
                                    <td><span class="badge bg-secondary"><?= ucfirst($app['status']) ?></span></td>
                                    <td><?= date('Y-m-d', strtotime($app['applied_at'])) ?></td>
                                    <td>
                                        <a href="view_application.php?id=<?= $app['id'] ?>" class="btn btn-sm btn-outline-primary me-2">Review</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>