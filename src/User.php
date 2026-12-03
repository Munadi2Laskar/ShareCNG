<?php

require_once __DIR__ . '/Database.php';

class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function register(string $name, string $studentId, string $email, string $phone, string $password): array
    {
        // Check if email or student_id already exists
        $checkStmt = $this->db->prepare(
            "SELECT id FROM users WHERE email = ? OR student_id = ? LIMIT 1"
        );
        $checkStmt->execute([$email, $studentId]);

        if ($checkStmt->fetch()) {
            return ['success' => false, 'message' => 'An account with this email or Student ID already exists.'];
        }

        // Hash the password securely (never store plain text)
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare(
            "INSERT INTO users (name, student_id, email, password_hash, phone) VALUES (?, ?, ?, ?, ?)"
        );

        try {
            $stmt->execute([$name, $studentId, $email, $hashedPassword, $phone]);
            return ['success' => true, 'message' => 'Account created! You can now log in.'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Something went wrong while creating your account. Please try again.'];
        }
    }

    public function login(string $email, string $password): array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Invalid email or password.'];
        }

        return ['success' => true, 'user' => $user];
    }
}