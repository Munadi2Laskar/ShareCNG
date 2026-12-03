<?php
require_once __DIR__ . '/src/User.php';
require_once __DIR__ . '/includes/header.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name'] ?? '');
    $studentId = trim($_POST['student_id'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $password  = $_POST['password'] ?? '';

    if ($name === '' || $studentId === '' || $email === '' || $phone === '' || $password === '') {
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
        } else {
            $error = $result['message'];
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="card-title mb-3 text-center">Create Student Account</h3>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?= htmlspecialchars($success) ?> <a href="login.php" class="alert-link">Log in here</a>.
                    </div>
                <?php endif; ?>

                <form id="signupForm" method="POST" action="signup.php" novalidate>
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" id="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Student ID</label>
                        <input type="text" name="student_id" id="student_id" class="form-control" placeholder="e.g., 242-134-029" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" id="phone" class="form-control" placeholder="017XXXXXXXX" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password (min 6 characters)</label>
                        <input type="password" name="password" id="password" class="form-control" required>
                    </div>
                    <div id="clientError" class="text-danger small mb-2"></div>
                    <button type="submit" class="btn btn-success w-100">Sign Up</button>
                </form>

                <p class="text-center mt-3 mb-0 small">
                    Already have an account? <a href="login.php">Login</a>
                </p>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('signupForm').addEventListener('submit', function (e) {
    const name = document.getElementById('name').value.trim();
    const studentId = document.getElementById('student_id').value.trim();
    const email = document.getElementById('email').value.trim();
    const phone = document.getElementById('phone').value.trim();
    const password = document.getElementById('password').value;
    const errorBox = document.getElementById('clientError');

    if (!name || !studentId || !email || !phone || !password) {
        e.preventDefault();
        errorBox.textContent = 'Please fill in all fields before submitting.';
    } else if (password.length < 6) {
        e.preventDefault();
        errorBox.textContent = 'Password must be at least 6 characters.';
    } else {
        errorBox.textContent = '';
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>