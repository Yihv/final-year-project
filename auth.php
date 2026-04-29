<?php
session_start();

require_once __DIR__ . '/requires/connect.php';

$uploadDir = "uploads/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

function getDB()
{
    global $mysqli;
    return $mysqli;
}

function getShopCategories()
{
    $mysqli = getDB();
    $categories = [];
    $result = $mysqli->query("SELECT name FROM categories ORDER BY name");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row['name'];
        }
    }
    return $categories;
}

function isLoggedIn()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['role']) &&
        is_numeric($_SESSION['user_id']);
}

function requireLogin()
{
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

function requireRole($requiredRole)
{
    requireLogin();
    $currentRole = $_SESSION['role'] ?? '';
    if ($currentRole !== $requiredRole) {
        $_SESSION['error'] = "Unauthorized access";
        $redirectUrl = $_SERVER['HTTP_REFERER'] ?? 'logout.php';
        header("Location: $redirectUrl");
        exit();
    }
}

function getCurrentUser()
{
    if (isLoggedIn()) {
        $userId = $_SESSION['user_id'];
        $mysqli = getDB();
        $query = "SELECT * FROM users WHERE id = ? LIMIT 1";
        $stmt = $mysqli->prepare($query);
        if ($stmt) {
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($user = $result->fetch_assoc()) {
                return [
                    'user_id' => $user['id'],
                    'email' => $user['email'],
                    'name' => $user['name'],
                    'role' => $user['role'],
                    'phone' => $user['phone'] ?? ''
                ];
            }
        }
    }
    return null;
}

function authenticate($emailOrUsername, $password)
{
    $mysqli = getDB();
    $query = "SELECT id, name, email, password, role, is_active FROM users WHERE email = ? LIMIT 1";
    $stmt = $mysqli->prepare($query);

    if (!$stmt) {
        return false;
    }
    $stmt->bind_param("s", $emailOrUsername);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (!$user['is_active']) {
            return false;
        }

        if (password_verify($password, $user['password'])) {
            return [
                'user_id' => $user['id'],
                'email' => $user['email'],
                'name' => $user['name'],
                'role' => $user['role']
            ];
        }
    }

    return false;
}

function registerUser($data)
{
    $mysqli = getDB();
    $requiredFields = ['email', 'password', 'name', 'role'];
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            return ['success' => false, 'error' => "Missing required field: $field"];
        }
    }
    if (!in_array($data['role'], ['end_user', 'shop_owner'])) {
        return ['success' => false, 'error' => 'Invalid registration type'];
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'Invalid email format'];
    }
    $checkQuery = "SELECT id FROM users WHERE email = ? LIMIT 1";
    $checkStmt = $mysqli->prepare($checkQuery);
    $checkStmt->bind_param("s", $data['email']);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {
        return ['success' => false, 'error' => 'Email already registered'];
    }

    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);

    $insertQuery = "INSERT INTO users (name, email, password, role, phone, is_active, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, 1, NOW(), NOW())";
    $insertStmt = $mysqli->prepare($insertQuery);

    if (!$insertStmt) {
        return ['success' => false, 'error' => 'Database error'];
    }

    $phone = $data['phone'] ?? null;
    $insertStmt->bind_param("sssss", $data['name'], $data['email'], $hashedPassword, $data['role'], $phone);

    if ($insertStmt->execute()) {
        return [
            'success' => true,
            'user_id' => $insertStmt->insert_id,
            'message' => 'Registration successful'
        ];
    } else {
        return ['success' => false, 'error' => 'Failed to create account'];
    }
}
