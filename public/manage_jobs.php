<?php
// public/manage_jobs.php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';

// Only Admin and Recruiter roles can manage jobs
require_role(['admin', 'recruiter'], '/dashboard_admin.php');

$user_id = $_SESSION['user_id'];
$user_role = get_user_role();
$message = '';
$error = '';

// --- Handle Deletion ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_job') {
    $job_id_to_delete = filter_input(INPUT_POST, 'job_id', FILTER_VALIDATE_INT);

    if ($job_id_to_delete) {
        try {
            $pdo->beginTransaction();
            
            // Recruiter can only delete their own jobs; Admin can delete any
            $sql = "DELETE FROM jobs WHERE id = ?";
            if ($user_role === 'recruiter') {
                $sql .= " AND recruiter_id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$job_id_to_delete, $user_id]);
            } else {
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$job_id_to_delete]);
            }

            if ($stmt->rowCount()) {
                log_audit($pdo, 'JOB_DELETED', ['job_id' => $job_id_to_delete], $user_id);
                $message = "Job ID {$job_id_to_delete} deleted successfully.";
            } else {
                $error = "Job not found or you don't have permission to delete it.";
            }

            $pdo->commit();

        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Failed to delete job: " . $e->getMessage();
            error_log("Job Deletion Error: " . $e->getMessage());
        }
    } else {
        $error = "Invalid job ID for deletion.";
    }
}

// --- Fetch Jobs ---
try {
    $sql = "SELECT j.*, (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS applicant_count
            FROM jobs j";
            
    // Recruiters only see the jobs they posted
    if ($user_role === 'recruiter') {
        $sql .= " WHERE j.recruiter_id = :user_id";
    }
    $sql .= " ORDER BY j.posted_at DESC";

    $stmt = $pdo->prepare($sql);
    if ($user_role === 'recruiter') {
        $stmt->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    }
    $stmt->execute();
    $jobs = $stmt->fetchAll();

} catch (PDOException $e) {
    $error = "Failed to load job listings.";
    error_log("Job Listing Error: " . $e->getMessage());
    $jobs = [];
}

include __DIR__ . '/../templates/header.php';
?>

<div class="container my-5">
    <h1 class="mb-4">Manage Job Vacancies</h1>
    <a href="post_job.php" class="btn btn-primary mb-3"><i class="fas fa-plus-circle"></i> Post New Job</a>
    
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Department</th>
                    <th>Applicants</th>
                    <th>Status</th>
                    <th>Deadline</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($jobs)): ?>
                    <tr><td colspan="7" class="text-center">No jobs found.</td></tr>
                <?php else: ?>
                    <?php foreach ($jobs as $job): ?>
                        <tr>
                            <td><?= $job['id'] ?></td>
                            <td><?= htmlspecialchars($job['title']) ?></td>
                            <td><?= htmlspecialchars($job['department']) ?></td>
                            <td><span class="badge bg-info"><?= $job['applicant_count'] ?></span></td>
                            <td><span class="badge bg-<?= $job['status'] === 'open' ? 'success' : 'secondary' ?>"><?= ucfirst($job['status']) ?></span></td>
                            <td><?= $job['deadline'] ?? 'N/A' ?></td>
                            <td>
                                <a href="post_job.php?id=<?= $job['id'] ?>" class="btn btn-sm btn-outline-info me-2">Edit</a>
                                <a href="view_applications.php?job_id=<?= $job['id'] ?>" class="btn btn-sm btn-outline-success me-2">View Apps</a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this job and ALL associated applications?');">
                                    <input type="hidden" name="action" value="delete_job">
                                    <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>