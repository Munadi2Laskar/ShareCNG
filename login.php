<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/User.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid or expired security token. Please refresh and try again.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Please enter your email or student ID and password.';
    } else {
        $userModel = new User();
        $result = $userModel->login($identifier, $password);

        if ($result['success']) {
            session_regenerate_id(true);
            $_SESSION['user_id']    = (int) $result['user']['id'];
            $_SESSION['user_name']  = $result['user']['name'];
            $_SESSION['student_id'] = $result['user']['student_id'] ?? '';
            $_SESSION['dark_mode']  = !empty($result['user']['dark_mode']) ? 1 : 0;

            header('Location: index.php');
            exit;
        } else {
            $error = $result['message'];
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
                    <span class="material-symbols-outlined" style="font-size: 24px;" aria-hidden="true">electric_rickshaw</span>
                </div>
                <h1 class="cng-section-title">Welcome Back</h1>
                <p class="cng-page-subtitle">Log in with your Metropolitan University email or Student ID.</p>
            </header>

            <?php if ($error): ?>
                <div class="p-3 rounded" style="background-color: var(--cng-error-container); color: var(--cng-on-error-container); font-size: 14px; font-weight: 600;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form id="loginForm" method="POST" action="login.php" class="d-flex flex-column gap-3" novalidate>
                <?= Csrf::field() ?>

                <div class="d-flex flex-column gap-1">
                    <label for="loginIdentifier" class="fw-semibold small">Email or Student ID</label>
                    <input type="text" name="identifier" id="loginIdentifier" class="form-control cng-input"
                           value="<?= htmlspecialchars($identifier) ?>" placeholder="e.g., name@example.com or 242-134-029" required>
                </div>

                <div class="d-flex flex-column gap-1">
                    <div class="d-flex justify-content-between align-items-center">
                        <label for="loginPassword" class="fw-semibold small">Password</label>
                        <a href="change_password.php" class="small fw-semibold text-decoration-none">Forgot password?</a>
                    </div>
                    <input type="password" name="password" id="loginPassword" class="form-control cng-input" required>
                </div>

                <div id="loginClientError" class="small fw-semibold" style="color: #BA1A1A;"></div>

                <button type="submit" class="btn-cng-primary w-100 py-2">
                    <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">login</span>
                    <span>Log In</span>
                </button>
            </form>

            <footer class="text-center cng-ride-meta pt-1">
                Don't have an account? <a href="signup.php" class="fw-semibold text-decoration-none">Create one</a>
            </footer>
        </div>
    </div>
</div>

<script>
document.getElementById('loginForm').addEventListener('submit', function (e) {
    const id  = document.getElementById('loginIdentifier').value.trim();
    const pw  = document.getElementById('loginPassword').value;
    const err = document.getElementById('loginClientError');

    if (!id || !pw) {
        e.preventDefault();
        err.textContent = 'Please enter your email or student ID and password.';
    } else {
        err.textContent = '';
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>