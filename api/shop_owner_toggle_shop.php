<?php
require_once '../auth.php';
require_once '../includes/helpers.php';

// Ensure user is shop owner
requireRole('shop_owner');
$currentUser = getCurrentUser();
$ownerId = $currentUser['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonError('Method Not Allowed', 405);
}

// Get input
$data = json_decode(file_get_contents('php://input'), true);
$shopId = isset($data['shop_id']) ? intval($data['shop_id']) : 0;
$status = isset($data['status']) ? intval($data['status']) : 0; // 1 for active, 0 for inactive

if ($shopId <= 0) {
  jsonError('Invalid Shop ID');
}

$mysqli = getDB();

// Update query - Verify ownership
$stmt = $mysqli->prepare("UPDATE shops SET is_active = ? WHERE id = ? AND owner_id = ?");
$stmt->bind_param("iii", $status, $shopId, $ownerId);

if ($stmt->execute()) {
  if ($stmt->affected_rows >= 0) {
    jsonSuccess(['message' => 'Shop status updated successfully', 'new_status' => $status]);
  } else {
    jsonError('Failed to update shop status');
  }
} else {
  jsonError('Database error: ' . $mysqli->error);
}

$stmt->close();
