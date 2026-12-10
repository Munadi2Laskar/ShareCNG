<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/src/Ride.php';

$userId    = (int) $_SESSION['user_id'];
$rideModel = new Ride();
$userRides = $rideModel->getUserRides($userId);

$filename = 'sharecng_rides_' . date('Y-m-d') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Type', 'Ride ID', 'Pickup Point', 'Dropoff Point', 'Departure Time', 'Total Fare (BDT)', 'Booked Seats', 'Status']);

foreach ($userRides['created'] as $ride) {
    fputcsv($out, [
        'Posted',
        $ride['id'],
        $ride['pickup_point'],
        $ride['dropoff_point'],
        $ride['departure_time'],
        $ride['estimated_fare'],
        $ride['booked_seats'] . '/' . Ride::MAX_SEATS,
        $ride['status']
    ]);
}

foreach ($userRides['joined'] as $ride) {
    fputcsv($out, [
        'Joined',
        $ride['id'],
        $ride['pickup_point'],
        $ride['dropoff_point'],
        $ride['departure_time'],
        $ride['estimated_fare'],
        $ride['booked_seats'] . '/' . Ride::MAX_SEATS,
        $ride['status']
    ]);
}

fclose($out);
exit;