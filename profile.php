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

$currentUser = $userModel->getUserById($userId);
if (!$currentUser) {
    header('Location: logout.php');
    exit;
}

$profileMessage = '';
$profileError = '';
$needsCompletion = empty($currentUser['student_id']) || empty($currentUser['phone']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $studentId = empty($currentUser['student_id']) ? trim($_POST['student_id'] ?? '') : null;

    if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
        $profileError = 'Invalid or expired security token. Please refresh and try again.';
    } elseif ($name === '' || $phone === '') {
        $profileError = 'Name and phone number cannot be empty.';
    } elseif ($studentId !== null && $studentId === '') {
        $profileError = 'Please enter your Metropolitan University Student ID.';
    } else {
        $result = $userModel->updateProfile($userId, $name, $phone, $studentId);
        if ($result['success']) {
            $profileMessage = $result['message'];
            $_SESSION['user_name'] = $name;
            $currentUser = $userModel->getUserById($userId);
            $needsCompletion = empty($currentUser['student_id']) || empty($currentUser['phone']);
        } else {
            $profileError = $result['message'];
        }
    }
}

$_SESSION['student_id'] = $currentUser['student_id'] ?? '';

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column gap-4">

    <!-- Page Header -->
    <section class="d-flex flex-column gap-1" style="max-width: 672px;">
        <h1 class="cng-page-title">Student Profile</h1>
        <p class="cng-page-subtitle">Manage your display name and contact phone number shown to fellow ride passengers.</p>
    </section>

    <?php if ($needsCompletion): ?>
        <div class="p-3 rounded d-flex align-items-center gap-2" style="background-color: var(--cng-secondary-container); color: var(--cng-on-secondary-container); font-size: 14px; font-weight: 600;">
            <span class="material-symbols-outlined" style="font-size: 20px;" aria-hidden="true">info</span>
            <span>Welcome! Please complete your Student ID and phone number so fellow riders can coordinate with you.</span>
        </div>
    <?php endif; ?>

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

                <?php if (empty($currentUser['student_id'])): ?>
                    <div class="d-flex flex-column gap-1">
                        <label for="profileStudentId" class="fw-semibold small">Student ID</label>
                        <input type="text" name="student_id" id="profileStudentId" class="form-control cng-input cng-mono"
                               placeholder="e.g., 242-134-029" required>
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-column gap-1">
                    <label for="profilePhone" class="fw-semibold small">Phone Number</label>
                    <input type="text" name="phone" id="profilePhone" class="form-control cng-input cng-mono"
                           value="<?= htmlspecialchars($currentUser['phone'] ?? '') ?>" placeholder="017XXXXXXXX" required>
                </div>

                <div id="profileClientError" class="small fw-semibold" style="color: #BA1A1A;"></div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                    <?php if (!empty($currentUser['password_hash'])): ?>
                        <a href="change_password.php" class="btn-cng-secondary">
                            <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">lock_reset</span>
                            <span>Change Password</span>
                        </a>
                    <?php else: ?>
                        <span class="cng-ride-meta">Signed in via Google</span>
                    <?php endif; ?>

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
                    <span class="cng-badge-open"><?= !empty($currentUser['student_id']) ? 'Verified' : 'Incomplete' ?></span>
                </header>

                <div class="cng-inset-box d-flex flex-column gap-1">
                    <span class="cng-ride-meta">Student ID</span>
                    <span class="cng-mono fw-semibold" style="font-size: 15px;">
                        <?= !empty($currentUser['student_id']) ? htmlspecialchars($currentUser['student_id']) : 'Not set yet' ?>
                    </span>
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
    const sidEl = document.getElementById('profileStudentId');
    const err   = document.getElementById('profileClientError');

    if (!name || !phone || (sidEl && !sidEl.value.trim())) {
        e.preventDefault();
        err.textContent = 'Please fill in all required profile fields.';
    } else {
        err.textContent = '';
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>