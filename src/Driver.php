<?php

require_once __DIR__ . '/Database.php';

class Driver
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function register(
        string $name,
        string $phone,
        string $email,
        string $vehicleNumber,
        string $licenseNumber,
        string $standArea,
        string $password
    ): array {
        $chk = $this->db->prepare(
            'SELECT id FROM drivers WHERE email = ? OR phone = ? OR vehicle_number = ? LIMIT 1'
        );
        $chk->execute([$email, $phone, strtoupper($vehicleNumber)]);
        if ($chk->fetch()) {
            return ['success' => false, 'message' => 'Email, phone number, or CNG vehicle number is already registered.'];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare(
            'INSERT INTO drivers (name, phone, email, password_hash, vehicle_number, license_number, stand_area, is_available)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
        );
        $stmt->execute([$name, $phone, $email, $hash, strtoupper($vehicleNumber), strtoupper($licenseNumber), $standArea]);

        return ['success' => true, 'message' => 'Driver & vehicle registered! You can log in now.'];
    }

    public function login(string $identifier, string $password): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM drivers WHERE email = ? OR phone = ? OR vehicle_number = ? LIMIT 1'
        );
        $stmt->execute([$identifier, $identifier, strtoupper($identifier)]);
        $driver = $stmt->fetch();

        if (!$driver || !password_verify($password, $driver['password_hash'])) {
            return ['success' => false, 'message' => 'Invalid credentials or password.'];
        }

        return ['success' => true, 'driver' => $driver];
    }

    public function getDriverById(int $driverId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM drivers WHERE id = ? LIMIT 1');
        $stmt->execute([$driverId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateProfile(
        int $driverId,
        string $name,
        string $phone,
        string $vehicleNumber,
        string $licenseNumber,
        string $standArea,
        int $isAvailable
    ): array {
        $chk = $this->db->prepare(
            'SELECT id FROM drivers WHERE (phone = ? OR vehicle_number = ?) AND id != ? LIMIT 1'
        );
        $chk->execute([$phone, strtoupper($vehicleNumber), $driverId]);
        if ($chk->fetch()) {
            return ['success' => false, 'message' => 'Phone or CNG vehicle number belongs to another driver.'];
        }

        $stmt = $this->db->prepare(
            'UPDATE drivers
             SET name = ?, phone = ?, vehicle_number = ?, license_number = ?, stand_area = ?, is_available = ?
             WHERE id = ?'
        );
        $stmt->execute([$name, $phone, strtoupper($vehicleNumber), strtoupper($licenseNumber), $standArea, $isAvailable, $driverId]);

        return ['success' => true, 'message' => 'Driver & vehicle profile updated.'];
    }

    /**
     * Change password while logged in as a driver.
     */
    public function changePassword(int $driverId, string $currentPassword, string $newPassword): array
    {
        $driver = $this->getDriverById($driverId);
        if (!$driver) {
            return ['success' => false, 'message' => 'Driver account not found.'];
        }

        if (!password_verify($currentPassword, $driver['password_hash'])) {
            return ['success' => false, 'message' => 'Current password is incorrect.'];
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare('UPDATE drivers SET password_hash = ? WHERE id = ?');
        $stmt->execute([$newHash, $driverId]);

        return ['success' => true, 'message' => 'Driver password updated successfully!'];
    }

    /**
     * Reset forgotten driver password by verifying Email + CNG Vehicle Number.
     */
    public function resetPasswordByIdentity(string $email, string $vehicleNumber, string $newPassword): array
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM drivers WHERE email = ? AND vehicle_number = ? LIMIT 1'
        );
        $stmt->execute([$email, strtoupper($vehicleNumber)]);
        $driver = $stmt->fetch();

        if (!$driver) {
            return ['success' => false, 'message' => 'No driver account matched that email and CNG vehicle number.'];
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = $this->db->prepare('UPDATE drivers SET password_hash = ? WHERE id = ?');
        $upd->execute([$newHash, (int) $driver['id']]);

        return ['success' => true, 'message' => 'Password reset successful! You can now log in with your new password.'];
    }

    public function getAvailableDrivers(int $limit = 6): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, phone, vehicle_number, stand_area
             FROM drivers
             WHERE is_available = 1
             ORDER BY created_at DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Fetch all active student-posted rides so drivers can see passenger demand & routes.
     */
    public function getActiveStudentRides(): array
    {
        $sql = "SELECT r.id, r.departure_time, r.status, r.driver_id,
                       rt.pickup_point, rt.dropoff_point, rt.estimated_fare,
                       u.name AS student_name, u.student_id AS student_uid, u.phone AS student_phone,
                       d.name AS assigned_driver_name, d.vehicle_number AS assigned_vehicle,
                       COUNT(p.id) AS booked_seats
                FROM rides r
                JOIN routes rt ON r.route_id = rt.id
                JOIN users u ON r.creator_id = u.id
                LEFT JOIN drivers d ON r.driver_id = d.id
                LEFT JOIN passengers p ON p.ride_id = r.id
                WHERE r.status != 'Canceled'
                GROUP BY r.id
                ORDER BY r.departure_time ASC";

        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Allow a logged-in driver to claim/accept an unclaimed student ride.
     */
    public function claimRide(int $rideId, int $driverId): array
    {
        $stmt = $this->db->prepare(
            "UPDATE rides
             SET driver_id = ?
             WHERE id = ? AND status != 'Canceled' AND driver_id IS NULL"
        );
        $stmt->execute([$driverId, $rideId]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'message' => 'This ride is already claimed by another driver or canceled.'];
        }

        return ['success' => true, 'message' => 'Trip accepted! Contact the lead student to coordinate pickup.'];
    }
}