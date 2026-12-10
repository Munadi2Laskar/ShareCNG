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
        $checkStmt = $this->db->prepare(
            "SELECT id FROM users WHERE email = ? OR student_id = ? LIMIT 1"
        );
        $checkStmt->execute([$email, $studentId]);

        if ($checkStmt->fetch()) {
            return ['success' => false, 'message' => 'An account with this email or Student ID already exists.'];
        }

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

    public function login(string $identifier, string $password): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE email = ? OR student_id = ? LIMIT 1"
        );
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Invalid email/Student ID or password.'];
        }

        return ['success' => true, 'user' => $user];
    }

    public function getUserById(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id, name, student_id, email, phone, dark_mode, created_at FROM users WHERE id = ? LIMIT 1"
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function updateProfile(int $userId, string $name, string $phone): array
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET name = ?, phone = ? WHERE id = ?"
        );

        try {
            $stmt->execute([$name, $phone, $userId]);
            return ['success' => true, 'message' => 'Profile information updated.'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Something went wrong while updating your profile. Please try again.'];
        }
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): array
    {
        $stmt = $this->db->prepare("SELECT password_hash FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
            return ['success' => false, 'message' => 'Current password is incorrect.'];
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $updateStmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");

        try {
            $updateStmt->execute([$newHash, $userId]);
            return ['success' => true, 'message' => 'Password changed successfully.'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Something went wrong while changing your password. Please try again.'];
        }
    }

    public function resetPasswordByVerification(string $identifier, string $phone, string $newPassword): array
    {
        $stmt = $this->db->prepare(
            "SELECT id FROM users WHERE (email = ? OR student_id = ?) AND phone = ? LIMIT 1"
        );
        $stmt->execute([$identifier, $identifier, $phone]);
        $user = $stmt->fetch();

        if (!$user) {
            return ['success' => false, 'message' => 'No account matched that Email/Student ID and phone number.'];
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $updateStmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");

        try {
            $updateStmt->execute([$newHash, (int) $user['id']]);
            return ['success' => true, 'message' => 'Password has been reset! You can now log in with your new password.'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Something went wrong while resetting the password. Please try again.'];
        }
    }

    public function updateDarkMode(int $userId, bool $enabled): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET dark_mode = ? WHERE id = ?");
        return $stmt->execute([$enabled ? 1 : 0, $userId]);
    }
}