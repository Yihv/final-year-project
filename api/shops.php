<?php
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get pagination and filter parameters
        $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
        $perPage = 12;
        $offset = ($page - 1) * $perPage;

        $search = $_GET['search'] ?? '';
        $categoryId = $_GET['category'] ?? '';
        $cityId = $_GET['city_id'] ?? '';
        $townshipId = $_GET['township_id'] ?? '';
        $amenitiesParam = $_GET['amenities'] ?? '';
        $userLat = isset($_GET['user_lat']) ? floatval($_GET['user_lat']) : null;
        $userLon = isset($_GET['user_lon']) ? floatval($_GET['user_lon']) : null;
        $shopId = $_GET['shop_id'] ?? null;

        if ($shopId) {
            // Get single shop
            $shop = getOwnerProfile($shopId);
            if ($shop) {
                jsonSuccess($shop, 'Shop retrieved successfully');
            } else {
                jsonError('Shop not found', 404);
            }
        } else {
            // Build the query with filters
            $conditions = ["s.is_active = 1"];
            $params = [];
            $types = '';

            // Search filter (shop name, description, or products)
            if (!empty($search)) {
                $searchTerm = "%$search%";
                $conditions[] = "(s.name LIKE ? OR s.description LIKE ? OR EXISTS (
          SELECT 1 FROM products p 
          WHERE p.shop_id = s.id AND p.is_active = 1 
          AND (p.name LIKE ? OR p.description LIKE ?)
        ))";
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $types .= 'ssss';
            }

            // Category filter
            if (!empty($categoryId)) {
                $conditions[] = "s.category_id = ?";
                $params[] = $categoryId;
                $types .= 'i';
            }

            // City filter
            if (!empty($cityId)) {
                $conditions[] = "s.city_id = ?";
                $params[] = $cityId;
                $types .= 'i';
            }

            // Township filter
            if (!empty($townshipId)) {
                $conditions[] = "s.township_id = ?";
                $params[] = $townshipId;
                $types .= 'i';
            }

            // Amenities filter (multiple values comma-separated)
            if (!empty($amenitiesParam)) {
                $amenityIds = array_filter(array_map('intval', explode(',', $amenitiesParam)));
                if (!empty($amenityIds)) {
                    $placeholders = implode(',', array_fill(0, count($amenityIds), '?'));
                    $conditions[] = "s.id IN (
                        SELECT sa.shop_id FROM shop_amenities sa 
                        WHERE sa.amenity_id IN ($placeholders)
                        GROUP BY sa.shop_id
                        HAVING COUNT(DISTINCT sa.amenity_id) = ?
                    )";
                    foreach ($amenityIds as $aid) {
                        $params[] = $aid;
                        $types .= 'i';
                    }
                    $params[] = count($amenityIds);
                    $types .= 'i';
                }
            }

            $whereClause = implode(' AND ', $conditions);

            // Get total count
            $countQuery = "SELECT COUNT(DISTINCT s.id) as total 
                     FROM shops s 
                     WHERE $whereClause";

            $stmt = $mysqli->prepare($countQuery);
            if (!empty($params)) {
                $stmt->bind_param($types, ...$params);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $totalRow = $result->fetch_assoc();
            $total = $totalRow['total'];
            $stmt->close();

            // Get shops with pagination
            // Using Haversine formula - SQL conversion of DistanceHelper.calculateHaversineDistance
            // PHP: $c = 2 * atan2(sqrt($a), sqrt(1 - $a)); $distance = $radius * $c;
            $distanceCalc = '';
            if ($userLat !== null && $userLon !== null) {
                $distanceCalc = ", ROUND((6371 * 2 * ATAN2(
                    SQRT(
                        POW(SIN(RADIANS(s.latitude - ?) / 2), 2) +
                        COS(RADIANS(?)) * COS(RADIANS(s.latitude)) *
                        POW(SIN(RADIANS(s.longitude - ?) / 2), 2)
                    ),
                    SQRT(1 - (
                        POW(SIN(RADIANS(s.latitude - ?) / 2), 2) +
                        COS(RADIANS(?)) * COS(RADIANS(s.latitude)) *
                        POW(SIN(RADIANS(s.longitude - ?) / 2), 2)
                    ))
                )), 2) AS distance_km";
            }

            $query = "SELECT DISTINCT s.id, s.name, s.logo, s.banner, s.address, s.description, 
                       s.view_count, s.category_id, s.city_id, s.township_id,
                       s.latitude, s.longitude,
                       c.name as category_name, 
                       ct.name as city_name, 
                       t.name as township_name,
                       AVG(r.rating) as avg_rating, 
                       COUNT(DISTINCT r.id) as review_count
                       $distanceCalc
                FROM shops s
                LEFT JOIN categories c ON s.category_id = c.id
                LEFT JOIN cities ct ON s.city_id = ct.id
                LEFT JOIN townships t ON s.township_id = t.id
                LEFT JOIN reviews r ON s.id = r.shop_id
                WHERE $whereClause
                GROUP BY s.id
                ORDER BY " . ($distanceCalc ? "distance_km ASC," : "") . " s.view_count DESC, s.id DESC
                LIMIT ? OFFSET ?";

            $stmt = $mysqli->prepare($query);
            $allParams = $params;

            // Add distance calculation parameters
            // Formula uses: userLat, userLat, userLon, userLat, userLat, userLon (6 params total)
            if ($userLat !== null && $userLon !== null) {
                $allParams = array_merge([$userLat, $userLat, $userLon, $userLat, $userLat, $userLon], $params);
                $allTypes = 'dddddd' . $types . 'ii';
            } else {
                $allTypes = $types . 'ii';
            }

            $allParams[] = $perPage;
            $allParams[] = $offset;

            if (!empty($allParams)) {
                $stmt->bind_param($allTypes, ...$allParams);
            }

            $stmt->execute();
            $result = $stmt->get_result();

            $shops = [];
            while ($shop = $result->fetch_assoc()) {
                // Get amenities for this shop
                $amenitiesQuery = "SELECT a.name 
                          FROM amenities a
                          INNER JOIN shop_amenities sa ON a.id = sa.amenity_id
                          WHERE sa.shop_id = ?";
                $amenitiesStmt = $mysqli->prepare($amenitiesQuery);
                $amenitiesStmt->bind_param("i", $shop['id']);
                $amenitiesStmt->execute();
                $amenitiesResult = $amenitiesStmt->get_result();

                $amenities = [];
                while ($amenityRow = $amenitiesResult->fetch_assoc()) {
                    $amenities[] = $amenityRow['name'];
                }
                $amenitiesStmt->close();

                $shop['amenities'] = $amenities;

                // Generate proper image URLs
                if (!empty($shop['banner'])) {
                    $bannerPath = '../assets/image/shop/' . $shop['id'] . '/banner/' . $shop['banner'];
                    if (file_exists($bannerPath)) {
                        $shop['banner_url'] = 'assets/image/shop/' . $shop['id'] . '/banner/' . $shop['banner'];
                    } else {
                        $shop['banner_url'] = 'uploads/HomepagePhoto.jpg';
                    }
                } else {
                    $shop['banner_url'] = 'uploads/HomepagePhoto.jpg';
                }

                if (!empty($shop['logo'])) {
                    $logoPath = '../assets/image/shop/' . $shop['id'] . '/logo/' . $shop['logo'];
                    if (file_exists($logoPath)) {
                        $shop['logo_url'] = 'assets/image/shop/' . $shop['id'] . '/logo/' . $shop['logo'];
                    } else {
                        $shop['logo_url'] = 'uploads/HomepagePhoto.jpg';
                    }
                } else {
                    $shop['logo_url'] = 'uploads/HomepagePhoto.jpg';
                }

                $shops[] = $shop;
            }

            $stmt->close();

            jsonSuccess($shops, 'Shops retrieved successfully', [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => ceil($total / $perPage)
            ]);
        }
        break;

    default:
        jsonError('Method not allowed', 405);
        break;
}
