<?php 
if (session_status() == PHP_SESSION_NONE) session_start(); 
if (!isset($page_title)) $page_title = 'Memora';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - Memora</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=DM+Sans:ital,wght@0,400;0,500;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="success-theme bg-cream text-dark">
<nav class="navbar navbar-expand-lg navbar-success shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-bold" href="index.php" style="font-family: 'Playfair Display', serif; font-size: 1.8rem;">Memora</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
      <ul class="navbar-nav align-items-center">
        <li class="nav-item"><a class="nav-link text-white" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="discover.php">Discover</a></li>
        <?php if (isset($_SESSION['user_id'])): ?>
          <?php if ($_SESSION['role'] == 'participant'): ?>
            <li class="nav-item"><a class="nav-link text-white" href="profile.php">My Events</a></li>
          <?php elseif ($_SESSION['role'] == 'organizer'): ?>
            <li class="nav-item"><a class="nav-link text-white" href="dashboard/index.php">Dashboard</a></li>
          <?php elseif ($_SESSION['role'] == 'admin'): ?>
            <li class="nav-item"><a class="nav-link text-white" href="admin.php">Admin</a></li>
          <?php endif; ?>
          <li class="nav-item">
            <span class="nav-link text-white">Hi, <?php echo htmlspecialchars($_SESSION['name']); ?></span>
          </li>
          <li class="nav-item"><a class="nav-link text-white" href="logout.php">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link text-white" href="login.php">Login</a></li>
          <li class="nav-item ms-2">
            <a href="register.php" class="btn btn-warning text-dark fw-bold px-4">Get Started</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

