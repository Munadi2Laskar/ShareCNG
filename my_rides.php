<?php
require_once __DIR__ . '/src/Ride.php';
require_once __DIR__ . '/includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId    = (int) $_SESSION['user_id'];
$rideModel = new Ride();
$message   = '';
$error     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $rideId = (int) ($_POST['ride_id'] ?? 0);

    if (!Csrf::validate($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid or expired security token. Please refresh and try again.';
    } elseif ($rideId > 0 && $action === 'leave') {
        $res = $rideModel->leaveRide($rideId, $userId);
        if ($res['success']) {
            $message = $res['message'];
        } else {
            $error = $res['message'];
        }
    } elseif ($rideId > 0 && $action === 'cancel') {
        $res = $rideModel->cancelRide($rideId, $userId);
        if ($res['success']) {
            $message = $res['message'];
        } else {
            $error = $res['message'];
        }
    }
}

$userRides    = $rideModel->getUserRides($userId);
$createdRides = $userRides['created'];
$joinedRides  = $userRides['joined'];
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 text-success mb-0">My Rides</h1>
    <div class="d-flex gap-2">
        <a href="export_rides.php" class="btn btn-outline-success btn-sm">Export CSV</a>
        <a href="create_ride.php" class="btn btn-success btn-sm">+ Post a Ride</a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="p-4 bg-body border rounded shadow-sm mb-4">
    <h2 class="h5 mb-3">Rides I Joined (<?= count($joinedRides) ?>)</h2>
    <?php if (empty($joinedRides)): ?>
        <p class="text-muted mb-0">You haven't joined any rides yet. <a href="index.php">Browse open rides</a>.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Route</th>
                        <th>Departure</th>
                        <th>Fare</th>
                        <th>Posted By</th>
                        <th>Seats</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($joinedRides as $ride): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($ride['pickup_point']) ?> → <?= htmlspecialchars($ride['dropoff_point']) ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars(date('D, M j — g:i A', strtotime($ride['departure_time']))) ?></td>
                        <td class="text-nowrap">৳ <?= number_format((float) $ride['estimated_fare'], 2) ?></td>
                        <td>
                            <?= htmlspecialchars($ride['creator_name']) ?>
                            <div class="small text-muted"><?= htmlspecialchars($ride['creator_phone']) ?></div>
                        </td>
                        <td class="text-nowrap"><?= (int) $ride['booked_seats'] ?> / <?= Ride::MAX_SEATS ?></td>
                        <td>
                            <?php if ($ride['status'] === 'Canceled'): ?>
                                <span class="badge bg-secondary">Canceled</span>
                            <?php elseif ($ride['status'] === 'Full'): ?>
                                <span class="badge bg-danger">Full</span>
                            <?php else: ?>
                                <span class="badge bg-success">Open</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($ride['status'] !== 'Canceled'): ?>
                                <form method="POST" action="my_rides.php" class="d-inline" onsubmit="return confirm('Leave this ride?');">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="action" value="leave">
                                    <input type="hidden" name="ride_id" value="<?= (int) $ride['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Leave</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="p-4 bg-body border rounded shadow-sm">
    <h2 class="h5 mb-3">Rides I Posted (<?= count($createdRides) ?>)</h2>
    <?php if (empty($createdRides)): ?>
        <p class="text-muted mb-0">You haven't posted any rides yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Route</th>
                        <th>Departure</th>
                        <th>Fare</th>
                        <th>Seats</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($createdRides as $ride): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($ride['pickup_point']) ?> → <?= htmlspecialchars($ride['dropoff_point']) ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars(date('D, M j — g:i A', strtotime($ride['departure_time']))) ?></td>
                        <td class="text-nowrap">৳ <?= number_format((float) $ride['estimated_fare'], 2) ?></td>
                        <td class="text-nowrap"><?= (int) $ride['booked_seats'] ?> / <?= Ride::MAX_SEATS ?></td>
                        <td>
                            <?php if ($ride['status'] === 'Canceled'): ?>
                                <span class="badge bg-secondary">Canceled</span>
                            <?php elseif ($ride['status'] === 'Full'): ?>
                                <span class="badge bg-danger">Full</span>
                            <?php else: ?>
                                <span class="badge bg-success">Open</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($ride['status'] !== 'Canceled'): ?>
                                <form method="POST" action="my_rides.php" class="d-inline" onsubmit="return confirm('Cancel this ride for all passengers?');">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="ride_id" value="<?= (int) $ride['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">Cancel Ride</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>