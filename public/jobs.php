<?php
// public/jobs.php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';

try {
    // Fetch all open jobs, ordered by newest
    $stmt = $pdo->query("SELECT id, title, department, location, posted_at, deadline FROM jobs WHERE status = 'open' ORDER BY posted_at DESC");
    $jobs = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Could not load job listings.";
    error_log("Jobs Fetch Error: " . $e->getMessage());
    $jobs = [];
}
?>
<?php include __DIR__ . '/../templates/header.php'; ?>

<div class="container my-5">
    <h1 class="text-center mb-4">Job Vacancies at Ogbonnaya Onu Polytechnic</h1>
    
    <?php if (is_logged_in() && get_user_role() === 'candidate'): ?>
        <div class="alert alert-info text-center">
            Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?>! <a href="dashboard_candidate.php">View your Applications</a>
        </div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($jobs)): ?>
        <div class="alert alert-warning text-center">
            No job vacancies are currently open. Please check back later!
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
            <?php foreach ($jobs as $job): ?>
                <div class="col">
                    <div class="card h-100 shadow-sm border-0" style="border-left: 5px solid #007bff;">
                        <div class="card-body">
                            <h5 class="card-title text-primary"><?= htmlspecialchars($job['title']) ?></h5>
                            <h6 class="card-subtitle mb-2 text-muted"><?= htmlspecialchars($job['department']) ?></h6>
                            <p class="card-text mb-1">
                                <strong>Location:</strong> <?= htmlspecialchars($job['location']) ?><br>
                                <strong>Posted:</strong> <?= date('M j, Y', strtotime($job['posted_at'])) ?>
                            </p>
                            <?php if ($job['deadline']): ?>
                                <p class="card-text">
                                    <span class="badge bg-danger">Deadline: <?= date('M j, Y', strtotime($job['deadline'])) ?></span>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer bg-white border-0">
                            <a href="job_view.php?id=<?= $job['id'] ?>" class="btn btn-sm btn-outline-primary w-100">View Details & Apply</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>