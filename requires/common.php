<?php

class DistanceHelper
{

  public static function calculateHaversineDistance($lat1, $lon1, $lat2, $lon2, $unit = 'km')
  {
    $earthRadiusKm = 6371;
    $earthRadiusMiles = 3959;

    $radius = ($unit === 'miles') ? $earthRadiusMiles : $earthRadiusKm;

    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) +
      cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
      sin($dLon / 2) * sin($dLon / 2);

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $distance = $radius * $c;

    return round($distance, 2);
  }

  public static function estimateTravelTime($distanceKm, $avgSpeedKmh = 30)
  {
    $totalMinutes = ($distanceKm / $avgSpeedKmh) * 60;
    $hours = floor($totalMinutes / 60);
    $minutes = round($totalMinutes % 60);

    return [
      'hours' => $hours,
      'minutes' => $minutes,
      'total_minutes' => round($totalMinutes)
    ];
  }

  public static function formatDistance($distanceKm)
  {
    if ($distanceKm < 1) {
      return round($distanceKm * 1000) . ' m';
    }
    return $distanceKm . ' km';
  }

  public static function formatTravelTime($timeArray)
  {
    if ($timeArray['hours'] > 0) {
      return $timeArray['hours'] . ' hour' .
        ($timeArray['hours'] > 1 ? 's' : '') . ' ' .
        $timeArray['minutes'] . ' mins';
    }
    return $timeArray['minutes'] . ' mins';
  }

  public static function getPlacesWithinRadius($mysqli, $userLat, $userLon, $radiusKm = 5, $limit = 20)
  {
    $query = "
            SELECT 
                s.id,
                s.name,
                s.description,
                s.address,
                s.latitude,
                s.longitude,
                s.phone,
                s.opening_hours,
                s.view_count,
                s.logo,
                s.banner,
                c.name as category_name,
                ct.name as city_name,
                t.name as township_name,
                AVG(r.rating) as avg_rating,
                COUNT(DISTINCT r.id) as review_count,
                
                (6371 * 2 * ASIN(SQRT(
                    POW(SIN(RADIANS(s.latitude - ?) / 2), 2) +
                    COS(RADIANS(?)) * COS(RADIANS(s.latitude)) *
                    POW(SIN(RADIANS(s.longitude - ?) / 2), 2)
                ))) as distance_km
                
            FROM shops s
            LEFT JOIN categories c ON s.category_id = c.id
            LEFT JOIN cities ct ON s.city_id = ct.id
            LEFT JOIN townships t ON s.township_id = t.id
            LEFT JOIN reviews r ON s.id = r.shop_id
            
            WHERE s.is_active = 1
            AND s.latitude IS NOT NULL
            AND s.longitude IS NOT NULL
            
            AND (6371 * 2 * ASIN(SQRT(
                POW(SIN(RADIANS(s.latitude - ?) / 2), 2) +
                COS(RADIANS(?)) * COS(RADIANS(s.latitude)) *
                POW(SIN(RADIANS(s.longitude - ?) / 2), 2)
            ))) <= ?
            
            GROUP BY s.id
            ORDER BY distance_km ASC, s.view_count DESC
            LIMIT ?
        ";

    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
      return [];
    }

    $stmt->bind_param(
      "dddddddi",
      $userLat,
      $userLat,
      $userLon,
      $userLat,
      $userLat,
      $userLon,
      $radiusKm,
      $limit
    );

    $stmt->execute();
    $result = $stmt->get_result();
    $places = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $places;
  }

  public static function getPlaceDistance($mysqli, $userLat, $userLon, $shopId)
  {
    $query = "
            SELECT 
                s.*,
                c.name as category_name,
                (6371 * 2 * ASIN(SQRT(
                    POW(SIN(RADIANS(s.latitude - ?) / 2), 2) +
                    COS(RADIANS(?)) * COS(RADIANS(s.latitude)) *
                    POW(SIN(RADIANS(s.longitude - ?) / 2), 2)
                ))) as distance_km
            FROM shops s
            LEFT JOIN categories c ON s.category_id = c.id
            WHERE s.id = ?
        ";

    $stmt = $mysqli->prepare($query);
    if (!$stmt) {
      return null;
    }

    $stmt->bind_param("dddi", $userLat, $userLon, $userLon, $shopId);
    $stmt->execute();
    $result = $stmt->get_result();
    $place = $result->fetch_assoc();
    $stmt->close();

    return $place;
  }

  public static function calculateBatchDistances($userLat, $userLon, $places)
  {
    foreach ($places as &$place) {
      if (isset($place['latitude']) && isset($place['longitude'])) {
        $place['distance_km'] = self::calculateHaversineDistance(
          $userLat,
          $userLon,
          $place['latitude'],
          $place['longitude']
        );
        $place['distance_display'] = self::formatDistance($place['distance_km']);
      }
    }

    return $places;
  }

  public static function isValidCoordinate($lat, $lon)
  {
    return is_numeric($lat) && is_numeric($lon) &&
      $lat >= -90 && $lat <= 90 &&
      $lon >= -180 && $lon <= 180;
  }
}

class GeocodingHelper
{

  public static function addressToCoordinates($address, $city, $country = 'Myanmar')
  {
    $query = urlencode("$address, $city, $country");
    $url = "https://nominatim.openstreetmap.org/search?q=$query&format=json&limit=1";

    try {
      $response = @file_get_contents($url, false, stream_context_create([
        'http' => ['timeout' => 5]
      ]));

      if ($response === false) {
        return null;
      }

      $data = json_decode($response, true);

      if (!empty($data) && isset($data[0]['lat'], $data[0]['lon'])) {
        return [
          'lat' => (float)$data[0]['lat'],
          'lon' => (float)$data[0]['lon']
        ];
      }
    } catch (Exception $e) {
      return null;
    }

    return null;
  }

  public static function coordinatesToAddress($lat, $lon)
  {
    $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat=$lat&lon=$lon";

    try {
      $response = @file_get_contents($url, false, stream_context_create([
        'http' => ['timeout' => 5]
      ]));

      if ($response === false) {
        return null;
      }

      $data = json_decode($response, true);

      if (isset($data['address'])) {
        return $data['display_name'] ?? null;
      }
    } catch (Exception $e) {
      return null;
    }

    return null;
  }

  public static function batchGeocode($addresses)
  {
    $results = [];

    foreach ($addresses as $item) {
      usleep(1000000);
      $coords = self::addressToCoordinates($item['address'], $item['city']);
      $results[] = array_merge($item, [
        'latitude' => $coords['lat'] ?? null,
        'longitude' => $coords['lon'] ?? null
      ]);
    }

    return $results;
  }
}

function getUserLocationFromIP()
{
  try {
    $ip = $_SERVER['REMOTE_ADDR'];

    // Using ip-api.com (free tier: 45 requests/minute)
    $url = "http://ip-api.com/json/$ip";

    $response = @file_get_contents($url, false, stream_context_create([
      'http' => ['timeout' => 3]
    ]));

    if ($response === false) {
      return null;
    }

    $data = json_decode($response, true);

    if ($data['status'] === 'success') {
      return [
        'lat' => (float)$data['lat'],
        'lon' => (float)$data['lon'],
        'city' => $data['city'],
        'country' => $data['country']
      ];
    }
  } catch (Exception $e) {
    return null;
  }

  return null;
}

function formatDistanceWithEmoji($distanceKm)
{
  if ($distanceKm < 0.5) {
    return "🚶 " . round($distanceKm * 1000) . " m away";
  } elseif ($distanceKm < 2) {
    return "🚴 " . DistanceHelper::formatDistance($distanceKm) . " away";
  } elseif ($distanceKm < 10) {
    return "🚗 " . DistanceHelper::formatDistance($distanceKm) . " away";
  } else {
    return "📍 " . DistanceHelper::formatDistance($distanceKm) . " away";
  }
}

function getDistanceCategory($distanceKm)
{
  if ($distanceKm < 1) return 'Very Close';
  if ($distanceKm < 5) return 'Close';
  if ($distanceKm < 10) return 'Nearby';
  if ($distanceKm < 20) return 'Moderate Distance';
  return 'Far';
}

