<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/User.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userModel = new User();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword     = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid or expired security token. Please refresh and try again.';
    } elseif ($newPassword === '' || $confirmPassword === '') {
        $error = 'Please fill in all password fields.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New password and confirmation do not match.';
    } elseif ($isLoggedIn) {
        $currentPassword = $_POST['current_password'] ?? '';
        if ($currentPassword === '') {
            $error = 'Please enter your current password.';
        } else {
            $result = $userModel->changePassword((int) $_SESSION['user_id'], $currentPassword, $newPassword);
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    } else {
        $identifier = trim($_POST['identifier'] ?? '');
        $phone      = trim($_POST['phone'] ?? '');

        if ($identifier === '' || $phone === '') {
            $error = 'Please enter your Email/Student ID and registered phone number.';
        } else {
            $result = $userModel->resetPasswordByVerification($identifier, $phone, $newPassword);
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center py-2 py-md-4">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">
        <div class="cng-card d-flex flex-column gap-4">
            <header class="d-flex flex-column gap-1 text-center">
                <div class="mx-auto mb-1 cng-brand-icon" style="width: 44px; height: 44px;">
                    <span class="material-symbols-outlined" style="font-size: 24px;" aria-hidden="true">lock_reset</span>
                </div>
                <h1 class="cng-section-title"><?= $isLoggedIn ? 'Change Password' : 'Reset Password' ?></h1>
                <p class="cng-page-subtitle">
                    <?= $isLoggedIn
                        ? 'Update your ShareCNG account password below.'
                        : 'Verify your Email or Student ID and phone number to set a new password.' ?>
                </p>
            </header>

            <?php if ($error): ?>
                <div class="p-3 rounded" style="background-color: var(--cng-error-container); color: var(--cng-on-error-container); font-size: 14px; font-weight: 600;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="p-3 rounded" style="background-color: var(--cng-secondary-container); color: var(--cng-on-secondary-container); font-size: 14px; font-weight: 600;">
                    <?= htmlspecialchars($success) ?>
                    <?php if (!$isLoggedIn): ?>
                        <a href="login.php" class="fw-bold text-decoration-underline" style="color: inherit;">Go to Login</a>.
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form id="changePasswordForm" method="POST" action="change_password.php" class="d-flex flex-column gap-3" novalidate>
                <?= Csrf::field() ?>

                <?php if ($isLoggedIn): ?>
                    <div class="d-flex flex-column gap-1">
                        <label for="currentPassword" class="fw-semibold small">Current Password</label>
                        <input type="password" name="current_password" id="currentPassword" class="form-control cng-input" required>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-1">
                        <label for="resetIdentifier" class="fw-semibold small">Email or Student ID</label>
                        <input type="text" name="identifier" id="resetIdentifier" class="form-control cng-input"
                               placeholder="e.g., name@example.com or 242-134-029" required>
                    </div>
                    <div class="d-flex flex-column gap-1">
                        <label for="resetPhone" class="fw-semibold small">Registered Phone Number</label>
                        <input type="text" name="phone" id="resetPhone" class="form-control cng-input cng-mono"
                               placeholder="017XXXXXXXX" required>
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-column gap-1">
                    <label for="newPassword" class="fw-semibold small">New Password (min 6 characters)</label>
                    <input type="password" name="new_password" id="newPassword" class="form-control cng-input" required>
                </div>

                <div class="d-flex flex-column gap-1">
                    <label for="confirmPassword" class="fw-semibold small">Confirm New Password</label>
                    <input type="password" name="confirm_password" id="confirmPassword" class="form-control cng-input" required>
                </div>

                <div id="cpClientError" class="small fw-semibold" style="color: #BA1A1A;"></div>

                <button type="submit" class="btn-cng-primary w-100 py-2">
                    <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">check_circle</span>
                    <span><?= $isLoggedIn ? 'Update Password' : 'Reset Password' ?></span>
                </button>
            </form>

            <footer class="text-center cng-ride-meta pt-1">
                <?php if ($isLoggedIn): ?>
                    <a href="profile.php" class="fw-semibold text-decoration-none">Back to Profile</a>
                <?php else: ?>
                    <a href="login.php" class="fw-semibold text-decoration-none">Back to Login</a>
                <?php endif; ?>
            </footer>
        </div>
    </div>
</div>

<script>
document.getElementById('changePasswordForm').addEventListener('submit', function (e) {
    const currEl = document.getElementById('currentPassword');
    const idEl   = document.getElementById('resetIdentifier');
    const phEl   = document.getElementById('resetPhone');
    const next   = document.getElementById('newPassword').value;
    const conf   = document.getElementById('confirmPassword').value;
    const err    = document.getElementById('cpClientError');

    if (currEl && !currEl.value) {
        e.preventDefault();
        err.textContent = 'Please enter your current password.';
        return;
    }
    if (idEl && phEl && (!idEl.value.trim() || !phEl.value.trim())) {
        e.preventDefault();
        err.textContent = 'Please enter your Email/Student ID and phone number.';
        return;
    }
    if (!next || !conf) {
        e.preventDefault();
        err.textContent = 'Please enter and confirm your new password.';
    } else if (next.length < 6) {
        e.preventDefault();
        err.textContent = 'New password must be at least 6 characters.';
    } else if (next !== conf) {
        e.preventDefault();
        err.textContent = 'New passwords do not match.';
    } else {
        err.textContent = '';
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>