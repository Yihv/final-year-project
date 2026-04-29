<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $categories = getShopCategories();
        jsonSuccess($categories, 'Categories retrieved successfully');
        break;

    default:
        jsonError('Method not allowed', 405);
        break;
}
