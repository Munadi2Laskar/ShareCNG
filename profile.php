<?php
require_once __DIR__ . '/src/User.php';
require_once __DIR__ . '/includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$userModel = new User();

$profileMessage = '';
$profileError = '';
$passwordMessage = '';
$passwordError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name  = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($name === '' || $phone === '') {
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
    } elseif ($action === 'change_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword     = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $passwordError = 'Please fill in all password fields.';
        } elseif (strlen($newPassword) < 6) {
            $passwordError = 'New password must be at least 6 characters long.';
        } elseif ($newPassword !== $confirmPassword) {
            $passwordError = 'New password and confirmation do not match.';
        } else {
            $result = $userModel->changePassword($userId, $currentPassword, $newPassword);
            if ($result['success']) {
                $passwordMessage = $result['message'];
            } else {
                $passwordError = $result['message'];
            }
        }
    }
}

$currentUser = $userModel->getUserById($userId);
if (!$currentUser) {
    header('Location: logout.php');
    exit;
}
?>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="card-title mb-3">Profile Information</h4>
                <p class="text-muted small mb-3">
                    Student ID: <strong><?= htmlspecialchars($currentUser['student_id']) ?></strong><br>
                    Email: <strong><?= htmlspecialchars($currentUser['email']) ?></strong>
                </p>

                <?php if ($profileError): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($profileError) ?></div>
                <?php endif; ?>
                <?php if ($profileMessage): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($profileMessage) ?></div>
                <?php endif; ?>

                <form id="profileForm" method="POST" action="profile.php" novalidate>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" id="profileName" class="form-control"
                               value="<?= htmlspecialchars($currentUser['name']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" id="profilePhone" class="form-control"
                               value="<?= htmlspecialchars($currentUser['phone']) ?>" required>
                    </div>
                    <div id="profileClientError" class="text-danger small mb-2"></div>
                    <button type="submit" class="btn btn-success">Save Profile</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h4 class="card-title mb-3">Change Password</h4>

                <?php if ($passwordError): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($passwordError) ?></div>
                <?php endif; ?>
                <?php if ($passwordMessage): ?>
                    <div class="alert alert-success"><?= htmlspecialchars($passwordMessage) ?></div>
                <?php endif; ?>

                <form id="passwordForm" method="POST" action="profile.php" novalidate>
                    <input type="hidden" name="action" value="change_password">
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" id="currentPassword" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password (min 6 characters)</label>
                        <input type="password" name="new_password" id="newPassword" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" id="confirmPassword" class="form-control" required>
                    </div>
                    <div id="passwordClientError" class="text-danger small mb-2"></div>
                    <button type="submit" class="btn btn-outline-success">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('profileForm').addEventListener('submit', function (e) {
    const name = document.getElementById('profileName').value.trim();
    const phone = document.getElementById('profilePhone').value.trim();
    const err = document.getElementById('profileClientError');

    if (!name || !phone) {
        e.preventDefault();
        err.textContent = 'Name and phone number cannot be empty.';
    } else {
        err.textContent = '';
    }
});

document.getElementById('passwordForm').addEventListener('submit', function (e) {
    const curr = document.getElementById('currentPassword').value;
    const next = document.getElementById('newPassword').value;
    const conf = document.getElementById('confirmPassword').value;
    const err = document.getElementById('passwordClientError');

    if (!curr || !next || !conf) {
        e.preventDefault();
        err.textContent = 'Please fill out all password fields.';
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