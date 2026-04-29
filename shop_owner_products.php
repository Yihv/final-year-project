<?php
require_once 'auth.php';
require_once 'includes/helpers.php';
require_once 'includes/image_helper.php';
require_once 'requires/connect.php';
requireRole('shop_owner');

$currentUser = getCurrentUser();
$ownerId = $currentUser['user_id'];

$baseUploadDir = "assets/image/shop/";
$imageProcessor = new ImageProcessor();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  header('Content-Type: application/json');
  if ($_POST['action'] === 'create' || $_POST['action'] === 'update') {
    $shopId = intval($_POST['shop_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = !empty($_POST['price']) ? floatval($_POST['price']) : null;
    $isTopSell = isset($_POST['is_top_sell']) ? 1 : 0;

    $errors = [];

    if ($shopId <= 0) {
      $errors[] = 'Please select a shop';
    } else {
      $checkShop = $mysqli->prepare("SELECT id FROM shops WHERE id = ? AND owner_id = ?");
      $checkShop->bind_param("ii", $shopId, $ownerId);
      $checkShop->execute();
      $shopResult = $checkShop->get_result();
      if ($shopResult->num_rows === 0) {
        $errors[] = 'Shop not found or unauthorized';
      }
      $checkShop->close();
    }

    if (empty($name)) {
      $errors[] = 'Product name is required';
    } elseif (strlen($name) < 2 || strlen($name) > 255) {
      $errors[] = 'Product name must be between 2 and 255 characters';
    }

    if ($price === null) {
      $errors[] = 'Price is required';
    } elseif ($price < 0) {
      $errors[] = 'Price cannot be negative';
    }

    if (!empty($errors)) {
      echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
      exit;
    }

    // Validate image if provided
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
      $imageFile = $_FILES['image'];
      $maxSize = 5 * 1024 * 1024; // 5MB

      if (!in_array($imageFile['type'], $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Image must be an image file (JPEG, PNG, GIF, or WebP)']);
        exit;
      }

      if ($imageFile['size'] > $maxSize) {
        echo json_encode(['success' => false, 'message' => 'Image size must not exceed 5MB']);
        exit;
      }
    }

    if ($_POST['action'] === 'create') {
      // Create products directory for this shop
      $productsDir = $baseUploadDir . $shopId . '/products/';
      if (!is_dir($productsDir)) {
        mkdir($productsDir, 0777, true);
      }

      // Handle product image upload with processing (resize, crop, watermark)
      $imagePath = null;
      if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $imageExtension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $imageFileName = time() . '_' . uniqid() . '.' . $imageExtension;
        $imagePath = $productsDir . $imageFileName;

        // Process image: resize to 800x800, crop to fit, add watermark
        $processed = $imageProcessor->processImage($_FILES['image']['tmp_name'], $imagePath, 'product', true);

        if (!$processed) {
          echo json_encode(['success' => false, 'message' => 'Failed to process product image']);
          exit;
        }
      }

      $stmt = $mysqli->prepare("INSERT INTO products (shop_id, name, description, price, image, is_top_sell, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
      $stmt->bind_param("issdsi", $shopId, $name, $description, $price, $imagePath, $isTopSell);

      if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Product created successfully']);
      } else {
        if ($imagePath && file_exists($imagePath)) unlink($imagePath);
        echo json_encode(['success' => false, 'message' => 'Error creating product: ' . $stmt->error]);
      }
      $stmt->close();
    } else { // update
      $id = intval($_POST['id']);

      // Verify product ownership through shop
      $checkStmt = $mysqli->prepare("SELECT p.id, p.image, p.shop_id FROM products p 
                                           INNER JOIN shops s ON p.shop_id = s.id 
                                           WHERE p.id = ? AND s.owner_id = ?");
      $checkStmt->bind_param("ii", $id, $ownerId);
      $checkStmt->execute();
      $result = $checkStmt->get_result();
      $existingProduct = $result->fetch_assoc();
      $checkStmt->close();

      if (!$existingProduct) {
        echo json_encode(['success' => false, 'message' => 'Product not found or unauthorized']);
        exit;
      }

      // Create products directory for this shop
      $productsDir = $baseUploadDir . $shopId . '/products/';
      if (!is_dir($productsDir)) {
        mkdir($productsDir, 0777, true);
      }

      // Handle product image upload with processing (resize, crop, watermark)
      $imagePath = null;
      if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $imageExtension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $imageFileName = time() . '_' . uniqid() . '.' . $imageExtension;
        $imagePath = $productsDir . $imageFileName;

        // Process image: resize to 800x800, crop to fit, add watermark
        $processed = $imageProcessor->processImage($_FILES['image']['tmp_name'], $imagePath, 'product', true);

        if (!$processed) {
          echo json_encode(['success' => false, 'message' => 'Failed to process product image']);
          exit;
        }
      }

      // Use existing image if new one wasn't uploaded
      $finalImage = $imagePath ? $imagePath : $existingProduct['image'];

      $stmt = $mysqli->prepare("UPDATE products SET shop_id = ?, name = ?, description = ?, price = ?, image = ?, is_top_sell = ?, updated_at = NOW() WHERE id = ?");
      $stmt->bind_param("issdsii", $shopId, $name, $description, $price, $finalImage, $isTopSell, $id);

      if ($stmt->execute()) {
        // Delete old image if new one was uploaded
        if ($imagePath && $existingProduct['image'] && file_exists($existingProduct['image'])) {
          unlink($existingProduct['image']);
        }
        echo json_encode(['success' => true, 'message' => 'Product updated successfully']);
      } else {
        if ($imagePath && file_exists($imagePath)) unlink($imagePath);
        echo json_encode(['success' => false, 'message' => 'Error updating product: ' . $stmt->error]);
      }
      $stmt->close();
    }
    exit;
  }

  if ($_POST['action'] === 'delete') {
    $id = intval($_POST['id']);

    // Verify product ownership through shop
    $checkStmt = $mysqli->prepare("SELECT p.id, p.image FROM products p 
                                       INNER JOIN shops s ON p.shop_id = s.id 
                                       WHERE p.id = ? AND s.owner_id = ?");
    $checkStmt->bind_param("ii", $id, $ownerId);
    $checkStmt->execute();
    $result = $checkStmt->get_result();
    $product = $result->fetch_assoc();
    $checkStmt->close();

    if (!$product) {
      echo json_encode(['success' => false, 'message' => 'Product not found or unauthorized']);
      exit;
    }

    $stmt = $mysqli->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
      // Delete associated image
      if ($product['image'] && file_exists($product['image'])) {
        unlink($product['image']);
      }
      echo json_encode(['success' => true, 'message' => 'Product deleted successfully']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Error deleting product']);
    }
    $stmt->close();
    exit;
  }
}

// Fetch all products from shops owned by current user
$products = [];
$result = $mysqli->query("SELECT p.*, s.name as shop_name, s.id as shop_id 
                          FROM products p 
                          INNER JOIN shops s ON p.shop_id = s.id 
                          WHERE s.owner_id = {$ownerId} 
                          ORDER BY p.created_at DESC");
if ($result) {
  $products = $result->fetch_all(MYSQLI_ASSOC);
}

// Fetch shops owned by current user for dropdown
$shops = [];
$result = $mysqli->query("SELECT id, name FROM shops WHERE owner_id = {$ownerId} ORDER BY name");
if ($result) {
  $shops = $result->fetch_all(MYSQLI_ASSOC);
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
            <h4 class="mb-0">Products Management</h4>
            <button class="btn btn-light btn-sm" onclick="openCreateModal()">
              <i class="fas fa-plus"></i> Add New Product
            </button>
          </div>
          <div class="card-body">
            <!-- Success/Error Alert -->
            <div id="alertContainer"></div>

            <!-- Filter and Search -->
            <div class="row mb-3">
              <div class="col-md-4">
                <label for="filterShop" class="form-label">Filter by Shop</label>
                <select class="form-select" id="filterShop">
                  <option value="">All Shops</option>
                  <?php foreach ($shops as $shop): ?>
                    <option value="<?= $shop['id'] ?>"><?= e($shop['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label for="filterTopSell" class="form-label">Filter by Type</label>
                <select class="form-select" id="filterTopSell">
                  <option value="">All Products</option>
                  <option value="1">Top Sell Only</option>
                  <option value="0">Regular Products</option>
                </select>
              </div>
              <div class="col-md-4">
                <label for="searchInput" class="form-label">Search</label>
                <div class="input-group">
                  <input type="text" class="form-control" id="searchInput" placeholder="Search products...">
                  <button class="btn btn-outline-secondary" type="button" id="clearSearch">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
            </div>

            <!-- Results Info -->
            <div class="d-flex justify-content-between align-items-center mb-2">
              <small class="text-muted" id="resultsInfo">Showing all products</small>
              <button class="btn btn-sm btn-outline-secondary" id="resetFilters">
                <i class="fas fa-undo"></i> Reset Filters
              </button>
            </div>

            <!-- Products Table -->
            <div class="table-responsive">
              <table class="table table-striped table-hover" id="productsTable">
                <thead class="table-dark">
                  <tr>
                    <th width="5%">#</th>
                    <th width="15%" class="sortable" data-sort="name">
                      Product Name <i class="fas fa-sort ms-1"></i>
                    </th>
                    <th width="15%" class="sortable" data-sort="shop">
                      Shop <i class="fas fa-sort ms-1"></i>
                    </th>
                    <th width="20%">Description</th>
                    <th width="10%" class="sortable" data-sort="price">
                      Price <i class="fas fa-sort ms-1"></i>
                    </th>
                    <th width="10%" class="sortable" data-sort="topsell">
                      Top Sell <i class="fas fa-sort ms-1"></i>
                    </th>
                    <th width="10%" class="sortable" data-sort="views">
                      Views <i class="fas fa-sort ms-1"></i>
                    </th>
                    <th width="5%">Status</th>
                    <th width="10%">Actions</th>
                  </tr>
                </thead>
                <tbody id="productTableBody">
                  <?php if (empty($products)): ?>
                    <tr class="no-data-row">
                      <td colspan="9" class="text-center text-muted">No products found. Create your first product!</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($products as $index => $product): ?>
                      <tr id="product-<?= $product['id'] ?>"
                        data-id="<?= $product['id'] ?>"
                        data-name="<?= e($product['name']) ?>"
                        data-shop-id="<?= $product['shop_id'] ?>"
                        data-shop-name="<?= e($product['shop_name']) ?>"
                        data-price="<?= $product['price'] ?>"
                        data-topsell="<?= $product['is_top_sell'] ?>"
                        data-views="<?= $product['view_count'] ?>"
                        data-active="<?= $product['is_active'] ?>">
                        <td class="row-number"><?= $index + 1 ?></td>
                        <td><strong><?= e($product['name']) ?></strong></td>
                        <td><?= e($product['shop_name']) ?></td>
                        <td><?= e(substr($product['description'] ?? '', 0, 50)) ?><?= strlen($product['description'] ?? '') > 50 ? '...' : '' ?></td>
                        <td data-value="<?= $product['price'] ?>"><?= number_format($product['price'], 2) ?> MMK</td>
                        <td data-value="<?= $product['is_top_sell'] ?>">
                          <?php if ($product['is_top_sell']): ?>
                            <span class="badge bg-warning text-dark"><i class="fas fa-star"></i> Top Sell</span>
                          <?php else: ?>
                            <span class="badge bg-secondary">-</span>
                          <?php endif; ?>
                        </td>
                        <td data-value="<?= $product['view_count'] ?>"><?= number_format($product['view_count']) ?></td>
                        <td>
                          <div class="form-check form-switch">
                            <input class="form-check-input status-toggle" type="checkbox" role="switch"
                              id="status_<?= $product['id'] ?>" data-id="<?= $product['id'] ?>"
                              <?= $product['is_active'] ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="status_<?= $product['id'] ?>" id="label_status_<?= $product['id'] ?>">
                              <?= $product['is_active'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-warning text-dark">Inactive</span>' ?>
                            </label>
                          </div>
                        </td>
                        <td>
                          <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-warning" onclick='editProduct(<?= e(json_encode($product), ENT_QUOTES) ?>)'>
                              <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="deleteProduct(<?= $product['id'] ?>)">
                              <i class="fas fa-trash"></i>
                            </button>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <!-- Pagination -->
            <nav aria-label="Product pagination" class="mt-4">
              <ul class="pagination pagination-circle justify-content-center" id="productPagination">
                <!-- Pagination will be generated by JavaScript -->
              </ul>
            </nav>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Product Modal -->
  <div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title" id="productModalLabel">Add New Product</h5>
          <button type="button" class="btn-close btn-close-white" data-mdb-ripple-init data-mdb-dismiss="modal"></button>
        </div>
        <form id="productForm" enctype="multipart/form-data">
          <div class="modal-body">
            <input type="hidden" id="productId" name="id">
            <input type="hidden" id="formAction" name="action" value="create">

            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="productShop" class="form-label">Shop <span class="text-danger">*</span></label>
                <select class="form-select" id="productShop" name="shop_id" required>
                  <option value="">Select Shop</option>
                  <?php foreach ($shops as $shop): ?>
                    <option value="<?= $shop['id'] ?>"><?= e($shop['name']) ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="invalid-feedback d-block" id="shopError"></div>
              </div>

              <div class="col-md-6 mb-3">
                <label for="productName" class="form-label">Product Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="productName" name="name" required />
                <div class="invalid-feedback d-block" id="nameError"></div>
              </div>
            </div>

            <div class="mb-3">
              <label for="productDescription" class="form-label">Description</label>
              <textarea class="form-control" id="productDescription" name="description" rows="3"></textarea>
            </div>

            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="productPrice" class="form-label">Price (MMK) <span class="text-danger">*</span></label>
                <input type="number" step="0.01" min="0" class="form-control" id="productPrice" name="price" required />
                <div class="invalid-feedback d-block" id="priceError"></div>
              </div>

              <div class="col-md-6 mb-3">
                <label for="productImage" class="form-label">Product Image</label>
                <input type="file" class="form-control" id="productImage" name="image" accept="image/*" />
                <small class="text-muted">Max 5MB. JPEG, PNG, GIF, or WebP</small>
                <div class="invalid-feedback d-block" id="imageError"></div>
                <div id="imagePreview" class="mt-2"></div>
              </div>
            </div>

            <div class="mb-3">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="productTopSell" name="is_top_sell" value="1">
                <label class="form-check-label" for="productTopSell">
                  Mark as Top Sell Product
                </label>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-mdb-ripple-init data-mdb-dismiss="modal">Close</button>
            <button type="submit" class="btn btn-primary" id="submitBtn">Save Product</button>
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

  /* Sortable table headers */
  .sortable {
    cursor: pointer;
    user-select: none;
    transition: background-color 0.2s;
  }

  .sortable:hover {
    background-color: rgba(255, 255, 255, 0.1);
  }

  .sortable i {
    opacity: 0.5;
    transition: opacity 0.2s;
  }

  .sortable:hover i {
    opacity: 1;
  }

  .sortable.asc i::before {
    content: "\f0de";
  }

  .sortable.desc i::before {
    content: "\f0dd";
  }

  .sortable.asc i,
  .sortable.desc i {
    opacity: 1;
    color: #ffc107;
  }

  /* Highlight search matches */
  .highlight {
    background-color: #fff3cd;
    padding: 0 2px;
    border-radius: 2px;
  }

  /* Filter section */
  #resultsInfo {
    font-size: 0.875rem;
  }

  /* No results message */
  .no-results {
    text-align: center;
    padding: 2rem;
    color: #6c757d;
  }
</style>

<script>
  const shops = <?= json_encode($shops) ?>;
  const products = <?= json_encode($products) ?>;

  // State management
  let currentPage = 1;
  const itemsPerPage = 10;
  let filteredRows = [];
  let allRows = [];
  let currentSort = {
    column: null,
    direction: 'asc'
  };

  // SweetAlert2 Toast configuration
  const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 4000,
    timerProgressBar: true,
    didOpen: (toast) => {
      toast.onmouseenter = Swal.stopTimer;
      toast.onmouseleave = Swal.resumeTimer;
    }
  });

  function showAlert(type, message) {
    const iconMap = {
      'success': 'success',
      'danger': 'error',
      'warning': 'warning',
      'info': 'info',
      'primary': 'info'
    };
    Toast.fire({
      icon: iconMap[type] || 'info',
      title: message
    });
  }

  // Initialize
  $(function() {
    initTable();
    initFilters();
    initSorting();
    initImagePreview();
    initFormSubmit();
  });

  function initTable() {
    const $tbody = $('#productTableBody');
    allRows = $tbody.find('tr').not('.no-data-row').toArray();
    filteredRows = [...allRows];

    if (allRows.length === 0) {
      $('#productPagination').hide();
      updateResultsInfo(0, 0);
      return;
    }

    renderPage(1);
  }

  // Filter and Search
  function initFilters() {
    // Shop filter
    $('#filterShop').on('change', applyFilters);

    // Top Sell filter
    $('#filterTopSell').on('change', applyFilters);

    // Search input with debounce
    let searchTimeout;
    $('#searchInput').on('input', function() {
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(applyFilters, 300);
    });

    // Clear search
    $('#clearSearch').on('click', function() {
      $('#searchInput').val('');
      applyFilters();
    });

    // Reset all filters
    $('#resetFilters').on('click', function() {
      $('#filterShop').val('');
      $('#filterTopSell').val('');
      $('#searchInput').val('');
      currentSort = {
        column: null,
        direction: 'asc'
      };
      $('.sortable').removeClass('asc desc');
      applyFilters();
    });
  }

  // Toggle Status Handler
  $(document).on('change', '.status-toggle', function(e) {
    e.preventDefault();
    const $toggle = $(this);
    const id = $toggle.data('id');
    const isChecked = $toggle.is(':checked');
    const status = isChecked ? 1 : 0;
    const $label = $(`#label_status_${id}`);

    // Revert visually first
    $toggle.prop('checked', !isChecked);

    Swal.fire({
      title: 'Are you sure?',
      text: `Do you want to ${isChecked ? 'activate' : 'deactivate'} this product?`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#3085d6',
      cancelButtonColor: '#d33',
      confirmButtonText: 'Yes, change it!'
    }).then((result) => {
      if (result.isConfirmed) {
        // Set visually to target state
        $toggle.prop('checked', isChecked);
        $toggle.prop('disabled', true);

        fetch('api/shop_owner_toggle_product.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
            },
            body: JSON.stringify({
              product_id: id,
              status: status
            })
          })
          .then(response => response.json())
          .then(data => {
            $toggle.prop('disabled', false);
            if (data.success) {
              if (status === 1) {
                $label.html('<span class="badge bg-success">Active</span>');
                showAlert('success', 'Product activated successfully');
              } else {
                $label.html('<span class="badge bg-warning text-dark">Inactive</span>');
                showAlert('info', 'Product deactivated');
              }
              // Update data attribute
              $(`#product-${id}`).attr('data-active', status);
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

  function applyFilters() {
    const shopId = $('#filterShop').val();
    const topSell = $('#filterTopSell').val();
    const search = $('#searchInput').val().toLowerCase().trim();

    filteredRows = allRows.filter(row => {
      const $row = $(row);
      const rowShopId = $row.data('shop-id').toString();
      const rowTopSell = $row.data('topsell').toString();
      const rowName = $row.data('name').toLowerCase();
      const rowShopName = $row.data('shop-name').toLowerCase();

      // Shop filter
      if (shopId && rowShopId !== shopId) return false;

      // Top Sell filter
      if (topSell !== '' && rowTopSell !== topSell) return false;

      // Search filter
      if (search) {
        const searchMatch = rowName.includes(search) || rowShopName.includes(search);
        if (!searchMatch) return false;
      }

      return true;
    });

    // Re-apply current sort
    if (currentSort.column) {
      sortRows(currentSort.column, currentSort.direction, false);
    }

    currentPage = 1;
    renderPage(1);
  }

  // Sorting
  function initSorting() {
    $('.sortable').on('click', function() {
      const $th = $(this);
      const column = $th.data('sort');

      // Determine direction
      let direction = 'asc';
      if (currentSort.column === column && currentSort.direction === 'asc') {
        direction = 'desc';
      }

      // Update UI
      $('.sortable').removeClass('asc desc');
      $th.addClass(direction);

      // Sort
      sortRows(column, direction, true);
    });
  }

  function sortRows(column, direction, render = true) {
    currentSort = {
      column,
      direction
    };

    filteredRows.sort((a, b) => {
      const $a = $(a);
      const $b = $(b);
      let valA, valB;

      switch (column) {
        case 'name':
          valA = $a.data('name').toLowerCase();
          valB = $b.data('name').toLowerCase();
          break;
        case 'shop':
          valA = $a.data('shop-name').toLowerCase();
          valB = $b.data('shop-name').toLowerCase();
          break;
        case 'price':
          valA = parseFloat($a.data('price')) || 0;
          valB = parseFloat($b.data('price')) || 0;
          break;
        case 'topsell':
          valA = parseInt($a.data('topsell')) || 0;
          valB = parseInt($b.data('topsell')) || 0;
          break;
        case 'views':
          valA = parseInt($a.data('views')) || 0;
          valB = parseInt($b.data('views')) || 0;
          break;
        default:
          return 0;
      }

      if (typeof valA === 'string') {
        return direction === 'asc' ? valA.localeCompare(valB) : valB.localeCompare(valA);
      }
      return direction === 'asc' ? valA - valB : valB - valA;
    });

    if (render) {
      currentPage = 1;
      renderPage(1);
    }
  }

  // Pagination
  function renderPage(page) {
    currentPage = page;
    const start = (page - 1) * itemsPerPage;
    const end = start + itemsPerPage;
    const $tbody = $('#productTableBody').empty();
    const search = $('#searchInput').val().toLowerCase().trim();

    if (filteredRows.length === 0) {
      $tbody.html('<tr><td colspan="9" class="text-center text-muted py-4">No products match your filters</td></tr>');
      $('#productPagination').hide();
      updateResultsInfo(0, 0);
      return;
    }

    const pageRows = filteredRows.slice(start, end);

    pageRows.forEach((row, index) => {
      const $row = $(row).clone();
      $row.find('.row-number').text(start + index + 1);

      // Highlight search matches
      if (search) {
        const $nameCell = $row.find('td:eq(1)');
        const $shopCell = $row.find('td:eq(2)');
        highlightText($nameCell, search);
        highlightText($shopCell, search);
      }

      $tbody.append($row);
    });

    updateResultsInfo(start + 1, Math.min(end, filteredRows.length));
    renderPagination();
  }

  function highlightText($cell, search) {
    const text = $cell.text();
    const regex = new RegExp(`(${escapeRegex(search)})`, 'gi');
    if (regex.test(text)) {
      $cell.html($cell.html().replace(regex, '<span class="highlight">$1</span>'));
    }
  }

  function escapeRegex(str) {
    return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  }

  function updateResultsInfo(from, to) {
    const total = filteredRows.length;
    const allTotal = allRows.length;

    if (total === 0) {
      $('#resultsInfo').text('No products found');
    } else if (total === allTotal) {
      $('#resultsInfo').text(`Showing ${from}-${to} of ${total} products`);
    } else {
      $('#resultsInfo').text(`Showing ${from}-${to} of ${total} filtered products (${allTotal} total)`);
    }
  }

  function renderPagination() {
    const totalPages = Math.ceil(filteredRows.length / itemsPerPage);
    const $pg = $('#productPagination').empty();

    if (totalPages <= 1) {
      $pg.hide();
      return;
    }

    $pg.show();

    // Previous button
    $pg.append(`<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
      <a class="page-link" href="#" onclick="changePage(${currentPage - 1}); return false;">Previous</a>
    </li>`);

    // Page numbers
    for (let i = 1; i <= totalPages; i++) {
      if (i === 1 || i === totalPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
        $pg.append(`<li class="page-item ${i === currentPage ? 'active' : ''}">
          <a class="page-link" href="#" onclick="changePage(${i}); return false;">${i}</a>
        </li>`);
      } else if (i === currentPage - 3 || i === currentPage + 3) {
        $pg.append('<li class="page-item disabled"><a class="page-link" href="#">...</a></li>');
      }
    }

    // Next button
    $pg.append(`<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
      <a class="page-link" href="#" onclick="changePage(${currentPage + 1}); return false;">Next</a>
    </li>`);
  }

  function changePage(page) {
    const totalPages = Math.ceil(filteredRows.length / itemsPerPage);
    if (page < 1 || page > totalPages) return;
    renderPage(page);
  }

  // Modal functions
  function openCreateModal() {
    $('#productModalLabel').text('Add New Product');
    $('#productForm')[0].reset();
    $('#productId').val('');
    $('#formAction').val('create');
    $('#submitBtn').text('Save Product');
    $('#imagePreview').html('');
    clearErrors();
    new mdb.Modal($('#productModal')[0]).show();
  }

  function editProduct(product) {
    $('#productModalLabel').text('Edit Product');
    $('#productId').val(product.id);
    $('#productShop').val(product.shop_id);
    $('#productName').val(product.name);
    $('#productDescription').val(product.description || '');
    $('#productPrice').val(product.price);
    $('#productTopSell').prop('checked', product.is_top_sell == 1);
    $('#formAction').val('update');
    $('#submitBtn').text('Update Product');

    if (product.image) {
      $('#imagePreview').html(`<img src="${product.image}" class="img-thumbnail" style="max-width: 200px; max-height: 200px;" />`);
    } else {
      $('#imagePreview').html('');
    }

    clearErrors();
    new mdb.Modal($('#productModal')[0]).show();
  }

  function clearErrors() {
    ['name', 'shop', 'price', 'image'].forEach(field => {
      $(`#${field}Error`).text('').hide();
      $(`#product${field.charAt(0).toUpperCase() + field.slice(1)}`).removeClass('is-invalid');
    });
  }

  // Image preview
  function initImagePreview() {
    $('#productImage').on('change', function() {
      const file = this.files[0];
      if (file) {
        const reader = new FileReader();
        reader.onload = e => $('#imagePreview').html(`<img src="${e.target.result}" class="img-thumbnail" style="max-width: 200px; max-height: 200px;" />`);
        reader.readAsDataURL(file);
      }
    });
  }

  // Form submission
  function initFormSubmit() {
    $('#productForm').on('submit', function(e) {
      e.preventDefault();

      const $btn = $('#submitBtn');
      const action = $('#formAction').val();
      $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Saving...');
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
            mdb.Modal.getInstance($('#productModal')[0]).hide();
            setTimeout(() => location.reload(), 1000);
          } else {
            const errorMap = {
              'name': 'name',
              'shop': 'shop',
              'price': 'price',
              'image': 'image'
            };
            data.message.split(', ').forEach(msg => {
              const key = Object.keys(errorMap).find(k => msg.toLowerCase().includes(k));
              if (key) {
                $(`#product${key.charAt(0).toUpperCase() + key.slice(1)}`).addClass('is-invalid');
                $(`#${key}Error`).text(msg).show();
              } else {
                showAlert('danger', msg);
              }
            });
          }
        })
        .fail(() => showAlert('danger', 'An error occurred'))
        .always(() => $btn.prop('disabled', false).text(action === 'create' ? 'Save Product' : 'Update Product'));
    });
  }

  // Delete product
  function deleteProduct(id) {
    Swal.fire({
      title: 'Delete Product?',
      text: 'This action cannot be undone!',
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
              // Remove from allRows and filteredRows
              allRows = allRows.filter(row => $(row).data('id') != id);
              filteredRows = filteredRows.filter(row => $(row).data('id') != id);
              renderPage(currentPage);
            } else {
              showAlert('danger', data.message);
            }
          })
          .fail(() => showAlert('danger', 'An error occurred'));
      }
    });
  }
</script>

<?php
require "./layouts/footer.php";
?>