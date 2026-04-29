<?php
header('Content-Type: application/json');
require_once '../requires/connect.php';

if (!isset($_GET['shop_id'])) {
  echo json_encode(['success' => false, 'message' => 'Shop ID is required']);
  exit;
}

$shopId = intval($_GET['shop_id']);

$stmt = $mysqli->prepare("SELECT amenity_id FROM shop_amenities WHERE shop_id = ?");
$stmt->bind_param("i", $shopId);
$stmt->execute();
$result = $stmt->get_result();

$amenities = [];
while ($row = $result->fetch_assoc()) {
  $amenities[] = intval($row['amenity_id']);
}

$stmt->close();

echo json_encode([
  'success' => true,
  'amenities' => $amenities
]);
