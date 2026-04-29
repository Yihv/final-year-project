<?php
require_once '../auth.php';
require_once '../includes/helpers.php';

// Ensure user is logged in
if (!isLoggedIn()) {
  jsonError('Unauthorized', 401);
}

// Ensure user is admin
requireLogin();
$currentUser = getCurrentUser();
if (!$currentUser || $currentUser['role'] !== 'system_admin') {
  jsonError('Forbidden', 403);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonError('Method Not Allowed', 405);
}

// Get input
$data = json_decode(file_get_contents('php://input'), true);
$productId = isset($data['product_id']) ? intval($data['product_id']) : 0;
$status = isset($data['status']) ? intval($data['status']) : 0; // 1 for active, 0 for inactive

if ($productId <= 0) {
  jsonError('Invalid Product ID');
}

$mysqli = getDB();

// Update query
$stmt = $mysqli->prepare("UPDATE products SET is_active = ? WHERE id = ?");
$stmt->bind_param("ii", $status, $productId);

if ($stmt->execute()) {
  if ($stmt->affected_rows >= 0) {
    jsonSuccess(['message' => 'Product status updated successfully', 'new_status' => $status]);
  } else {
    jsonError('Failed to update product status');
  }
} else {
  jsonError('Database error: ' . $mysqli->error);
}

$stmt->close();
