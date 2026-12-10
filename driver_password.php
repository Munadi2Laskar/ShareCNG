<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/Driver.php';

$isLoggedIn  = isset($_SESSION['driver_id']);
$driverModel = new Driver();
$error       = '';
$success     = '';

$emailInput   = '';
$vehicleInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword     = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid or expired security token. Please refresh and try again.';
    } elseif (strlen($newPassword) < 6) {
        $error = 'New password must be at least 6 characters long.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New password and confirmation do not match.';
    } elseif ($isLoggedIn) {
        $currentPassword = $_POST['current_password'] ?? '';
        if ($currentPassword === '') {
            $error = 'Please enter your current password.';
        } else {
            $res = $driverModel->changePassword((int) $_SESSION['driver_id'], $currentPassword, $newPassword);
            if ($res['success']) {
                $success = $res['message'];
            } else {
                $error = $res['message'];
            }
        }
    } else {
        $emailInput   = trim($_POST['email'] ?? '');
        $vehicleInput = trim($_POST['vehicle_number'] ?? '');

        if ($emailInput === '' || $vehicleInput === '') {
            $error = 'Please enter both your registered email and CNG vehicle number.';
        } elseif (!filter_var($emailInput, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $res = $driverModel->resetPasswordByIdentity($emailInput, $vehicleInput, $newPassword);
            if ($res['success']) {
                $success      = $res['message'];
                $emailInput   = '';
                $vehicleInput = '';
            } else {
                $error = $res['message'];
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
                <h1 class="cng-section-title"><?= $isLoggedIn ? 'Change Driver Password' : 'Reset Driver Password' ?></h1>
                <p class="cng-page-subtitle">
                    <?= $isLoggedIn
                        ? 'Enter your current password to choose a new password for your driver account.'
                        : 'Verify your registered email and CNG vehicle number to set a new password.' ?>
                </p>
            </header>

            <?php if ($error): ?>
                <div class="p-3 rounded" style="background-color: var(--cng-error-container); color: var(--cng-on-error-container); font-size: 14px; font-weight: 600;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="p-3 rounded d-flex flex-column gap-2" style="background-color: var(--cng-secondary-container); color: var(--cng-on-secondary-container); font-size: 14px; font-weight: 600;">
                    <span><?= htmlspecialchars($success) ?></span>
                    <?php if (!$isLoggedIn): ?>
                        <a href="driver_auth.php" class="fw-bold text-decoration-underline" style="color: inherit;">Go to Driver Login →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="driver_password.php" class="d-flex flex-column gap-3">
                <?= Csrf::field() ?>

                <?php if ($isLoggedIn): ?>
                    <div class="d-flex flex-column gap-1">
                        <label for="curDrvPw" class="fw-semibold small">Current Password</label>
                        <input type="password" name="current_password" id="curDrvPw" class="form-control cng-input" required>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-1">
                        <label for="rstDrvEmail" class="fw-semibold small">Registered Driver Email</label>
                        <input type="email" name="email" id="rstDrvEmail" class="form-control cng-input"
                               value="<?= htmlspecialchars($emailInput) ?>" placeholder="driver@example.com" required>
                    </div>

                    <div class="d-flex flex-column gap-1">
                        <label for="rstDrvPlate" class="fw-semibold small">CNG Registration Number</label>
                        <input type="text" name="vehicle_number" id="rstDrvPlate" class="form-control cng-input cng-mono"
                               value="<?= htmlspecialchars($vehicleInput) ?>" placeholder="SYLHET-TH-11-4521" required>
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-column gap-1">
                    <label for="newDrvPw" class="fw-semibold small">New Password (min 6 characters)</label>
                    <input type="password" name="new_password" id="newDrvPw" class="form-control cng-input" required>
                </div>

                <div class="d-flex flex-column gap-1">
                    <label for="cfmDrvPw" class="fw-semibold small">Confirm New Password</label>
                    <input type="password" name="confirm_password" id="cfmDrvPw" class="form-control cng-input" required>
                </div>

                <button type="submit" class="btn-cng-primary w-100 py-2">
                    <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">check_circle</span>
                    <span><?= $isLoggedIn ? 'Update Password' : 'Reset Password' ?></span>
                </button>
            </form>

            <footer class="text-center cng-ride-meta pt-1">
                <a href="<?= $isLoggedIn ? 'driver_dashboard.php' : 'driver_auth.php' ?>" class="fw-semibold text-decoration-none">
                    ← Back to <?= $isLoggedIn ? 'Driver Dashboard' : 'Driver Login' ?>
                </a>
            </footer>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>