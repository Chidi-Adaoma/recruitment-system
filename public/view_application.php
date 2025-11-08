<?php
// public/view_application.php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';

// Only Admin and Recruiter roles can view applications
require_role(['admin', 'recruiter'], '/dashboard_admin.php');

$app_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$error = '';
$message = '';
$application = null;

// Define resume upload path (must match apply.php)
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/resumes/');

// Valid application statuses
$valid_statuses = ['applied', 'screened', 'shortlisted', 'rejected', 'interviewed', 'offered'];

// --- 1. Fetch Application Details ---
if ($app_id) {
    try {
        $sql = "
            SELECT 
                a.*, u.name AS candidate_name, u.email AS candidate_email, j.title AS job_title, j.recruiter_id AS job_recruiter_id
            FROM applications a
            JOIN users u ON a.candidate_id = u.id
            JOIN jobs j ON a.job_id = j.id
            WHERE a.id = ?
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$app_id]);
        $application = $stmt->fetch();

        if (!$application) {
            throw new Exception("Application not found.");
        }
        
        // Recruiters only view applications for their jobs
        if (get_user_role() === 'recruiter' && $application['job_recruiter_id'] !== $_SESSION['user_id']) {
            throw new Exception("You do not have permission to view this application.");
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
} else {
    $error = "Invalid application ID.";
}

// --- 2. Handle Status Update ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_status'])) {
    $new_status = strtolower(trim($_POST['new_status']));

    if (!in_array($new_status, $valid_statuses)) {
        $error = "Invalid status selected.";
    } elseif ($new_status === $application['status']) {
        $message = "Status is already {$new_status}.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $app_id]);

            if ($stmt->rowCount()) {
                log_audit($pdo, 'APP_STATUS_UPDATED', 
                    ['app_id' => $app_id, 'old_status' => $application['status'], 'new_status' => $new_status], 
                    $_SESSION['user_id']
                );
                $message = "Application status updated to: **" . ucfirst($new_status) . "**.";
                $application['status'] = $new_status; // Update immediately
            }

        } catch (PDOException $e) {
            $error = "Failed to update status: " . $e->getMessage();
            error_log("Status Update Error: " . $e->getMessage());
        }
    }
}

include __DIR__ . '/../templates/header.php';
?>

<div class="container my-5">
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <a href="view_applications.php" class="btn btn-secondary">&larr; Back to Applications</a>
    <?php elseif ($application): ?>
        <h1 class="mb-4">Review Application</h1>
        <p class="lead text-muted">For: **<?= htmlspecialchars($application['job_title']) ?>**</p>
        
        <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0">Candidate Summary</h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Candidate:</strong> <?= htmlspecialchars($application['candidate_name']) ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($application['candidate_email']) ?></p>
                        <p><strong>Applied:</strong> <?= date('M j, Y', strtotime($application['applied_at'])) ?></p>
                        <hr>
                        <p class="h4">Screening Score: 
                            <span class="badge bg-info p-2"><?= number_format($application['score'], 1) ?></span>
                        </p>
                        <p>Current Status: 
                            <span class="badge bg-warning p-2"><?= strtoupper($application['status']) ?></span>
                        </p>
                    </div>
                    <div class="card-footer">
                        <?php 
                        $file_path = UPLOAD_DIR . $application['resume_path'];
                        if (file_exists($file_path) && $application['resume_path']): 
                        ?>
                            <a href="/assets/uploads/resumes/<?= htmlspecialchars($application['resume_path']) ?>" 
                               class="btn btn-sm btn-success w-100" target="_blank">
                                Download Original Resume (File)
                            </a>
                        <?php else: ?>
                            <p class="text-danger mb-0">Original file not found.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">Update Application Status</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-2">
                            <div class="col-md-8">
                                <select name="new_status" class="form-select" required>
                                    <?php foreach ($valid_statuses as $status): ?>
                                        <option value="<?= $status ?>" 
                                            <?= ($status === $application['status']) ? 'selected' : '' ?>>
                                            <?= ucfirst($status) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary w-100">Update Status</button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php if ($application['cover_letter']): ?>
                    <h5 class="mt-4">Cover Letter</h5>
                    <div class="p-3 bg-light border rounded mb-4">
                        <?= nl2br(htmlspecialchars($application['cover_letter'])) ?>
                    </div>
                <?php endif; ?>

                <h5 class="mt-4">Resume Text (Screening Content)</h5>
                <div class="p-3 bg-light border rounded" style="white-space: pre-wrap; font-family: monospace;">
                    <?= htmlspecialchars($application['resume_text']) ?>
                </div>

            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>