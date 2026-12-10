<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Please log in to join a ride.']);
    exit;
}

require_once __DIR__ . '/../src/Csrf.php';
$headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!Csrf::validate($headerToken)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token. Please reload the page.']);
    exit;
}

$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);
$rideId = isset($data['ride_id']) ? (int) $data['ride_id'] : 0;

if ($rideId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid ride ID.']);
    exit;
}

require_once __DIR__ . '/../src/Ride.php';

$rideModel = new Ride();
$result = $rideModel->joinRide($rideId, (int) $_SESSION['user_id']);

if (!$result['success']) {
    http_response_code(400);
}

echo json_encode($result);