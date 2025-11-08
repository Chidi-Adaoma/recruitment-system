<?php
// public/job_view.php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';

$job_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$job = null;
$application_status = null;

if (!$job_id) {
    header("Location: jobs.php");
    exit();
}

try {
    // Fetch job details
    $stmt = $pdo->prepare("SELECT * FROM jobs WHERE id = ? AND status = 'open'");
    $stmt->execute([$job_id]);
    $job = $stmt->fetch();

    if (!$job) {
        throw new Exception("Job not found or closed.");
    }
    
    // Check if candidate has already applied
    if (is_logged_in() && get_user_role() === 'candidate') {
        $candidate_id = $_SESSION['user_id'];
        $stmt_app = $pdo->prepare("SELECT status FROM applications WHERE job_id = ? AND candidate_id = ?");
        $stmt_app->execute([$job_id, $candidate_id]);
        $application_status = $stmt_app->fetchColumn();
    }

} catch (Exception $e) {
    $error = $e->getMessage();
    error_log("Job View Error: " . $error);
}

include __DIR__ . '/../templates/header.php';
?>

<div class="container my-5">
    <?php if (isset($error)): ?>
        <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?> <a href="jobs.php">Go back to job listings</a></div>
    <?php elseif ($job): ?>
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <h1 class="display-4 mb-3 text-primary"><?= htmlspecialchars($job['title']) ?></h1>
                <p class="lead text-muted"><?= htmlspecialchars($job['department']) ?> | <?= htmlspecialchars($job['location']) ?></p>
                <hr>

                <?php if ($application_status): ?>
                    <div class="alert alert-success text-center">
                        You have already applied for this job. Your current status is: <strong><?= strtoupper($application_status) ?></strong>.
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="card-title text-success">Key Details</h5>
                        <p><strong>Salary Range:</strong> <?= htmlspecialchars($job['salary_range'] ?? 'Negotiable') ?></p>
                        <p><strong>Deadline:</strong> <?= $job['deadline'] ? date('F j, Y', strtotime($job['deadline'])) : 'Not specified' ?></p>
                        <p><strong>Posted By:</strong> Recruiter ID <?= htmlspecialchars($job['recruiter_id']) ?></p>
                    </div>
                </div>

                <h2 class="h4">Job Description</h2>
                <div class="bg-light p-3 rounded mb-4">
                    <?= nl2br(htmlspecialchars($job['description'])) ?>
                </div>

                <h2 class="h4">Minimum Requirements</h2>
                <div class="bg-light p-3 rounded mb-4">
                    <?= nl2br(htmlspecialchars($job['requirements'])) ?>
                </div>

                <?php if (!is_logged_in()): ?>
                    <div class="alert alert-warning text-center">
                        <a href="login.php?redirect=job_view.php?id=<?= $job_id ?>" class="btn btn-warning btn-lg">Login to Apply</a>
                    </div>
                <?php elseif (get_user_role() !== 'candidate'): ?>
                    <div class="alert alert-info text-center">
                        Only candidates can apply.
                    </div>
                <?php elseif (!$application_status): ?>
                    <a href="apply.php?job_id=<?= $job_id ?>" class="btn btn-primary btn-lg w-100 mt-4">Submit Application Now</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>