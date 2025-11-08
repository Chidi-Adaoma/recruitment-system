<?php
// public/post_job.php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';

// Only Admin and Recruiter roles can post jobs
require_role(['admin', 'recruiter'], '/dashboard_admin.php');

$user_id = $_SESSION['user_id'];
$editing_job_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$job_data = [];
$error = '';
$message = '';

$page_title = $editing_job_id ? "Edit Job Vacancy" : "Post New Job Vacancy";
$submit_btn_text = $editing_job_id ? "Update Job" : "Post Job";

// --- 1. Fetch Existing Job Data (for Editing) ---
if ($editing_job_id) {
    try {
        $sql = "SELECT * FROM jobs WHERE id = ?";
        // Recruiters can only edit their own jobs
        if (get_user_role() === 'recruiter') {
            $sql .= " AND recruiter_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$editing_job_id, $user_id]);
        } else {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$editing_job_id]);
        }
        
        $job_data = $stmt->fetch();

        if (!$job_data) {
            $error = "Job not found or you do not have permission to edit it.";
            $editing_job_id = null; // Prevent submission attempt
        }
    } catch (PDOException $e) {
        $error = "Database error while fetching job details.";
        error_log("Edit Job Fetch Error: " . $e->getMessage());
    }
}

// --- 2. Handle Form Submission (Create or Update) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $input = [
        'title' => trim($_POST['title'] ?? ''),
        'department' => trim($_POST['department'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'requirements' => trim($_POST['requirements'] ?? ''),
        'location' => trim($_POST['location'] ?? ''),
        'salary_range' => trim($_POST['salary_range'] ?? ''),
        'deadline' => trim($_POST['deadline'] ?? ''),
        'status' => trim($_POST['status'] ?? 'open'),
    ];

    // Simple validation
    if (empty($input['title']) || empty($input['department']) || empty($input['description'])) {
        $error = "Title, Department, and Description are required fields.";
    } elseif ($input['status'] !== 'open' && $input['status'] !== 'closed') {
        $error = "Invalid status provided.";
    } else {
        try {
            if ($editing_job_id) {
                // UPDATE operation
                $sql = "UPDATE jobs SET 
                    title=?, department=?, description=?, requirements=?, location=?, 
                    salary_range=?, deadline=?, status=? 
                    WHERE id=? AND recruiter_id=? LIMIT 1";
                    
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $input['title'], $input['department'], $input['description'], $input['requirements'], 
                    $input['location'], $input['salary_range'], $input['deadline'] ?: null, $input['status'], 
                    $editing_job_id, $user_id // Ensure recruiter ID matches for security
                ]);

                if ($stmt->rowCount()) {
                    log_audit($pdo, 'JOB_UPDATED', ['job_id' => $editing_job_id], $user_id);
                    $message = "Job '{$input['title']}' updated successfully!";
                } else {
                    $error = "Update failed (no changes made or permission denied).";
                }
                
            } else {
                // CREATE operation
                $sql = "INSERT INTO jobs 
                    (recruiter_id, title, department, description, requirements, location, salary_range, deadline, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $user_id, $input['title'], $input['department'], $input['description'], $input['requirements'], 
                    $input['location'], $input['salary_range'], $input['deadline'] ?: null, $input['status']
                ]);
                
                $new_job_id = $pdo->lastInsertId();
                log_audit($pdo, 'JOB_POSTED', ['job_id' => $new_job_id], $user_id);
                
                $message = "New job '{$input['title']}' posted successfully! ID: {$new_job_id}";
                // Clear form data on successful creation
                $input = []; 
            }
            // Update job_data for the display form in case of update
            $job_data = array_merge($job_data, $input);

        } catch (PDOException $e) {
            $error = "Database Error: Failed to save job. " . $e->getMessage();
            error_log("Job Post/Update Error: " . $e->getMessage());
        }
    }
}

// Use POSTed data or fetched data for form fields
$data = $input ?? $job_data;

include __DIR__ . '/../templates/header.php';
?>

<div class="container my-5">
    <h1 class="mb-4 text-primary"><?= htmlspecialchars($page_title) ?></h1>
    <a href="manage_jobs.php" class="btn btn-secondary mb-3">&larr; Back to Job List</a>
    
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>

    <form method="POST" class="card p-4 shadow-lg">
        <div class="row g-3">
            <div class="col-md-8">
                <label for="title" class="form-label">Job Title <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="title" name="title" required 
                       value="<?= htmlspecialchars($data['title'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label for="department" class="form-label">Department <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="department" name="department" required 
                       value="<?= htmlspecialchars($data['department'] ?? '') ?>">
            </div>
            
            <div class="col-12">
                <label for="description" class="form-label">Job Description <span class="text-danger">*</span></label>
                <textarea class="form-control" id="description" name="description" rows="6" required><?= htmlspecialchars($data['description'] ?? '') ?></textarea>
            </div>
            
            <div class="col-12">
                <label for="requirements" class="form-label">Minimum Requirements (Qualifications, Skills)</label>
                <textarea class="form-control" id="requirements" name="requirements" rows="4"><?= htmlspecialchars($data['requirements'] ?? '') ?></textarea>
            </div>

            <div class="col-md-4">
                <label for="location" class="form-label">Location</label>
                <input type="text" class="form-control" id="location" name="location" 
                       value="<?= htmlspecialchars($data['location'] ?? 'Ogbomma Omu Polytechnic Campus') ?>">
            </div>
            <div class="col-md-4">
                <label for="salary_range" class="form-label">Salary Range</label>
                <input type="text" class="form-control" id="salary_range" name="salary_range" 
                       value="<?= htmlspecialchars($data['salary_range'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label for="deadline" class="form-label">Application Deadline</label>
                <input type="date" class="form-control" id="deadline" name="deadline" 
                       value="<?= htmlspecialchars($data['deadline'] ?? '') ?>">
            </div>
            
            <?php if ($editing_job_id): ?>
            <div class="col-md-6">
                <label for="status" class="form-label">Job Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="open" <?= (isset($data['status']) && $data['status'] === 'open') ? 'selected' : '' ?>>Open (Accepting Applications)</option>
                    <option value="closed" <?= (isset($data['status']) && $data['status'] === 'closed') ? 'selected' : '' ?>>Closed</option>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="col-12 mt-4">
                <button type="submit" class="btn btn-primary btn-lg w-100"><?= $submit_btn_text ?></button>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>