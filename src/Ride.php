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

    // TODO (No-AI Feature — write manually):
    // Add getFilteredRides(?int $routeId, int $limit, int $offset, ?int $currentUserId = null): array
    // and countFilteredRides(?int $routeId): int
}