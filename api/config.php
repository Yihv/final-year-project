<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../auth.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

function jsonResponse($data, $statusCode = 200)
{
    http_response_code($statusCode);
    echo json_encode($data);
    exit();
}

function jsonError($message, $statusCode = 400)
{
    jsonResponse(['success' => false, 'error' => $message], $statusCode);
}

function jsonSuccess($data = [], $message = 'Success', $metadata = [])
{
    $response = ['success' => true, 'message' => $message, 'data' => $data];
    if (!empty($metadata)) {
        $response = array_merge($response, $metadata);
    }
    jsonResponse($response);
}

function requireApiAuth()
{
    if (!isLoggedIn()) {
        jsonError('Authentication required', 401);
    }
}

function requireApiRole($role)
{
    requireApiAuth();
    $currentRole = $_SESSION['role'] ?? '';
    if ($currentRole !== $role) {
        jsonError('Insufficient permissions', 403);
    }
}
