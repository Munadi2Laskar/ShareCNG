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
    } elseif ($action === 'flush_canceled') {
        $res = $rideModel->flushCanceledRides($userId);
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

$hasCanceledCreated = false;
foreach ($createdRides as $cr) {
    if ($cr['status'] === 'Canceled') {
        $hasCanceledCreated = true;
        break;
    }
}

function formatMyRideDate(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $dayStr  = date('Y-m-d', $ts);
    $today   = date('Y-m-d');
    $tom     = date('Y-m-d', strtotime('+1 day'));
    $yest    = date('Y-m-d', strtotime('-1 day'));
    $timeStr = date('h:i A', $ts);

    if ($dayStr === $today) {
        return 'Today · ' . $timeStr;
    }
    if ($dayStr === $tom) {
        return 'Tomorrow · ' . $timeStr;
    }
    if ($dayStr === $yest) {
        return 'Yesterday · ' . $timeStr;
    }
    return date('D, M j · h:i A', $ts);
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column gap-4">

    <!-- Page Header + Export CSV Action -->
    <section class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
        <div class="d-flex flex-column gap-1" style="max-width: 640px;">
            <h1 class="cng-page-title">My Rides</h1>
            <p class="cng-page-subtitle">Manage CNG seats you have joined, cancel rides you posted, or download your ride history.</p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <a href="export_rides.php" class="btn-cng-secondary">
                <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">download</span>
                <span>Export CSV</span>
            </a>
        </div>
    </section>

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

    <!-- Section 1: Rides I Joined -->
    <section aria-labelledby="joined-heading" class="d-flex flex-column gap-3">
        <div class="d-flex align-items-center gap-2">
            <h2 id="joined-heading" class="cng-section-title">Rides I Joined</h2>
            <span class="cng-badge-count cng-mono" role="status"><?= count($joinedRides) ?></span>
        </div>

        <?php if (empty($joinedRides)): ?>
            <div class="cng-card">
                <p class="cng-page-subtitle">You haven't joined any rides yet. <a href="index.php">Browse open rides</a>.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($joinedRides as $ride): ?>
                    <?php
                        $booked     = (int) $ride['booked_seats'];
                        $maxSeats   = Ride::MAX_SEATS;
                        $isCanceled = $ride['status'] === 'Canceled';
                        $isFull     = !$isCanceled && ($ride['status'] === 'Full' || $booked >= $maxSeats);
                        $isMutedRow = $isCanceled || $isFull;

                        $totalFare  = (float) $ride['estimated_fare'];
                        $perSeat    = (int) round($totalFare / $maxSeats);
                        $departure  = formatMyRideDate($ride['departure_time']);
                        $displayPickup  = str_replace('Metropolitan University Campus', 'MU Campus', $ride['pickup_point']);
                        $displayDropoff = str_replace('Metropolitan University Campus', 'MU Campus', $ride['dropoff_point']);
                    ?>
                    <article class="cng-ride-row <?= $isMutedRow ? 'is-muted' : '' ?>">
                        <div class="row g-3 align-items-center">
                            <!-- Cols 1-5 -->
                            <div class="col-12 col-md-5 d-flex flex-column gap-1">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <h3 class="cng-ride-title"><?= htmlspecialchars($displayPickup) ?> → <?= htmlspecialchars($displayDropoff) ?></h3>
                                    <?php if ($isCanceled): ?>
                                        <span class="cng-badge-canceled" role="status">Canceled</span>
                                    <?php elseif ($isFull): ?>
                                        <span class="cng-badge-full" role="status">Full</span>
                                    <?php else: ?>
                                        <span class="cng-badge-open" role="status">Open</span>
                                    <?php endif; ?>
                                </div>
                                <p class="cng-ride-meta d-flex flex-wrap align-items-center gap-2">
                                    <span class="cng-mono"><?= htmlspecialchars($departure) ?></span>
                                    <span>·</span>
                                    <span>Posted by <?= htmlspecialchars($ride['creator_name']) ?><?= !empty($ride['creator_phone']) ? ' (' . htmlspecialchars($ride['creator_phone']) . ')' : '' ?></span>
                                </p>
                            </div>

                            <!-- Cols 6-8 -->
                            <div class="col-6 col-md-3 d-flex flex-column gap-1">
                                <span class="cng-fare-seat <?= $isMutedRow ? 'is-muted' : '' ?>">৳<?= $perSeat ?> / seat</span>
                                <span class="cng-fare-total">৳<?= number_format($totalFare, 0) ?> est. total</span>
                            </div>

                            <!-- Cols 9-10 -->
                            <div class="col-6 col-md-2 d-flex flex-column gap-1">
                                <div class="cng-seat-dots" aria-label="<?= $booked ?> of <?= $maxSeats ?> seats filled">
                                    <?php for ($i = 1; $i <= $maxSeats; $i++): ?>
                                        <span class="cng-seat-dot <?= (!$isCanceled && $i <= $booked) ? 'is-filled' : '' ?>"></span>
                                    <?php endfor; ?>
                                </div>
                                <span class="cng-mono small" style="color: var(--cng-text-muted);"><?= $booked ?> / <?= $maxSeats ?> seats</span>
                            </div>

                            <!-- Cols 11-12 -->
                            <div class="col-12 col-md-2 d-flex justify-content-md-end align-items-center">
                                <?php if (!$isCanceled): ?>
                                    <form method="POST" action="my_rides.php" class="w-100 w-md-auto" onsubmit="return confirm('Leave this ride?');">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="leave">
                                        <input type="hidden" name="ride_id" value="<?= (int) $ride['id'] ?>">
                                        <button type="submit" class="btn-cng-secondary is-leave w-100 w-md-auto">Leave Seat</button>
                                    </form>
                                <?php else: ?>
                                    <span class="cng-ride-meta fw-semibold">Canceled</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Section 2: Rides I Posted -->
    <section aria-labelledby="posted-heading" class="d-flex flex-column gap-3">
        <div class="d-flex align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2">
                <h2 id="posted-heading" class="cng-section-title">Rides I Posted</h2>
                <span class="cng-badge-count cng-mono" role="status"><?= count($createdRides) ?></span>
            </div>

            <?php if ($hasCanceledCreated): ?>
                <form method="POST" action="my_rides.php" onsubmit="return confirm('Permanently remove all your canceled rides?');">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="flush_canceled">
                    <button type="submit" class="btn-cng-secondary is-leave">
                        <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">delete_sweep</span>
                        <span>Clear Canceled</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (empty($createdRides)): ?>
            <div class="cng-card">
                <p class="cng-page-subtitle">You haven't posted any rides yet. <a href="create_ride.php">Post a ride</a>.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($createdRides as $ride): ?>
                    <?php
                        $booked     = (int) $ride['booked_seats'];
                        $maxSeats   = Ride::MAX_SEATS;
                        $isCanceled = $ride['status'] === 'Canceled';
                        $isFull     = !$isCanceled && ($ride['status'] === 'Full' || $booked >= $maxSeats);
                        $isMutedRow = $isCanceled || $isFull;

                        $totalFare  = (float) $ride['estimated_fare'];
                        $perSeat    = (int) round($totalFare / $maxSeats);
                        $departure  = formatMyRideDate($ride['departure_time']);
                        $displayPickup  = str_replace('Metropolitan University Campus', 'MU Campus', $ride['pickup_point']);
                        $displayDropoff = str_replace('Metropolitan University Campus', 'MU Campus', $ride['dropoff_point']);
                    ?>
                    <article class="cng-ride-row <?= $isMutedRow ? 'is-muted' : '' ?>">
                        <div class="row g-3 align-items-center">
                            <!-- Cols 1-5 -->
                            <div class="col-12 col-md-5 d-flex flex-column gap-1">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <h3 class="cng-ride-title"><?= htmlspecialchars($displayPickup) ?> → <?= htmlspecialchars($displayDropoff) ?></h3>
                                    <?php if ($isCanceled): ?>
                                        <span class="cng-badge-canceled" role="status">Canceled</span>
                                    <?php elseif ($isFull): ?>
                                        <span class="cng-badge-full" role="status">Full</span>
                                    <?php else: ?>
                                        <span class="cng-badge-open" role="status">Open</span>
                                    <?php endif; ?>
                                </div>
                                <p class="cng-ride-meta d-flex flex-wrap align-items-center gap-2">
                                    <span class="cng-mono"><?= htmlspecialchars($departure) ?></span>
                                    <span>·</span>
                                    <span>Created by you</span>
                                </p>
                            </div>

                            <!-- Cols 6-8 -->
                            <div class="col-6 col-md-3 d-flex flex-column gap-1">
                                <span class="cng-fare-seat <?= $isMutedRow ? 'is-muted' : '' ?>">৳<?= $perSeat ?> / seat</span>
                                <span class="cng-fare-total">৳<?= number_format($totalFare, 0) ?> est. total</span>
                            </div>

                            <!-- Cols 9-10 -->
                            <div class="col-6 col-md-2 d-flex flex-column gap-1">
                                <div class="cng-seat-dots" aria-label="<?= $booked ?> of <?= $maxSeats ?> seats filled">
                                    <?php for ($i = 1; $i <= $maxSeats; $i++): ?>
                                        <span class="cng-seat-dot <?= (!$isCanceled && $i <= $booked) ? 'is-filled' : '' ?>"></span>
                                    <?php endfor; ?>
                                </div>
                                <span class="cng-mono small" style="color: var(--cng-text-muted);"><?= $booked ?> / <?= $maxSeats ?> seats</span>
                            </div>

                            <!-- Cols 11-12 -->
                            <div class="col-12 col-md-2 d-flex justify-content-md-end align-items-center">
                                <?php if (!$isCanceled): ?>
                                    <form method="POST" action="my_rides.php" class="w-100 w-md-auto" onsubmit="return confirm('Cancel this ride for all passengers?');">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="ride_id" value="<?= (int) $ride['id'] ?>">
                                        <button type="submit" class="btn-cng-danger w-100 w-md-auto">Cancel Ride</button>
                                    </form>
                                <?php else: ?>
                                    <span class="cng-ride-meta fw-semibold">Canceled</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>