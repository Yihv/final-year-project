<?php
require_once 'auth.php';
requireLogin();
require_once 'includes/helpers.php';
requireRole('end_user');
$productId = $_GET['product'] ?? null;
$mysqli = getDB();

$product = null;
$shop = null;
$moreProducts = [];

if ($productId) {
  // Fetch Product Details
  $stmt = $mysqli->prepare("SELECT p.*, s.name as shop_name, s.logo as shop_logo, s.id as shop_id, c.name as category_name 
                            FROM products p 
                            JOIN shops s ON p.shop_id = s.id 
                            LEFT JOIN categories c ON s.category_id = c.id
                            WHERE p.id = ? AND p.is_active = 1");
  if ($stmt) {
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();
    $product = $result->fetch_assoc();
    $stmt->close();
  }

  if ($product) {
    // Increment View Count
    $mysqli->query("UPDATE products SET view_count = view_count + 1 WHERE id = " . intval($productId));
    // Track product view for logged-in users
    if ($currentUser) {
      $viewStmt = $mysqli->prepare(
        "INSERT INTO user_product_views (user_id, product_id, view_count, last_viewed) 
          VALUES (?, ?, 1, NOW()) 
          ON DUPLICATE KEY UPDATE 
          view_count = view_count + 1, 
          last_viewed = NOW()"
      );
      $viewStmt->bind_param("ii", $currentUser['user_id'], $productId);
      $viewStmt->execute();
      $viewStmt->close();
    }
    // Fetch More Products from Same Shop
    $moreQuery = "SELECT * FROM products WHERE shop_id = ? AND id != ? AND is_active = 1 ORDER BY RAND() LIMIT 4";
    $stmt = $mysqli->prepare($moreQuery);
    if ($stmt) {
      $stmt->bind_param("ii", $product['shop_id'], $productId);
      $stmt->execute();
      $res = $stmt->get_result();
      while ($row = $res->fetch_assoc()) {
        $moreProducts[] = $row;
      }
      $stmt->close();
    }
  }
}

require_once 'layouts/header.php';
?>

<?php if (!$product): ?>
  <section class="hero">
    <div class="container">
      <div class="empty-state">
        <h2>Product not found</h2>
        <p>This product may have been removed or is no longer available.</p>
        <a class="cta-btn" href="index.php">Back to home</a>
      </div>
    </div>
  </section>
<?php else: ?>
  <section class="section" style="padding-top: 100px;">
    <div class="container">
      <div class="product-detail-card" style="background: white; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.05); display: flex; flex-direction: column;">
        <div class="row">
          <div class="col-md-6">
            <div style="height: 400px; background: #f8f9fa; display: flex; align-items: center; justify-content: center; overflow: hidden;">
              <?php if (!empty($product['image'])): ?>
                <img src="<?php echo e($product['image']); ?>" alt="<?php echo e($product['name']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
              <?php else: ?>
                <i class="fas fa-image fa-4x" style="color: #ccc;"></i>
              <?php endif; ?>
            </div>
          </div>
          <div class="col-md-6">
            <div style="padding: 30px;">
              <div style="margin-bottom: 10px;">
                <span class="tag"><?php echo e($product['category_name'] ?? 'Product'); ?></span>
                <?php if ($product['is_top_sell']): ?>
                  <span class="tag" style="background: #ff6b6b; color: white;">Top Seller</span>
                <?php endif; ?>
              </div>

              <h1 style="margin-top: 0; font-size: 32px;"><?php echo e($product['name']); ?></h1>
              <p style="font-size: 24px; color: var(--primary); font-weight: 700; margin: 15px 0;">
                <?php echo number_format($product['price']); ?> MMK
              </p>

              <div style="margin: 20px 0; padding: 20px; background: #f8f9fa; border-radius: 8px; display: flex; align-items: center; gap: 15px;">
                <div style="width: 50px; height: 50px; border-radius: 50%; overflow: hidden; background: white; border: 1px solid #eee;">
                  <?php if (!empty($product['shop_logo'])): ?>
                    <img src="<?php echo $product['shop_logo']; ?>" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                  <?php else: ?>
                    <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: #eee; color: #999;">
                      <i class="fas fa-store"></i>
                    </div>
                  <?php endif; ?>
                </div>
                <div>
                  <p style="margin: 0; font-size: 13px; color: var(--slate);">Sold by</p>
                  <a href="shop.php?shop=<?php echo $product['shop_id']; ?>" style="font-weight: 600; color: var(--dark); text-decoration: none; font-size: 16px;">
                    <?php echo e($product['shop_name']); ?>
                  </a>
                </div>
                <a href="shop.php?shop=<?php echo $product['shop_id']; ?>" class="cta-btn" style="margin-left: auto; padding: 8px 16px; font-size: 14px;">Visit Shop</a>
              </div>

              <div style="margin-top: 30px;">
                <h3 style="font-size: 18px; margin-bottom: 10px;">Description</h3>
                <p style="color: var(--charcoal); line-height: 1.6;">
                  <?php echo nl2br(e($product['description'] ?? 'No description available.')); ?>
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <?php if (!empty($moreProducts)): ?>
    <section class="section" style="background: #fafafa;">
      <div class="container">
        <h2 style="margin-bottom: 20px;">More from <?php echo e($product['shop_name']); ?></h2>
        <div class="card-grid" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px;">
          <?php foreach ($moreProducts as $prod): ?>
            <a href="product.php?product=<?php echo $prod['id']; ?>" class="recommend-card" style="text-decoration: none; color: inherit;">
              <?php if (!empty($prod['image'])): ?>
                <img src="<?php echo $prod['image']; ?>" alt="<?php echo e($prod['name']); ?>" style="height: 160px;">
              <?php else: ?>
                <div style="height: 160px; background: #f5f5f5; display: flex; align-items: center; justify-content: center; color: #ccc;">
                  <i class="fas fa-image fa-2x"></i>
                </div>
              <?php endif; ?>
              <div class="content" style="padding: 15px;">
                <h4 style="margin: 0 0 5px 0; font-size: 16px;"><?php echo e($prod['name']); ?></h4>
                <p style="color: var(--primary); font-weight: 600; margin: 0;"><?php echo number_format($prod['price']); ?> MMK</p>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

<?php endif; ?>

<?php
require_once 'layouts/footer.php';
?>