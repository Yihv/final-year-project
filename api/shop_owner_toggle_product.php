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
$productId = isset($data['product_id']) ? intval($data['product_id']) : 0;
$status = isset($data['status']) ? intval($data['status']) : 0; // 1 for active, 0 for inactive

if ($productId <= 0) {
  jsonError('Invalid Product ID');
}

$mysqli = getDB();

// Update query - Verify ownership through shop
// We need to join shops to check owner_id, but UPDATE with JOIN syntax is tricky in prepared statements sometimes.
// Easier to check ownership first or use multi-table update syntax.
// Let's use a subquery check logic or check first.
// Checking first is cleaner.

$checkStmt = $mysqli->prepare("SELECT p.id FROM products p JOIN shops s ON p.shop_id = s.id WHERE p.id = ? AND s.owner_id = ?");
$checkStmt->bind_param("ii", $productId, $ownerId);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows === 0) {
  $checkStmt->close();
  jsonError('Product not found or unauthorized');
}
$checkStmt->close();

// Update status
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
