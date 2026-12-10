<?php
require_once __DIR__ . '/src/User.php';
require_once __DIR__ . '/includes/header.php';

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
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="card-title mb-2 text-center">
                    <?= $isLoggedIn ? 'Change Password' : 'Reset Forgotten Password' ?>
                </h3>
                <p class="text-muted small text-center mb-3">
                    <?= $isLoggedIn
                        ? 'Update your account password below.'
                        : 'Verify your Email or Student ID and phone number to set a new password.' ?>
                </p>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?= htmlspecialchars($success) ?>
                        <?php if (!$isLoggedIn): ?>
                            <a href="login.php" class="alert-link">Go to Login</a>.
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form id="changePasswordForm" method="POST" action="change_password.php" novalidate>
                    <?= Csrf::field() ?>
                    <?php if ($isLoggedIn): ?>
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" id="currentPassword" class="form-control" required>
                        </div>
                    <?php else: ?>
                        <div class="mb-3">
                            <label class="form-label">Email or Student ID</label>
                            <input type="text" name="identifier" id="resetIdentifier" class="form-control"
                                   placeholder="e.g., name@example.com or 242-134-029" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Registered Phone Number</label>
                            <input type="text" name="phone" id="resetPhone" class="form-control"
                                   placeholder="017XXXXXXXX" required>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">New Password (min 6 characters)</label>
                        <input type="password" name="new_password" id="newPassword" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirmPassword" class="form-control" required>
                    </div>

                    <div id="cpClientError" class="text-danger small mb-2"></div>
                    <button type="submit" class="btn btn-success w-100">
                        <?= $isLoggedIn ? 'Update Password' : 'Reset Password' ?>
                    </button>
                </form>

                <div class="text-center mt-3 small">
                    <?php if ($isLoggedIn): ?>
                        <a href="profile.php">Back to Profile</a>
                    <?php else: ?>
                        <a href="login.php">Back to Login</a>
                    <?php endif; ?>
                </div>
            </div>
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