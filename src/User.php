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

    public function updateProfile(int $userId, string $name, string $phone, ?string $studentId = null): array
    {
        try {
            if ($studentId !== null && $studentId !== '') {
                // Check if another user already owns this Student ID
                $chk = $this->db->prepare('SELECT id FROM users WHERE student_id = ? AND id != ? LIMIT 1');
                $chk->execute([$studentId, $userId]);
                if ($chk->fetch()) {
                    return ['success' => false, 'message' => 'That Student ID is already registered to another account.'];
                }

                $stmt = $this->db->prepare(
                    'UPDATE users SET name = ?, phone = ?, student_id = COALESCE(NULLIF(student_id, ""), ?) WHERE id = ?'
                );
                $stmt->execute([$name, $phone, $studentId, $userId]);
            } else {
                $stmt = $this->db->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
                $stmt->execute([$name, $phone, $userId]);
            }

            return ['success' => true, 'message' => 'Profile updated successfully.'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => 'Could not update profile.'];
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

    public function findOrCreateGoogleUser(string $googleId, string $email, string $name): array
    {
        // 1. Check if already linked via google_id
        $stmt = $this->db->prepare(
            'SELECT id, name, student_id, email, phone, dark_mode FROM users WHERE google_id = ? LIMIT 1'
        );
        $stmt->execute([$googleId]);
        $user = $stmt->fetch();

        if ($user) {
            return ['success' => true, 'user' => $user];
        }

        // 2. Check if a user with the same email already signed up manually -> link google_id
        $emailStmt = $this->db->prepare(
            'SELECT id, name, student_id, email, phone, dark_mode FROM users WHERE email = ? LIMIT 1'
        );
        $emailStmt->execute([$email]);
        $existingByEmail = $emailStmt->fetch();

        if ($existingByEmail) {
            $linkStmt = $this->db->prepare('UPDATE users SET google_id = ? WHERE id = ?');
            $linkStmt->execute([$googleId, (int) $existingByEmail['id']]);
            return ['success' => true, 'user' => $existingByEmail];
        }

        // 3. Otherwise create a new user row (student_id & phone can be completed in Profile)
        $insertStmt = $this->db->prepare(
            'INSERT INTO users (name, student_id, email, google_id, password_hash, phone, dark_mode)
             VALUES (?, NULL, ?, ?, NULL, NULL, 0)'
        );
        $insertStmt->execute([$name, $email, $googleId]);
        $newId = (int) $this->db->lastInsertId();

        return [
            'success' => true,
            'user' => [
                'id'         => $newId,
                'name'       => $name,
                'student_id' => null,
                'email'      => $email,
                'phone'      => null,
                'dark_mode'  => 0,
            ],
        ];
    }
}