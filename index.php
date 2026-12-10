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
?>

<div class="p-4 bg-body border rounded shadow-sm mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h1 class="h3 text-success mb-1">ShareCNG Ride Board</h1>
            <?php if (isset($_SESSION['user_id'])): ?>
                <p class="mb-0 text-muted">Welcome back, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>! Browse open campus rides or post your own.</p>
            <?php else: ?>
                <p class="mb-0 text-muted">Please <a href="login.php">log in</a> or <a href="signup.php">sign up</a> to post or join shared CNG rides.</p>
            <?php endif; ?>
        </div>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="create_ride.php" class="btn btn-success">+ Post a Ride</a>
        <?php endif; ?>
    </div>
</div>

<div class="p-4 bg-body border rounded shadow-sm mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h2 class="h5 mb-0">Available Rides</h2>

        <form method="get" class="d-flex align-items-center gap-2">
            <label for="route_id" class="form-label mb-0 small fw-semibold text-muted text-nowrap">Filter by Route:</label>
            <select name="route_id" id="route_id" class="form-select form-select-sm" style="min-width: 240px;" onchange="this.form.submit()">
                <option value="">All routes (<?= (int) $totalRides ?>)</option>
                <?php foreach ($routes as $route): ?>
                    <option value="<?= (int) $route['id'] ?>" <?= $routeId === (int) $route['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($route['pickup_point']) ?> → <?= htmlspecialchars($route['dropoff_point']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($routeId !== null): ?>
                <a href="index.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($rides)): ?>
        <p class="text-muted mb-0">
            No rides found<?= $routeId !== null ? ' for this route' : '' ?>.
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="create_ride.php">Post the first one!</a>
            <?php endif; ?>
        </p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Route</th>
                        <th>Departure</th>
                        <th>Fare</th>
                        <th>Posted by</th>
                        <th>Seats</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rides as $ride): ?>
                    <?php
                        $booked    = (int) $ride['booked_seats'];
                        $maxSeats  = Ride::MAX_SEATS;
                        $isFull    = $ride['status'] === 'Full' || $booked >= $maxSeats;
                        $isJoined  = !empty($ride['already_joined']);
                        $departure = date('D, M j — g:i A', strtotime($ride['departure_time']));
                    ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($ride['pickup_point']) ?> → <?= htmlspecialchars($ride['dropoff_point']) ?></div>
                        </td>
                        <td class="text-nowrap"><?= htmlspecialchars($departure) ?></td>
                        <td class="text-nowrap">৳ <?= number_format((float) $ride['estimated_fare'], 2) ?></td>
                        <td>
                            <?= htmlspecialchars($ride['creator_name']) ?>
                            <?php if (!empty($ride['creator_phone'])): ?>
                                <div class="small text-muted"><?= htmlspecialchars($ride['creator_phone']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap"><?= $booked ?> / <?= $maxSeats ?></td>
                        <td>
                            <?php if ($ride['status'] === 'Canceled'): ?>
                                <span class="badge bg-secondary">Canceled</span>
                            <?php elseif ($isFull): ?>
                                <span class="badge bg-danger">Full</span>
                            <?php else: ?>
                                <span class="badge bg-success">Open</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <?php if ($isJoined): ?>
                                <span class="badge bg-info text-dark">Joined</span>
                            <?php elseif ($ride['status'] === 'Canceled' || $isFull): ?>
                                <button class="btn btn-sm btn-secondary" disabled>Join</button>
                            <?php elseif ($currentUserId === null): ?>
                                <a href="login.php" class="btn btn-sm btn-outline-success">Log in to join</a>
                            <?php else: ?>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-success js-join-ride"
                                    data-ride-id="<?= (int) $ride['id'] ?>"
                                >Join</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="mt-3" aria-label="Ride listing pages">
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php
                            $qs = $_GET;
                            $qs['page'] = $p;
                            $url = '?' . http_build_query($qs);
                        ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars($url) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
document.querySelectorAll('.js-join-ride').forEach(function (btn) {
    btn.addEventListener('click', async function () {
        const rideId = parseInt(btn.dataset.rideId, 10);
        if (!rideId) return;

        btn.disabled = true;
        const originalText = btn.textContent;
        btn.textContent = 'Joining…';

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
                window.location.reload();
            } else {
                alert((data && data.message) ? data.message : 'Could not join ride.');
                btn.disabled = false;
                btn.textContent = originalText;
            }
        } catch (err) {
            alert('Network error. Please try again.');
            btn.disabled = false;
            btn.textContent = originalText;
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>