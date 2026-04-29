<?php
require_once 'auth.php';
requireLogin();
require_once 'includes/helpers.php';
requireRole('system_admin');
$shopId = isset($_GET['shop_id']) ? intval($_GET['shop_id']) : 0;

if ($shopId <= 0) {
  header("Location: admin_shop_list.php");
  exit();
}

require "./layouts/header.php";
require "./layouts/admin_sidebar.php";

$mysqli = getDB();

$shopQuery = "SELECT name FROM shops WHERE id = ?";
$stmt = $mysqli->prepare($shopQuery);
$stmt->bind_param("i", $shopId);
$stmt->execute();
$shopResult = $stmt->get_result();
$shop = $shopResult->fetch_assoc();
$stmt->close();

if (!$shop) {
  // Shop not found
  echo "<script>window.location.href = 'admin_shop_list.php';</script>";
  exit();
}

$shopName = $shop['name'];

// 2. Fetch Products
$productsQuery = "SELECT * FROM products WHERE shop_id = ? ORDER BY created_at DESC";
$pStmt = $mysqli->prepare($productsQuery);
$pStmt->bind_param("i", $shopId);
$pStmt->execute();
$productsResult = $pStmt->get_result();
?>

<main style="margin-top: 58px">
  <div class="container-fluid pt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <a href="admin_shop_list.php" class="btn btn-outline-secondary btn-sm mb-2"><i class="fas fa-arrow-left me-1"></i> Back to Shops</a>
        <h2>Products for <span class="text-primary"><?= e($shopName) ?></span></h2>
      </div>
    </div>

    <div class="card shadow mb-4">
      <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Products List</h6>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle" id="productsTable" width="100%" cellspacing="0">
            <thead class="table-light">
              <tr>
                <th>Product Info</th>
                <th>Price</th>
                <th>Status</th>
                <th>Top Sell</th>
                <th>Stats</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($productsResult && $productsResult->num_rows > 0): ?>
                <?php while ($prod = $productsResult->fetch_assoc()): ?>
                  <tr>
                    <td>
                      <div class="d-flex align-items-center">
                        <?php

                        $imgSrc = $prod['image'];
                        if (!empty($imgSrc)): ?>
                          <img src="<?= e($imgSrc) ?>" alt="Product" class="rounded me-3 border"
                            style="width: 50px; height: 50px; object-fit: cover;">
                        <?php else: ?>
                          <div class="rounded bg-light d-flex justify-content-center align-items-center me-3 border"
                            style="width: 50px; height: 50px; color: #aaa;">
                            <i class="fas fa-box fa-lg"></i>
                          </div>
                        <?php endif; ?>
                        <div>
                          <div class="fw-bold text-dark"><?= e($prod['name']) ?></div>
                          <?php if ($prod['description']): ?>
                            <small class="text-muted text-truncate d-inline-block" style="max-width: 200px;" title="<?= e($prod['description']) ?>">
                              <?= e($prod['description']) ?>
                            </small>
                          <?php endif; ?>
                        </div>
                      </div>
                    </td>
                    <td>
                      <?= number_format($prod['price']) ?> MMK
                    </td>
                    <td>
                      <div class="form-check form-switch">
                        <input class="form-check-input status-toggle" type="checkbox"
                          role="switch"
                          id="status_<?= $prod['id'] ?>"
                          data-id="<?= $prod['id'] ?>"
                          <?= $prod['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="status_<?= $prod['id'] ?>" id="label_status_<?= $prod['id'] ?>">
                          <?= $prod['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?>
                        </label>
                      </div>
                    </td>
                    <td>
                      <?php if ($prod['is_top_sell']): ?>
                        <span class="badge bg-warning text-dark"><i class="fas fa-star me-1"></i> Top Sell</span>
                      <?php else: ?>
                        <span class="text-muted small">-</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <small class="text-muted"><i class="fas fa-eye me-1"></i> <?= number_format($prod['view_count']) ?> views</small>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr>
                  <td colspan="6" class="text-center py-4 text-muted">No products found for this shop.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</main>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    const toggles = document.querySelectorAll('.status-toggle');

    toggles.forEach(toggle => {
      toggle.addEventListener('change', function() {
        const productId = this.dataset.id;
        const isChecked = this.checked;
        const status = isChecked ? 1 : 0;
        const label = document.getElementById('label_status_' + productId);

        this.disabled = true;

        fetch('api/toggle_product_status.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
            },
            body: JSON.stringify({
              product_id: productId,
              status: status
            })
          })
          .then(response => response.json())
          .then(data => {
            this.disabled = false;
            if (data.success) {
              if (status === 1) {
                label.innerHTML = '<span class="badge bg-success">Active</span>';
                Swal.fire({
                  icon: 'success',
                  title: 'Product Activated',
                  toast: true,
                  position: 'top-end',
                  showConfirmButton: false,
                  timer: 3000
                });
              } else {
                label.innerHTML = '<span class="badge bg-secondary">Inactive</span>';
                Swal.fire({
                  icon: 'info',
                  title: 'Product Deactivated',
                  toast: true,
                  position: 'top-end',
                  showConfirmButton: false,
                  timer: 3000
                });
              }
            } else {
              this.checked = !isChecked;
              Swal.fire({
                icon: 'error',
                title: 'Error',
                text: data.error || 'Failed to update status',
              });
            }
          })
          .catch(error => {
            this.disabled = false;
            this.checked = !isChecked;
            console.error('Error:', error);
            Swal.fire({
              icon: 'error',
              title: 'Error',
              text: 'An unexpected error occurred.',
            });
          });
      });
    });
  });
</script>

<?php
require "./layouts/footer.php";
?>