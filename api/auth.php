<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'POST':
        // Login
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }
        
        $username = trim($input['username'] ?? $input['email'] ?? '');
        $password = $input['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            jsonError('Username and password are required');
        }
        
        $user = authenticate($username, $password);
        if ($user) {
            // Set session
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role'] = $user['role'];
            
            jsonSuccess([
                'user' => $user,
                'redirect' => $user['role'] === 'shop_owner' ? 'PostPage.php' : 'index.php'
            ], 'Login successful');
        } else {
            jsonError('Invalid credentials', 401);
        }
        break;
        
    case 'GET':
        // Check authentication status
        if (isLoggedIn()) {
            $currentUser = getCurrentUser();
            jsonSuccess([
                'authenticated' => true,
                'user' => $currentUser
            ], 'User is authenticated');
        } else {
            jsonSuccess([
                'authenticated' => false
            ], 'User is not authenticated');
        }
        break;
        
    case 'DELETE':
        // Logout
        session_destroy();
        jsonSuccess([], 'Logged out successfully');
        break;
        
    default:
        jsonError('Method not allowed', 405);
        break;
}

