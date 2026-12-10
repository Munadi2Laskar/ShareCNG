<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/Driver.php';

if (!isset($_SESSION['driver_id'])) {
    header('Location: driver_auth.php');
    exit;
}

$driverId    = (int) $_SESSION['driver_id'];
$driverModel = new Driver();
$message     = '';
$error       = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'update';

    if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid or expired security token.';
    } elseif ($action === 'logout') {
        unset($_SESSION['driver_id'], $_SESSION['driver_name']);
        header('Location: driver_auth.php');
        exit;
    } elseif ($action === 'claim_ride') {
        $rideId = (int) ($_POST['ride_id'] ?? 0);
        if ($rideId > 0) {
            $res = $driverModel->claimRide($rideId, $driverId);
            if ($res['success']) {
                $message = $res['message'];
            } else {
                $error = $res['message'];
            }
        }
    } else {
        $name          = trim($_POST['name'] ?? '');
        $phone         = trim($_POST['phone'] ?? '');
        $vehicleNumber = trim($_POST['vehicle_number'] ?? '');
        $licenseNumber = trim($_POST['license_number'] ?? '');
        $standArea     = trim($_POST['stand_area'] ?? '');
        $isAvailable   = isset($_POST['is_available']) ? 1 : 0;

        if ($name === '' || $phone === '' || $vehicleNumber === '' || $licenseNumber === '' || $standArea === '') {
            $error = 'All vehicle and driver fields are required.';
        } else {
            $res = $driverModel->updateProfile($driverId, $name, $phone, $vehicleNumber, $licenseNumber, $standArea, $isAvailable);
            if ($res['success']) {
                $message = $res['message'];
                $_SESSION['driver_name'] = $name;
            } else {
                $error = $res['message'];
            }
        }
    }
}

$driver = $driverModel->getDriverById($driverId);
if (!$driver) {
    unset($_SESSION['driver_id'], $_SESSION['driver_name']);
    header('Location: driver_auth.php');
    exit;
}

$studentRides     = $driverModel->getActiveStudentRides();
$totalPassengers  = 0;
$unclaimedCount   = 0;
foreach ($studentRides as $sr) {
    $totalPassengers += (int) $sr['booked_seats'];
    if (empty($sr['driver_id'])) {
        $unclaimedCount++;
    }
}

function formatDriverRideDate(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $dayStr  = date('Y-m-d', $ts);
    $today   = date('Y-m-d');
    $tom     = date('Y-m-d', strtotime('+1 day'));
    $timeStr = date('h:i A', $ts);

    if ($dayStr === $today) {
        return 'Today · ' . $timeStr;
    }
    if ($dayStr === $tom) {
        return 'Tomorrow · ' . $timeStr;
    }
    return date('D, M j · h:i A', $ts);
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column gap-4">

    <!-- Header -->
    <section class="d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div class="d-flex flex-column gap-1">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="cng-badge-open cng-mono"><?= htmlspecialchars($driver['vehicle_number']) ?></span>
                <span class="cng-ride-meta"><?= htmlspecialchars($driver['stand_area']) ?></span>
            </div>
            <h1 class="cng-page-title">Driver Dispatch &amp; Profile</h1>
            <p class="cng-page-subtitle">View live Metropolitan University student ride requests, accept trips, and manage your CNG details.</p>
        </div>

        <form method="POST" action="driver_dashboard.php">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="logout">
            <button type="submit" class="btn-cng-secondary is-leave">
                <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">logout</span>
                <span>Driver Logout</span>
            </button>
        </form>
    </section>

    <div class="d-flex align-items-center gap-2">
    <a href="driver_password.php" class="btn-cng-secondary">
        <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">key</span>
        <span>Change Password</span>
    </a>
    <form method="POST" action="driver_dashboard.php">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="logout">
        <button type="submit" class="btn-cng-secondary is-leave">
            <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">logout</span>
            <span>Driver Logout</span>
        </button>
    </form>
</div>

    <?php if ($error): ?>
        <div class="p-3 rounded" style="background-color: var(--cng-error-container); color: var(--cng-on-error-container); font-size: 14px; font-weight: 600;">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>
    <?php if ($message): ?>
        <div class="p-3 rounded" style="background-color: var(--cng-secondary-container); color: var(--cng-on-secondary-container); font-size: 14px; font-weight: 600;">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- Quick Demand Summary Strip -->
    <section class="row g-3">
        <div class="col-4">
            <div class="cng-card d-flex flex-column gap-1">
                <span class="cng-ride-meta">Active Student Rides</span>
                <span class="cng-section-title cng-mono"><?= count($studentRides) ?></span>
            </div>
        </div>
        <div class="col-4">
            <div class="cng-card d-flex flex-column gap-1">
                <span class="cng-ride-meta">Students Waiting</span>
                <span class="cng-section-title cng-mono" style="color: var(--cng-fare-accent);"><?= $totalPassengers ?></span>
            </div>
        </div>
        <div class="col-4">
            <div class="cng-card d-flex flex-column gap-1">
                <span class="cng-ride-meta">Needs CNG Driver</span>
                <span class="cng-section-title cng-mono"><?= $unclaimedCount ?></span>
            </div>
        </div>
    </section>

    <!-- Section 1: Live Student Ride Requests -->
    <section aria-labelledby="requests-heading" class="d-flex flex-column gap-3">
        <div class="d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <h2 id="requests-heading" class="cng-section-title">Live Student Ride Requests</h2>
                <span class="cng-badge-count cng-mono"><?= count($studentRides) ?></span>
            </div>
            <a href="driver_dashboard.php" class="cng-chip text-decoration-none">
                <span class="material-symbols-outlined" style="font-size: 16px;" aria-hidden="true">refresh</span>
                <span>Refresh</span>
            </a>
        </div>

        <?php if (empty($studentRides)): ?>
            <div class="cng-card">
                <p class="cng-page-subtitle mb-0">No student rides are posted right now. Check back soon or refresh this page.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($studentRides as $ride): ?>
                    <?php
                        $rideId         = (int) $ride['id'];
                        $booked         = (int) $ride['booked_seats'];
                        $totalFare      = (float) $ride['estimated_fare'];
                        $departure      = formatDriverRideDate($ride['departure_time']);
                        $displayPickup  = str_replace('Metropolitan University Campus', 'MU Campus', $ride['pickup_point']);
                        $displayDropoff = str_replace('Metropolitan University Campus', 'MU Campus', $ride['dropoff_point']);
                        $claimedByMe    = ((int) ($ride['driver_id'] ?? 0)) === $driverId;
                        $claimedByOther = !empty($ride['driver_id']) && !$claimedByMe;
                    ?>
                    <article class="cng-ride-row <?= $claimedByOther ? 'is-muted' : '' ?>">
                        <div class="row g-3 align-items-center">
                            <!-- Route & Student Contact -->
                            <div class="col-12 col-md-5 d-flex flex-column gap-1">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <h3 class="cng-ride-title"><?= htmlspecialchars($displayPickup) ?> → <?= htmlspecialchars($displayDropoff) ?></h3>
                                    <?php if ($claimedByMe): ?>
                                        <span class="cng-badge-open">Accepted by You</span>
                                    <?php elseif ($claimedByOther): ?>
                                        <span class="cng-badge-full">Assigned (<?= htmlspecialchars($ride['assigned_vehicle']) ?>)</span>
                                    <?php else: ?>
                                        <span class="cng-badge-open">Needs CNG</span>
                                    <?php endif; ?>
                                </div>
                                <p class="cng-ride-meta d-flex flex-wrap align-items-center gap-2">
                                    <span class="cng-mono"><?= htmlspecialchars($departure) ?></span>
                                    <span>·</span>
                                    <span>
                                        Lead: <?= htmlspecialchars($ride['student_name']) ?>
                                        <?= !empty($ride['student_phone']) ? '(' . htmlspecialchars($ride['student_phone']) . ')' : '' ?>
                                    </span>
                                </p>
                            </div>

                            <!-- Total Trip Fare -->
                            <div class="col-6 col-md-3 d-flex flex-column gap-1">
                                <span class="cng-fare-seat">৳<?= number_format($totalFare, 0) ?> total trip</span>
                                <span class="cng-fare-total"><?= $ride['status'] === 'Full' ? 'Full group (5/5)' : 'Group forming' ?></span>
                            </div>

                            <!-- Passenger Count -->
                            <div class="col-6 col-md-2 d-flex flex-column gap-1">
                                <div class="cng-seat-dots" aria-label="<?= $booked ?> of 5 passengers">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span class="cng-seat-dot <?= $i <= $booked ? 'is-filled' : '' ?>"></span>
                                    <?php endfor; ?>
                                </div>
                                <span class="cng-mono small" style="color: var(--cng-text-muted);"><?= $booked ?> / 5 passengers</span>
                            </div>

                            <!-- Accept Action -->
                            <div class="col-12 col-md-2 d-flex justify-content-md-end align-items-center">
                                <?php if ($claimedByMe): ?>
                                    <span class="cng-badge-joined w-100 w-md-auto">
                                        <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">check_circle</span>
                                        <span>Your Trip</span>
                                    </span>
                                <?php elseif ($claimedByOther): ?>
                                    <button type="button" class="btn-cng-disabled w-100 w-md-auto" disabled>Claimed</button>
                                <?php else: ?>
                                    <form method="POST" action="driver_dashboard.php" class="w-100 w-md-auto">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="claim_ride">
                                        <input type="hidden" name="ride_id" value="<?= $rideId ?>">
                                        <button type="submit" class="btn-cng-primary w-100 w-md-auto">Accept Trip</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Section 2: Vehicle & Driver Profile Settings -->
    <section aria-labelledby="driver-profile-heading" class="row g-4 align-items-start pt-2">
        <div class="col-12 col-lg-7">
            <form method="POST" action="driver_dashboard.php" class="cng-card d-flex flex-column gap-3">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="update">

                <h2 id="driver-profile-heading" class="cng-ride-title">My Vehicle &amp; License Profile</h2>

                <div class="row g-3">
                    <div class="col-12 col-sm-6 d-flex flex-column gap-1">
                        <label for="edName" class="fw-semibold small">Driver Name</label>
                        <input type="text" id="edName" name="name" class="form-control cng-input" value="<?= htmlspecialchars($driver['name']) ?>" required>
                    </div>
                    <div class="col-12 col-sm-6 d-flex flex-column gap-1">
                        <label for="edPhone" class="fw-semibold small">Contact Number</label>
                        <input type="text" id="edPhone" name="phone" class="form-control cng-input cng-mono" value="<?= htmlspecialchars($driver['phone']) ?>" required>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-sm-6 d-flex flex-column gap-1">
                        <label for="edPlate" class="fw-semibold small">CNG Vehicle Number</label>
                        <input type="text" id="edPlate" name="vehicle_number" class="form-control cng-input cng-mono" value="<?= htmlspecialchars($driver['vehicle_number']) ?>" required>
                    </div>
                    <div class="col-12 col-sm-6 d-flex flex-column gap-1">
                        <label for="edLicense" class="fw-semibold small">Driving License Number</label>
                        <input type="text" id="edLicense" name="license_number" class="form-control cng-input cng-mono" value="<?= htmlspecialchars($driver['license_number']) ?>" required>
                    </div>
                </div>

                <div class="d-flex flex-column gap-1">
                    <label for="edStand" class="fw-semibold small">Primary Stand Area</label>
                    <input type="text" id="edStand" name="stand_area" class="form-control cng-input" value="<?= htmlspecialchars($driver['stand_area']) ?>" required>
                </div>

                <div class="form-check mt-1">
                    <input class="form-check-input" type="checkbox" id="edAvail" name="is_available" value="1" <?= !empty($driver['is_available']) ? 'checked' : '' ?>>
                    <label class="form-check-label fw-semibold small" for="edAvail">
                        Available for Metropolitan University campus trips
                    </label>
                </div>

                <button type="submit" class="btn-cng-primary align-self-end px-4">
                    <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">check_circle</span>
                    <span>Save Vehicle Profile</span>
                </button>
            </form>
        </div>

        <aside class="col-12 col-lg-5">
            <article class="cng-card d-flex flex-column gap-3">
                <header class="d-flex align-items-center justify-content-between">
                    <h2 class="cng-ride-title">Registered CNG Pass</h2>
                    <?php if (!empty($driver['is_available'])): ?>
                        <span class="cng-badge-open">On Duty</span>
                    <?php else: ?>
                        <span class="cng-badge-full">Off Duty</span>
                    <?php endif; ?>
                </header>

                <div class="cng-inset-box d-flex flex-column gap-1">
                    <span class="cng-ride-meta">Vehicle Plate</span>
                    <span class="cng-mono fw-bold" style="font-size: 18px; color: var(--cng-fare-accent);">
                        <?= htmlspecialchars($driver['vehicle_number']) ?>
                    </span>
                </div>

                <div class="cng-inset-box d-flex flex-column gap-1">
                    <span class="cng-ride-meta">License &amp; Stand</span>
                    <span class="cng-mono fw-semibold" style="font-size: 14px;"><?= htmlspecialchars($driver['license_number']) ?></span>
                    <span class="cng-ride-meta"><?= htmlspecialchars($driver['stand_area']) ?></span>
                </div>

                <div class="cng-inset-box d-flex flex-column gap-1">
                    <span class="cng-ride-meta">Registered Email</span>
                    <span class="fw-semibold" style="font-size: 14px;"><?= htmlspecialchars($driver['email']) ?></span>
                </div>
            </article>
        </aside>
    </section>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>