<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/Driver.php';

if (isset($_SESSION['driver_id'])) {
    header('Location: driver_dashboard.php');
    exit;
}

$driverModel = new Driver();
$loginError  = '';
$regError    = '';
$regSuccess  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? '';

    if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
        $loginError = $regError = 'Invalid or expired security token. Please refresh and try again.';
    } elseif ($mode === 'login') {
        $identifier = trim($_POST['identifier'] ?? '');
        $password   = $_POST['password'] ?? '';

        if ($identifier === '' || $password === '') {
            $loginError = 'Enter your email, phone, or CNG plate number and password.';
        } else {
            $res = $driverModel->login($identifier, $password);
            if ($res['success']) {
                session_regenerate_id(true);
                $_SESSION['driver_id']   = (int) $res['driver']['id'];
                $_SESSION['driver_name'] = $res['driver']['name'];
                header('Location: driver_dashboard.php');
                exit;
            }
            $loginError = $res['message'];
        }
    } elseif ($mode === 'register') {
        $name          = trim($_POST['name'] ?? '');
        $phone         = trim($_POST['phone'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $vehicleNumber = trim($_POST['vehicle_number'] ?? '');
        $licenseNumber = trim($_POST['license_number'] ?? '');
        $standArea     = trim($_POST['stand_area'] ?? '');
        $password      = $_POST['password'] ?? '';

        if ($name === '' || $phone === '' || $email === '' || $vehicleNumber === '' || $licenseNumber === '' || $standArea === '' || $password === '') {
            $regError = 'All driver and vehicle registration fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $regError = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6) {
            $regError = 'Password must be at least 6 characters.';
        } else {
            $res = $driverModel->register($name, $phone, $email, $vehicleNumber, $licenseNumber, $standArea, $password);
            if ($res['success']) {
                $regSuccess = $res['message'];
            } else {
                $regError = $res['message'];
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column gap-4">
    <section class="d-flex flex-column gap-1" style="max-width: 680px;">
        <div class="d-inline-flex align-items-center gap-2">
            <span class="cng-badge-open">CNG Driver Portal</span>
        </div>
        <h1 class="cng-page-title">Driver &amp; Vehicle Registration</h1>
        <p class="cng-page-subtitle">Register your CNG auto-rickshaw for Metropolitan University campus routes in Sylhet, or log in to manage your availability.</p>
    </section>

    <div class="row g-4 align-items-start">
        <!-- Left: Driver Login -->
        <section class="col-12 col-lg-5">
            <form method="POST" action="driver_auth.php" class="cng-card d-flex flex-column gap-3">
                <?= Csrf::field() ?>
                <input type="hidden" name="mode" value="login">

                <h2 class="cng-ride-title">Driver Login</h2>

                <?php if ($loginError): ?>
                    <div class="p-3 rounded" style="background-color: var(--cng-error-container); color: var(--cng-on-error-container); font-size: 14px; font-weight: 600;">
                        <?= htmlspecialchars($loginError) ?>
                    </div>
                <?php endif; ?>

                <div class="d-flex flex-column gap-1">
                    <label for="drvLoginId" class="fw-semibold small">Phone, Email, or CNG Plate Number</label>
                    <input type="text" id="drvLoginId" name="identifier" class="form-control cng-input" placeholder="e.g., SYLHET-TH-11-4521" required>
                </div>

                <div class="d-flex flex-column gap-1">
                    <label for="drvLoginPw" class="fw-semibold small">Password</label>
                    <input type="password" id="drvLoginPw" name="password" class="form-control cng-input" required>
                </div>

                <button type="submit" class="btn-cng-primary w-100 py-2">
                    <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">login</span>
                    <span>Log In as Driver</span>
                </button>
            </form>
        </section>

        <!-- Right: Register CNG Vehicle -->
        <section class="col-12 col-lg-7">
            <form method="POST" action="driver_auth.php" class="cng-card d-flex flex-column gap-3">
                <?= Csrf::field() ?>
                <input type="hidden" name="mode" value="register">

                <h2 class="cng-ride-title">Register New CNG Vehicle</h2>

                <?php if ($regError): ?>
                    <div class="p-3 rounded" style="background-color: var(--cng-error-container); color: var(--cng-on-error-container); font-size: 14px; font-weight: 600;">
                        <?= htmlspecialchars($regError) ?>
                    </div>
                <?php endif; ?>
                <?php if ($regSuccess): ?>
                    <div class="p-3 rounded" style="background-color: var(--cng-secondary-container); color: var(--cng-on-secondary-container); font-size: 14px; font-weight: 600;">
                        <?= htmlspecialchars($regSuccess) ?>
                    </div>
                <?php endif; ?>

                <div class="row g-3">
                    <div class="col-12 col-sm-6 d-flex flex-column gap-1">
                        <label for="drvName" class="fw-semibold small">Driver Full Name</label>
                        <input type="text" id="drvName" name="name" class="form-control cng-input" placeholder="e.g., Abdul Karim" required>
                    </div>
                    <div class="col-12 col-sm-6 d-flex flex-column gap-1">
                        <label for="drvPhone" class="fw-semibold small">Mobile Number</label>
                        <input type="text" id="drvPhone" name="phone" class="form-control cng-input cng-mono" placeholder="017XXXXXXXX" required>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-sm-6 d-flex flex-column gap-1">
                        <label for="drvPlate" class="fw-semibold small">CNG Registration Number</label>
                        <input type="text" id="drvPlate" name="vehicle_number" class="form-control cng-input cng-mono" placeholder="SYLHET-TH-11-4521" required>
                    </div>
                    <div class="col-12 col-sm-6 d-flex flex-column gap-1">
                        <label for="drvLicense" class="fw-semibold small">Driving License Number</label>
                        <input type="text" id="drvLicense" name="license_number" class="form-control cng-input cng-mono" placeholder="SL-2024-88912" required>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-sm-6 d-flex flex-column gap-1">
                        <label for="drvStand" class="fw-semibold small">Primary CNG Stand</label>
                        <select id="drvStand" name="stand_area" class="form-select cng-select" required>
                            <option value="Ambarkhana Stand">Ambarkhana Stand</option>
                            <option value="Zindabazar Point">Zindabazar Point</option>
                            <option value="Subhanighat Stand">Subhanighat Stand</option>
                            <option value="MU Campus Gate (Bateshwar)">MU Campus Gate (Bateshwar)</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 d-flex flex-column gap-1">
                        <label for="drvEmail" class="fw-semibold small">Email Address</label>
                        <input type="email" id="drvEmail" name="email" class="form-control cng-input" placeholder="driver@example.com" required>
                    </div>
                </div>

                <div class="d-flex flex-column gap-1">
                    <label for="drvPw" class="fw-semibold small">Password (min 6 characters)</label>
                    <input type="password" id="drvPw" name="password" class="form-control cng-input" required>
                </div>

                <div class="d-flex flex-column gap-1">
    <div class="d-flex justify-content-between align-items-center">
        <label for="drvLoginPw" class="fw-semibold small">Password</label>
        <a href="driver_password.php" class="small fw-semibold text-decoration-none">Forgot password?</a>
    </div>
    <input type="password" id="drvLoginPw" name="password" class="form-control cng-input" required>
</div>

                <button type="submit" class="btn-cng-primary w-100 py-2">
                    <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">electric_rickshaw</span>
                    <span>Register Vehicle</span>
                </button>
            </form>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>