<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current = !empty($_SESSION['dark_mode']);
$next = $current ? 0 : 1;
$_SESSION['dark_mode'] = $next;

if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/src/User.php';
    $userModel = new User();
    $userModel->updateDarkMode((int) $_SESSION['user_id'], (bool) $next);
}

$redirect = $_SERVER['HTTP_REFERER'] ?? 'index.php';
header('Location: ' . $redirect);
exit;