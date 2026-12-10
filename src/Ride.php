<?php

require_once __DIR__ . '/Database.php';

class Ride
{
    private PDO $db;
    public const MAX_SEATS = 5;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getAllRoutes(): array
    {
        $stmt = $this->db->query(
            "SELECT id, pickup_point, dropoff_point, estimated_fare FROM routes ORDER BY pickup_point, dropoff_point"
        );
        return $stmt->fetchAll();
    }

    public function createRide(int $creatorId, int $routeId, string $departureTime, bool $creatorJoins = true): array
    {
        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare(
                "INSERT INTO rides (creator_id, route_id, departure_time, status) VALUES (?, ?, ?, 'Open')"
            );
            $stmt->execute([$creatorId, $routeId, $departureTime]);
            $rideId = (int) $this->db->lastInsertId();

            if ($creatorJoins) {
                $joinStmt = $this->db->prepare(
                    "INSERT INTO passengers (ride_id, user_id) VALUES (?, ?)"
                );
                $joinStmt->execute([$rideId, $creatorId]);
            }

            $this->db->commit();
            return ['success' => true, 'ride_id' => $rideId, 'message' => 'Ride posted successfully!'];
        } catch (PDOException $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Could not create ride. Please check the route and departure time.'];
        }
    }

    public function joinRide(int $rideId, int $userId): array
    {
        $this->db->beginTransaction();

        try {
            // Lock the ride row during seat check so two simultaneous joins can't exceed 5 seats
            $rideStmt = $this->db->prepare("SELECT id, status FROM rides WHERE id = ? FOR UPDATE");
            $rideStmt->execute([$rideId]);
            $ride = $rideStmt->fetch();

            if (!$ride) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Ride not found.'];
            }

            if ($ride['status'] !== 'Open') {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'This ride is already full or closed.'];
            }

            // Check if the user already joined this ride
            $dupStmt = $this->db->prepare("SELECT id FROM passengers WHERE ride_id = ? AND user_id = ? LIMIT 1");
            $dupStmt->execute([$rideId, $userId]);
            if ($dupStmt->fetch()) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'You have already joined this ride.'];
            }

            // Count current booked seats
            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM passengers WHERE ride_id = ?");
            $countStmt->execute([$rideId]);
            $bookedSeats = (int) $countStmt->fetchColumn();

            if ($bookedSeats >= self::MAX_SEATS) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Sorry, all 5 seats are already taken.'];
            }

            // Insert passenger
            $insertStmt = $this->db->prepare("INSERT INTO passengers (ride_id, user_id) VALUES (?, ?)");
            $insertStmt->execute([$rideId, $userId]);

            $newSeatCount = $bookedSeats + 1;
            $newStatus = ($newSeatCount >= self::MAX_SEATS) ? 'Full' : 'Open';

            if ($newStatus === 'Full') {
                $updateStmt = $this->db->prepare("UPDATE rides SET status = 'Full' WHERE id = ?");
                $updateStmt->execute([$rideId]);
            }

            $this->db->commit();

            return [
                'success'      => true,
                'message'      => 'You joined the ride!',
                'booked_seats' => $newSeatCount,
                'max_seats'    => self::MAX_SEATS,
                'status'       => $newStatus
            ];
        } catch (PDOException $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Could not join ride due to a database error.'];
        }
    }

    public function countFilteredRides(?int $routeId = null): int
    {
        $sql = "SELECT COUNT(*) FROM rides WHERE status != 'Canceled'";
        $params = [];

        if ($routeId !== null) {
            $sql .= " AND route_id = ?";
            $params[] = $routeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getFilteredRides(?int $routeId, int $limit, int $offset, ?int $currentUserId = null): array
    {
        $selects = [
            "r.id",
            "r.route_id",
            "r.creator_id",
            "r.departure_time",
            "r.status",
            "r.created_at",
            "rt.pickup_point",
            "rt.dropoff_point",
            "rt.estimated_fare",
            "u.name AS creator_name",
            "u.student_id AS creator_student_id",
            "u.phone AS creator_phone",
            "COUNT(p.id) AS booked_seats",
        ];

        $params = [];

        if ($currentUserId !== null) {
            $selects[] = "MAX(CASE WHEN p.user_id = ? THEN 1 ELSE 0 END) AS already_joined";
            $params[] = $currentUserId;
        }

        $sql = "SELECT " . implode(", ", $selects) . "
                FROM rides r
                JOIN routes rt ON r.route_id = rt.id
                JOIN users  u  ON r.creator_id = u.id
                LEFT JOIN passengers p ON p.ride_id = r.id";

        $whereClauses = ["r.status != 'Canceled'"];
        if ($routeId !== null) {
            $whereClauses[] = "r.route_id = ?";
            $params[] = $routeId;
        }
        $sql .= " WHERE " . implode(" AND ", $whereClauses);

        $sql .= " GROUP BY r.id
                  ORDER BY r.departure_time ASC
                  LIMIT ? OFFSET ?";

        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->db->prepare($sql);

        // Bind LIMIT/OFFSET as integers so PDO doesn't quote them as strings
        $position = 1;
        foreach ($params as $value) {
            $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($position++, $value, $type);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function leaveRide(int $rideId, int $userId): array
    {
        $this->db->beginTransaction();

        try {
            $rideStmt = $this->db->prepare("SELECT id, status FROM rides WHERE id = ? FOR UPDATE");
            $rideStmt->execute([$rideId]);
            $ride = $rideStmt->fetch();

            if (!$ride) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Ride not found.'];
            }

            if ($ride['status'] === 'Canceled') {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'Cannot leave a canceled ride.'];
            }

            $delStmt = $this->db->prepare("DELETE FROM passengers WHERE ride_id = ? AND user_id = ?");
            $delStmt->execute([$rideId, $userId]);

            if ($delStmt->rowCount() === 0) {
                $this->db->rollBack();
                return ['success' => false, 'message' => 'You are not a passenger on this ride.'];
            }

            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM passengers WHERE ride_id = ?");
            $countStmt->execute([$rideId]);
            $remainingSeats = (int) $countStmt->fetchColumn();

            if ($ride['status'] === 'Full' && $remainingSeats < self::MAX_SEATS) {
                $reopenStmt = $this->db->prepare("UPDATE rides SET status = 'Open' WHERE id = ?");
                $reopenStmt->execute([$rideId]);
            }

            $this->db->commit();
            return ['success' => true, 'message' => 'You left the ride.'];
        } catch (PDOException $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Could not leave ride due to a database error.'];
        }
    }

    public function cancelRide(int $rideId, int $creatorId): array
    {
        $stmt = $this->db->prepare(
            "UPDATE rides SET status = 'Canceled' WHERE id = ? AND creator_id = ? AND status != 'Canceled'"
        );
        $stmt->execute([$rideId, $creatorId]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'message' => 'Unable to cancel ride (not found, not yours, or already canceled).'];
        }

        return ['success' => true, 'message' => 'Ride canceled successfully.'];
    }

    public function flushCanceledRides(int $creatorId): array
    {
        try {
            $stmt = $this->db->prepare(
                "DELETE FROM rides WHERE creator_id = ? AND status = 'Canceled'"
            );
            $stmt->execute([$creatorId]);
            $deleted = $stmt->rowCount();

            if ($deleted === 0) {
                return ['success' => false, 'message' => 'No canceled rides to clear.'];
            }

            return [
                'success' => true,
                'message' => "Cleared {$deleted} canceled " . ($deleted === 1 ? 'ride.' : 'rides.')
            ];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Could not clear canceled rides.'];
        }
    }

    public function getUserRides(int $userId): array
    {
        // Rides created by this user
        $createdStmt = $this->db->prepare(
            "SELECT r.id, r.departure_time, r.status,
                    rt.pickup_point, rt.dropoff_point, rt.estimated_fare,
                    COUNT(p.id) AS booked_seats
             FROM rides r
             JOIN routes rt ON r.route_id = rt.id
             LEFT JOIN passengers p ON p.ride_id = r.id
             WHERE r.creator_id = ?
             GROUP BY r.id
             ORDER BY r.departure_time DESC"
        );
        $createdStmt->execute([$userId]);
        $created = $createdStmt->fetchAll();

        // Rides joined by this user
        $joinedStmt = $this->db->prepare(
            "SELECT r.id, r.creator_id, r.departure_time, r.status,
                    rt.pickup_point, rt.dropoff_point, rt.estimated_fare,
                    u.name AS creator_name, u.phone AS creator_phone,
                    (SELECT COUNT(*) FROM passengers p2 WHERE p2.ride_id = r.id) AS booked_seats
             FROM passengers p
             JOIN rides r ON p.ride_id = r.id
             JOIN routes rt ON r.route_id = rt.id
             JOIN users u ON r.creator_id = u.id
             WHERE p.user_id = ?
             ORDER BY r.departure_time DESC"
        );
        $joinedStmt->execute([$userId]);
        $joined = $joinedStmt->fetchAll();

        return ['created' => $created, 'joined' => $joined];
    }
}