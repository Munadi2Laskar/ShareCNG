<?php
require_once __DIR__ . '/includes/header.php';
?>

<div class="p-4 bg-white rounded shadow-sm">
    <h1 class="h3 text-success mb-2">ShareCNG Ride Board</h1>
    <?php if (isset($_SESSION['user_id'])): ?>
        <p class="mb-0">Welcome back, <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong>! Ride listings and booking are coming up next.</p>
    <?php else: ?>
        <p class="mb-0">Please <a href="login.php">log in</a> or <a href="signup.php">sign up</a> to post or join shared CNG rides.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>