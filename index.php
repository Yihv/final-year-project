<?php
require_once 'auth.php';
requireLogin();
require_once 'includes/helpers.php';
require_once 'requires/recommendations.php';
require_once 'requires/common.php';
requireRole('end_user');

$mysqli = getDB();
$recommendationHelper = new RecommendationHelper($mysqli);
$currentUser = getCurrentUser();

$userLat = $_SESSION['user_lat'] ?? null;
$userLon = $_SESSION['user_lon'] ?? null;
$userCity = $_SESSION['user_city'] ?? null;
$userCityId = null;

if (!$userLat || !$userLon || !$userCity) {
  $ipLocation = getUserLocationFromIP();
  if ($ipLocation) {
    $userLat = $ipLocation['lat'];
    $userLon = $ipLocation['lon'];
    $userCity = $ipLocation['city'] ?? null;
    $_SESSION['user_city'] = $userCity;
  }
}

if (!$userLat || !$userLon) {
  $userLat = 21.9162;
  $userLon = 96.1956;
  $userCity = $userCity ?? 'Mandalay';
}

if ($userCity) {
  $cityStmt = $mysqli->prepare("SELECT id FROM cities WHERE name LIKE ?");
  $citySearch = "%" . $userCity . "%";
  $cityStmt->bind_param("s", $citySearch);
  $cityStmt->execute();
  $cityResult = $cityStmt->get_result();
  if ($cityRow = $cityResult->fetch_assoc()) {
    $userCityId = $cityRow['id'];
  }
  $cityStmt->close();
}

// 1. Shops Near Me (Distance Based)
$nearbyShops = [];
if ($userLat && $userLon) {
  $nearbyShops = DistanceHelper::getPlacesWithinRadius($mysqli, $userLat, $userLon, 20, 4); // 20km radius, limit 4
}

// 2. Recommended Shops (User specific, filtered by City)
$userId = $currentUser['user_id'];
$recommendedShops = $recommendationHelper->getRecommendedShopsForUser($userId, 4, $userCityId);

if (count($recommendedShops) < 4) {
  foreach ($nearbyShops as $ns) {
    if (count($recommendedShops) >= 4) break;
    $exists = false;
    foreach ($recommendedShops as $rs) {
      if ($rs['id'] == $ns['id']) {
        $exists = true;
        break;
      }
    }
    if (!$exists) {
      $recommendedShops[] = $ns;
    }
  }
}


// 3. Most Viewed Shops (Filtered by City)
$cityFilter = $userCityId ? "AND s.city_id = $userCityId" : "";
$query = "
    SELECT s.*, c.name as category_name, AVG(r.rating) as avg_rating, COUNT(r.id) as review_count,
           t.name as township_name, ct.name as city_name 
    FROM shops s 
    LEFT JOIN categories c ON s.category_id = c.id 
    LEFT JOIN cities ct ON s.city_id = ct.id
    LEFT JOIN townships t ON s.township_id = t.id
    LEFT JOIN reviews r ON s.id = r.shop_id 
    WHERE s.is_active = 1 $cityFilter
    GROUP BY s.id 
    ORDER BY s.view_count DESC 
    LIMIT 4
";
$result = $mysqli->query($query);
$mostViewedShops = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// 4. Shops by Category (Top 3 categories)
$categories = $recommendationHelper->getUserFrequentCategories($userId, 3);
if (empty($categories)) {
  // Fallback to random categories
  $catQuery = "SELECT * FROM categories ORDER BY RAND() LIMIT 3";
  $categories = $mysqli->query($catQuery)->fetch_all(MYSQLI_ASSOC);
}

// 5. Top Selling Products (Filtered by City)
$topSellingProducts = $recommendationHelper->getTopSellingProducts(8, $userCityId);

?>
<?php include 'layouts/header.php'; ?>
<style>
  .shop-card {
    transition: transform 0.2s, box-shadow 0.2s;
    height: 100%;
    border: none;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
  }

  .shop-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
  }

  .shop-img-wrapper {
    height: 180px;
    overflow: hidden;
    position: relative;
  }

  .shop-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  .section-title {
    font-weight: 700;
    margin-bottom: 2rem;
    position: relative;
    display: inline-block;
  }

  .section-title::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 0;
    width: 50px;
    height: 3px;
    background: var(--pink, #ff6b6b);
    border-radius: 2px;
  }

  .badge-category {
    position: absolute;
    top: 10px;
    left: 10px;
    background: rgba(146, 242, 117, 0.9);
    color: #333;
    font-weight: 600;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 0.75rem;
  }

  .shop-rating {
    color: #ffc107;
    font-size: 0.9rem;
  }
</style>
</head>

<body>
  <header class="hero">
    <div class="container hero-content">
      <div class="location-pill">
        <span class="glyphicon glyphicon-map-marker"></span>
        <?= e($userCity ?? 'Myanmar') ?> • Discover within 15km
      </div>
      <h1>Find coffee corners, night bites, boutique stays.</h1>
      <p>Browse real shop profiles built by owners. Filter by vibe, see fresh promos, and jump right into a category feed.</p>
    </div>
  </header>

  <main class="container py-5">

    <!-- 1. Shops Near You (New Section) -->
    <?php if (!empty($nearbyShops)): ?>
      <section class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h2 class="section-title h3 m-0">Shops Near You</h2>
          <!-- Link to map or list with distance sort -->
          <!-- <a href="shop_list.php?sort=distance" class="text-decoration-none">View Map <i class="fas fa-arrow-right small"></i></a> -->
        </div>

        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
          <?php foreach ($nearbyShops as $shop): ?>
            <div class="col">
              <a href="shop.php?shop=<?= $shop['id'] ?>" class="text-decoration-none text-dark">
                <div class="card shop-card">
                  <div class="shop-img-wrapper d-flex align-items-center justify-content-center">
                    <?php if (!empty($shop['logo'])): ?>
                      <img src="<?= $shop['logo'] ?>" class="shop-img" alt="<?= e($shop['name']) ?>">
                      <span class="badge-category"><?= e($shop['category_name'] ?? 'Shop') ?></span>
                    <?php else: ?>
                      <i class="fas fa-image fa-4x" style="color: #ccc;"></i>
                    <?php endif; ?>
                  </div>
                  <div class="card-body">
                    <h5 class="card-title text-truncate"><?= e($shop['name']) ?></h5>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <div class="shop-rating">
                        <i class="fas fa-star"></i> <?= number_format($shop['avg_rating'] ?? 0, 1) ?>
                        <small class="text-muted">(<?= $shop['review_count'] ?? 0 ?>)</small>
                      </div>
                      <?php if (isset($shop['distance_km'])): ?>
                        <small class="text-primary fw-bold"><i class="fas fa-location-arrow"></i> <?= number_format($shop['distance_km'], 1) ?> km</small>
                      <?php endif; ?>
                    </div>
                    <p class="card-text small text-muted text-truncate"><i class="fas fa-map-marker-alt text-danger me-1"></i> <?= e($shop['township_name'] ?? $shop['city_name'] ?? 'No address') ?></p>
                  </div>
                </div>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <!-- 2. Recommended For You -->
    <section class="mb-5">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="section-title h3 m-0">Recommended For You</h2>
        <?php if (!empty($recommendedShops)): ?>
          <a href="shop_list.php?sort=recommended" class="text-decoration-none">View All <i class="fas fa-arrow-right small"></i></a>
        <?php endif; ?>
      </div>

      <?php if (empty($recommendedShops)): ?>
        <div class="alert alert-light text-center">Start exploring to get personalized recommendations!</div>
      <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
          <?php foreach ($recommendedShops as $shop): ?>
            <div class="col">
              <a href="shop.php?shop=<?= $shop['id'] ?>" class="text-decoration-none text-dark">
                <div class="card shop-card">
                  <div class="shop-img-wrapper d-flex align-items-center justify-content-center">
                    <?php if (!empty($shop['logo'])): ?>
                      <img src="<?= $shop['logo'] ?>" class="shop-img" alt="<?= e($shop['name']) ?>">
                      <span class="badge-category"><?= e($shop['category_name'] ?? 'Shop') ?></span>
                    <?php else: ?>
                      <i class="fas fa-image fa-4x" style="color: #ccc;"></i>
                    <?php endif; ?>
                  </div>
                  <div class="card-body">
                    <h5 class="card-title text-truncate"><?= e($shop['name']) ?></h5>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <div class="shop-rating">
                        <i class="fas fa-star"></i> <?= number_format($shop['avg_rating'] ?? 0, 1) ?>
                        <small class="text-muted">(<?= $shop['review_count'] ?? 0 ?>)</small>
                      </div>
                      <small class="text-muted"><i class="fas fa-eye"></i> <?= number_format($shop['view_count']) ?></small>
                    </div>
                    <p class="card-text small text-muted text-truncate"><i class="fas fa-map-marker-alt text-danger me-1"></i> <?= e($shop['township_name'] ?? $shop['city_name'] ?? 'No address') ?></p>
                  </div>
                </div>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- 3. Most Viewed Shops -->
    <section class="mb-5">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="section-title h3 m-0">Most Popular Shops</h2>
        <a href="shop_list.php?sort=views" class="text-decoration-none">View All <i class="fas fa-arrow-right small"></i></a>
      </div>

      <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
        <?php foreach ($mostViewedShops as $shop): ?>
          <div class="col">
            <a href="shop.php?shop=<?= $shop['id'] ?>" class="text-decoration-none text-dark">
              <div class="card shop-card">
                <div class="shop-img-wrapper d-flex align-items-center justify-content-center">
                  <?php if (!empty($shop['logo'])): ?>
                    <img src="<?= $shop['logo'] ?>" class="shop-img" alt="<?= e($shop['name']) ?>">
                    <span class="badge-category"><?= e($shop['category_name'] ?? 'Shop') ?></span>
                  <?php else: ?>
                    <i class="fas fa-image fa-4x" style="color: #ccc;"></i>
                  <?php endif; ?>
                </div>
                <div class="card-body">
                  <h5 class="card-title text-truncate"><?= e($shop['name']) ?></h5>
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="shop-rating">
                      <i class="fas fa-star"></i> <?= number_format($shop['avg_rating'] ?? 0, 1) ?>
                      <small class="text-muted">(<?= $shop['review_count'] ?? 0 ?>)</small>
                    </div>
                    <small class="text-muted"><i class="fas fa-eye"></i> <?= number_format($shop['view_count']) ?></small>
                  </div>
                  <p class="card-text small text-muted text-truncate"><i class="fas fa-map-marker-alt text-danger me-1"></i> <?= e($shop['township_name'] ?? $shop['city_name'] ?? 'No address') ?></p>
                </div>
              </div>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- 4. Browse by Category -->
    <?php foreach ($categories as $cat):
      // Pass userCityId to filter category top shops
      $catShops = $recommendationHelper->getTopRatedShopsByCategory($cat['id'], 4, $userCityId);
      if (empty($catShops)) continue;
    ?>
      <section class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <h2 class="section-title h3 m-0">Top in <?= e($cat['name']) ?></h2>
          <a href="shop_list.php?category=<?= $cat['id'] ?>" class="text-decoration-none">Explore <?= e($cat['name']) ?> <i class="fas fa-arrow-right small"></i></a>
        </div>

        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
          <?php foreach ($catShops as $shop): ?>
            <div class="col">
              <a href="shop.php?shop=<?= $shop['id'] ?>" class="text-decoration-none text-dark">
                <div class="card shop-card bg-light border">
                  <div class="card-body p-3">
                    <div class="d-flex flex-column mb-2">
                      <div class="">
                        <?php if (!empty($shop['logo'])): ?>
                          <img src="<?= $shop['logo'] ?>" class="me-2" width="40" height="40" style="object-fit:cover;" alt="">
                        <?php else: ?>
                          <i class="fas fa-image fa-4x" style="color: #ccc;"></i>
                        <?php endif; ?>
                      </div>
                      <div class="flex-grow-1 text-truncate">
                        <h6 class="m-0 text-truncate"><?= e($shop['name']) ?></h6>
                        <small class="text-muted"><?= number_format($shop['avg_rating'] ?? 0, 1) ?> <i class="fas fa-star text-warning"></i></small>
                      </div>
                    </div>
                    <p class="small text-muted mb-0 text-truncate"><i class="fas fa-map-pin me-1"></i> <?= e($shop['township_name'] ?? $shop['city_name'] ?? '') ?></p>
                  </div>
                </div>
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>

    <!-- 5. Trending Products -->
    <section class="mb-5">
      <h2 class="section-title h3 m-0 mb-4">Trending Products</h2>
      <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
        <?php foreach ($topSellingProducts as $product): ?>
          <div class="col">
            <div class="card h-100 shadow-sm border-0 shop-card">
              <div class="position-relative d-flex align-items-center justify-content-center" style="height: 200px; overflow: hidden;">
                <?php if (!empty($product['image'])): ?>
                  <img src="<?= $product['image'] ?>" class="w-100 h-100" style="object-fit: cover;" alt="<?= e($product['name']) ?>">
                <?php else: ?>
                  <i class="fas fa-image fa-4x" style="color: #ccc;"></i>
                <?php endif; ?>
                <?php if ($product['is_top_sell']): ?>
                  <span class="position-absolute top-0 start-0 badge bg-danger m-2">Hot</span>
                <?php endif; ?>
              </div>
              <div class="card-body">
                <h6 class="card-title text-truncate"><?= e($product['name']) ?></h6>
                <p class="card-text text-primary fw-bold mb-1 col-primary"><?= number_format($product['price']) ?> MMK</p>
                <a href="shop.php?shop=<?= $product['shop_id'] ?>" class="text-decoration-none small text-muted">
                  <i class="fas fa-store me-1"></i> <?= e($product['shop_name']) ?>
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

  </main>

  <?php include 'layouts/footer.php'; ?>