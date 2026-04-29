<?php


function e($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

$currentUser = getCurrentUser();
function isAdmin($role)
{
    return $role === 'system_admin';
}

function isUser($role)
{
    return $role === 'end_user';
}

function isOwner($role)
{
    return $role === 'shop_owner';
}

function getOwnerProfile($shopHandle)
{
    if (empty($shopHandle)) {
        return null;
    }
    $mysqli = getDB();
    $shopId = is_numeric($shopHandle) ? (int)$shopHandle : null;
    if (!$shopId) {
        return null;
    }

    $query = "
        SELECT 
            s.*,
            c.name as category_name,
            ct.name as city_name,
            t.name as township_name,
            u.id as owner_user_id,
            u.name as owner_name,
            u.email as owner_email,
            AVG(r.rating) as avg_rating,
            COUNT(DISTINCT r.id) as review_count
        FROM shops s
        LEFT JOIN categories c ON s.category_id = c.id
        LEFT JOIN cities ct ON s.city_id = ct.id
        LEFT JOIN townships t ON s.township_id = t.id
        LEFT JOIN users u ON s.owner_id = u.id
        LEFT JOIN reviews r ON s.id = r.shop_id
        WHERE s.id = ? AND s.is_active = 1
        GROUP BY s.id
    ";

    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param("i", $shopId);
    $stmt->execute();
    $result = $stmt->get_result();
    $shop = $result->fetch_assoc();
    $stmt->close();

    if (!$shop) {
        return null;
    }

    $amenitiesQuery = "
        SELECT a.name 
        FROM amenities a
        INNER JOIN shop_amenities sa ON a.id = sa.amenity_id
        WHERE sa.shop_id = ?
    ";
    $amenitiesStmt = $mysqli->prepare($amenitiesQuery);
    $amenities = [];
    if ($amenitiesStmt) {
        $amenitiesStmt->bind_param("i", $shopId);
        $amenitiesStmt->execute();
        $amenitiesResult = $amenitiesStmt->get_result();
        while ($row = $amenitiesResult->fetch_assoc()) {
            $amenities[] = strtolower($row['name']);
        }
        $amenitiesStmt->close();
    }

    $placeParts = [];
    if (!empty($shop['city_name'])) {
        $placeParts[] = $shop['city_name'];
    }
    if (!empty($shop['township_name'])) {
        $placeParts[] = $shop['township_name'];
    }
    if (!empty($shop['address'])) {
        $placeParts[] = $shop['address'];
    }
    $place = implode(' • ', $placeParts);

    $photo = 'uploads/HomepagePhoto.jpg';
    if (!empty($shop['banner'])) {
        $bannerPath = 'assets/image/shop/' . $shopId . '/banner/' . $shop['banner'];
        if (file_exists($bannerPath)) {
            $photo = $bannerPath;
        }
    }

    return [
        'shop_id' => $shop['id'],
        'shop_name' => $shop['name'],
        'category' => $shop['category_name'] ?? '',
        'place' => $place,
        'description' => $shop['description'] ?? '',
        'photo' => $photo,
        'user_id' => $shop['owner_user_id'],
        'owner_name' => $shop['owner_name'] ?? '',
        'owner_email' => $shop['owner_email'] ?? '',
        'wifi' => in_array('wifi', $amenities) || in_array('free wifi', $amenities) ? true : null,
        'aircon' => in_array('air conditioning', $amenities) || in_array('aircon', $amenities) ? true : null,
        'food_menu' => null,
        'phone' => $shop['phone'] ?? '',
        'opening_hours' => $shop['opening_hours'] ?? '',
        'website' => $shop['website'] ?? '',
        'latitude' => $shop['latitude'] ?? null,
        'longitude' => $shop['longitude'] ?? null,
        'avg_rating' => $shop['avg_rating'] ?? 0,
        'review_count' => $shop['review_count'] ?? 0,
        'id' => $shop['id'],
        'name' => $shop['name'],
        'address' => $shop['address'],
        'banner' => $shop['banner'],
        'logo' => $shop['logo'],
        'category_name' => $shop['category_name'] ?? '',
        'city_name' => $shop['city_name'] ?? '',
        'township_name' => $shop['township_name'] ?? '',
    ];
}


function loadOwnerProfiles()
{
    $mysqli = getDB();
    $shops = [];

    $query = "
        SELECT 
            s.id,
            s.name,
            s.description,
            s.address,
            s.banner,
            s.logo,
            c.name as category_name,
            ct.name as city_name,
            t.name as township_name,
            s.owner_id,
            u.id as user_id
        FROM shops s
        LEFT JOIN categories c ON s.category_id = c.id
        LEFT JOIN cities ct ON s.city_id = ct.id
        LEFT JOIN townships t ON s.township_id = t.id
        LEFT JOIN users u ON s.owner_id = u.id
        WHERE s.is_active = 1
        ORDER BY s.created_at DESC
    ";

    $result = $mysqli->query($query);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $placeParts = [];
            if (!empty($row['city_name'])) {
                $placeParts[] = $row['city_name'];
            }
            if (!empty($row['township_name'])) {
                $placeParts[] = $row['township_name'];
            }
            if (!empty($row['address'])) {
                $placeParts[] = $row['address'];
            }
            $place = implode(' • ', $placeParts);
            $photo = 'uploads/HomepagePhoto.jpg';
            if (!empty($row['banner'])) {
                $bannerPath = 'assets/image/shop/' . $row['id'] . '/banner/' . $row['banner'];
                if (file_exists($bannerPath)) {
                    $photo = $bannerPath;
                }
            }

            $shops[] = [
                'shop_id' => $row['id'],
                'shop_name' => $row['name'],
                'category' => $row['category_name'] ?? '',
                'place' => $place,
                'photo' => $photo,
                'user_id' => $row['user_id'],
            ];
        }
    }

    return $shops;
}

function jsonSuccess($data = [])
{
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => true], $data));
    exit;
}

function jsonError($message, $code = 400)
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}
