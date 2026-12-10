<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/User.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$userModel = new User();

$profileMessage = '';
$profileError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
        $profileError = 'Invalid or expired security token. Please refresh and try again.';
    } elseif ($name === '' || $phone === '') {
        $profileError = 'Name and phone number cannot be empty.';
    } else {
        $result = $userModel->updateProfile($userId, $name, $phone);
        if ($result['success']) {
            $profileMessage = $result['message'];
            $_SESSION['user_name'] = $name;
        } else {
            $profileError = $result['message'];
        }
    }
}

$currentUser = $userModel->getUserById($userId);
if (!$currentUser) {
    header('Location: logout.php');
    exit;
}

$_SESSION['student_id'] = $currentUser['student_id'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column gap-4">

    <!-- Page Header -->
    <section class="d-flex flex-column gap-1" style="max-width: 672px;">
        <h1 class="cng-page-title">Student Profile</h1>
        <p class="cng-page-subtitle">Manage your display name and contact phone number shown to fellow ride passengers.</p>
    </section>

    <div class="row g-4 align-items-start">
        <!-- Edit Profile Form -->
        <section class="col-12 col-lg-7">
            <form id="profileForm" method="POST" action="profile.php" class="cng-card d-flex flex-column gap-3" novalidate>
                <?= Csrf::field() ?>

                <h2 class="cng-ride-title">Contact Details</h2>

                <?php if ($profileError): ?>
                    <div class="p-3 rounded" style="background-color: var(--cng-error-container); color: var(--cng-on-error-container); font-size: 14px; font-weight: 600;">
                        <?= htmlspecialchars($profileError) ?>
                    </div>
                <?php endif; ?>
                <?php if ($profileMessage): ?>
                    <div class="p-3 rounded" style="background-color: var(--cng-secondary-container); color: var(--cng-on-secondary-container); font-size: 14px; font-weight: 600;">
                        <?= htmlspecialchars($profileMessage) ?>
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-column gap-1">
                    <label for="profileName" class="fw-semibold small">Full Name</label>
                    <input type="text" name="name" id="profileName" class="form-control cng-input"
                           value="<?= htmlspecialchars($currentUser['name']) ?>" required>
                </div>

                <div class="d-flex flex-column gap-1">
                    <label for="profilePhone" class="fw-semibold small">Phone Number</label>
                    <input type="text" name="phone" id="profilePhone" class="form-control cng-input cng-mono"
                           value="<?= htmlspecialchars($currentUser['phone']) ?>" required>
                </div>

                <div id="profileClientError" class="small fw-semibold" style="color: #BA1A1A;"></div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                    <a href="change_password.php" class="btn-cng-secondary">
                        <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">lock_reset</span>
                        <span>Change Password</span>
                    </a>
                    <button type="submit" class="btn-cng-primary px-4">
                        <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">check_circle</span>
                        <span>Save Profile</span>
                    </button>
                </div>
            </form>
        </section>

        <!-- Account Summary Card -->
        <aside class="col-12 col-lg-5">
            <article class="cng-card d-flex flex-column gap-3">
                <header class="d-flex align-items-center justify-content-between gap-2">
                    <h2 class="cng-ride-title">University Credentials</h2>
                    <span class="cng-badge-open">Verified</span>
                </header>

                <div class="cng-inset-box d-flex flex-column gap-1">
                    <span class="cng-ride-meta">Student ID</span>
                    <span class="cng-mono fw-semibold" style="font-size: 15px;"><?= htmlspecialchars($currentUser['student_id']) ?></span>
                </div>

                <div class="cng-inset-box d-flex flex-column gap-1">
                    <span class="cng-ride-meta">Email Address</span>
                    <span class="fw-semibold" style="font-size: 14px;"><?= htmlspecialchars($currentUser['email']) ?></span>
                </div>

                <div class="d-flex align-items-center justify-content-between pt-1">
                    <span class="cng-ride-meta">Theme preference</span>
                    <a href="toggle_theme.php" class="cng-chip text-decoration-none">
                        <span class="material-symbols-outlined" style="font-size: 16px;" aria-hidden="true"><?= $isDark ? 'light_mode' : 'dark_mode' ?></span>
                        <span><?= $isDark ? 'Dark Mode' : 'Light Mode' ?></span>
                    </a>
                </div>
            </article>
        </aside>
    </div>

</div>

<script>
document.getElementById('profileForm').addEventListener('submit', function (e) {
    const name  = document.getElementById('profileName').value.trim();
    const phone = document.getElementById('profilePhone').value.trim();
    const err   = document.getElementById('profileClientError');

    if (!name || !phone) {
        e.preventDefault();
        err.textContent = 'Name and phone number cannot be empty.';
    } else {
        err.textContent = '';
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>