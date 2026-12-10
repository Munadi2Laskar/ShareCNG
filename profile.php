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
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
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
                    <?= Csrf::field() ?>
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
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-success">Save Profile</button>
                        <a href="change_password.php" class="btn btn-outline-secondary">Change Password</a>
                    </div>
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
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>