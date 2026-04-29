<?php
require_once 'auth.php';
requireLogin();
require_once 'includes/helpers.php';
require_once 'requires/common.php';
requireRole('end_user');
$shopId = $_GET['shop'] ?? null;
$shop = getOwnerProfile($shopId);
$mysqli = getDB();

// Get User Location & City (Same logic as index.php)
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

// Get city_id from database based on user's city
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

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
  header('Content-Type: application/json');

  if (!$currentUser) {
    echo json_encode(['success' => false, 'message' => 'Please login to submit a review']);
    exit;
  }

  $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
  $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';
  $shopIdPost = isset($_POST['shop_id']) ? intval($_POST['shop_id']) : 0;

  if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Rating must be between 1 and 5']);
    exit;
  }

  if ($shopIdPost <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid shop']);
    exit;
  }

  // Check if user has already reviewed this shop
  $checkStmt = $mysqli->prepare("SELECT id FROM reviews WHERE shop_id = ? AND user_id = ?");
  $checkStmt->bind_param("ii", $shopIdPost, $currentUser['user_id']);
  $checkStmt->execute();
  $checkResult = $checkStmt->get_result();

  if ($checkResult->num_rows > 0) {
    // User has already reviewed - don't allow update
    $checkStmt->close();
    echo json_encode(['success' => false, 'message' => 'You have already reviewed this shop']);
    exit;
  }

  // New review
  $checkStmt->close();

  $stmt = $mysqli->prepare("INSERT INTO reviews (shop_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
  $stmt->bind_param("iiis", $shopIdPost, $currentUser['user_id'], $rating, $comment);

  if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Review submitted successfully!']);
  } else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit review']);
  }
  $stmt->close();
  exit;
}


$products = [];
$topProducts = [];
$regularProducts = [];
$suggestions = [];
$reviews = [];

if ($shop) {
  // Fetch reviews for this shop
  $reviewsQuery = "SELECT r.*, u.name as username, u.email 
                   FROM reviews r 
                   LEFT JOIN users u ON r.user_id = u.id 
                   WHERE r.shop_id = ? 
                   ORDER BY r.created_at DESC";
  $stmt = $mysqli->prepare($reviewsQuery);
  if ($stmt) {
    $stmt->bind_param("i", $shop['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
      $reviews[] = $row;
    }
    $stmt->close();
  }

  // Check if current user has already reviewed
  $userHasReviewed = false;
  if ($currentUser) {
    $checkStmt = $mysqli->prepare("SELECT id FROM reviews WHERE shop_id = ? AND user_id = ?");
    $checkStmt->bind_param("ii", $shop['id'], $currentUser['user_id']);
    $checkStmt->execute();
    $userHasReviewed = $checkStmt->get_result()->num_rows > 0;
    $checkStmt->close();

    // Track user visit - increment visit count or create new record
    $visitStmt = $mysqli->prepare("INSERT INTO user_shop_visits (user_id, shop_id, visit_count, last_visited) 
                                    VALUES (?, ?, 1, NOW()) 
                                    ON DUPLICATE KEY UPDATE 
                                    visit_count = visit_count + 1, 
                                    last_visited = NOW()");
    $visitStmt->bind_param("ii", $currentUser['user_id'], $shop['id']);
    $visitStmt->execute();
    $visitStmt->close();
  }

  // Fetch Products
  $productQuery = "SELECT * FROM products WHERE shop_id = ? AND is_active = 1 ORDER BY is_top_sell DESC, created_at DESC";
  $stmt = $mysqli->prepare($productQuery);
  if ($stmt) {
    $stmt->bind_param("i", $shop['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
      if ($row['is_top_sell']) {
        $topProducts[] = $row;
      } else {
        $regularProducts[] = $row;
      }
    }
    $stmt->close();
  }


  $catId = null;
  $catStmt = $mysqli->prepare("SELECT category_id FROM shops WHERE id = ?");
  if ($catStmt) {
    $catStmt->bind_param("i", $shop['id']);
    $catStmt->execute();
    $catStmt->bind_result($catId);
    $catStmt->fetch();
    $catStmt->close();
  }

  // Fetch Suggestions (Similar Shops) - Filtered by City
  if ($catId) {
    $suggQuery = "SELECT s.id, s.name, s.description, s.banner, s.logo, c.name as category_name, cit.name as city_name, t.name as township_name 
                  FROM shops s
                  LEFT JOIN categories c ON s.category_id = c.id
                  LEFT JOIN cities cit ON s.city_id = cit.id
                  LEFT JOIN townships t ON s.township_id = t.id
                  WHERE s.category_id = ? AND s.id != ? AND s.is_active = 1";

    if ($userCityId) {
      $suggQuery .= " AND s.city_id = ?";
    }

    $suggQuery .= " ORDER BY RAND() LIMIT 3";

    $stmt = $mysqli->prepare($suggQuery);
    if ($stmt) {
      if ($userCityId) {
        $stmt->bind_param("iii", $catId, $shop['id'], $userCityId);
      } else {
        $stmt->bind_param("ii", $catId, $shop['id']);
      }

      $stmt->execute();
      $res = $stmt->get_result();
      while ($row = $res->fetch_assoc()) {
        $placeParts = array_filter([$row['city_name'], $row['township_name']]);
        $row['place'] = implode(' • ', $placeParts);
        $suggestions[] = $row;
      }
      $stmt->close();
    }
  }
}

require_once 'layouts/header.php';
?>

<?php if (!$shop): ?>
  <section class="hero">
    <div class="container">
      <div class="empty-state">
        <h2>We couldn’t find that shop</h2>
        <p>The profile may have been removed or hasn’t joined DayTrip Planner yet.</p>
        <a class="cta-btn" href="index.php">Back to home</a>
      </div>
    </div>
  </section>
<?php else: ?>
  <section style="margin-top: 100px;">
    <div class="container">
      <div class="hero-card">
        <img src="<?php echo e($shop['logo']); ?>" alt="<?php echo e($shop['shop_name']); ?>"
          style="object-fit: cover; max-height: 250px; max-width: 250px; border-radius: 50%; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
        <div class="hero-content">
          <div style="margin-top: 10px;">
            <?php if (!empty($shop['category'])): ?>
              <span class="tag"><?php echo e($shop['category']); ?></span>
            <?php endif; ?>
          </div>

          <h1 style="margin-top:10px;"><?php echo e($shop['shop_name']); ?></h1>
          <p style="color: var(--slate); margin-bottom: 6px;">
            <i class="fas fa-map-marker-alt"></i> <?php echo e($shop['place']); ?>
          </p>

          <?php if (!empty($shop['description'])): ?>
            <p style="color: var(--dark); margin-top: 10px;"><?php echo nl2br(e($shop['description'])); ?></p>
          <?php endif; ?>

          <div class="amenities" style="margin-top: 15px;">
            <?php if ($shop['wifi']): ?>
              <span><i class="fas fa-wifi"></i> Free Wi‑Fi</span>
            <?php endif; ?>
            <?php if ($shop['aircon']): ?>
              <span><i class="fas fa-snowflake"></i> Air‑conditioned</span>
            <?php endif; ?>
            <?php if (!empty($shop['opening_hours'])): ?>
              <span><i class="far fa-clock"></i> <?php echo e($shop['opening_hours']); ?></span>
            <?php endif; ?>
            <?php if (!empty($shop['phone'])): ?>
              <span><i class="fas fa-phone"></i> <?php echo e($shop['phone']); ?></span>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php if (!empty($topProducts)): ?>
        <div class="card mt-3">
          <p style="font-weight:600; margin-bottom: 10px; margin-top: 20px; font-size: 18px; color: #ff6b6b;">
            <i class="fas fa-star"></i> Top Selling Highlights
          </p>
          <div class="card-body">
            <div class="card-grid" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
              <?php foreach ($topProducts as $prod): ?>
                <a href="product.php?product=<?php echo $prod['id']; ?>" class="recommend-card" style="text-decoration: none; color: inherit; box-shadow: 0 4px 12px rgba(255, 107, 107, 0.15); border: 1px solid #ffe3e3;">
                  <?php if (!empty($prod['image'])): ?>
                    <img src="<?php echo e($prod['image']); ?>" alt="<?php echo e($prod['name']); ?>" style="height: 150px;">
                  <?php else: ?>
                    <div style="height: 150px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #ccc;">
                      <i class="fas fa-image fa-2x"></i>
                    </div>
                  <?php endif; ?>
                  <div class="content" style="padding: 12px;">
                    <h4 style="margin: 0 0 5px 0; font-size: 16px;"><?php echo e($prod['name']); ?></h4>
                    <p style="color: var(--primary); font-weight: 700; margin: 0;"><?php echo number_format($prod['price']); ?> MMK</p>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="card mt-3">
        <p style="font-weight:600; margin-bottom: 10px; margin-top: 20px;">Menu & Products</p>
        <div class="card-body">
          <?php if (!empty($regularProducts)): ?>
            <div class="card-grid" style="grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 15px;">
              <?php foreach ($regularProducts as $prod): ?>
                <a href="product.php?product=<?php echo $prod['id']; ?>" class="recommend-card" style="text-decoration: none; color: inherit;">
                  <?php if (!empty($prod['image'])): ?>
                    <img src="<?php echo e($prod['image']); ?>" alt="<?php echo e($prod['name']); ?>" style="height: 140px;">
                  <?php else: ?>
                    <div style="height: 140px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #ccc;">
                      <i class="fas fa-image fa-2x"></i>
                    </div>
                  <?php endif; ?>
                  <div class="content" style="padding: 10px;">
                    <h4 style="margin: 0 0 5px 0; font-size: 15px;"><?php echo e($prod['name']); ?></h4>
                    <p style="color: var(--primary); font-weight: 600; margin: 0; font-size: 14px;"><?php echo number_format($prod['price']); ?> MMK</p>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
      <?php if (empty($topProducts) && empty($regularProducts)): ?>
        <div class="card mt-3">
          <p style="color: var(--slate); margin-top: 20px; font-style: italic;">No products listed yet.</p>
        </div>
      <?php endif; ?>


      <!-- Map Section -->
      <?php if (!empty($shop['latitude']) && !empty($shop['longitude'])): ?>
        <style>
          .map-fullscreen {
            position: fixed !important;
            top: 0;
            left: 0;
            width: 100% !important;
            height: 100% !important;
            z-index: 9999 !important;
            border-radius: 0 !important;
          }
        </style>
        <div class="card" style="margin-top: 30px;">
          <div class="card-body">
            <h3 style="font-size: 18px; margin-bottom: 15px;">Location & Route</h3>
            <div id="shop-map" style="height: 450px; width: 100%; border-radius: 12px; z-index: 1;"></div>
            <p id="distance-info" style="margin-top: 10px; color: var(--primary); font-weight: 600; display: none;">
              <i class="fas fa-route"></i> <span id="distance-text">Calculating route...</span>
            </p>
          </div>
        </div>

        <!-- Leaflet Routing Machine CSS/JS -->
        <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.css" />
        <script src="https://unpkg.com/leaflet-routing-machine@latest/dist/leaflet-routing-machine.js"></script>

        <script>
          document.addEventListener('DOMContentLoaded', function() {
            const shopLat = <?php echo $shop['latitude']; ?>;
            const shopLng = <?php echo $shop['longitude']; ?>;
            const shopName = "<?php echo e($shop['shop_name']); ?>";
            const map = L.map('shop-map').setView([shopLat, shopLng], 15);
            const streetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
              attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
              attribution: 'Tiles © Esri — Source: Esri, i-cubed, USDA, USGS, AEX, GeoEye, Getmapping, Aerogrid, IGN, IGP, UPR-EGP, and the GIS User Community'
            });

            const baseMaps = {
              "Streets": streetLayer,
              "Satellite": satelliteLayer
            };
            L.control.layers(baseMaps).addTo(map);
            L.Control.Fullscreen = L.Control.extend({
              onAdd: function(map) {
                var btn = L.DomUtil.create('button', 'btn btn-light btn-sm shadow-0');
                btn.innerHTML = '<i class="fas fa-expand"></i>';
                btn.style.width = '30px';
                btn.style.height = '30px';
                btn.style.padding = '0';
                btn.style.display = 'flex';
                btn.style.alignItems = 'center';
                btn.style.justifyContent = 'center';
                btn.style.cursor = 'pointer';
                btn.title = "Toggle Fullscreen";
                btn.onclick = function(e) {
                  L.DomEvent.stopPropagation(e);
                  L.DomEvent.preventDefault(e);
                  var mapContainer = map.getContainer();
                  mapContainer.classList.toggle('map-fullscreen');
                  map.invalidateSize();
                  if (mapContainer.classList.contains('map-fullscreen')) {
                    btn.innerHTML = '<i class="fas fa-compress"></i>';
                  } else {
                    btn.innerHTML = '<i class="fas fa-expand"></i>';
                  }
                };
                return btn;
              },
              onRemove: function(map) {}
            });
            L.control.fullscreen = function(opts) {
              return new L.Control.Fullscreen(opts);
            }
            L.control.fullscreen({
              position: 'topright'
            }).addTo(map);
            const shopIcon = L.icon({
              iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-red.png',
              shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
              iconSize: [25, 41],
              iconAnchor: [12, 41],
              popupAnchor: [1, -34],
              shadowSize: [41, 41]
            });

            const shopMarker = L.marker([shopLat, shopLng], {
                icon: shopIcon
              }).addTo(map)
              .bindPopup('<b>' + shopName + '</b><br>Shop Location').openPopup();
            if (navigator.geolocation) {
              navigator.geolocation.getCurrentPosition(function(position) {
                const userLat = position.coords.latitude;
                const userLng = position.coords.longitude;
                const control = L.Routing.control({
                  waypoints: [
                    L.latLng(userLat, userLng),
                    L.latLng(shopLat, shopLng)
                  ],
                  routeWhileDragging: false,
                  showAlternatives: false,
                  lineOptions: {
                    styles: [{
                      color: 'blue',
                      opacity: 0.7,
                      weight: 5
                    }]
                  },
                  createMarker: function(i, wp, nWps) {
                    if (i === 0) {
                      return L.marker(wp.latLng, {
                        draggable: false,
                        icon: L.icon({
                          iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-blue.png',
                          shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
                          iconSize: [25, 41],
                          iconAnchor: [12, 41],
                          popupAnchor: [1, -34],
                          shadowSize: [41, 41]
                        })
                      }).bindPopup('<b>You are here</b>');
                    } else {
                      return null;
                    }
                  },
                  addWaypoints: false,
                  draggableWaypoints: false,
                  fitSelectedRoutes: true,
                  show: false
                }).addTo(map);
                control.on('routesfound', function(e) {
                  const routes = e.routes;
                  const summary = routes[0].summary;

                  let distanceText = '';
                  if (summary.totalDistance < 1000) {
                    distanceText = Math.round(summary.totalDistance) + ' meters';
                  } else {
                    distanceText = (summary.totalDistance / 1000).toFixed(1) + ' km';
                  }
                  const timeText = Math.round(summary.totalTime / 60) + ' min drive';
                  document.getElementById('distance-text').innerText = distanceText + ' (' + timeText + ')';
                  document.getElementById('distance-info').style.display = 'block';
                });
              }, function(error) {
                console.log("Geolocation error: " + error.message);
              });
            }
          });
        </script>
      <?php endif; ?>

      <!-- Reviews Section -->
      <div class="card" style="margin-top: 30px;">
        <div class="card-body">
          <h3 style="font-size: 18px; margin-bottom: 15px;">
            <i class="fas fa-star text-warning"></i> Customer Reviews
            <?php if (count($reviews) > 0): ?>
              <span class="badge bg-primary ms-2"><?= count($reviews) ?></span>
            <?php endif; ?>
          </h3>

          <!-- Review Submission Form - Only show if user hasn't reviewed -->
          <?php if ($currentUser && !$userHasReviewed): ?>
            <div class="mb-4 p-3" style="background: #f8f9fa; border-radius: 8px;">
              <h5 style="font-size: 16px; margin-bottom: 15px;">Write a Review</h5>
              <form id="reviewForm">
                <input type="hidden" name="shop_id" value="<?= $shop['id'] ?>">

                <div class="mb-3">
                  <label class="form-label">Your Rating</label>
                  <div class="star-rating">
                    <i class="fas fa-star star" data-rating="1"></i>
                    <i class="fas fa-star star" data-rating="2"></i>
                    <i class="fas fa-star star" data-rating="3"></i>
                    <i class="fas fa-star star" data-rating="4"></i>
                    <i class="fas fa-star star" data-rating="5"></i>
                  </div>
                  <input type="hidden" name="rating" id="ratingInput" required>
                </div>

                <div class="mb-3">
                  <label class="form-label">Your Review</label>
                  <textarea name="comment" class="form-control" rows="3" placeholder="Share your experience..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-paper-plane"></i> Submit Review
                </button>
              </form>
            </div>
          <?php elseif ($currentUser && $userHasReviewed): ?>
            <div class="alert alert-success mb-4">
              <i class="fas fa-check-circle"></i> You've already reviewed this shop. Thank you for your feedback!
            </div>
          <?php else: ?>
            <div class="alert alert-info mb-4">
              <i class="fas fa-info-circle"></i> Please <a href="login.php">login</a> to submit a review.
            </div>
          <?php endif; ?>

          <!-- Display Reviews -->
          <?php if (count($reviews) > 0): ?>
            <div class="reviews-list">
              <?php foreach ($reviews as $review): ?>
                <div class="review-item p-3 mb-3" style="border-left: 3px solid var(--primary); background: #f8f9fa; border-radius: 4px;">
                  <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                      <strong><?= e($review['username'] ?? 'Anonymous') ?></strong>
                      <div class="stars">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                          <i class="fas fa-star <?= $i <= $review['rating'] ? 'text-warning' : 'text-muted' ?>"></i>
                        <?php endfor; ?>
                      </div>
                    </div>
                    <small class="text-muted">
                      <?= date('M d, Y', strtotime($review['created_at'])) ?>
                    </small>
                  </div>
                  <?php if (!empty($review['comment'])): ?>
                    <p class="mb-0"><?= nl2br(e($review['comment'])) ?></p>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <p class="text-muted text-center py-4">No reviews yet. Be the first to review!</p>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </section>

  <section class="section mt-3" style="background: #fafafa;">
    <div class="container">
      <div class="card">
        <h2>More places like this</h2>
        <?php if (empty($suggestions)): ?>
          <p style="color: var(--slate);" class="py-3">No other shops listed in this category yet.</p>
        <?php else: ?>
          <div class="suggest-grid row">
            <?php foreach ($suggestions as $suggest):
              $suggPhoto = 'uploads/HomepagePhoto.jpg';
              if (!empty($suggest['logo'])) {
                $path = $suggest['logo'];
                if (file_exists($path)) $suggPhoto = $path;
              }
            ?>
              <a href="shop.php?shop=<?php echo urlencode($suggest['id']); ?>" class="suggest-card col-md-3 card" style="text-decoration: none; color: inherit; display: block;">
                <div style="height: 120px; overflow: hidden; border-radius: 8px 8px 0 0;">
                  <img src="<?php echo e($suggPhoto); ?>" alt="<?php echo e($suggest['name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div style="padding: 12px;">
                  <h4 style="margin-top:0; margin-bottom: 5px;"><?php echo e($suggest['name']); ?></h4>
                  <p style="color: var(--slate); margin-bottom: 6px; font-size: 13px;"><?php echo e($suggest['place']); ?></p>
                  <p style="font-size: 13px; color: var(--dark); margin: 0;"><?php echo e(mb_strimwidth($suggest['description'] ?? '', 0, 80, '…')); ?></p>
                </div>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>
<?php endif; ?>

<style>
  .star-rating {
    font-size: 28px;
    cursor: pointer;
    display: inline-block;
  }

  .star-rating .star {
    color: #ddd;
    transition: color 0.2s;
  }

  .star-rating .star:hover,
  .star-rating .star.active {
    color: #ffc107;
  }

  .review-item {
    transition: transform 0.2s;
  }

  .review-item:hover {
    transform: translateX(5px);
  }
</style>

<script>
  // Star rating interaction
  $(document).ready(function() {
    let selectedRating = 0;

    $('.star').on('click', function() {
      selectedRating = $(this).data('rating');
      $('#ratingInput').val(selectedRating);
      updateStars(selectedRating);
    });

    $('.star').on('mouseenter', function() {
      const rating = $(this).data('rating');
      updateStars(rating);
    });

    $('.star-rating').on('mouseleave', function() {
      updateStars(selectedRating);
    });

    function updateStars(rating) {
      $('.star').each(function() {
        if ($(this).data('rating') <= rating) {
          $(this).addClass('active');
        } else {
          $(this).removeClass('active');
        }
      });
    }

    // Review form submission
    $('#reviewForm').on('submit', function(e) {
      e.preventDefault();

      if (!selectedRating) {
        Swal.fire('Error', 'Please select a rating', 'error');
        return;
      }

      $.ajax({
        url: window.location.href,
        method: 'POST',
        data: $(this).serialize() + '&action=submit_review',
        dataType: 'json',
        success: function(response) {
          if (response.success) {
            Swal.fire('Success', response.message, 'success').then(() => {
              location.reload();
            });
          } else {
            Swal.fire('Error', response.message, 'error');
          }
        },
        error: function() {
          Swal.fire('Error', 'Failed to submit review', 'error');
        }
      });
    });
  });
</script>

<?php
require_once 'layouts/footer.php';
?>