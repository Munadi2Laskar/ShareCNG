<?php
http_response_code(404);
require_once __DIR__ . '/includes/header.php';
?>

<div class="text-center py-5">
    <h1 class="display-4 fw-bold text-success">404</h1>
    <h2 class="h4 mb-3">Page Not Found</h2>
    <p class="text-muted mb-4">
        The page or ride you are looking for doesn't exist or may have been moved.
    </p>
    <a href="index.php" class="btn btn-success">Back to Rides</a>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>