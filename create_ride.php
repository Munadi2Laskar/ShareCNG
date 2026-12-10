<?php
require_once __DIR__ . '/src/Ride.php';
require_once __DIR__ . '/includes/header.php';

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
        // Convert HTML datetime-local (YYYY-MM-DDTHH:MM) to MySQL DATETIME (YYYY-MM-DD HH:MM:SS)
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
?>

<div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="card-title mb-3 text-center">Post a New CNG Ride</h3>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form id="createRideForm" method="POST" action="create_ride.php" novalidate>
                    <?= Csrf::field() ?>
                    <div class="mb-3">
                        <label class="form-label">Select Route</label>
                        <select name="route_id" id="routeSelect" class="form-select" required>
                            <option value="">-- Choose a route --</option>
                            <?php foreach ($routes as$route): ?>
                                <option value="<?= (int) $route['id'] ?>">
                                    <?= htmlspecialchars($route['pickup_point'] . ' → ' .$route['dropoff_point']) ?>
                                    (Total ৳<?= htmlspecialchars($route['estimated_fare']) ?> / ~৳<?= (int) ceil($route['estimated_fare'] / 5) ?> per seat)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Departure Date & Time</label>
                        <input type="datetime-local" name="departure_time" id="departureInput" class="form-control" required>
                    </div>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="creator_joins" id="creatorJoins" checked>
                        <label class="form-check-label" for="creatorJoins">
                            Reserve 1 of the 5 seats for me automatically
                        </label>
                    </div>

                    <div id="rideClientError" class="text-danger small mb-2"></div>
                    <button type="submit" class="btn btn-success w-100">Post Ride</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('createRideForm').addEventListener('submit', function (e) {
    const route = document.getElementById('routeSelect').value;
    const dep = document.getElementById('departureInput').value;
    const err = document.getElementById('rideClientError');

    if (!route || !dep) {
        e.preventDefault();
        err.textContent = 'Please select both a route and a departure time.';
    } else {
        err.textContent = '';
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>