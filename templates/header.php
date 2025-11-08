<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['user_role'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OgbonnayaOnu Polytechnic Recruitment</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/assets/style.css"> <style>
        /* Basic custom styling for "stunning" feel */
        body { background-color: #f4f7f6; }
        .navbar { background-color: #004d40; } /* Dark Green - Polytechnic Color */
        .navbar-brand, .nav-link { color: #ffffff !important; }
        .btn-primary { background-color: #007bff; border-color: #007bff; }
        .card-title { font-weight: 600; color: #004d40; }

        html, body {
            height: 100%; 
        }

        body {
            display: flex; 
            flex-direction: column; 
        }


        .content-wrapper {
            flex: 1 0 auto; 
            padding-bottom: 50px; 
        }

        .footer {
            flex-shrink: 0; 
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="index.php">OgbonnayaOnu Recruit</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link" href="jobs.php">Vacancies</a>
        </li>
        <?php if ($is_logged_in && ($user_role === 'admin' || $user_role === 'recruiter')): ?>
          <li class="nav-item">
            <a class="nav-link" href="dashboard_admin.php">Admin Panel</a>
          </li>
        <?php endif; ?>
        <?php if ($is_logged_in && $user_role === 'candidate'): ?>
          <li class="nav-item">
            <a class="nav-link" href="dashboard_candidate.php">My Profile</a>
          </li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav">
        <?php if ($is_logged_in): ?>
          <li class="nav-item">
            <a class="nav-link btn btn-outline-light btn-sm" href="logout.php">Logout (<?= htmlspecialchars($_SESSION['user_name']) ?>)</a>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link" href="login.php">Login</a>
          </li>
          <li class="nav-item">
            <a class="nav-link btn btn-success btn-sm" href="register.php">Register</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<div class="content-wrapper"> 
<main>