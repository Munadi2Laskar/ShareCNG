<?php
require_once __DIR__ . '/src/User.php';
require_once __DIR__ . '/includes/header.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $error = 'Email or Student ID and password cannot be empty.';
    } else {
        $userModel = new User();
        $result = $userModel->login($identifier, $password);

        if ($result['success']) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $result['user']['id'];
            $_SESSION['user_name'] = $result['user']['name'];
            $_SESSION['dark_mode'] = (int) ($result['user']['dark_mode'] ?? 0);
            header('Location: index.php');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="card-title mb-3 text-center">Student Login</h3>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form id="loginForm" method="POST" action="login.php" novalidate>
                    <div class="mb-3">
                        <label class="form-label">Email or Student ID</label>
                        <input type="text" name="identifier" id="loginIdentifier" class="form-control"
                               placeholder="e.g., name@example.com or 242-134-029" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" id="loginPassword" class="form-control" required>
                    </div>
                    <div id="loginClientError" class="text-danger small mb-2"></div>
                    <button type="submit" class="btn btn-success w-100">Login</button>
                </form>

                <div class="text-center mt-2">
                    <a href="change_password.php" class="btn btn-link btn-sm text-decoration-none">Forgot Password?</a>
                </div>

                <p class="text-center mt-2 mb-0 small">
                    New here? <a href="signup.php">Create an account</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('loginForm').addEventListener('submit', function (e) {
    const identifier = document.getElementById('loginIdentifier').value.trim();
    const password = document.getElementById('loginPassword').value;
    const errorBox = document.getElementById('loginClientError');

    if (!identifier || !password) {
        e.preventDefault();
        errorBox.textContent = 'Email or Student ID and password cannot be empty.';
    } else {
        errorBox.textContent = '';
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>