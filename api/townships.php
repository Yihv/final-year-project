<?php
require_once 'config.php';
require_once __DIR__ . '/../requires/connect.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $cityId = isset($_GET['city_id']) ? intval($_GET['city_id']) : 0;
        
        if ($cityId <= 0) {
            jsonError('City ID is required', 400);
            break;
        }
        
        $stmt = $mysqli->prepare("SELECT id, name FROM townships WHERE city_id = ? ORDER BY name");
        $stmt->bind_param("i", $cityId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $townships = [];
        while ($row = $result->fetch_assoc()) {
            $townships[] = $row;
        }
        $stmt->close();
        
        jsonResponse(['success' => true, 'townships' => $townships, 'message' => 'Townships retrieved successfully']);
        break;
        
    default:
        jsonError('Method not allowed', 405);
        break;
}

