<?php
require_once 'auth.php';
requireLogin();
require_once 'includes/helpers.php';

requireRole('system_admin');
$mysqli = getDB();
$query = "SELECT s.id, s.name, s.logo, s.phone, s.address, s.is_active, s.created_at, 
          u.name as owner_name, u.email as owner_email,
          c.name as city_name, t.name as township_name
          FROM shops s
          JOIN users u ON s.owner_id = u.id
          LEFT JOIN cities c ON s.city_id = c.id
          LEFT JOIN townships t ON s.township_id = t.id
          ORDER BY s.created_at DESC";
$result = $mysqli->query($query);
require "./layouts/header.php";
require "./layouts/admin_sidebar.php";
?>

<main style="margin-top: 58px">
  <div class="container-fluid pt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2>Manage Shops</h2>
    </div>

    <div class="card shadow mb-4">
      <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Registered Shops List</h6>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle" id="shopsTable" width="100%" cellspacing="0">
            <thead class="table-light">
              <tr>
                <th>Shop Info</th>
                <th>Owner</th>
                <th>Location</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                  <tr>
                    <td>
                      <div class="d-flex align-items-center">
                        <?php
                        $logoPath = $row['logo'] ? "assets/image/shop/" . $row['id'] . "/logo/" . $row['logo'] : "";
                        if (!empty($logoPath) && file_exists($logoPath)): ?>
                          <img src="<?= e($logoPath) ?>" alt="Logo" class="rounded-circle me-3 border"
                            style="width: 50px; height: 50px; object-fit: cover;">
                        <?php else: ?>
                          <div class="rounded-circle bg-light d-flex justify-content-center align-items-center me-3 border"
                            style="width: 50px; height: 50px; color: #aaa;">
                            <i class="fas fa-store fa-lg"></i>
                          </div>
                        <?php endif; ?>
                        <div>
                          <div class="fw-bold text-dark"><?= e($row['name']) ?></div>
                          <small class="text-muted"><i class="fas fa-phone-alt me-1"></i><?= e($row['phone']) ?></small>
                          <br>
                          <small class="text-muted" title="<?= date('F j, Y, g:i a', strtotime($row['created_at'])) ?>">
                            Joined: <?= date('M d, Y', strtotime($row['created_at'])) ?>
                          </small>
                        </div>
                      </div>
                    </td>
                    <td>
                      <div class="fw-bold"><?= e($row['owner_name']) ?></div>
                      <a href="mailto:<?= e($row['owner_email']) ?>" class="small text-decoration-none">
                        <?= e($row['owner_email']) ?>
                      </a>
                    </td>
                    <td>
                      <div><?= e($row['city_name'] ?? 'N/A') ?></div>
                      <small class="text-muted"><?= e($row['township_name'] ?? '') ?></small>
                      <?php if ($row['address']): ?>
                        <div class="small text-muted text-truncate" style="max-width: 150px;" title="<?= e($row['address']) ?>">
                          <?= e($row['address']) ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div class="form-check form-switch">
                        <input class="form-check-input status-toggle" type="checkbox"
                          role="switch"
                          id="status_<?= $row['id'] ?>"
                          data-id="<?= $row['id'] ?>"
                          <?= $row['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="status_<?= $row['id'] ?>" id="label_status_<?= $row['id'] ?>">
                          <?= $row['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>' ?>
                        </label>
                      </div>
                    </td>
                    <td>
                      <a href="admin_shop_products.php?shop_id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary mb-1">
                        <i class="fas fa-box me-1"></i> Products
                      </a>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr>
                  <td colspan="5" class="text-center py-4 text-muted">No shops found.</td>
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
        const shopId = this.dataset.id;
        const isChecked = this.checked;
        const status = isChecked ? 1 : 0;
        const label = document.getElementById('label_status_' + shopId);
        this.disabled = true;

        fetch('api/toggle_shop_status.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
            },
            body: JSON.stringify({
              shop_id: shopId,
              status: status
            })
          })
          .then(response => response.json())
          .then(data => {
            this.disabled = false;
            if (data.success) {
              // Update label UI
              if (status === 1) {
                label.innerHTML = '<span class="badge bg-success">Active</span>';
                Swal.fire({
                  icon: 'success',
                  title: 'Shop Activated',
                  toast: true,
                  position: 'top-end',
                  showConfirmButton: false,
                  timer: 3000
                });
              } else {
                label.innerHTML = '<span class="badge bg-secondary">Inactive</span>';
                Swal.fire({
                  icon: 'info',
                  title: 'Shop Deactivated',
                  toast: true,
                  position: 'top-end',
                  showConfirmButton: false,
                  timer: 3000
                });
              }
            } else {
              // Revert check if failed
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