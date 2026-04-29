<?php
require_once 'auth.php';
require_once 'includes/helpers.php';
require_once 'includes/image_helper.php';
require_once 'requires/connect.php';

// Require shop owner role
requireRole('shop_owner');

$currentUser = getCurrentUser();
$ownerId = $currentUser['user_id'];

$baseUploadDir = "assets/image/shop/";
$imageProcessor = new ImageProcessor();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  // Enable error logging for debugging
  ini_set('display_errors', 1);
  ini_set('log_errors', 1);
  error_reporting(E_ALL);

  header('Content-Type: application/json');

  try {

    if ($_POST['action'] === 'create' || $_POST['action'] === 'update') {
      $name = trim($_POST['name'] ?? '');
      $categoryId = intval($_POST['category_id'] ?? 0);
      $cityId = intval($_POST['city_id'] ?? 0);
      $townshipId = intval($_POST['township_id'] ?? 0);
      $address = trim($_POST['address'] ?? '');
      $phone = trim($_POST['phone'] ?? '');
      $description = trim($_POST['description'] ?? '');
      $openingHours = trim($_POST['opening_hours'] ?? '');
      $closingHours = trim($_POST['closing_hours'] ?? '');
      $openingDays = trim($_POST['opening_days'] ?? '');
      $closingDays = trim($_POST['closing_days'] ?? '');
      $website = trim($_POST['website'] ?? '');
      $latitude = !empty($_POST['latitude']) ? floatval($_POST['latitude']) : null;
      $longitude = !empty($_POST['longitude']) ? floatval($_POST['longitude']) : null;
      $entranceFee = !empty($_POST['entrance_fee']) ? floatval($_POST['entrance_fee']) : null;

      $errors = [];

      if (empty($name)) {
        $errors[] = 'Shop name is required';
      } elseif (strlen($name) < 3 || strlen($name) > 255) {
        $errors[] = 'Shop name must be between 3 and 255 characters';
      }

      if ($categoryId <= 0) {
        $errors[] = 'Please select a category';
      }

      if ($cityId <= 0) {
        $errors[] = 'Please select a city';
      }

      if ($townshipId <= 0) {
        $errors[] = 'Please select a township';
      }

      if (empty($address)) {
        $errors[] = 'Address is required';
      } elseif (strlen($address) > 255) {
        $errors[] = 'Address must not exceed 255 characters';
      }

      if (empty($phone)) {
        $errors[] = 'Phone number is required';
      } elseif (strlen($phone) > 100) {
        $errors[] = 'Phone number must not exceed 100 characters';
      }

      if ($latitude !== null && ($latitude < -90 || $latitude > 90)) {
        $errors[] = 'Latitude must be between -90 and 90';
      }

      if ($longitude !== null && ($longitude < -180 || $longitude > 180)) {
        $errors[] = 'Longitude must be between -180 and 180';
      }

      if ($entranceFee !== null && $entranceFee < 0) {
        $errors[] = 'Entrance fee cannot be negative';
      }

      if (!empty($website) && !filter_var($website, FILTER_VALIDATE_URL)) {
        $errors[] = 'Invalid website URL format';
      }

      if (!empty($errors)) {
        echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
        exit;
      }

      $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];

      if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
        $bannerFile = $_FILES['banner'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        if (!in_array($bannerFile['type'], $allowedTypes)) {
          echo json_encode(['success' => false, 'message' => 'Banner must be an image file (JPEG, PNG, GIF, or WebP)']);
          exit;
        }

        if ($bannerFile['size'] > $maxSize) {
          echo json_encode(['success' => false, 'message' => 'Banner image size must not exceed 5MB']);
          exit;
        }
      }

      if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $logoFile = $_FILES['logo'];
        $maxSize = 2 * 1024 * 1024; // 2MB

        if (!in_array($logoFile['type'], $allowedTypes)) {
          echo json_encode(['success' => false, 'message' => 'Logo must be an image file (JPEG, PNG, GIF, or WebP)']);
          exit;
        }

        if ($logoFile['size'] > $maxSize) {
          echo json_encode(['success' => false, 'message' => 'Logo image size must not exceed 2MB']);
          exit;
        }
      }

      if ($_POST['action'] === 'create') {
        if (!isset($_FILES['banner']) || $_FILES['banner']['error'] !== UPLOAD_ERR_OK) {
          echo json_encode(['success' => false, 'message' => 'Banner image is required']);
          exit;
        }

        $sql = "INSERT INTO shops (owner_id, category_id, city_id, township_id, name, address, phone, description, banner, logo, opening_hours, closing_hours, opening_days, closing_days, website, latitude, longitude, entrance_fee, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, '', '', ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $mysqli->prepare($sql);

        $latValue = $latitude !== null ? $latitude : null;
        $lngValue = $longitude !== null ? $longitude : null;
        $feeValue = $entranceFee !== null ? $entranceFee : null;

        $stmt->bind_param(
          "iiiisssssssssddd",
          $ownerId,
          $categoryId,
          $cityId,
          $townshipId,
          $name,
          $address,
          $phone,
          $description,
          $openingHours,
          $closingHours,
          $openingDays,
          $closingDays,
          $website,
          $latValue,
          $lngValue,
          $feeValue
        );

        if (!$stmt->execute()) {
          echo json_encode(['success' => false, 'message' => 'Error creating shop: ' . $stmt->error]);
          $stmt->close();
          exit;
        }

        $shopId = $mysqli->insert_id;
        $stmt->close();

        $shopDir = $baseUploadDir . $shopId . '/';
        $bannerDir = $shopDir . 'banner/';
        $logoDir = $shopDir . 'logo/';

        if (!is_dir($bannerDir)) {
          mkdir($bannerDir, 0777, true);
        }
        if (!is_dir($logoDir)) {
          mkdir($logoDir, 0777, true);
        }

        $bannerPath = null;
        if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
          $bannerExtension = strtolower(pathinfo($_FILES['banner']['name'], PATHINFO_EXTENSION));
          $bannerFileName = time() . '_' . uniqid() . '.' . $bannerExtension;
          $bannerPath = $bannerDir . $bannerFileName;

          $processed = $imageProcessor->processImage($_FILES['banner']['tmp_name'], $bannerPath, 'banner', true);

          if (!$processed) {
            $mysqli->query("DELETE FROM shops WHERE id = $shopId");
            echo json_encode(['success' => false, 'message' => 'Failed to process banner image']);
            exit;
          }
        }

        $logoPath = null;
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
          $logoExtension = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
          $logoFileName = time() . '_' . uniqid() . '.' . $logoExtension;
          $logoPath = $logoDir . $logoFileName;

          $processed = $imageProcessor->processImage($_FILES['logo']['tmp_name'], $logoPath, 'logo', false);

          if (!$processed) {
            if ($bannerPath && file_exists($bannerPath)) unlink($bannerPath);
            $mysqli->query("DELETE FROM shops WHERE id = $shopId");
            echo json_encode(['success' => false, 'message' => 'Failed to process logo image']);
            exit;
          }
        }

        $updateStmt = $mysqli->prepare("UPDATE shops SET banner = ?, logo = ? WHERE id = ?");
        $updateStmt->bind_param("ssi", $bannerPath, $logoPath, $shopId);
        $updateStmt->execute();
        $updateStmt->close();

        // Handle amenities
        if (isset($_POST['amenities']) && is_array($_POST['amenities'])) {
          foreach ($_POST['amenities'] as $amenityId) {
            $amenityId = intval($amenityId);
            if ($amenityId > 0) {
              $amenityStmt = $mysqli->prepare("INSERT INTO shop_amenities (shop_id, amenity_id, created_at) VALUES (?, ?, NOW())");
              $amenityStmt->bind_param("ii", $shopId, $amenityId);
              $amenityStmt->execute();
              $amenityStmt->close();
            }
          }
        }

        echo json_encode(['success' => true, 'message' => 'Shop created successfully']);
        exit;
      } else {
        $id = intval($_POST['id']);
        $checkStmt = $mysqli->prepare("SELECT id, banner, logo FROM shops WHERE id = ? AND owner_id = ?");
        $checkStmt->bind_param("ii", $id, $ownerId);
        $checkStmt->execute();
        $result = $checkStmt->get_result();
        $existingShop = $result->fetch_assoc();
        $checkStmt->close();

        if (!$existingShop) {
          echo json_encode(['success' => false, 'message' => 'Shop not found or unauthorized']);
          exit;
        }
        $shopDir = $baseUploadDir . $id . '/';
        $bannerDir = $shopDir . 'banner/';
        $logoDir = $shopDir . 'logo/';

        if (!is_dir($bannerDir)) {
          mkdir($bannerDir, 0777, true);
        }
        if (!is_dir($logoDir)) {
          mkdir($logoDir, 0777, true);
        }

        $bannerPath = null;
        if (isset($_FILES['banner']) && $_FILES['banner']['error'] === UPLOAD_ERR_OK) {
          $bannerExtension = strtolower(pathinfo($_FILES['banner']['name'], PATHINFO_EXTENSION));
          $bannerFileName = time() . '_' . uniqid() . '.' . $bannerExtension;
          $bannerPath = $bannerDir . $bannerFileName;

          $processed = $imageProcessor->processImage($_FILES['banner']['tmp_name'], $bannerPath, 'banner', true);

          if (!$processed) {
            echo json_encode(['success' => false, 'message' => 'Failed to process banner image']);
            exit;
          }
        }

        $logoPath = null;
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
          $logoExtension = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
          $logoFileName = time() . '_' . uniqid() . '.' . $logoExtension;
          $logoPath = $logoDir . $logoFileName;
          $processed = $imageProcessor->processImage($_FILES['logo']['tmp_name'], $logoPath, 'logo', false);
          if (!$processed) {
            if ($bannerPath && file_exists($bannerPath)) unlink($bannerPath);
            echo json_encode(['success' => false, 'message' => 'Failed to process logo image']);
            exit;
          }
        }
        $finalBanner = $bannerPath ? $bannerPath : $existingShop['banner'];
        $finalLogo = $logoPath ? $logoPath : $existingShop['logo'];
        if (empty($finalBanner)) {
          if ($bannerPath && file_exists($bannerPath)) unlink($bannerPath);
          if ($logoPath && file_exists($logoPath)) unlink($logoPath);
          echo json_encode(['success' => false, 'message' => 'Banner image is required']);
          exit;
        }
        $latValue = $latitude !== null ? $latitude : null;
        $lngValue = $longitude !== null ? $longitude : null;
        $feeValue = $entranceFee !== null ? $entranceFee : null;

        $stmt = $mysqli->prepare("UPDATE shops SET category_id = ?, city_id = ?, township_id = ?, name = ?, address = ?, phone = ?, description = ?, banner = ?, logo = ?, opening_hours = ?, closing_hours = ?, opening_days = ?, closing_days = ?, website = ?, latitude = ?, longitude = ?, entrance_fee = ?, updated_at = NOW() WHERE id = ? AND owner_id = ?");

        $stmt->bind_param(
          "iiisssssssssssdddii",
          $categoryId,
          $cityId,
          $townshipId,
          $name,
          $address,
          $phone,
          $description,
          $finalBanner,
          $finalLogo,
          $openingHours,
          $closingHours,
          $openingDays,
          $closingDays,
          $website,
          $latValue,
          $lngValue,
          $feeValue,
          $id,
          $ownerId
        );

        if ($stmt->execute()) {
          if ($bannerPath && $existingShop['banner'] && file_exists($existingShop['banner'])) {
            unlink($existingShop['banner']);
          }
          if ($logoPath && $existingShop['logo'] && file_exists($existingShop['logo'])) {
            unlink($existingShop['logo']);
          }

          // Update amenities - delete existing and insert new ones
          $mysqli->query("DELETE FROM shop_amenities WHERE shop_id = $id");
          if (isset($_POST['amenities']) && is_array($_POST['amenities'])) {
            foreach ($_POST['amenities'] as $amenityId) {
              $amenityId = intval($amenityId);
              if ($amenityId > 0) {
                $amenityStmt = $mysqli->prepare("INSERT INTO shop_amenities (shop_id, amenity_id, created_at) VALUES (?, ?, NOW())");
                $amenityStmt->bind_param("ii", $id, $amenityId);
                $amenityStmt->execute();
                $amenityStmt->close();
              }
            }
          }

          echo json_encode(['success' => true, 'message' => 'Shop updated successfully']);
        } else {
          if ($bannerPath && file_exists($bannerPath)) unlink($bannerPath);
          if ($logoPath && file_exists($logoPath)) unlink($logoPath);
          echo json_encode(['success' => false, 'message' => 'Error updating shop: ' . $stmt->error]);
        }
        $stmt->close();
      }
      exit;
    }

    if ($_POST['action'] === 'delete') {
      $id = intval($_POST['id']);
      $checkStmt = $mysqli->prepare("SELECT id, banner, logo FROM shops WHERE id = ? AND owner_id = ?");
      $checkStmt->bind_param("ii", $id, $ownerId);
      $checkStmt->execute();
      $result = $checkStmt->get_result();
      $shop = $result->fetch_assoc();
      $checkStmt->close();

      if (!$shop) {
        echo json_encode(['success' => false, 'message' => 'Shop not found or unauthorized']);
        exit;
      }

      $stmt = $mysqli->prepare("DELETE FROM shops WHERE id = ? AND owner_id = ?");
      $stmt->bind_param("ii", $id, $ownerId);

      if ($stmt->execute()) {
        if ($shop['banner'] && file_exists($shop['banner'])) {
          unlink($shop['banner']);
        }
        if ($shop['logo'] && file_exists($shop['logo'])) {
          unlink($shop['logo']);
        }
        echo json_encode(['success' => true, 'message' => 'Shop deleted successfully']);
      } else {
        echo json_encode(['success' => false, 'message' => 'Error deleting shop']);
      }
      $stmt->close();
      exit;
    }
  } catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
    exit;
  }
}

$shops = [];
$result = $mysqli->query("SELECT s.*, c.name as category_name, ci.name as city_name, t.name as township_name 
                          FROM shops s 
                          LEFT JOIN categories c ON s.category_id = c.id 
                          LEFT JOIN cities ci ON s.city_id = ci.id 
                          LEFT JOIN townships t ON s.township_id = t.id 
                          WHERE s.owner_id = {$ownerId} 
                          ORDER BY s.created_at DESC");
if ($result) {
  $shops = $result->fetch_all(MYSQLI_ASSOC);
}

$categories = [];
$result = $mysqli->query("SELECT id, name FROM categories ORDER BY name");
if ($result) {
  $categories = $result->fetch_all(MYSQLI_ASSOC);
}

$cities = [];
$result = $mysqli->query("SELECT id, name FROM cities ORDER BY name");
if ($result) {
  $cities = $result->fetch_all(MYSQLI_ASSOC);
}

$amenities = [];
$result = $mysqli->query("SELECT id, name FROM amenities ORDER BY name");
if ($result) {
  $amenities = $result->fetch_all(MYSQLI_ASSOC);
}

require "./layouts/header.php";
require "./layouts/shop_owner_sidebar.php";
?>
<main style="margin-top: 100px;">
  <div class="container">
    <div class="row">
      <div class="col-12">
        <div class="card shadow">
          <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">My Shops Management</h4>
            <button class="btn btn-light btn-sm" onclick="openCreateModal()">
              <i class="fas fa-plus"></i> Add New Shop
            </button>
          </div>
          <div class="card-body">
            <div id="alertContainer"></div>
            <div class="table-responsive">
              <table class="table table-striped table-hover">
                <thead class="table-dark">
                  <tr>
                    <th width="5%">#</th>
                    <th width="15%">Name</th>
                    <th width="10%">Category</th>
                    <th width="10%">Location</th>
                    <th width="10%">Phone</th>
                    <th width="10%">Status</th>
                    <th width="10%">Views</th>
                    <th width="15%">Created</th>
                    <th width="15%">Actions</th>
                  </tr>
                </thead>
                <tbody id="shopTableBody">
                  <?php if (empty($shops)): ?>
                    <tr>
                      <td colspan="9" class="text-center text-muted">No shops found. Create your first shop!</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($shops as $index => $shop): ?>
                      <tr id="shop-<?= $shop['id'] ?>">
                        <td><?= $index + 1 ?></td>
                        <td><strong><?= e($shop['name']) ?></strong></td>
                        <td><?= e($shop['category_name']) ?></td>
                        <td><?= e($shop['city_name']) ?>, <?= e($shop['township_name']) ?></td>
                        <td><?= e($shop['phone']) ?></td>
                        <td>
                          <div class="form-check form-switch">
                            <input class="form-check-input status-toggle" type="checkbox" role="switch"
                              id="status_<?= $shop['id'] ?>" data-id="<?= $shop['id'] ?>"
                              <?= $shop['is_active'] ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="status_<?= $shop['id'] ?>" id="label_status_<?= $shop['id'] ?>">
                              <?= $shop['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-warning text-dark">Inactive</span>' ?>
                            </label>
                          </div>
                        </td>
                        <td><?= number_format($shop['view_count']) ?></td>
                        <td><?= date('M d, Y', strtotime($shop['created_at'])) ?></td>
                        <td>
                          <button class="btn btn-sm btn-warning" onclick='editShop(<?= e(json_encode($shop), ENT_QUOTES) ?>)'>
                            <i class="fas fa-edit"></i>
                          </button>
                          <button class="btn btn-sm btn-danger" onclick="deleteShop(<?= $shop['id'] ?>)">
                            <i class="fas fa-trash"></i>
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <nav aria-label="Shop pagination" class="mt-4">
              <ul class="pagination pagination-circle justify-content-center" id="shopPagination">
              </ul>
            </nav>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="shopModal" tabindex="-1" aria-labelledby="shopModalLabel" aria-hidden="true">
    <!-- Modal content remains same, just ensuring we don't break anything contextually -->
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title" id="shopModalLabel">Add New Shop</h5>
          <button type="button" class="btn-close btn-close-white" data-mdb-ripple-init data-mdb-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="shopForm" enctype="multipart/form-data">
          <div class="modal-body">
            <input type="hidden" id="shopId" name="id">
            <input type="hidden" id="formAction" name="action" value="create">

            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="shopName" class="form-label">Shop Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="shopName" name="name" />
                <div class="invalid-feedback d-block" id="nameError"></div>
              </div>

              <div class="col-md-6 mb-3">
                <label for="shopCategory" class="form-label">Category <span class="text-danger">*</span></label>
                <select class="form-select" id="shopCategory" name="category_id">
                  <option value="">Select Category</option>
                  <?php foreach ($categories as $category): ?>
                    <option value="<?= $category['id'] ?>"><?= e($category['name']) ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback d-block" id="categoryError"></div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-4 mb-3">
                <label for="shopCity" class="form-label">City <span class="text-danger">*</span></label>
                <select class="form-select" id="shopCity" name="city_id" onchange="loadTownships()">
                  <option value="">Select City</option>
                  <?php foreach ($cities as $city): ?>
                    <option value="<?= $city['id'] ?>"><?= e($city['name']) ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback d-block" id="cityError"></div>
              </div>

              <div class="col-md-4 mb-3">
                <label for="shopTownship" class="form-label">Township <span class="text-danger">*</span></label>
                <select class="form-select" id="shopTownship" name="township_id">
                  <option value="">Select Township</option>
                </select>
                <div class="invalid-feedback d-block" id="townshipError"></div>
              </div>

              <div class="col-md-4 mb-3">
                <label for="shopPhone" class="form-label">Phone <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="shopPhone" name="phone" />
                <div class="invalid-feedback d-block" id="phoneError"></div>
              </div>
            </div>

            <div class="mb-3">
              <label for="shopAddress" class="form-label">Address <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="shopAddress" name="address" />
              <div class="invalid-feedback d-block" id="addressError"></div>
            </div>

            <div class="mb-3">
              <label for="shopDescription" class="form-label">Description</label>
              <textarea class="form-control" id="shopDescription" name="description" rows="3"></textarea>
            </div>

            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="shopBanner" class="form-label">Banner Image <span class="text-danger" id="bannerRequired">*</span></label>
                <input type="file" class="form-control" id="shopBanner" name="banner" accept="image/*" />
                <small class="text-muted">Max 5MB. JPEG, PNG, GIF, or WebP</small>
                <div class="invalid-feedback d-block" id="bannerError"></div>
                <div id="bannerPreview" class="mt-2"></div>
              </div>

              <div class="col-md-6 mb-3">
                <label for="shopLogo" class="form-label">Logo Image</label>
                <input type="file" class="form-control" id="shopLogo" name="logo" accept="image/*" />
                <small class="text-muted">Max 2MB. JPEG, PNG, GIF, or WebP</small>
                <div class="invalid-feedback d-block" id="logoError"></div>
                <div id="logoPreview" class="mt-2"></div>
              </div>
            </div>

            <div class="row">
              <div class="col-md-3 mb-3">
                <label for="shopOpeningHours" class="form-label">Opening Hours</label>
                <input type="time" class="form-control" id="shopOpeningHours" name="opening_hours" />
              </div>

              <div class="col-md-3 mb-3">
                <label for="shopClosingHours" class="form-label">Closing Hours</label>
                <input type="time" class="form-control" id="shopClosingHours" name="closing_hours" />
              </div>

              <div class="col-md-3 mb-3">
                <label for="shopOpeningDays" class="form-label">Opening Days</label>
                <input type="text" class="form-control" id="shopOpeningDays" name="opening_days" placeholder="e.g., Mon-Fri" />
              </div>

              <div class="col-md-3 mb-3">
                <label for="shopClosingDays" class="form-label">Closing Days</label>
                <input type="text" class="form-control" id="shopClosingDays" name="closing_days" placeholder="e.g., Sunday" />
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label">Location</label>
              <div class="input-group mb-2">
                <input type="text" class="form-control" id="locationSearch" placeholder="Search location (e.g., Mandalay Palace, 78th Street)">
                <button type="button" class="btn btn-primary" onclick="searchLocation()">
                  <i class="fas fa-search"></i> Search
                </button>
              </div>
              <div class="d-flex gap-2 mb-2">
                <button type="button" class="btn btn-success" onclick="useMyLocation()">
                  <i class="fas fa-location-arrow"></i> Use My GPS Location
                </button>
                <button type="button" class="btn btn-outline-secondary" onclick="clearLocation()">
                  <i class="fas fa-times"></i> Clear Location
                </button>
              </div>
              <div class="alert alert-info py-2 px-3 mb-2" style="font-size: 0.875rem;">
                <i class="fas fa-map-marker-alt"></i> <strong>Click on the map</strong> to set your shop location, or search/use GPS.
              </div>
              <div id="map" style="height: 400px; border: 1px solid #ddd; border-radius: 5px; margin-bottom: 10px;"></div>
              <div class="row">
                <div class="col-md-6">
                  <label for="shopLatitude" class="form-label">Latitude</label>
                  <input type="number" step="any" class="form-control" id="shopLatitude" name="latitude" readonly />
                  <small class="text-muted">Click on map to set location</small>
                  <div class="invalid-feedback d-block" id="latitudeError"></div>
                </div>
                <div class="col-md-6">
                  <label for="shopLongitude" class="form-label">Longitude</label>
                  <input type="number" step="any" class="form-control" id="shopLongitude" name="longitude" readonly />
                  <small class="text-muted">Click on map to set location</small>
                  <div class="invalid-feedback d-block" id="longitudeError"></div>
                </div>
              </div>
            </div>

            <div class="mb-3">
              <label for="shopEntranceFee" class="form-label">Entrance Fee (MMK)</label>
              <input type="number" step="0.01" min="0" class="form-control" id="shopEntranceFee" name="entrance_fee" />
              <div class="invalid-feedback d-block" id="entranceFeeError"></div>
            </div>

            <div class="mb-3">
              <label for="shopWebsite" class="form-label">Website</label>
              <input type="url" class="form-control" id="shopWebsite" name="website" placeholder="https://example.com" />
              <div class="invalid-feedback d-block" id="websiteError"></div>
            </div>

            <div class="mb-3">
              <label class="form-label">Amenities</label>
              <div class="border rounded p-3" style="max-height: 200px; overflow-y: auto;">
                <?php if (empty($amenities)): ?>
                  <p class="text-muted mb-0"><em>No amenities available. Please contact admin to add amenities.</em></p>
                <?php else: ?>
                  <div class="row">
                    <?php foreach ($amenities as $amenity): ?>
                      <div class="col-md-6 mb-2">
                        <div class="form-check">
                          <input class="form-check-input amenity-checkbox" type="checkbox" name="amenities[]" value="<?= $amenity['id'] ?>" id="amenity-<?= $amenity['id'] ?>">
                          <label class="form-check-label" for="amenity-<?= $amenity['id'] ?>">
                            <?= e($amenity['name']) ?>
                          </label>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>
              <small class="text-muted">Select all amenities available at your shop</small>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-mdb-ripple-init data-mdb-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary" id="submitBtn">Save Shop</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</main>

<style>
  .invalid-feedback {
    display: none;
    color: #dc3545;
    font-size: 0.875rem;
    margin-top: 0.25rem;
  }

  .invalid-feedback:not(:empty) {
    display: block !important;
  }

  .form-control.is-invalid,
  .form-select.is-invalid {
    border-color: #dc3545;
  }
</style>

<script>
  // Configuration
  const defaultCenter = [21.9588, 96.0891]; // Mandalay, Myanmar
  const defaultZoom = 13;
  let map = null,
    marker = null,
    currentPage = 1,
    allRows = [];
  const itemsPerPage = 10;

  const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 4000,
    timerProgressBar: true,
    didOpen: (t) => {
      t.onmouseenter = Swal.stopTimer;
      t.onmouseleave = Swal.resumeTimer;
    }
  });

  const showAlert = (type, msg) => Toast.fire({
    icon: {
      success: 'success',
      danger: 'error',
      warning: 'warning',
      info: 'info'
    } [type] || 'info',
    title: msg
  });

  function loadTownships(cityId, selectedId) {
    const $township = $('#shopTownship').html('<option value="">Select Township</option>');
    if (!cityId) return;

    $.getJSON(`api/townships.php?city_id=${cityId}`, data => {
      if (data.success && data.townships) {
        data.townships.forEach(t => {
          $township.append(`<option value="${t.id}" ${selectedId == t.id ? 'selected' : ''}>${t.name}</option>`);
        });
      }
    });
  }

  function initMap() {
    if (map) map.remove();
    map = L.map('map').setView(defaultCenter, defaultZoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap',
      maxZoom: 19
    }).addTo(map);
    map.on('click', e => setLocation(e.latlng.lat, e.latlng.lng));
    setTimeout(() => map.invalidateSize(), 200);
  }

  function setLocation(lat, lng) {
    if (marker) map.removeLayer(marker);
    marker = L.marker([lat, lng]).addTo(map);
    map.setView([lat, lng], 15);
    $('#shopLatitude').val(lat.toFixed(8));
    $('#shopLongitude').val(lng.toFixed(8));
  }

  function clearLocation() {
    if (marker) {
      map.removeLayer(marker);
      marker = null;
    }
    $('#shopLatitude, #shopLongitude').val('');
    map.setView(defaultCenter, defaultZoom);
  }

  function searchLocation() {
    const query = $('#locationSearch').val().trim();
    if (!query) return showAlert('warning', 'Please enter a location');

    const $btn = $('button[onclick="searchLocation()"]');
    const origHtml = $btn.html();
    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

    const cb = 'cb_' + Date.now();
    window[cb] = data => {
      delete window[cb];
      $(`script[data-cb="${cb}"]`).remove();
      $btn.prop('disabled', false).html(origHtml);
      if (data?.length) {
        setLocation(parseFloat(data[0].lat), parseFloat(data[0].lon));
        showAlert('success', 'Found: ' + data[0].display_name.substring(0, 50) + '...');
      } else showAlert('warning', 'Not found. Click on map instead.');
    };

    $('<script>').attr('data-cb', cb)
      .attr('src', `https://nominatim.openstreetmap.org/search?format=json&json_callback=${cb}&q=${encodeURIComponent(query + ', Myanmar')}&limit=1`)
      .appendTo('body');

    setTimeout(() => {
      if (window[cb]) {
        delete window[cb];
        $btn.prop('disabled', false).html(origHtml);
        showAlert('warning', 'Search timed out');
      }
    }, 10000);
  }

  function useMyLocation() {
    if (!navigator.geolocation) return showAlert('danger', 'Geolocation not supported');

    const $btn = $('button[onclick="useMyLocation()"]');
    const origHtml = $btn.html();
    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Getting GPS...');
    showAlert('info', 'Requesting GPS...');

    navigator.geolocation.getCurrentPosition(
      pos => {
        const {
          latitude: lat,
          longitude: lng,
          accuracy
        } = pos.coords;
        setLocation(lat, lng);
        const msg = accuracy <= 50 ? 'Excellent' : accuracy <= 100 ? 'Good' : 'Low accuracy';
        showAlert(accuracy > 100 ? 'warning' : 'success', `GPS set! ${Math.round(accuracy)}m (${msg})`);
        $btn.prop('disabled', false).html(origHtml);
      },
      err => {
        const msgs = {
          1: 'Permission denied',
          2: 'GPS unavailable',
          3: 'Timeout'
        };
        showAlert('danger', msgs[err.code] || 'Unable to get location');
        $btn.prop('disabled', false).html(origHtml);
      }, {
        enableHighAccuracy: true,
        timeout: 30000,
        maximumAge: 0
      }
    );
  }

  function clearErrors() {
    $('.is-invalid').removeClass('is-invalid');
    $('.invalid-feedback').text('').hide();
  }

  function showFieldError(field, msg) {
    $(`#shop${field.charAt(0).toUpperCase() + field.slice(1)}`).addClass('is-invalid');
    $(`#${field}Error`).text(msg).show();
  }

  function openCreateModal() {
    $('#shopModalLabel').text('Add New Shop');
    $('#shopForm')[0].reset();
    $('#shopId, #shopLatitude, #shopLongitude').val('');
    $('#formAction').val('create');
    $('#submitBtn').text('Save Shop');
    $('#bannerRequired').show();
    $('#bannerPreview, #logoPreview').html('');
    $('#shopTownship').html('<option value="">Select Township</option>');
    $('.amenity-checkbox').prop('checked', false);
    clearErrors();
    new mdb.Modal($('#shopModal')[0]).show();
    setTimeout(initMap, 300);
  }

  function editShop(shop) {
    $('#shopModalLabel').text('Edit Shop');
    $('#shopId').val(shop.id);
    $('#shopName').val(shop.name);
    $('#shopCategory').val(shop.category_id);
    $('#shopCity').val(shop.city_id);
    $('#shopAddress').val(shop.address);
    $('#shopPhone').val(shop.phone);
    $('#shopDescription').val(shop.description || '');
    $('#shopOpeningHours').val(shop.opening_hours || '');
    $('#shopClosingHours').val(shop.closing_hours || '');
    $('#shopOpeningDays').val(shop.opening_days || '');
    $('#shopClosingDays').val(shop.closing_days || '');
    $('#shopWebsite').val(shop.website || '');
    $('#shopLatitude').val(shop.latitude || '');
    $('#shopLongitude').val(shop.longitude || '');
    $('#shopEntranceFee').val(shop.entrance_fee || '');
    $('#formAction').val('update');
    $('#submitBtn').text('Update Shop');
    $('#bannerRequired').hide();

    loadTownships(shop.city_id, shop.township_id);

    $('#bannerPreview').html(shop.banner ? `<img src="${shop.banner}" class="img-thumbnail" style="max-width:200px;max-height:100px">` : '');
    $('#logoPreview').html(shop.logo ? `<img src="${shop.logo}" class="img-thumbnail" style="max-width:100px;max-height:100px">` : '');

    // Load amenities for this shop
    $('.amenity-checkbox').prop('checked', false);
    $.getJSON(`api/shop_amenities.php?shop_id=${shop.id}`, data => {
      if (data.success && data.amenities) {
        data.amenities.forEach(amenityId => {
          $(`#amenity-${amenityId}`).prop('checked', true);
        });
      }
    });

    clearErrors();
    new mdb.Modal($('#shopModal')[0]).show();
    setTimeout(() => {
      initMap();
      if (shop.latitude && shop.longitude) setLocation(parseFloat(shop.latitude), parseFloat(shop.longitude));
    }, 300);
  }

  function deleteShop(id) {
    Swal.fire({
      title: 'Delete Shop?',
      text: 'This cannot be undone!',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      confirmButtonText: 'Yes, delete!'
    }).then(result => {
      if (result.isConfirmed) {
        $.post(location.href, {
            action: 'delete',
            id
          }, 'json')
          .done(data => {
            if (data.success) {
              showAlert('success', data.message);
              $(`#shop-${id}`).fadeOut(() => $(this).remove());
            } else showAlert('danger', data.message);
          })
          .fail(() => showAlert('danger', 'Error occurred'));
      }
    });
  }

  function initPagination() {
    allRows = $('#shopTableBody tr').not(':has(td[colspan])').toArray();
    if (!allRows.length) {
      $('#shopPagination').hide();
      return;
    }
    renderPage(1);
  }

  function renderPage(page) {
    currentPage = page;
    const start = (page - 1) * itemsPerPage;
    const $tbody = $('#shopTableBody').empty();
    const rows = allRows.slice(start, start + itemsPerPage);

    if (!rows.length) {
      $tbody.html('<tr><td colspan="9" class="text-center text-muted">No shops found</td></tr>');
      return;
    }
    rows.forEach((row, i) => {
      const $row = $(row).clone();
      $row.find('td:first').text(start + i + 1);
      $tbody.append($row);
    });
    renderPagination();
  }

  function renderPagination() {
    const total = Math.ceil(allRows.length / itemsPerPage);
    const $pg = $('#shopPagination').empty();
    if (total <= 1) {
      $pg.hide();
      return;
    }
    $pg.show();

    $pg.append(`<li class="page-item ${currentPage === 1 ? 'disabled' : ''}"><a class="page-link" href="#" onclick="changePage(${currentPage-1});return false">Previous</a></li>`);
    for (let i = 1; i <= total; i++) {
      if (i === 1 || i === total || (i >= currentPage - 2 && i <= currentPage + 2)) {
        $pg.append(`<li class="page-item ${i === currentPage ? 'active' : ''}"><a class="page-link" href="#" onclick="changePage(${i});return false">${i}</a></li>`);
      } else if (i === currentPage - 3 || i === currentPage + 3) {
        $pg.append('<li class="page-item disabled"><a class="page-link">...</a></li>');
      }
    }
    $pg.append(`<li class="page-item ${currentPage === total ? 'disabled' : ''}"><a class="page-link" href="#" onclick="changePage(${currentPage+1});return false">Next</a></li>`);
  }

  function changePage(page) {
    const total = Math.ceil(allRows.length / itemsPerPage);
    if (page >= 1 && page <= total) renderPage(page);
  }

  $(function() {
    $('#shopCity').on('change', function() {
      loadTownships($(this).val());
    });

    $('#locationSearch').on('keypress', e => {
      if (e.key === 'Enter') {
        e.preventDefault();
        searchLocation();
      }
    });

    $('#shopBanner').on('change', function() {
      const file = this.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = e => $('#bannerPreview').html(`<img src="${e.target.result}" class="img-thumbnail" style="max-width:200px;max-height:100px">`);
        reader.readAsDataURL(file);
      }
    });

    $('#shopLogo').on('change', function() {
      const file = this.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = e => $('#logoPreview').html(`<img src="${e.target.result}" class="img-thumbnail" style="max-width:100px;max-height:100px">`);
        reader.readAsDataURL(file);
      }
    });

    $('#shopForm').on('submit', function(e) {
      e.preventDefault();
      const $btn = $('#submitBtn').prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Saving...');
      const action = $('#formAction').val();
      clearErrors();

      $.ajax({
          url: location.href,
          type: 'POST',
          data: new FormData(this),
          processData: false,
          contentType: false,
          dataType: 'json'
        })
        .done(data => {
          if (data.success) {
            showAlert('success', data.message);
            mdb.Modal.getInstance($('#shopModal')[0]).hide();
            setTimeout(() => location.reload(), 1000);
          } else {
            // Show the main error message
            showAlert('danger', data.message || 'An error occurred');

            // Try to parse and show field-specific errors
            const errorMap = {
              'name': 'Name',
              'category': 'Category',
              'city': 'City',
              'township': 'Township',
              'address': 'Address',
              'phone': 'Phone',
              'banner': 'Banner',
              'logo': 'Logo',
              'latitude': 'Latitude',
              'longitude': 'Longitude',
              'entrance fee': 'EntranceFee',
              'website': 'Website'
            };

            if (data.message) {
              data.message.split(', ').forEach(msg => {
                const key = Object.keys(errorMap).find(k => msg.toLowerCase().includes(k));
                if (key) showFieldError(errorMap[key].toLowerCase(), msg);
              });
            }
          }
        })
        .fail((jqXHR, textStatus, errorThrown) => {
          console.error('AJAX Error:', textStatus, errorThrown);
          console.error('Response:', jqXHR.responseText);

          // Try to parse JSON error response
          let errorMessage = 'An error occurred while saving the shop.';
          try {
            const errorData = JSON.parse(jqXHR.responseText);
            if (errorData.message) {
              errorMessage = errorData.message;
            }
          } catch (e) {
            // If not JSON, show the raw response (truncated)
            if (jqXHR.responseText) {
              errorMessage = 'Server error: ' + jqXHR.responseText.substring(0, 200);
            }
          }

          showAlert('danger', errorMessage);
        })
        .always(() => $btn.prop('disabled', false).text(action === 'create' ? 'Save Shop' : 'Update Shop'));
    });

    initPagination();

    // Toggle Status Handler
    $(document).on('change', '.status-toggle', function(e) {
      e.preventDefault();
      const $toggle = $(this);
      const id = $toggle.data('id');
      const isChecked = $toggle.is(':checked');
      const status = isChecked ? 1 : 0;
      const $label = $(`#label_status_${id}`);

      $toggle.prop('checked', !isChecked);

      Swal.fire({
        title: 'Are you sure?',
        text: `Do you want to ${isChecked ? 'activate' : 'deactivate'} this shop?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, change it!'
      }).then((result) => {
        if (result.isConfirmed) {
          $toggle.prop('checked', isChecked);
          $toggle.prop('disabled', true);

          fetch('api/shop_owner_toggle_shop.php', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
              },
              body: JSON.stringify({
                shop_id: id,
                status: status
              })
            })
            .then(response => response.json())
            .then(data => {
              $toggle.prop('disabled', false);
              if (data.success) {
                if (status === 1) {
                  $label.html('<span class="badge bg-success">Active</span>');
                  showAlert('success', 'Shop activated successfully');
                } else {
                  $label.html('<span class="badge bg-warning text-dark">Inactive</span>');
                  showAlert('info', 'Shop deactivated');
                }
              } else {
                $toggle.prop('checked', !isChecked);
                showAlert('danger', data.message || 'Failed to update status');
              }
            })
            .catch(error => {
              $toggle.prop('disabled', false);
              $toggle.prop('checked', !isChecked);
              console.error('Error:', error);
              showAlert('danger', 'An error occurred');
            });
        }
      });
    });
  });
</script>

<?php
require "./layouts/footer.php";
?>