<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../src/Csrf.php';
$isDark = !empty($_SESSION['dark_mode']);
$csrfToken = Csrf::token();
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');

// Build initials & student badge when logged in
$userInitials = '';
$userBadgeText = '';
if (isset($_SESSION['user_id'])) {
    $rawName = trim((string) ($_SESSION['user_name'] ?? 'Student'));
    $parts = preg_split('/\s+/', $rawName);
    $userInitials = strtoupper(substr($parts[0] ?? 'S', 0, 1) . substr($parts[1] ?? ($parts[0] ?? 'T'), 0, 1));
    $firstName = $parts[0] ?? $rawName;
    $studentId = trim((string) ($_SESSION['student_id'] ?? ''));
    $userBadgeText = $studentId !== '' ? ($firstName . ' · ' . $studentId) : $rawName;
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= $isDark ? 'dark' : 'light' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
    <title>ShareCNG — Campus Commute Pool</title>

    <!-- Google Fonts: Bricolage Grotesque, Manrope & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=JetBrains+Mono:wght@500;600&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Material Symbols Outlined -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

    <!-- Bootstrap 5.3 + ShareCNG Design System -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css?v=2" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">

<!-- Live PS3 / PSP XMB-style wavy ribbon background -->
<canvas id="xmb-wave-bg" aria-hidden="true" style="position: fixed; inset: 0; width: 100vw; height: 100vh; pointer-events: none; z-index: 0;"></canvas>

<header class="cng-header position-relative" style="z-index: 20;">
    <div class="cng-container py-2 py-md-3 d-flex align-items-center justify-content-between gap-3">
        <!-- Brand Mark -->
        <a href="home.php" class="d-flex align-items-center gap-2 text-decoration-none">
            <span class="cng-brand-icon">
                <span class="material-symbols-outlined" style="font-size: 20px;" aria-hidden="true">electric_rickshaw</span>
            </span>
            <span class="d-flex flex-column">
                <span class="cng-brand-title">ShareCNG</span>
                <span class="cng-brand-sub">MU Sylhet</span>
            </span>
        </a>

        <!-- Primary Navigation Links -->
        <nav aria-label="Main navigation" class="d-none d-md-flex align-items-center gap-1">
            <a href="home.php" class="cng-nav-link <?= $currentPage === 'home.php' ? 'active' : '' ?>">Home</a>
            <a href="index.php" class="cng-nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">Ride Board</a>
            <a href="create_ride.php" class="cng-nav-link <?= $currentPage === 'create_ride.php' ? 'active' : '' ?>">Post a Ride</a>
            <a href="my_rides.php" class="cng-nav-link <?= $currentPage === 'my_rides.php' ? 'active' : '' ?>">My Rides</a>
            <a href="<?= isset($_SESSION['driver_id']) ? 'driver_dashboard.php' : 'driver_auth.php' ?>"
               class="cng-nav-link <?= in_array($currentPage, ['driver_auth.php', 'driver_dashboard.php'], true) ? 'active' : '' ?>">
                Driver Portal
            </a>
        </nav>

        <!-- Right Controls: Theme Toggle, Student/Driver Pill & Mobile Menu -->
        <div class="d-flex align-items-center gap-2">
            <a href="toggle_theme.php" class="cng-icon-btn" aria-label="<?= $isDark ? 'Switch to light mode' : 'Switch to dark mode' ?>" title="<?= $isDark ? 'Switch to light mode' : 'Switch to dark mode' ?>">
                <span class="material-symbols-outlined" style="font-size: 20px;" aria-hidden="true"><?= $isDark ? 'light_mode' : 'dark_mode' ?></span>
            </a>

            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="profile.php" class="cng-user-pill d-none d-sm-inline-flex" title="Profile & Settings">
                    <span class="cng-avatar-circle"><?= htmlspecialchars($userInitials) ?></span>
                    <span><?= htmlspecialchars($userBadgeText) ?></span>
                </a>
                <a href="logout.php" class="cng-icon-btn d-none d-md-inline-flex" aria-label="Logout" title="Logout">
                    <span class="material-symbols-outlined" style="font-size: 20px;" aria-hidden="true">logout</span>
                </a>
            <?php elseif (isset($_SESSION['driver_id'])): ?>
                <a href="driver_dashboard.php" class="cng-user-pill d-none d-sm-inline-flex" title="Driver Dashboard">
                    <span class="cng-avatar-circle">DR</span>
                    <span><?= htmlspecialchars($_SESSION['driver_name'] ?? 'Driver') ?></span>
                </a>
            <?php else: ?>
                <a href="login.php" class="cng-nav-link d-none d-sm-inline-flex <?= $currentPage === 'login.php' ? 'active' : '' ?>">Login</a>
                <a href="signup.php" class="btn-cng-primary">Sign Up</a>
            <?php endif; ?>

            <!-- Mobile Drawer Toggle -->
            <button class="cng-icon-btn d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#mobileNavDrawer" aria-expanded="false" aria-controls="mobileNavDrawer" aria-label="Open menu">
                <span class="material-symbols-outlined" style="font-size: 22px;" aria-hidden="true">menu</span>
            </button>
        </div>
    </div>

    <!-- Mobile Navigation Collapse -->
    <div class="collapse d-md-none border-top" id="mobileNavDrawer">
        <div class="cng-container py-3 d-flex flex-column gap-1">
            <a href="home.php" class="cng-nav-link <?= $currentPage === 'home.php' ? 'active' : '' ?>">Home</a>
            <a href="index.php" class="cng-nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">Ride Board</a>
            <a href="create_ride.php" class="cng-nav-link <?= $currentPage === 'create_ride.php' ? 'active' : '' ?>">Post a Ride</a>
            <a href="my_rides.php" class="cng-nav-link <?= $currentPage === 'my_rides.php' ? 'active' : '' ?>">My Rides</a>
            <a href="<?= isset($_SESSION['driver_id']) ? 'driver_dashboard.php' : 'driver_auth.php' ?>"
               class="cng-nav-link <?= in_array($currentPage, ['driver_auth.php', 'driver_dashboard.php'], true) ? 'active' : '' ?>">
                Driver Portal
            </a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="profile.php" class="cng-nav-link <?= in_array($currentPage, ['profile.php', 'change_password.php'], true) ? 'active' : '' ?>">
                    Profile (<?= htmlspecialchars($_SESSION['user_name']) ?>)
                </a>
                <a href="logout.php" class="cng-nav-link text-danger">Logout</a>
            <?php else: ?>
                <a href="login.php" class="cng-nav-link <?= $currentPage === 'login.php' ? 'active' : '' ?>">Login</a>
                <a href="signup.php" class="cng-nav-link <?= $currentPage === 'signup.php' ? 'active' : '' ?>">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="cng-container py-4 py-md-5 flex-grow-1 position-relative" style="z-index: 10;">