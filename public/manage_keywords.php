<?php
// public/manage_keywords.php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/functions.php';

// Only Admin and Recruiter roles can manage keywords
require_role(['admin', 'recruiter'], '/dashboard_admin.php');

$error = '';
$message = '';
$keywords = [];

// --- Handle Keyword CRUD ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $keyword_id = filter_input(INPUT_POST, 'keyword_id', FILTER_VALIDATE_INT);
    $keyword = trim($_POST['keyword'] ?? '');
    $weight = filter_input(INPUT_POST, 'weight', FILTER_VALIDATE_FLOAT) ?? 1.0;
    $job_id = filter_input(INPUT_POST, 'job_id', FILTER_VALIDATE_INT) ?: null; // Nullable for global

    try {
        if ($action === 'delete_keyword' && $keyword_id) {
            $stmt = $pdo->prepare("DELETE FROM screening_keywords WHERE id = ?");
            $stmt->execute([$keyword_id]);
            log_audit($pdo, 'KEYWORD_DELETED', ['keyword_id' => $keyword_id], $_SESSION['user_id']);
            $message = "Keyword deleted successfully.";
        
        } elseif ($action === 'add_keyword' && !empty($keyword)) {
            $stmt = $pdo->prepare("INSERT INTO screening_keywords (job_id, keyword, weight) VALUES (?, ?, ?)");
            $stmt->execute([$job_id, $keyword, $weight]);
            log_audit($pdo, 'KEYWORD_ADDED', ['keyword' => $keyword, 'job_id' => $job_id], $_SESSION['user_id']);
            $message = "Keyword '**" . htmlspecialchars($keyword) . "**' added successfully.";
        }

    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // Integrity constraint violation (Duplicate entry)
            $error = "Keyword '{$keyword}' already exists for this job or globally.";
        } else {
            $error = "Database Error: " . $e->getMessage();
        }
        error_log("Keyword CRUD Error: " . $e->getMessage());
    }
}

// --- Fetch all keywords ---
try {
    $sql = "
        SELECT 
            sk.*, j.title AS job_title 
        FROM screening_keywords sk 
        LEFT JOIN jobs j ON sk.job_id = j.id
        ORDER BY sk.job_id ASC, sk.weight DESC
    ";
    $stmt = $pdo->query($sql);
    $keywords = $stmt->fetchAll();
    
    // Fetch all jobs for the dropdown
    $jobs_stmt = $pdo->query("SELECT id, title FROM jobs ORDER BY title");
    $jobs = $jobs_stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Failed to load keywords or jobs: " . $e->getMessage();
}

include __DIR__ . '/../templates/header.php';
?>

<div class="container my-5">
    <h1 class="mb-4">Manage Screening Keywords</h1>
    <a href="dashboard_admin.php" class="btn btn-secondary mb-3">&larr; Dashboard</a>
    
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">Add New Keyword</h5>
        </div>
        <div class="card-body">
            <form method="POST" class="row g-3">
                <input type="hidden" name="action" value="add_keyword">
                
                <div class="col-md-5">
                    <label for="keyword" class="form-label">Keyword/Phrase</label>
                    <input type="text" class="form-control" id="keyword" name="keyword" required placeholder="e.g., PDO, MySQL, Project Management">
                </div>
                <div class="col-md-3">
                    <label for="weight" class="form-label">Weight (Score Value)</label>
                    <input type="number" step="0.1" class="form-control" id="weight" name="weight" required value="1.0">
                </div>
                <div class="col-md-3">
                    <label for="job_id" class="form-label">Applies To</label>
                    <select class="form-select" id="job_id" name="job_id">
                        <option value="">-- Global Keyword --</option>
                        <?php foreach ($jobs as $job): ?>
                            <option value="<?= $job['id'] ?>">Job: <?= htmlspecialchars($job['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <button type="submit" class="btn btn-success w-100">Add</button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card shadow">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0">Existing Screening Keywords</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Keyword</th>
                            <th>Weight</th>
                            <th>Applies To (Job Title)</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($keywords)): ?>
                            <tr><td colspan="4" class="text-center">No keywords defined yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($keywords as $kw): ?>
                                <tr>
                                    <td>**<?= htmlspecialchars($kw['keyword']) ?>**</td>
                                    <td><span class="badge bg-primary p-2"><?= number_format($kw['weight'], 1) ?></span></td>
                                    <td>
                                        <?php if ($kw['job_id']): ?>
                                            <a href="post_job.php?id=<?= $kw['job_id'] ?>"><?= htmlspecialchars($kw['job_title']) ?></a>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">GLOBAL</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this keyword?');">
                                            <input type="hidden" name="action" value="delete_keyword">
                                            <input type="hidden" name="keyword_id" value="<?= $kw['id'] ?>">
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
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>