<?php
// public/index.php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/auth.php';

$open_job_count = 0;
$error = null;

try {
   
    $stmt = $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'open'");
    $open_job_count = $stmt->fetchColumn();
} catch (PDOException $e) {
    $error = "Could not load job counts.";
    error_log("Index Page Job Count Error: " . $e->getMessage());
}

include __DIR__ . '/../templates/header.php';
?>

<div class="container-fluid p-0">
    <div class="hero-section bg-primary text-white text-center py-5 shadow-lg" style="background-image: url('/assets/images/poly_bg.jpg'); background-size: cover; background-position: center;">
        <div style="background-color: rgba(0, 77, 64, 0.8); padding: 4rem 1rem;"> 
            <h1 class="display-3 mb-3" style="font-weight: 900;">Careers at Ogbonnaya Onu Polytechnic</h1>
            <p class="lead mb-4">Join our innovative team and contribute to academic excellence and community development.</p>
            
            <?php if ($open_job_count > 0): ?>
                <h2 class="h3 mb-4">
                    We currently have <span class="badge bg-warning text-dark p-2 px-3"><?= $open_job_count ?></span> open positions!
                </h2>
                <a href="jobs.php" class="btn btn-lg btn-success text-white px-5 py-3 shadow-lg pulse-effect">
                    <i class="fas fa-search me-2"></i> Browse All Vacancies
                </a>
            <?php else: ?>
                <div class="alert alert-warning text-dark mx-auto" style="max-width: 400px;">
                    No vacancies are currently available. Check back soon!
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="container my-5">
    <div class="row text-center g-4">
        <div class="col-md-4">
            <div class="card p-4 h-100">
                <i class="fas fa-graduation-cap fa-3x mb-3 text-primary"></i>
                <h3 class="h5">Academic Excellence</h3>
                <p>Be a part of a dynamic learning environment dedicated to fostering innovation and research.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4 h-100">
                <i class="fas fa-users fa-3x mb-3 text-primary"></i>
                <h3 class="h5">Professional Growth</h3>
                <p>We invest in our staff with continuous development programs and mentorship opportunities.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card p-4 h-100">
                <i class="fas fa-tools fa-3x mb-3 text-primary"></i>
                <h3 class="h5">Efficient Process</h3>
                <p>Our online portal ensures a fast, fair, and transparent application and screening experience.</p>
            </div>
        </div>
    </div>

    <hr class="my-5">

    <div class="text-center">
        <h2 class="mb-4">Quick Links</h2>
        <div class="d-flex justify-content-center flex-wrap">
            <?php if (is_logged_in() && get_user_role() === 'candidate'): ?>
                <a href="dashboard_candidate.php" class="btn btn-outline-primary btn-lg m-2"><i class="fas fa-user-circle me-2"></i> My Dashboard</a>
            <?php elseif (is_logged_in()): ?>
                <a href="dashboard_admin.php" class="btn btn-outline-primary btn-lg m-2"><i class="fas fa-cogs me-2"></i> Staff Portal</a>
            <?php else: ?>
                <a href="register.php" class="btn btn-outline-primary btn-lg m-2"><i class="fas fa-user-plus me-2"></i> Register as Candidate</a>
                <a href="login.php" class="btn btn-outline-success btn-lg m-2"><i class="fas fa-sign-in-alt me-2"></i> Staff/Candidate Login</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
    .hero-section {
        /* Ensure the background image path is correct */
        min-height: 400px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .hero-section h1, .hero-section .lead, .hero-section h2 {
        text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.4);
    }
    /* Simple pulsing effect for the main button */
    .pulse-effect {
        animation: pulse 2s infinite;
    }
    @keyframes pulse {
        0% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.7); }
        70% { box-shadow: 0 0 0 15px rgba(255, 193, 7, 0); }
        100% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0); }
    }
</style>

<?php include __DIR__ . '/../templates/footer.php'; ?>