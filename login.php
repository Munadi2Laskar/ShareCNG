<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/User.php';

if (isset($_SESSION['user_id'])) {
    header('Location: home.php');
    exit;
}

$error = '';
if (!empty($_SESSION['auth_error'])) {
    $error = $_SESSION['auth_error'];
    unset($_SESSION['auth_error']);
}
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

            header('Location: home.php');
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

            <div class="d-flex align-items-center gap-2 my-1">
                <hr class="flex-grow-1 m-0" style="border-color: var(--cng-outline-variant);">
                <span class="cng-ride-meta text-uppercase" style="letter-spacing: 0.5px;">or</span>
                <hr class="flex-grow-1 m-0" style="border-color: var(--cng-outline-variant);">
            </div>

            <a href="google_login.php" class="btn-cng-secondary w-100 py-2">
                <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true">
                    <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                    <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                    <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                    <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                </svg>
                <span>Continue with Google</span>
            </a>

            <footer class="text-center cng-ride-meta pt-1 d-flex flex-column gap-2">
                <div>
                    Don't have an account? <a href="signup.php" class="fw-semibold text-decoration-none">Create one</a>
                </div>
                <div class="pt-2 border-top">
                    Are you a CNG driver? <a href="driver_auth.php" class="fw-semibold text-decoration-none">Open Driver Portal</a>
                </div>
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