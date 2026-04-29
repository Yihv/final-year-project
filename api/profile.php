<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        requireApiAuth();
        $currentUser = getCurrentUser();
        
        if (!$currentUser) {
            jsonError('User not found', 404);
        }
        
        jsonSuccess($currentUser, 'Profile retrieved successfully');
        break;
        
    case 'PUT':
    case 'POST':
        requireApiRole('shop_owner');
        
        $currentUser = getCurrentUser();
        if (!$currentUser) {
            jsonError('User not found', 404);
        }
    
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }
        
        $categories = getShopCategories();
        
        $updatedProfile = [
            'user_id' => $currentUser['user_id'],
            'email' => $currentUser['email'] ?? '',
            'owner_name' => trim($input['owner_name'] ?? $currentUser['owner_name'] ?? ''),
            'shop_name' => trim($input['shop_name'] ?? $currentUser['shop_name'] ?? ''),
            'category' => in_array($input['category'] ?? '', $categories) ? $input['category'] : ($currentUser['category'] ?? ''),
            'place' => trim($input['place'] ?? $currentUser['place'] ?? ''),
            'phone' => trim($input['phone'] ?? $currentUser['phone'] ?? ''),
            'description' => trim($input['description'] ?? $currentUser['description'] ?? ''),
        ];
        
        if (!empty($input['new_password'])) {
            if ($input['new_password'] === ($input['confirm_password'] ?? '')) {
                if (strlen($input['new_password']) >= 6) {
                    $updatedProfile['password'] = password_hash($input['new_password'], PASSWORD_DEFAULT);
                } else {
                    jsonError('Password must be at least 6 characters');
                }
            } else {
                jsonError('Passwords do not match');
            }
        }
        
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $file = $_FILES['photo'];
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $base = pathinfo($file['name'], PATHINFO_FILENAME);
            $safeBase = preg_replace('/[^A-Za-z0-9_\-]/', '_', $base);
            $filename = time() . '_' . $safeBase . '.' . $extension;
            $target = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $target)) {
                $updatedProfile['photo'] = 'uploads/' . $filename;
            }
        }
        
        if (empty($updatedProfile['owner_name']) || empty($updatedProfile['shop_name'])) {
            jsonError('Owner name and shop name are required');
        }
        
        upsertOwnerProfile($updatedProfile);
        $updatedUser = getCurrentUser();
        
        jsonSuccess($updatedUser, 'Profile updated successfully');
        break;
        
    default:
        jsonError('Method not allowed', 405);
        break;
}

