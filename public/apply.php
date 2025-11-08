<?php
// public/apply.php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/screening.php';

// Ensure user is logged in and is a candidate
require_login();
require_role('candidate', 'jobs.php');

// Define the secure directory for resume uploads (MUST BE WRITABLE by the web server)
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/resumes/');

// Ensure the directory exists
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

$job_id = filter_input(INPUT_GET, 'job_id', FILTER_VALIDATE_INT);
$error = '';
$message = '';
$job = null;

// 1. Validate Job ID and Check for Existing Application
try {
    if (!$job_id) {
        throw new Exception("Invalid job ID provided.");
    }
    
    $candidate_id = $_SESSION['user_id'];

    // Check if already applied
    $stmt_check = $pdo->prepare("SELECT id FROM applications WHERE job_id = ? AND candidate_id = ?");
    $stmt_check->execute([$job_id, $candidate_id]);
    if ($stmt_check->fetch()) {
        $error = "You have already submitted an application for this job.";
    }

    // Fetch job title
    $stmt_job = $pdo->prepare("SELECT title FROM jobs WHERE id = ? AND status = 'open'");
    $stmt_job->execute([$job_id]);
    $job = $stmt_job->fetch();
    if (!$job) {
        throw new Exception("Job not found or closed.");
    }

} catch (Exception $e) {
    $error = $e->getMessage();
}

// 2. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {
    $cover_letter = trim($_POST['cover_letter'] ?? '');
    $resume_text = trim($_POST['resume_text'] ?? '');
    $resume_file = $_FILES['resume_file'] ?? null;
    $file_path = '';

    if (empty($resume_file['name']) || $resume_file['error'] !== UPLOAD_ERR_OK) {
        $error = "Resume file upload failed or no file selected.";
    } elseif (empty($resume_text)) {
        $error = "Please paste your resume text for screening purposes.";
    } else {
        // A. Handle File Upload
        $file_name = uniqid('resume_', true) . '_' . basename($resume_file['name']);
        $target_file = UPLOAD_DIR . $file_name;
        $file_ext = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Basic file validation
        if ($resume_file['size'] > 5000000) { // 5MB limit
            $error = "Sorry, your file is too large (max 5MB).";
        } elseif (!in_array($file_ext, ['pdf', 'docx', 'doc', 'txt'])) {
            $error = "Only PDF, DOCX, DOC, and TXT files are allowed.";
        } elseif (move_uploaded_file($resume_file['tmp_name'], $target_file)) {
            $file_path = $file_name; // Store relative path to DB
        } else {
            $error = "There was an error uploading your file.";
        }

        // B. Run Screening and Insert Application (only if upload succeeded)
        if (!$error) {
            try {
                // 1. Run Screening Engine
                $score = run_screening_engine($pdo, $job_id, $resume_text);
                
                // 2. Insert Application
                $stmt = $pdo->prepare("
                    INSERT INTO applications 
                    (job_id, candidate_id, cover_letter, resume_path, resume_text, score, screened_at, status) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW(), 'screened')
                ");

                $stmt->execute([
                    $job_id, 
                    $candidate_id, 
                    $cover_letter, 
                    $file_path, 
                    $resume_text, 
                    $score
                ]);

                $message = "Application for '{$job['title']}' submitted successfully! Your initial screening score is {$score}.";
                // Redirect to avoid resubmission
                header("Location: dashboard_candidate.php?success_app={$job_id}");
                exit();
                
            } catch (PDOException $e) {
                $error = "Database Error: Could not save application. " . $e->getMessage();
                error_log($error);
                // Clean up uploaded file if DB insertion fails
                if (file_exists($target_file)) { unlink($target_file); }
            }
        }
    }
}
?>
<?php include __DIR__ . '/../templates/header.php'; ?>

<div class="container my-5">
    <h1 class="text-center mb-4">Apply for: <?= htmlspecialchars($job['title'] ?? 'Job Vacancy') ?></h1>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <a href="job_view.php?id=<?= $job_id ?>" class="btn btn-secondary">Return to Job Details</a>
    <?php elseif ($job): ?>
        <form method="POST" enctype="multipart/form-data" class="col-lg-8 mx-auto card p-4 shadow-lg">
            
            <input type="hidden" name="job_id" value="<?= $job_id ?>">

            <div class="mb-4">
                <label for="cover_letter" class="form-label">Cover Letter (Optional)</label>
                <textarea class="form-control" id="cover_letter" name="cover_letter" rows="5" placeholder="Tell us why you're a perfect fit for this role..."><?= htmlspecialchars($_POST['cover_letter'] ?? '') ?></textarea>
            </div>

            <div class="mb-4">
                <label for="resume_file" class="form-label">Upload Resume (PDF, DOCX, TXT - Max 5MB) <span class="text-danger">*</span></label>
                <input class="form-control" type="file" id="resume_file" name="resume_file" required>
                <div class="form-text">This file is for HR review and verification.</div>
            </div>
            
            <div class="mb-4">
                <label for="resume_text" class="form-label">Paste Resume Plain Text (For Screening) <span class="text-danger">*</span></label>
                <textarea class="form-control" id="resume_text" name="resume_text" rows="10" required placeholder="Paste the raw text content of your resume here. This is used by the automated screening engine."><?= htmlspecialchars($_POST['resume_text'] ?? '') ?></textarea>
                <div class="form-text text-danger">Crucial for Screening!** Ensure this text accurately represents your qualifications.</div>
            </div>

            <button type="submit" class="btn btn-success btn-lg w-100">Submit Application</button>
        </form>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>