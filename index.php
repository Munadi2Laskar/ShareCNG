<?php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/src/Ride.php';

$rideModel     = new Ride();
$currentUserId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;

// --- Read filters from the URL ---
$routeId = isset($_GET['route_id']) && $_GET['route_id'] !== ''
    ? (int) $_GET['route_id']
    : null;

$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

// --- Load data ---
$routes     = $rideModel->getAllRoutes();
$totalRides = $rideModel->countFilteredRides($routeId);
$totalPages = max(1, (int) ceil($totalRides / $perPage));
$rides      = $rideModel->getFilteredRides($routeId, $perPage, $offset, $currentUserId);

/**
 * Format departure timestamp cleanly (Today · 08:30 AM / Tomorrow · 09:00 AM / Thu, Dec 24 · 01:50 PM)
 */
function formatRideDeparture(string $datetime): string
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
?>

<div class="d-flex flex-column gap-4">

    <!-- Header Strip -->
    <section class="d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-3">
        <div class="d-flex flex-column gap-1" style="max-width: 640px;">
            <h1 class="cng-page-title">Campus CNG Ride Board</h1>
            <p class="cng-page-subtitle">Post a route, split the total fare, and claim one of 5 seats on a campus CNG auto-rickshaw.</p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <?php if ($currentUserId !== null): ?>
                <a href="create_ride.php" class="btn-cng-primary">
                    <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">add_circle</span>
                    <span>Post a Ride</span>
                </a>
            <?php else: ?>
                <a href="login.php" class="btn-cng-primary">
                    <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">login</span>
                    <span>Log in to Post</span>
                </a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Route Filter Chips (?route_id=) -->
    <section aria-label="Filter by route" class="d-flex flex-wrap align-items-center gap-2">
        <a href="index.php" class="cng-chip <?= $routeId === null ? 'active' : '' ?>">All Routes</a>
        <?php foreach ($routes as $route): ?>
            <?php
                $rId = (int) $route['id'];
                $isActiveChip = ($routeId === $rId);
                $shortPickup  = str_replace('Metropolitan University Campus', 'MU', $route['pickup_point']);
                $shortDropoff = str_replace('Metropolitan University Campus', 'MU', $route['dropoff_point']);
            ?>
            <a href="index.php?route_id=<?= $rId ?>" class="cng-chip <?= $isActiveChip ? 'active' : '' ?>">
                <?= htmlspecialchars($shortPickup) ?> → <?= htmlspecialchars($shortDropoff) ?>
            </a>
        <?php endforeach; ?>
    </section>

    <!-- Compact Transit Board: Full-Width 12-Col Ride Rows -->
    <section aria-label="Available CNG rides" class="d-flex flex-column gap-3">
        <?php if (empty($rides)): ?>
            <div class="cng-card text-center py-5">
                <span class="material-symbols-outlined mb-2" style="font-size: 36px; color: var(--cng-text-muted);" aria-hidden="true">electric_rickshaw</span>
                <h2 class="cng-ride-title mb-1">No CNG rides found<?= $routeId !== null ? ' for this route' : '' ?></h2>
                <p class="cng-page-subtitle mb-3">Be the first to schedule a shared ride for fellow students.</p>
                <?php if ($currentUserId !== null): ?>
                    <a href="create_ride.php" class="btn-cng-primary">
                        <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">add_circle</span>
                        <span>Post a Ride</span>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn-cng-primary">Log in to Post a Ride</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($rides as $ride): ?>
                <?php
                    $booked     = (int) $ride['booked_seats'];
                    $maxSeats   = Ride::MAX_SEATS;
                    $isCanceled = $ride['status'] === 'Canceled';
                    $isFull     = !$isCanceled && ($ride['status'] === 'Full' || $booked >= $maxSeats);
                    $isJoined   = !empty($ride['already_joined']);
                    $isMutedRow = $isCanceled || $isFull;

                    $totalFare  = (float) $ride['estimated_fare'];
                    $perSeat    = (int) round($totalFare / $maxSeats);
                    $departure  = formatRideDeparture($ride['departure_time']);
                    $displayPickup  = str_replace('Metropolitan University Campus', 'MU Campus', $ride['pickup_point']);
                    $displayDropoff = str_replace('Metropolitan University Campus', 'MU Campus', $ride['dropoff_point']);
                ?>
                <article class="cng-ride-row <?= $isMutedRow ? 'is-muted' : '' ?>" data-ride-card="<?= (int) $ride['id'] ?>">
                    <div class="row g-3 align-items-center">
                        <!-- Cols 1-5: Route, Status Badge & Poster Meta -->
                        <div class="col-12 col-md-5 d-flex flex-column gap-1">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <h2 class="cng-ride-title"><?= htmlspecialchars($displayPickup) ?> → <?= htmlspecialchars($displayDropoff) ?></h2>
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
                                <span>Posted by <?= htmlspecialchars($ride['creator_name']) ?></span>
                            </p>
                        </div>

                        <!-- Cols 6-8: Fare Split Callout -->
                        <div class="col-6 col-md-3 d-flex flex-column gap-1">
                            <span class="cng-fare-seat <?= $isMutedRow ? 'is-muted' : '' ?>">৳<?= $perSeat ?> / seat</span>
                            <span class="cng-fare-total">৳<?= number_format($totalFare, 0) ?> est. total</span>
                        </div>

                        <!-- Cols 9-10: 5-Dot Seat Indicator -->
                        <div class="col-6 col-md-2 d-flex flex-column gap-1">
                            <div class="cng-seat-dots" aria-label="<?= $booked ?> of <?= $maxSeats ?> seats filled">
                                <?php for ($i = 1; $i <= $maxSeats; $i++): ?>
                                    <?php
                                        $dotClass = 'cng-seat-dot';
                                        if ($isCanceled) {
                                            $dotClass .= ' is-canceled';
                                        } elseif ($i <= $booked) {
                                            $dotClass .= ' is-filled';
                                        }
                                    ?>
                                    <span class="<?= $dotClass ?>"></span>
                                <?php endfor; ?>
                            </div>
                            <span class="cng-mono small js-seat-count" style="color: var(--cng-text-muted);"><?= $booked ?> / <?= $maxSeats ?> seats</span>
                        </div>

                        <!-- Cols 11-12: Action Slot -->
                        <div class="col-12 col-md-2 d-flex justify-content-md-end align-items-center js-action-slot">
                            <?php if ($isCanceled): ?>
                                <button type="button" disabled class="btn-cng-disabled w-100 w-md-auto">Unavailable</button>
                            <?php elseif ($isJoined): ?>
                                <span class="cng-joined-pill w-100 w-md-auto">
                                    <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">check_circle</span>
                                    <span>Joined</span>
                                </span>
                            <?php elseif ($isFull): ?>
                                <button type="button" disabled class="btn-cng-disabled w-100 w-md-auto">Full (5/5)</button>
                            <?php elseif ($currentUserId === null): ?>
                                <a href="login.php" class="btn-cng-secondary w-100 w-md-auto">Log in to join</a>
                            <?php else: ?>
                                <button
                                    type="button"
                                    class="btn-cng-primary w-100 w-md-auto js-join-ride"
                                    data-ride-id="<?= (int) $ride['id'] ?>"
                                >Join Ride</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <!-- Pagination Footer (?page=) -->
    <?php if (!empty($rides)): ?>
        <footer class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-3 pt-1">
            <p class="cng-ride-meta cng-mono">
                Showing <?= count($rides) ?> <?= count($rides) === 1 ? 'ride' : 'rides' ?> · Page <?= $page ?> of <?= $totalPages ?>
            </p>

            <?php if ($totalPages > 1): ?>
                <nav aria-label="Pagination" class="d-flex align-items-center gap-1">
                    <?php
                        $prevQs = $_GET;
                        $prevQs['page'] = max(1, $page - 1);
                        $prevUrl = '?' . http_build_query($prevQs);
                    ?>
                    <a href="<?= htmlspecialchars($prevUrl) ?>" class="cng-page-btn <?= $page <= 1 ? 'disabled' : '' ?>">Previous</a>

                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php
                            $qs = $_GET;
                            $qs['page'] = $p;
                            $url = '?' . http_build_query($qs);
                        ?>
                        <a href="<?= htmlspecialchars($url) ?>" class="cng-page-btn cng-mono <?= $p === $page ? 'active' : '' ?>" <?= $p === $page ? 'aria-current="page"' : '' ?>>
                            <?= $p ?>
                        </a>
                    <?php endfor; ?>

                    <?php
                        $nextQs = $_GET;
                        $nextQs['page'] = min($totalPages, $page + 1);
                        $nextUrl = '?' . http_build_query($nextQs);
                    ?>
                    <a href="<?= htmlspecialchars($nextUrl) ?>" class="cng-page-btn <?= $page >= $totalPages ? 'disabled' : '' ?>">Next</a>
                </nav>
            <?php endif; ?>
        </footer>
    <?php endif; ?>

</div>

<script>
document.querySelectorAll('.js-join-ride').forEach(function (btn) {
    btn.addEventListener('click', async function () {
        const rideId = parseInt(btn.dataset.rideId, 10);
        if (!rideId) return;

        btn.disabled = true;
        const originalText = btn.textContent;
        btn.textContent = 'Joining...';

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        try {
            const res = await fetch('api/join_ride.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ ride_id: rideId })
            });

            let data = null;
            try { data = await res.json(); } catch (_) { /* ignore */ }

            if (data && data.success) {
                const card = btn.closest('[data-ride-card]');
                if (card) {
                    const newSeats = parseInt(data.booked_seats, 10) || 1;
                    const dots = card.querySelectorAll('.cng-seat-dot');
                    dots.forEach((dot, idx) => {
                        if (idx < newSeats) dot.classList.add('is-filled');
                    });
                    const seatLabel = card.querySelector('.js-seat-count');
                    if (seatLabel) {
                        seatLabel.textContent = `${newSeats} / <?= Ride::MAX_SEATS ?> seats`;
                    }
                    if (data.status === 'Full') {
                        const badge = card.querySelector('.cng-badge-open');
                        if (badge) {
                            badge.className = 'cng-badge-full';
                            badge.textContent = 'Full';
                        }
                    }
                    const slot = card.querySelector('.js-action-slot');
                    if (slot) {
                        slot.innerHTML = `
                            <span class="cng-joined-pill w-100 w-md-auto">
                                <span class="material-symbols-outlined" style="font-size: 18px;" aria-hidden="true">check_circle</span>
                                <span>Joined</span>
                            </span>
                        `;
                    }
                }
                if (window.showCngToast) {
                    window.showCngToast(data.message || 'Seat reserved!');
                }
            } else {
                const msg = (data && data.message) ? data.message : 'Could not join ride.';
                if (window.showCngToast) {
                    window.showCngToast(msg, true);
                } else {
                    alert(msg);
                }
                btn.disabled = false;
                btn.textContent = originalText;
            }
        } catch (err) {
            if (window.showCngToast) {
                window.showCngToast('Network error. Please try again.', true);
            } else {
                alert('Network error. Please try again.');
            }
            btn.disabled = false;
            btn.textContent = originalText;
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>