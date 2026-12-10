<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/Ride.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$rideModel = new Ride();$routes = $rideModel->getAllRoutes();$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $routeId      = (int) ($_POST['route_id'] ?? 0);
    $departureRaw = trim($_POST['departure_time'] ?? '');
    $creatorJoins = isset($_POST['creator_joins']);

    if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid or expired security token. Please refresh and try again.';
    } elseif ($routeId <= 0 || $departureRaw === '') {$error = 'Please select a route and departure date/time.';
    } else {
        $departureTime = str_replace('T', ' ',$departureRaw) . ':00';
        $result =$rideModel->createRide((int) $_SESSION['user_id'],$routeId, $departureTime,$creatorJoins);

        if ($result['success']) {
            header('Location: index.php');
            exit;
        } else {
            $error =$result['message'];
        }
    }
}

$firstRoute =$routes[0] ?? ['pickup_point' => 'Select Route', 'dropoff_point' => '', 'estimated_fare' => 150];
$firstLabel = str_replace('Metropolitan University Campus', 'MU Campus',$firstRoute['pickup_point'] . ' → ' . $firstRoute['dropoff_point']);$firstFare  = (int) round((float) $firstRoute['estimated_fare']);$firstSeat  = (int) round($firstFare / Ride::MAX_SEATS);$defaultDep = date('Y-m-d\TH:i', strtotime('+1 hour'));

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column gap-4">

    <!-- Page Header -->
    <section class="d-flex flex-column gap-1" style="max-width: 672px;">
        <h1 class="cng-page-title">Post a CNG Ride</h1>
        <p class="cng-page-subtitle">Choose a campus route and departure time so fellow Metropolitan University students can claim seats and split the fare.</p>
    </section>

    <!-- 2-Column Grid: Form (8 cols) + Live Fare Split Summary (4 cols) -->
    <div class="row g-4 align-items-start">

        <!-- Ride Creation Form Card -->
        <section class="col-12 col-lg-8">
            <form id="createRideForm" method="POST" action="create_ride.php" class="cng-card d-flex flex-column gap-4" novalidate>
                <?= Csrf::field() ?>

                <?php if ($error): ?>
                    <div class="p-3 rounded" style="background-color: var(--cng-error-container); color: var(--cng-on-error-container); font-size: 14px; font-weight: 600;">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <!-- Route Selector -->
                <div class="d-flex flex-column gap-1">
                    <label for="routeSelect" class="fw-semibold small">Campus Route</label>
                    <select name="route_id" id="routeSelect" class="form-select cng-select" required>
                        <?php foreach ($routes as$route): ?>
                            <?php
                                $rLabel = str_replace('Metropolitan University Campus', 'MU Campus', $route['pickup_point'] . ' → ' .$route['dropoff_point']);
                                $rFare  = (int) round((float)$route['estimated_fare']);
                            ?>
                            <option value="<?= (int) $route['id'] ?>" data-fare="<?= $rFare ?>" data-label="<?= htmlspecialchars($rLabel) ?>">
                                <?= htmlspecialchars($rLabel) ?> (৳<?= $rFare ?> est. total)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="cng-ride-meta mt-1">Estimated total CNG fare is split equally across up to <?= Ride::MAX_SEATS ?> passengers.</p>
                </div>

                <!-- Departure Date & Time -->
                <div class="d-flex flex-column gap-1">
                    <label for="departureInput" class="fw-semibold small">Departure Date &amp; Time</label>
                    <input type="datetime-local" name="departure_time" id="departureInput" class="form-control cng-input cng-mono" value="<?= htmlspecialchars($defaultDep) ?>" required>
                </div>

                <!-- Reserve Creator Seat Checkbox -->
                <div class="cng-inset-box d-flex align-items-start gap-3">
                    <input class="form-check-input mt-1 flex-shrink-0" type="checkbox" name="creator_joins" id="creatorJoins" checked style="width: 18px; height: 18px;">
                    <label for="creatorJoins" class="d-flex flex-column gap-1" style="cursor: pointer;">
                        <span class="fw-semibold small">Reserve 1 seat for me</span>
                        <span class="cng-ride-meta">Automatically claims seat #1 when the ride is created, leaving 4 open seats for other students.</span>
                    </label>
                </div>

                <div id="rideClientError" class="small fw-semibold" style="color: #BA1A1A;"></div>

                <!-- Form Actions -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-1">
                    <a href="index.php" class="btn-cng-secondary">Back to Ride Board</a>
                    <button type="submit" class="btn-cng-primary px-4">
                        <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">add_circle</span>
                        <span>Publish Ride</span>
                    </button>
                </div>
            </form>
        </section>

        <!-- Live Fare & Seat Split Summary -->
        <aside class="col-12 col-lg-4">
            <article class="cng-card d-flex flex-column gap-3">
                <header class="d-flex align-items-center justify-content-between gap-2">
                    <h2 class="cng-ride-title">Fare Split Preview</h2>
                    <span class="cng-badge-count cng-mono" role="status"><?= Ride::MAX_SEATS ?> max</span>
                </header>

                <div class="cng-inset-box d-flex flex-column gap-1">
                    <span class="cng-ride-meta">Selected Route</span>
                    <span id="previewRoute" class="fw-semibold" style="font-family: var(--font-display); font-size: 16px;">
                        <?= htmlspecialchars($firstLabel) ?>
                    </span>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <div class="cng-inset-box d-flex flex-column gap-1 h-100">
                            <span class="cng-ride-meta">Per Seat (5/5)</span>
                            <span id="previewPerSeat" class="cng-fare-seat">৳<?= $firstSeat ?></span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="cng-inset-box d-flex flex-column gap-1 h-10