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
$success = '';
$name = '';
$studentId = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name'] ?? '');
    $studentId = trim($_POST['student_id'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';

    if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid or expired security token. Please refresh and try again.';
    } elseif ($name === '' || $studentId === '' || $email === '' || $phone === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        $userModel = new User();
        $result = $userModel->register($name, $studentId, $email, $phone, $password);

        if ($result['success']) {
            $success = $result['message'];
            $name = $studentId = $email = $phone = '';
        } else {
            $error = $result['message'];
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center py-2 py-md-4">
    <div class="col-12 col-sm-11 col-md-8 col-lg-6">
        <div class="cng-card d-flex flex-column gap-4">
            <header class="d-flex flex-column gap-1 text-center">
                <div class="mx-auto mb-1 cng-brand-icon" style="width: 44px; height: 44px;">
                    <span class="material-symbols-outlined" style="font-size: 24px;" aria-hidden="true">person_add</span>
                </div>
                <h1 class="cng-section-title">Create Student Account</h1>
                <p class="cng-page-subtitle">Join ShareCNG to split daily CNG fares with fellow MU Sylhet students.</p>
            </header>

            <?php if ($error): ?>
                <div class="p-3 rounded" style="background-color: var(--cng-error-container); color: var(--cng-on-error-container); font-size: 14px; font-weight: 600;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="p-3 rounded" style="background-color: var(--cng-secondary-container); color: var(--cng-on-secondary-container); font-size: 14px; font-weight: 600;">
                    <?= htmlspecialchars($success) ?> <a href="login.php" class="fw-bold text-decoration-underline" style="color: inherit;">Log in now</a>.
                </div>
            <?php endif; ?>

            <form id="signupForm" method="POST" action="signup.php" class="d-flex flex-column gap-3" novalidate>
                <?= Csrf::field() ?>

                <div class="d-flex flex-column gap-1">
                    <label for="signupName" class="fw-semibold small">Full Name</label>
                    <input type="text" name="name" id="signupName" class="form-control cng-input"
                           value="<?= htmlspecialchars($name) ?>" placeholder="e.g., Tanvir Ahmed" required>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-sm-6 d-flex flex-column gap-1">
                        <label for="signupStudentId" class="fw-semibold small">Student ID</label>
                        <input type="text" name="student_id" id="signupStudentId" class="form-control cng-input cng-mono"
                               value="<?= htmlspecialchars($studentId) ?>" placeholder="242-134-029" required>
                    </div>
                    <div class="col-12 col-sm-6 d-flex flex-column gap-1">
                        <label for="signupPhone" class="fw-semibold small">Phone Number</label>
                        <input type="text" name="phone" id="signupPhone" class="form-control cng-input cng-mono"
                               value="<?= htmlspecialchars($phone) ?>" placeholder="017XXXXXXXX" required>
                    </div>
                </div>

                <div class="d-flex flex-column gap-1">
                    <label for="signupEmail" class="fw-semibold small">Email Address</label>
                    <input type="email" name="email" id="signupEmail" class="form-control cng-input"
                           value="<?= htmlspecialchars($email) ?>" placeholder="student@metrouni.edu.bd" required>
                </div>

                <div class="d-flex flex-column gap-1">
                    <label for="signupPassword" class="fw-semibold small">Password (min 6 characters)</label>
                    <input type="password" name="password" id="signupPassword" class="form-control cng-input" required>
                </div>

                <div id="signupClientError" class="small fw-semibold" style="color: #BA1A1A;"></div>

                <button type="submit" class="btn-cng-primary w-100 py-2">
                    <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">how_to_reg</span>
                    <span>Sign Up</span>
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

            <footer class="text-center cng-ride-meta pt-1">
                Already registered? <a href="login.php" class="fw-semibold text-decoration-none">Log in</a>
            </footer>
        </div>
    </div>
</div>

<script>
document.getElementById('signupForm').addEventListener('submit', function (e) {
    const name  = document.getElementById('signupName').value.trim();
    const sid   = document.getElementById('signupStudentId').value.trim();
    const phone = document.getElementById('signupPhone').value.trim();
    const email = document.getElementById('signupEmail').value.trim();
    const pw    = document.getElementById('signupPassword').value;
    const err   = document.getElementById('signupClientError');

    if (!name || !sid || !phone || !email || !pw) {
        e.preventDefault();
        err.textContent = 'Please fill in all fields.';
    } else if (pw.length < 6) {
        e.preventDefault();
        err.textContent = 'Password must be at least 6 characters long.';
    } else {
        err.textContent = '';
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>