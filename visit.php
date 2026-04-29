<?php
require_once 'auth.php';
requireLogin();
require_once 'includes/helpers.php';
require_once 'requires/common.php';
requireRole('end_user');
$mysqli = getDB();
$currentUser = getCurrentUser();

// Get user location
$userLat = $_SESSION['user_lat'] ?? null;
$userLon = $_SESSION['user_lon'] ?? null;

if (!$userLat || !$userLon) {
  $ipLocation = getUserLocationFromIP();
  if ($ipLocation) {
    $userLat = $ipLocation['lat'];
    $userLon = $ipLocation['lon'];
  }
}

if (!$userLat || !$userLon) {
  $userLat = 21.9162;
  $userLon = 96.1956;
}

// Fetch user's recently visited shops
$visitedShops = [];
if ($currentUser) {
  $query = "SELECT 
              s.id, s.name, s.banner, s.description, s.latitude, s.longitude,
              c.name as category_name,
              ct.name as city_name,
              t.name as township_name,
              v.visit_count,
              v.last_visited,
              AVG(r.rating) as avg_rating,
              COUNT(DISTINCT r.id) as review_count
            FROM user_shop_visits v
            INNER JOIN shops s ON v.shop_id = s.id
            LEFT JOIN categories c ON s.category_id = c.id
            LEFT JOIN cities ct ON s.city_id = ct.id
            LEFT JOIN townships t ON s.township_id = t.id
            LEFT JOIN reviews r ON s.id = r.shop_id
            WHERE v.user_id = ? AND s.is_active = 1
            GROUP BY s.id, v.visit_count, v.last_visited
            ORDER BY v.last_visited DESC
            LIMIT 50";

  $stmt = $mysqli->prepare($query);
  if ($stmt) {
    $stmt->bind_param("i", $currentUser['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
      // Calculate distance
      if ($userLat && $userLon && $row['latitude'] && $row['longitude']) {
        $row['distance_km'] = DistanceHelper::calculateHaversineDistance(
          $userLat,
          $userLon,
          $row['latitude'],
          $row['longitude']
        );
      }
      $visitedShops[] = $row;
    }
    $stmt->close();
  }
}

// Fetch user's recently viewed products
$viewedProducts = [];
if ($currentUser) {
  $query = "SELECT 
              p.id, p.name, p.image, p.price, p.is_top_sell,
              s.name as shop_name, s.id as shop_id,
              c.name as category_name,
              v.view_count,
              v.last_viewed
            FROM user_product_views v
            INNER JOIN products p ON v.product_id = p.id
            INNER JOIN shops s ON p.shop_id = s.id
            LEFT JOIN categories c ON s.category_id = c.id
            WHERE v.user_id = ? AND p.is_active = 1
            ORDER BY v.last_viewed DESC
            LIMIT 50";

  $stmt = $mysqli->prepare($query);
  if ($stmt) {
    $stmt->bind_param("i", $currentUser['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
      $viewedProducts[] = $row;
    }
    $stmt->close();
  }
}

require_once 'layouts/header.php';
?>

<!-- Header Section -->
<div class="bg-primary bg-gradient text-white py-5" style="margin-top: 56px;">
  <div class="container py-4">
    <h1 class="display-5 fw-bold mb-3">
      <i class="fas fa-history me-2"></i>Your Visit History
    </h1>
    <p class="lead mb-0">Shops you've recently viewed</p>
  </div>
</div>

<!-- Visited Shops Grid -->
<main class="py-4">
  <div class="container my-4">
    <?php if (empty($visitedShops)): ?>
      <div class="text-center py-5">
        <i class="fas fa-inbox text-muted mb-3" style="font-size: 5rem; opacity: 0.3;"></i>
        <h3 class="text-secondary">No Visit History</h3>
        <p class="text-muted">You haven't visited any shops yet.</p>
        <a href="shop_list.php" class="btn btn-primary mt-3">
          <i class="fas fa-search me-2"></i>Browse Shops
        </a>
      </div>
    <?php else: ?>
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="mb-0">
          <i class="fas fa-clock text-primary me-2"></i>
          <?= count($visitedShops) ?> shop<?= count($visitedShops) !== 1 ? 's' : '' ?> visited
        </h5>
      </div>

      <div class="row g-4">
        <?php foreach ($visitedShops as $shop): ?>
          <?php
          $bannerImage = !empty($shop['banner'])
            ? 'assets/image/shop/' . $shop['id'] . '/banner/' . $shop['banner']
            : 'uploads/HomepagePhoto.jpg';

          if (!file_exists($bannerImage)) {
            $bannerImage = 'uploads/HomepagePhoto.jpg';
          }

          $location = array_filter([$shop['city_name'], $shop['township_name']]);
          $locationStr = implode(' • ', $location);

          $description = $shop['description'] ?
            (strlen($shop['description']) > 120 ? substr($shop['description'], 0, 120) . '...' : $shop['description']) : '';
          ?>

          <div class="col-md-6 col-lg-4">
            <a href="shop.php?shop=<?= $shop['id'] ?>" class="text-decoration-none">
              <div class="card h-100 shadow-sm hover-shadow" style="transition: all 0.3s;">
                <div class="position-relative">
                  <img src="<?= e($bannerImage) ?>" class="card-img-top" alt="<?= e($shop['name']) ?>"
                    style="height: 200px; object-fit: cover;">
                  <div class="position-absolute top-0 end-0 m-2">
                    <span class="badge bg-dark bg-opacity-75">
                      <i class="fas fa-eye me-1"></i><?= $shop['visit_count'] ?> visit<?= $shop['visit_count'] !== 1 ? 's' : '' ?>
                    </span>
                  </div>
                </div>

                <div class="card-body">
                  <div class="d-flex justify-content-between align-items-start mb-2">
                    <?php if ($shop['category_name']): ?>
                      <span class="badge bg-primary"><?= e($shop['category_name']) ?></span>
                    <?php endif; ?>

                    <?php if (isset($shop['distance_km'])): ?>
                      <span class="badge <?= $shop['distance_km'] < 1 ? 'bg-success' : 'bg-info' ?>">
                        <i class="fas fa-location-arrow me-1"></i>
                        <?php if ($shop['distance_km'] < 1): ?>
                          <?= round($shop['distance_km'] * 1000) ?>m away
                        <?php else: ?>
                          <?= number_format($shop['distance_km'], 1) ?>km away
                        <?php endif; ?>
                      </span>
                    <?php endif; ?>
                  </div>

                  <h5 class="card-title text-dark fw-bold"><?= e($shop['name']) ?></h5>

                  <?php if ($locationStr): ?>
                    <p class="text-muted small mb-2">
                      <i class="fas fa-map-marker-alt me-1"></i><?= e($locationStr) ?>
                    </p>
                  <?php endif; ?>

                  <?php if ($description): ?>
                    <p class="card-text text-secondary small"><?= e($description) ?></p>
                  <?php endif; ?>

                  <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top text-muted small">
                    <?php if ($shop['avg_rating']): ?>
                      <div class="d-flex align-items-center">
                        <i class="fas fa-star text-warning me-1"></i>
                        <span><?= number_format($shop['avg_rating'], 1) ?></span>
                      </div>
                    <?php endif; ?>

                    <div class="text-end">
                      <i class="far fa-clock me-1"></i>
                      <small><?= date('M d, Y', strtotime($shop['last_visited'])) ?></small>
                    </div>
                  </div>
                </div>
              </div>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Recently Viewed Products Section -->
    <div class="mt-5">
      <h4 class="mb-4">
        <i class="fas fa-box-open text-info me-2"></i>
        Recently Viewed Products
      </h4>

      <?php if (empty($viewedProducts)): ?>
        <div class="text-center py-5">
          <i class="fas fa-shopping-bag text-muted mb-3" style="font-size: 4rem; opacity: 0.3;"></i>
          <h5 class="text-secondary">No Products Viewed</h5>
          <p class="text-muted">You haven't viewed any products yet.</p>
        </div>
      <?php else: ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <p class="mb-0 text-muted">
            <i class="fas fa-eye text-info me-2"></i>
            <?= count($viewedProducts) ?> product<?= count($viewedProducts) !== 1 ? 's' : '' ?> viewed
          </p>
        </div>

        <div class="row g-4">
          <?php foreach ($viewedProducts as $product): ?>
            <?php
            $productImage = !empty($product['image'])
              ? $product['image']
              : 'uploads/HomepagePhoto.jpg';

            if (!file_exists($productImage)) {
              $productImage = 'uploads/HomepagePhoto.jpg';
            }
            ?>

            <div class="col-md-4 col-lg-3">
              <a href="product.php?product=<?= $product['id'] ?>" class="text-decoration-none">
                <div class="card h-100 shadow-sm hover-shadow" style="transition: all 0.3s;">
                  <div class="position-relative">
                    <img src="<?= e($productImage) ?>" class="card-img-top" alt="<?= e($product['name']) ?>"
                      style="height: 180px; object-fit: cover;">
                    <div class="position-absolute top-0 end-0 m-2">
                      <span class="badge bg-dark bg-opacity-75">
                        <i class="fas fa-eye me-1"></i><?= $product['view_count'] ?> view<?= $product['view_count'] !== 1 ? 's' : '' ?>
                      </span>
                    </div>
                    <?php if ($product['is_top_sell']): ?>
                      <div class="position-absolute top-0 start-0 m-2">
                        <span class="badge bg-danger">
                          <i class="fas fa-star me-1"></i>Top Seller
                        </span>
                      </div>
                    <?php endif; ?>
                  </div>

                  <div class="card-body">
                    <?php if ($product['category_name']): ?>
                      <span class="badge bg-info mb-2"><?= e($product['category_name']) ?></span>
                    <?php endif; ?>

                    <h6 class="card-title text-dark fw-bold"><?= e($product['name']) ?></h6>

                    <p class="text-primary fw-bold mb-2">
                      <?= number_format($product['price']) ?> MMK
                    </p>

                    <p class="text-muted small mb-2">
                      <i class="fas fa-store me-1"></i>
                      <a href="shop.php?shop=<?= $product['shop_id'] ?>" class="text-decoration-none text-muted">
                        <?= e($product['shop_name']) ?>
                      </a>
                    </p>

                    <div class="text-muted small border-top pt-2">
                      <i class="far fa-clock me-1"></i>
                      <small><?= date('M d, Y', strtotime($product['last_viewed'])) ?></small>
                    </div>
                  </div>
                </div>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<style>
  .hover-shadow {
    transition: all 0.3s ease;
  }

  .hover-shadow:hover {
    transform: translateY(-5px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
  }
</style>

<?php
require_once 'layouts/footer.php';
?>