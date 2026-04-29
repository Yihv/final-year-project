<?php
require_once '../auth.php';
require_once '../includes/helpers.php'; // For getDB, jsonResponse

// Ensure user is logged in
if (!isLoggedIn()) {
  jsonError('Unauthorized', 401);
}

// Ensure user is admin
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  jsonError('Method Not Allowed', 405);
}

// Get input
$data = json_decode(file_get_contents('php://input'), true);
$shopId = isset($data['shop_id']) ? intval($data['shop_id']) : 0;
// We can either toggle or set specific status. Toggling is safer if we just say "toggle", but setting explicit value is more robust against UI sync issues.
// Let's accept 'status' (boolean or 1/0)
$status = isset($data['status']) ? intval($data['status']) : 0; // 1 for active, 0 for inactive

if ($shopId <= 0) {
  jsonError('Invalid Shop ID');
}

$mysqli = getDB();

// Update query
$stmt = $mysqli->prepare("UPDATE shops SET is_active = ? WHERE id = ?");
$stmt->bind_param("ii", $status, $shopId);

if ($stmt->execute()) {
  if ($stmt->affected_rows >= 0) { // >= 0 because it might be the same status
    jsonSuccess(['message' => 'Shop status updated successfully', 'new_status' => $status]);
  } else {
    jsonError('Failed to update shop status');
  }
} else {
  jsonError('Database error: ' . $mysqli->error);
}

$stmt->close();
