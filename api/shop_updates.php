<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        requireApiAuth();
        $category = $_GET['category'] ?? null;
        $ownerId = $_GET['owner_id'] ?? null;

        $updates = loadShopUpdates($category);

        if ($ownerId) {
            $updates = array_values(array_filter($updates, function ($update) use ($ownerId) {
                return isset($update['owner']) && $update['owner'] == $ownerId;
            }));
        }

        jsonSuccess($updates, 'Shop updates retrieved successfully');
        break;

    case 'POST':
        requireApiRole('shop_owner');

        $currentUser = getCurrentUser();
        if (!$currentUser) {
            jsonError('User not found', 404);
        }

        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $file = $_FILES['image'];
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $base = pathinfo($file['name'], PATHINFO_FILENAME);
            $safeBase = preg_replace('/[^A-Za-z0-9_\-]/', '_', $base);
            $filename = time() . '_' . $safeBase . '.' . $extension;
            $target = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $target)) {
                $image = 'uploads/' . $filename;
            }
        }

        $content = $_POST['content'] ?? '';
        $shopName = $currentUser['shop_name'] ?? 'Shop Update';
        $category = $currentUser['category'] ?? '';

        if (empty($content) && empty($image)) {
            jsonError('Content or image is required');
        }

        $update = [
            'owner' => $currentUser['user_id'],
            'shop_name' => $shopName,
            'category' => $category,
            'content' => $content,
            'image' => $image,
            'created_at' => date("Y-m-d H:i:s")
        ];

        if (addShopUpdate($update)) {
            jsonSuccess(['update' => $update], 'Update posted successfully');
        } else {
            jsonError('Failed to post update', 500);
        }
        break;

    default:
        jsonError('Method not allowed', 405);
        break;
}
