<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/src/Csrf.php';
require_once __DIR__ . '/src/Ride.php';
require_once __DIR__ . '/src/Driver.php';

$rideModel     = new Ride();
$driverModel   = new Driver();
$routes        = $rideModel->getAllRoutes();
$currentUserId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

// Fetch up to 3 upcoming active rides for the live homepage preview
$upcomingRides = $rideModel->getFilteredRides(null, 3, 0, $currentUserId);

// Fetch up to 3 available registered CNG drivers
$availableDrivers = $driverModel->getAvailableDrivers(3);

$defaultDep = date('Y-m-d\TH:i', strtotime('+1 hour'));

function formatHomeRideDate(string $datetime): string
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

<div class="d-flex flex-column gap-5">

    <!-- 1. Split Hero: Quick Route Search (Left) + 2x2 Visual Collage (Right) -->
    <section aria-label="Campus ride finder" class="row g-4 align-items-center pt-1">
        <!-- Left Column -->
        <div class="col-12 col-lg-6 d-flex flex-column gap-4">
            <div class="d-flex flex-column gap-2">
                <h1 class="cng-page-title" style="font-size: clamp(2rem, 3.6vw, 2.65rem); line-height: 1.12;">
                    Share a campus CNG, split the fare.
                </h1>
                <p class="cng-page-subtitle" style="font-size: 16px;">
                    Built for Metropolitan University students in Sylhet. Claim one of <?= Ride::MAX_SEATS ?> seats on a shared CNG auto-rickshaw and cut your daily commute cost.
                </p>
            </div>

            <!-- Quick Route Search Card -->
            <form method="GET" action="index.php" class="cng-card d-flex flex-column gap-3">
                <div class="d-flex flex-column gap-1">
                    <label for="heroRoute" class="fw-semibold small" style="color: var(--cng-text-muted);">
                        Select Campus Route
                    </label>
                    <select id="heroRoute" name="route_id" class="form-select cng-select">
                        <option value="">All Sylhet → MU Campus Routes</option>
                        <?php foreach ($routes as $rt): ?>
                            <?php
                                $rLabel = str_replace('Metropolitan University Campus', 'MU Campus', $rt['pickup_point'] . ' → ' . $rt['dropoff_point']);
                                $rSeat  = (int) round(((float) $rt['estimated_fare']) / Ride::MAX_SEATS);
                            ?>
                            <option value="<?= (int) $rt['id'] ?>">
                                <?= htmlspecialchars($rLabel) ?> (৳<?= $rSeat ?>/seat)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="d-flex flex-column gap-1">
                    <label for="heroTime" class="fw-semibold small" style="color: var(--cng-text-muted);">
                        Departure Window
                    </label>
                    <input id="heroTime" type="datetime-local" value="<?= htmlspecialchars($defaultDep) ?>" class="form-control cng-input cng-mono">
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 pt-1">
                    <button type="submit" class="btn-cng-primary px-4">
                        <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">search</span>
                        <span>Find Rides</span>
                    </button>

                    <a href="<?= $currentUserId ? 'create_ride.php' : 'login.php' ?>" class="btn-cng-secondary">
                        <span>Post a Ride</span>
                    </a>
                </div>
            </form>
        </div>

        <!-- Right Column: 2x2 Photo Collage -->
        <div class="col-12 col-lg-6">
            <div class="row g-3">
                <div class="col-6">
                    <div class="cng-card p-0 overflow-hidden" style="aspect-ratio: 1 / 1;">
                        <img src="assets/img/hero-1.jpg" alt="Green CNG auto-rickshaw in Sylhet" class="w-100 h-100" style="object-fit: cover;">
                    </div>
                </div>
                <div class="col-6">
                    <div class="cng-card p-0 overflow-hidden" style="aspect-ratio: 1 / 1;">
                        <img src="assets/img/hero-2.jpg" alt="Students commuting to Metropolitan University" class="w-100 h-100" style="object-fit: cover;">
                    </div>
                </div>
                <div class="col-6">
                    <div class="cng-card p-0 overflow-hidden" style="aspect-ratio: 1 / 1;">
                        <img src="assets/img/hero-3.jpg" alt="Tree-lined Sylhet campus road" class="w-100 h-100" style="object-fit: cover;">
                    </div>
                </div>
                <div class="col-6">
                    <div class="cng-card p-0 overflow-hidden" style="aspect-ratio: 1 / 1;">
                        <img src="assets/img/hero-4.jpg" alt="Campus pickup point for shared CNG rides" class="w-100 h-100" style="object-fit: cover;">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. 3-Column Feature Cards -->
    <section aria-labelledby="features-heading" class="d-flex flex-column gap-3">
        <div class="d-flex flex-column gap-1">
            <h2 id="features-heading" class="cng-section-title" style="font-size: 26px;">Built for the MU Sylhet commute</h2>
            <p class="cng-page-subtitle">Predictable fare splits, verified classmates, and zero last-minute seat mix-ups.</p>
        </div>

        <div class="row g-3 align-items-stretch">
            <div class="col-12 col-md-4">
                <article class="cng-card h-100 d-flex flex-column gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded"
                          style="width: 40px; height: 40px; background-color: var(--cng-secondary-container); color: var(--cng-on-secondary-container);">
                        <span class="material-symbols-outlined" style="font-size: 22px;" aria-hidden="true">payments</span>
                    </span>
                    <h3 class="cng-ride-title mt-1">5-Way Fare Split</h3>
                    <p class="cng-ride-meta" style="font-size: 14px;">
                        Pay ৳20–৳36 per seat instead of covering a ৳100–৳180 solo CNG ride between city points and Bateshwar.
                    </p>
                </article>
            </div>

            <div class="col-12 col-md-4">
                <article class="cng-card h-100 d-flex flex-column gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded"
                          style="width: 40px; height: 40px; background-color: var(--cng-secondary-container); color: var(--cng-on-secondary-container);">
                        <span class="material-symbols-outlined" style="font-size: 22px;" aria-hidden="true">verified_user</span>
                    </span>
                    <h3 class="cng-ride-title mt-1">MU Student Verified</h3>
                    <p class="cng-ride-meta" style="font-size: 14px;">
                        Every rider signs in with their Metropolitan University Student ID or Google account for trusted coordination.
                    </p>
                </article>
            </div>

            <div class="col-12 col-md-4">
                <article class="cng-card h-100 d-flex flex-column gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded"
                          style="width: 40px; height: 40px; background-color: var(--cng-secondary-container); color: var(--cng-on-secondary-container);">
                        <span class="material-symbols-outlined" style="font-size: 22px;" aria-hidden="true">event_seat</span>
                    </span>
                    <h3 class="cng-ride-title mt-1">Atomic 5-Seat Lock</h3>
                    <p class="cng-ride-meta" style="font-size: 14px;">
                        Transactional seat locking ensures two students never claim the 5th seat at the exact same instant.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <!-- 3. 2-Column "How ShareCNG Works" Visual Cards -->
    <section aria-labelledby="how-heading" class="d-flex flex-column gap-3">
        <div class="d-flex flex-column gap-1">
            <h2 id="how-heading" class="cng-section-title" style="font-size: 26px;">How ShareCNG works</h2>
            <p class="cng-page-subtitle">From posting your departure time to splitting the fare at the campus gate.</p>
        </div>

        <div class="row g-4 align-items-stretch">
            <div class="col-12 col-md-6">
                <article class="cng-card p-0 overflow-hidden h-100 d-flex flex-column">
                    <div style="aspect-ratio: 16 / 9; overflow: hidden;">
                        <img src="assets/img/how-1.jpg" alt="Route pin and departure time" class="w-100 h-100" style="object-fit: cover;">
                    </div>
                    <div class="p-4 d-flex flex-column justify-content-between gap-3 flex-grow-1">
                        <div class="d-flex flex-column gap-1">
                            <h3 class="cng-ride-title">1. Post a route and departure time</h3>
                            <p class="cng-ride-meta" style="font-size: 14px;">
                                Pick your Sylhet pickup point and departure time, and reserve seat #1 for yourself in one click.
                            </p>
                        </div>
                        <div>
                            <a href="<?= $currentUserId ? 'create_ride.php' : 'login.php' ?>" class="d-inline-flex align-items-center gap-1 fw-semibold text-decoration-none">
                                <span>Post a Ride</span>
                                <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </article>
            </div>

            <div class="col-12 col-md-6">
                <article class="cng-card p-0 overflow-hidden h-100 d-flex flex-column">
                    <div style="aspect-ratio: 16 / 9; overflow: hidden;">
                        <img src="assets/img/how-2.jpg" alt="Five seat CNG fare split" class="w-100 h-100" style="object-fit: cover;">
                    </div>
                    <div class="p-4 d-flex flex-column justify-content-between gap-3 flex-grow-1">
                        <div class="d-flex flex-column gap-1">
                            <h3 class="cng-ride-title">2. Claim an open seat and split the fare</h3>
                            <p class="cng-ride-meta" style="font-size: 14px;">
                                Browse live rides on the board, tap Join Ride to lock your seat, and meet your group at the pickup point.
                            </p>
                        </div>
                        <div>
                            <a href="index.php" class="d-inline-flex align-items-center gap-1 fw-semibold text-decoration-none">
                                <span>Browse Ride Board</span>
                                <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <!-- 4. Live Upcoming Rides Preview -->
    <section aria-labelledby="upcoming-heading" class="d-flex flex-column gap-3">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-2">
            <div class="d-flex flex-column gap-1">
                <h2 id="upcoming-heading" class="cng-section-title" style="font-size: 26px;">Upcoming campus rides</h2>
                <p class="cng-page-subtitle">Live seats departing soon from Sylhet city points.</p>
            </div>
            <a href="index.php" class="d-inline-flex align-items-center gap-1 fw-semibold text-decoration-none">
                <span>View all rides</span>
                <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">arrow_forward</span>
            </a>
        </div>

        <?php if (empty($upcomingRides)): ?>
            <div class="cng-card">
                <p class="cng-page-subtitle mb-0">No active rides posted yet. <a href="<?= $currentUserId ? 'create_ride.php' : 'login.php' ?>">Post the first campus ride</a>.</p>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($upcomingRides as $ride): ?>
                    <?php
                        $rideId        = (int) $ride['id'];
                        $booked        = (int) $ride['booked_seats'];
                        $maxSeats      = Ride::MAX_SEATS;
                        $alreadyJoined = !empty($ride['already_joined']);
                        $isFull        = ($ride['status'] === 'Full' || $booked >= $maxSeats);

                        $totalFare      = (float) $ride['estimated_fare'];
                        $perSeat        = (int) round($totalFare / $maxSeats);
                        $departure      = formatHomeRideDate($ride['departure_time']);
                        $displayPickup  = str_replace('Metropolitan University Campus', 'MU Campus', $ride['pickup_point']);
                        $displayDropoff = str_replace('Metropolitan University Campus', 'MU Campus', $ride['dropoff_point']);
                    ?>
                    <article class="cng-ride-row <?= $isFull ? 'is-muted' : '' ?>" id="home-ride-<?= $rideId ?>">
                        <div class="row g-3 align-items-center">
                            <div class="col-12 col-md-5 d-flex flex-column gap-1">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <h3 class="cng-ride-title"><?= htmlspecialchars($displayPickup) ?> → <?= htmlspecialchars($displayDropoff) ?></h3>
                                    <?php if ($isFull): ?>
                                        <span class="cng-badge-full ride-status-badge" role="status">Full</span>
                                    <?php else: ?>
                                        <span class="cng-badge-open ride-status-badge" role="status">Open</span>
                                    <?php endif; ?>
                                </div>
                                <p class="cng-ride-meta d-flex flex-wrap align-items-center gap-2">
                                    <span class="cng-mono"><?= htmlspecialchars($departure) ?></span>
                                    <span>·</span>
                                    <span>Posted by <?= htmlspecialchars($ride['creator_name']) ?></span>
                                </p>
                            </div>

                            <div class="col-6 col-md-3 d-flex flex-column gap-1">
                                <span class="cng-fare-seat <?= $isFull ? 'is-muted' : '' ?>">৳<?= $perSeat ?> / seat</span>
                                <span class="cng-fare-total">৳<?= number_format($totalFare, 0) ?> est. total</span>
                            </div>

                            <div class="col-6 col-md-2 d-flex flex-column gap-1">
                                <div class="cng-seat-dots" aria-label="<?= $booked ?> of <?= $maxSeats ?> seats filled">
                                    <?php for ($i = 1; $i <= $maxSeats; $i++): ?>
                                        <span class="cng-seat-dot <?= $i <= $booked ? 'is-filled' : '' ?>"></span>
                                    <?php endfor; ?>
                                </div>
                                <span class="cng-mono small seat-count-text" style="color: var(--cng-text-muted);"><?= $booked ?> / <?= $maxSeats ?> seats</span>
                            </div>

                            <div class="col-12 col-md-2 d-flex justify-content-md-end align-items-center ride-action-cell">
                                <?php if (!$currentUserId): ?>
                                    <a href="login.php" class="btn-cng-secondary w-100 w-md-auto">Log in to Join</a>
                                <?php elseif ($alreadyJoined): ?>
                                    <span class="cng-badge-joined w-100 w-md-auto">
                                        <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">check_circle</span>
                                        <span>Joined</span>
                                    </span>
                                <?php elseif ($isFull): ?>
                                    <button type="button" class="btn-cng-disabled w-100 w-md-auto" disabled>Full</button>
                                <?php else: ?>
                                    <button type="button" class="btn-cng-primary w-100 w-md-auto home-join-btn" data-ride-id="<?= $rideId ?>">Join Ride</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- 5. Registered Campus CNG Drivers Strip -->
    <section aria-labelledby="drivers-heading" class="d-flex flex-column gap-3">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-2">
            <div class="d-flex flex-column gap-1">
                <h2 id="drivers-heading" class="cng-section-title" style="font-size: 26px;">Registered Campus CNG Drivers</h2>
                <p class="cng-page-subtitle">On-duty Sylhet CNG drivers registered for Metropolitan University routes.</p>
            </div>
            <a href="<?= isset($_SESSION['driver_id']) ? 'driver_dashboard.php' : 'driver_auth.php' ?>" class="d-inline-flex align-items-center gap-1 fw-semibold text-decoration-none">
                <span><?= isset($_SESSION['driver_id']) ? 'Open Driver Dispatch' : 'Register as a CNG Driver' ?></span>
                <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">arrow_forward</span>
            </a>
        </div>

        <?php if (empty($availableDrivers)): ?>
            <div class="cng-card d-flex flex-wrap align-items-center justify-content-between gap-3">
                <p class="cng-page-subtitle mb-0">Own or drive a CNG auto-rickshaw in Sylhet? Register your vehicle to accept campus group rides.</p>
                <a href="driver_auth.php" class="btn-cng-secondary">Join Driver Portal</a>
            </div>
        <?php else: ?>
            <div class="row g-3 align-items-stretch">
                <?php foreach ($availableDrivers as $drv): ?>
                    <div class="col-12 col-md-4">
                        <article class="cng-card h-100 d-flex flex-column justify-content-between gap-3">
                            <div class="d-flex flex-column gap-2">
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <span class="cng-badge-open">On Duty</span>
                                    <span class="cng-mono fw-semibold small" style="color: var(--cng-fare-accent);">
                                        <?= htmlspecialchars($drv['vehicle_number']) ?>
                                    </span>
                                </div>
                                <h3 class="cng-ride-title mb-0"><?= htmlspecialchars($drv['name']) ?></h3>
                                <p class="cng-ride-meta mb-0 d-flex align-items-center gap-1">
                                    <span class="material-symbols-outlined" style="font-size: 16px;" aria-hidden="true">location_on</span>
                                    <span><?= htmlspecialchars($drv['stand_area']) ?></span>
                                </p>
                            </div>

                            <div class="cng-inset-box d-flex align-items-center justify-content-between py-2 px-3">
                                <span class="cng-ride-meta">Direct Contact</span>
                                <a href="tel:<?= htmlspecialchars($drv['phone']) ?>" class="cng-mono fw-semibold text-decoration-none" style="font-size: 13px;">
                                    <?= htmlspecialchars($drv['phone']) ?>
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- 6. Multi-Column Campus Footer -->
    <footer class="cng-card mt-2">
        <div class="row g-4">
            <div class="col-12 col-sm-6 col-md-4 d-flex flex-column gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="cng-brand-icon" style="width: 32px; height: 32px;">
                        <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">electric_rickshaw</span>
                    </span>
                    <span class="cng-ride-title">ShareCNG</span>
                </div>
                <p class="cng-ride-meta">
                    Campus CNG auto-rickshaw ride-sharing for Metropolitan University students in Sylhet.
                </p>
            </div>

            <div class="col-6 col-md-3 d-flex flex-column gap-1">
                <h3 class="fw-semibold small mb-1">Popular Routes</h3>
                <a href="index.php" class="cng-ride-meta text-decoration-none">Ambarkhana → MU Campus</a>
                <a href="index.php" class="cng-ride-meta text-decoration-none">Zindabazar → MU Campus</a>
                <a href="index.php" class="cng-ride-meta text-decoration-none">Subhanighat → MU Campus</a>
            </div>

            <div class="col-6 col-md-3 d-flex flex-column gap-1">
                <h3 class="fw-semibold small mb-1">App Pages</h3>
                <a href="index.php" class="cng-ride-meta text-decoration-none">Ride Board</a>
                <a href="<?= $currentUserId ? 'create_ride.php' : 'login.php' ?>" class="cng-ride-meta text-decoration-none">Post a Ride</a>
                <a href="<?= $currentUserId ? 'my_rides.php' : 'login.php' ?>" class="cng-ride-meta text-decoration-none">My Rides &amp; CSV Export</a>
                <a href="<?= isset($_SESSION['driver_id']) ? 'driver_dashboard.php' : 'driver_auth.php' ?>" class="cng-ride-meta text-decoration-none">CNG Driver Portal</a>
            </div>

            <div class="col-12 col-md-2 d-flex flex-column gap-1">
                <h3 class="fw-semibold small mb-1">Campus Details</h3>
                <span class="cng-ride-meta">Bateshwar, Sylhet-3104</span>
                <span class="cng-ride-meta">Max <?= Ride::MAX_SEATS ?> passengers / CNG</span>
            </div>
        </div>
    </footer>

</div>

<script>
(function () {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

    document.querySelectorAll('.home-join-btn').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const rideId = btn.getAttribute('data-ride-id');
            const row    = document.getElementById('home-ride-' + rideId);
            btn.disabled = true;
            btn.textContent = 'Joining...';

            try {
                const body = new URLSearchParams({ ride_id: rideId, csrf_token: csrfToken });
                const resp = await fetch('api/join_ride.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                });
                const data = await resp.json();

                if (data.success) {
                    const dots = row.querySelectorAll('.cng-seat-dot');
                    dots.forEach(function (dot, idx) {
                        dot.classList.toggle('is-filled', idx < data.booked_seats);
                    });
                    const countEl = row.querySelector('.seat-count-text');
                    if (countEl) countEl.textContent = data.booked_seats + ' / ' + data.max_seats + ' seats';

                    if (data.status === 'Full') {
                        const badge = row.querySelector('.ride-status-badge');
                        if (badge) {
                            badge.className = 'cng-badge-full ride-status-badge';
                            badge.textContent = 'Full';
                        }
                    }

                    btn.parentElement.innerHTML = '<span class="cng-badge-joined w-100 w-md-auto"><span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">check_circle</span><span>Joined</span></span>';
                    if (typeof showCngToast === 'function') showCngToast(data.message, 'success');
                } else {
                    btn.disabled = false;
                    btn.textContent = 'Join Ride';
                    if (typeof showCngToast === 'function') showCngToast(data.message || 'Could not join ride.', 'error');
                }
            } catch (err) {
                btn.disabled = false;
                btn.textContent = 'Join Ride';
                if (typeof showCngToast === 'function') showCngToast('Network error while joining ride.', 'error');
            }
        });
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>