<?php

/**
 * User Authentication and Role Management Helper
 */

class UserHelper
{
    private $mysqli;

    public function __construct($mysqli)
    {
        $this->mysqli = $mysqli;
    }

    const ROLE_SYSTEM_ADMIN = 'system_admin';
    const ROLE_SHOP_OWNER = 'shop_owner';
    const ROLE_END_USER = 'end_user';

    public function registerUser($name, $email, $password, $role = self::ROLE_END_USER)
    {
        if (empty($name) || empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'All fields are required'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }

        $query = "SELECT id FROM users WHERE email = ?";
        $stmt = $this->mysqli->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error'];
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $stmt->close();
            return ['success' => false, 'message' => 'Email already registered'];
        }
        $stmt->close();

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $query = "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)";
        $stmt = $this->mysqli->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error'];
        }

        $stmt->bind_param("ssss", $name, $email, $hashedPassword, $role);

        if ($stmt->execute()) {
            $userId = $this->mysqli->insert_id;
            $stmt->close();
            return ['success' => true, 'message' => 'Registration successful', 'user_id' => $userId];
        } else {
            $stmt->close();
            return ['success' => false, 'message' => 'Registration failed'];
        }
    }
    public function loginUser($email, $password)
    {
        if (empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'Email and password are required'];
        }

        $query = "SELECT id, name, email, password, role, is_active FROM users WHERE email = ?";
        $stmt = $this->mysqli->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error'];
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $stmt->close();
            return ['success' => false, 'message' => 'Invalid email or password'];
        }

        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user['is_active']) {
            return ['success' => false, 'message' => 'Account is inactive'];
        }

        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Invalid email or password'];
        }

        unset($user['password']);
        return ['success' => true, 'message' => 'Login successful', 'user' => $user];
    }
    public function getUserById($userId)
    {
        $query = "SELECT id, name, email, role, profile_image, phone, is_active, created_at FROM users WHERE id = ?";
        $stmt = $this->mysqli->prepare($query);
        if (!$stmt) {
            return null;
        }

        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        return $user;
    }

    public function hasRole($userId, $role)
    {
        $query = "SELECT role FROM users WHERE id = ?";
        $stmt = $this->mysqli->prepare($query);
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        return $user && $user['role'] === $role;
    }

    public function isAdmin($userId)
    {
        return $this->hasRole($userId, self::ROLE_SYSTEM_ADMIN);
    }

    public function isShopOwner($userId)
    {
        return $this->hasRole($userId, self::ROLE_SHOP_OWNER);
    }

    public function isEndUser($userId)
    {
        return $this->hasRole($userId, self::ROLE_END_USER);
    }

    public function updateUserProfile($userId, $data)
    {
        $allowedFields = ['name', 'phone', 'profile_image'];
        $updates = [];
        $params = [];
        $types = "";

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = ?";
                $params[] = $data[$field];
                $types .= "s";
            }
        }

        if (empty($updates)) {
            return ['success' => false, 'message' => 'No valid fields to update'];
        }

        $query = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?";
        $params[] = $userId;
        $types .= "i";

        $stmt = $this->mysqli->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error'];
        }

        $stmt->bind_param($types, ...$params);

        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'Profile updated successfully'];
        } else {
            $stmt->close();
            return ['success' => false, 'message' => 'Update failed'];
        }
    }

    public function changePassword($userId, $oldPassword, $newPassword)
    {
        if (empty($oldPassword) || empty($newPassword)) {
            return ['success' => false, 'message' => 'Both passwords are required'];
        }

        $query = "SELECT password FROM users WHERE id = ?";
        $stmt = $this->mysqli->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error'];
        }

        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($oldPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Old password is incorrect'];
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $query = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $this->mysqli->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error'];
        }

        $stmt->bind_param("si", $hashedPassword, $userId);

        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'Password changed successfully'];
        } else {
            $stmt->close();
            return ['success' => false, 'message' => 'Password change failed'];
        }
    }

    public function getUsersByRole($role)
    {
        $validRoles = [self::ROLE_SYSTEM_ADMIN, self::ROLE_SHOP_OWNER, self::ROLE_END_USER];

        if (!in_array($role, $validRoles)) {
            return [];
        }

        $query = "
            SELECT id, name, email, role, phone, is_active, created_at 
            FROM users 
            WHERE role = ? 
            ORDER BY created_at DESC
        ";

        $stmt = $this->mysqli->prepare($query);
        if (!$stmt) {
            return [];
        }

        $stmt->bind_param("s", $role);
        $stmt->execute();
        $result = $stmt->get_result();
        $users = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $users;
    }

    public function deactivateUser($userId)
    {
        $query = "UPDATE users SET is_active = 0 WHERE id = ?";
        $stmt = $this->mysqli->prepare($query);
        if (!$stmt) {
            return ['success' => false, 'message' => 'Database error'];
        }

        $stmt->bind_param("i", $userId);

        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'User deactivated successfully'];
        } else {
            $stmt->close();
            return ['success' => false, 'message' => 'Deactivation failed'];
        }
    }
}
