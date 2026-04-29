<?php
require_once 'auth.php';
require_once 'includes/helpers.php';
require_once 'requires/connect.php';

// Require shop owner role
requireRole('shop_owner');

$currentUser = getCurrentUser();
$ownerId = $currentUser['user_id'];

// Fetch all reviews for shops owned by current user
$reviews = [];
$result = $mysqli->query("SELECT r.*, s.name as shop_name, s.id as shop_id, u.name as user_name, u.email as user_email
                          FROM reviews r 
                          INNER JOIN shops s ON r.shop_id = s.id 
                          LEFT JOIN users u ON r.user_id = u.id
                          WHERE s.owner_id = {$ownerId} 
                          ORDER BY r.created_at DESC");
if ($result) {
    $reviews = $result->fetch_all(MYSQLI_ASSOC);
}

// Calculate statistics
$totalReviews = count($reviews);
$averageRating = 0;
$ratingCounts = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];

if ($totalReviews > 0) {
    $totalRating = 0;
    foreach ($reviews as $review) {
        $rating = intval($review['rating']);
        $totalRating += $rating;
        if (isset($ratingCounts[$rating])) {
            $ratingCounts[$rating]++;
        }
    }
    $averageRating = round($totalRating / $totalReviews, 2);
}

// Fetch shops owned by current user for filtering
$shops = [];
$result = $mysqli->query("SELECT id, name FROM shops WHERE owner_id = {$ownerId} ORDER BY name");
if ($result) {
    $shops = $result->fetch_all(MYSQLI_ASSOC);
}

require "./layouts/header.php";
require "./layouts/shop_owner_sidebar.php";
?>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<main style="margin-top: 100px;">
  <div class="container">
    <div class="row">
      <div class="col-12">
        <div class="card shadow">
          <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Reviews Management</h4>
          </div>
          <div class="card-body">
            <!-- Statistics -->
            <div class="row mb-4">
              <div class="col-md-3">
                <div class="card bg-light">
                  <div class="card-body text-center">
                    <h3 class="mb-0"><?= $totalReviews ?></h3>
                    <small class="text-muted">Total Reviews</small>
                  </div>
                </div>
              </div>
              <div class="col-md-3">
                <div class="card bg-light">
                  <div class="card-body text-center">
                    <h3 class="mb-0"><?= $averageRating ? number_format($averageRating, 1) : '0.0' ?></h3>
                    <small class="text-muted">Average Rating</small>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="card bg-light">
                  <div class="card-body">
                    <h6 class="mb-3">Rating Distribution</h6>
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                      <div class="d-flex align-items-center mb-2">
                        <span class="me-2"><?= $i ?> <i class="fas fa-star text-warning"></i></span>
                        <div class="progress flex-grow-1" style="height: 20px;">
                          <div class="progress-bar" role="progressbar" style="width: <?= $totalReviews > 0 ? ($ratingCounts[$i] / $totalReviews * 100) : 0 ?>%">
                            <?= $ratingCounts[$i] ?>
                          </div>
                        </div>
                      </div>
                    <?php endfor; ?>
                  </div>
                </div>
              </div>
            </div>

            <!-- Filter -->
            <div class="row mb-3">
              <div class="col-md-4">
                <label for="filterShop" class="form-label">Filter by Shop</label>
                <select class="form-select" id="filterShop" onchange="filterReviews()">
                  <option value="">All Shops</option>
                  <?php foreach ($shops as $shop): ?>
                    <option value="<?= $shop['id'] ?>"><?= e($shop['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4">
                <label for="filterRating" class="form-label">Filter by Rating</label>
                <select class="form-select" id="filterRating" onchange="filterReviews()">
                  <option value="">All Ratings</option>
                  <option value="5">5 Stars</option>
                  <option value="4">4 Stars</option>
                  <option value="3">3 Stars</option>
                  <option value="2">2 Stars</option>
                  <option value="1">1 Star</option>
                </select>
              </div>
              <div class="col-md-4">
                <label for="searchReview" class="form-label">Search</label>
                <input type="text" class="form-control" id="searchReview" placeholder="Search by comment..." onkeyup="filterReviews()">
              </div>
            </div>

            <!-- Success/Error Alert -->
            <div id="alertContainer"></div>

            <!-- Reviews Table -->
            <div class="table-responsive">
              <table class="table table-striped table-hover">
                <thead class="table-dark">
                  <tr>
                    <th width="5%">#</th>
                    <th width="15%">Shop</th>
                    <th width="10%">User</th>
                    <th width="10%">Rating</th>
                    <th width="30%">Comment</th>
                    <th width="15%">Date</th>
                    <th width="5%">Actions</th>
                  </tr>
                </thead>
                <tbody id="reviewTableBody">
                  <?php if (empty($reviews)): ?>
                    <tr>
                      <td colspan="7" class="text-center text-muted">No reviews found</td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($reviews as $index => $review): ?>
                      <tr class="review-row" data-shop-id="<?= $review['shop_id'] ?>" data-rating="<?= $review['rating'] ?>" data-comment="<?= strtolower(e($review['comment'] ?? '')) ?>">
                        <td><?= $index + 1 ?></td>
                        <td><strong><?= e($review['shop_name']) ?></strong></td>
                        <td>
                          <?php if ($review['user_name']): ?>
                            <?= e($review['user_name']) ?>
                            <br><small class="text-muted"><?= e($review['user_email']) ?></small>
                          <?php else: ?>
                            <span class="text-muted">Anonymous</span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star <?= $i <= $review['rating'] ? 'text-warning' : 'text-muted' ?>"></i>
                          <?php endfor; ?>
                          <br><small class="text-muted">(<?= $review['rating'] ?>/5)</small>
                        </td>
                        <td>
                          <?php if ($review['comment']): ?>
                            <div class="comment-text" style="max-height: 60px; overflow: hidden;">
                              <?= e($review['comment']) ?>
                            </div>
                            <?php if (strlen($review['comment']) > 100): ?>
                              <button class="btn btn-sm btn-link p-0 mt-1" onclick="toggleComment(this)">
                                <small>Show more</small>
                              </button>
                            <?php endif; ?>
                          <?php else: ?>
                            <span class="text-muted">No comment</span>
                          <?php endif; ?>
                        </td>
                        <td><?= date('M d, Y', strtotime($review['created_at'])) ?><br><small class="text-muted"><?= date('h:i A', strtotime($review['created_at'])) ?></small></td>
                        <td>
                          <button class="btn btn-sm btn-info" onclick='viewReview(<?= e(json_encode($review), ENT_QUOTES) ?>)'>
                            <i class="fas fa-eye"></i>
                          </button>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <!-- Pagination -->
            <nav aria-label="Review pagination" class="mt-4">
              <ul class="pagination pagination-circle justify-content-center" id="reviewPagination">
                <!-- Pagination will be generated by JavaScript -->
              </ul>
            </nav>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Review Detail Modal -->
  <div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title" id="reviewModalLabel">Review Details</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body" id="reviewModalBody">
          <!-- Review details will be loaded here -->
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-mdb-ripple-init data-mdb-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>
</main>

<script>
  // Filter reviews
  function filterReviews() {
    const shopFilter = document.getElementById('filterShop').value;
    const ratingFilter = document.getElementById('filterRating').value;
    const searchTerm = document.getElementById('searchReview').value.toLowerCase();

    const rows = document.querySelectorAll('.review-row');
    let visibleCount = 0;

    rows.forEach(row => {
      const shopId = row.getAttribute('data-shop-id');
      const rating = row.getAttribute('data-rating');
      const comment = row.getAttribute('data-comment');

      let visible = true;

      if (shopFilter && shopId !== shopFilter) {
        visible = false;
      }

      if (ratingFilter && rating !== ratingFilter) {
        visible = false;
      }

      if (searchTerm && !comment.includes(searchTerm)) {
        visible = false;
      }

      if (visible) {
        row.style.display = '';
        visibleCount++;
      } else {
        row.style.display = 'none';
      }
    });

    // Update row numbers
    let index = 1;
    rows.forEach(row => {
      if (row.style.display !== 'none') {
        row.querySelector('td:first-child').textContent = index++;
      }
    });

    // Show message if no results
    const tbody = document.getElementById('reviewTableBody');
    if (visibleCount === 0) {
      if (!tbody.querySelector('.no-results')) {
        const noResultsRow = document.createElement('tr');
        noResultsRow.className = 'no-results';
        noResultsRow.innerHTML = '<td colspan="7" class="text-center text-muted">No reviews match your filters</td>';
        tbody.appendChild(noResultsRow);
      }
    } else {
      const noResultsRow = tbody.querySelector('.no-results');
      if (noResultsRow) {
        noResultsRow.remove();
      }
    }

    // Reinitialize pagination
    initPagination();
  }

  // Toggle comment expansion
  function toggleComment(button) {
    const commentText = button.previousElementSibling;
    if (commentText.style.maxHeight === '60px') {
      commentText.style.maxHeight = 'none';
      button.innerHTML = '<small>Show less</small>';
    } else {
      commentText.style.maxHeight = '60px';
      button.innerHTML = '<small>Show more</small>';
    }
  }

  // View review details
  function viewReview(review) {
    const modalBody = document.getElementById('reviewModalBody');
    const userName = review.user_name || 'Anonymous';
    const userEmail = review.user_email || 'N/A';
    const comment = review.comment || 'No comment provided';
    const rating = review.rating;
    const date = new Date(review.created_at).toLocaleString();

    let starsHtml = '';
    for (let i = 1; i <= 5; i++) {
      starsHtml += `<i class="fas fa-star ${i <= rating ? 'text-warning' : 'text-muted'}" style="font-size: 1.5rem;"></i>`;
    }

    modalBody.innerHTML = `
      <div class="mb-3">
        <h6>Shop</h6>
        <p class="mb-0"><strong>${review.shop_name}</strong></p>
      </div>
      <div class="mb-3">
        <h6>User</h6>
        <p class="mb-0">${userName}</p>
        <small class="text-muted">${userEmail}</small>
      </div>
      <div class="mb-3">
        <h6>Rating</h6>
        <div class="mb-2">${starsHtml}</div>
        <p class="mb-0"><strong>${rating} out of 5 stars</strong></p>
      </div>
      <div class="mb-3">
        <h6>Comment</h6>
        <p class="mb-0">${comment}</p>
      </div>
      <div class="mb-3">
        <h6>Date</h6>
        <p class="mb-0">${date}</p>
      </div>
    `;

    const modal = new mdb.Modal(document.getElementById('reviewModal'));
    modal.show();
  }

  // Pagination functionality
  let currentPage = 1;
  const itemsPerPage = 10;
  let allRows = [];

  function initPagination() {
    const tbody = document.getElementById('reviewTableBody');
    allRows = Array.from(tbody.querySelectorAll('.review-row')).filter(row => row.style.display !== 'none');

    if (allRows.length === 0) {
      document.getElementById('reviewPagination').style.display = 'none';
      return;
    }

    renderPage(1);
    renderPagination();
  }

  function renderPage(page) {
    currentPage = page;
    const start = (page - 1) * itemsPerPage;
    const end = start + itemsPerPage;

    const tbody = document.getElementById('reviewTableBody');
    const existingRows = Array.from(tbody.querySelectorAll('tr'));
    existingRows.forEach(row => {
      if (!row.classList.contains('review-row') && !row.classList.contains('no-results')) {
        row.style.display = 'none';
      }
    });

    const pageRows = allRows.slice(start, end);

    if (pageRows.length === 0) {
      if (!tbody.querySelector('.no-results')) {
        const noResultsRow = document.createElement('tr');
        noResultsRow.className = 'no-results';
        noResultsRow.innerHTML = '<td colspan="7" class="text-center text-muted">No reviews found</td>';
        tbody.appendChild(noResultsRow);
      }
      return;
    }

    // Hide all rows first
    allRows.forEach(row => row.style.display = 'none');

    // Show only current page rows
    pageRows.forEach((row, index) => {
      row.style.display = '';
      row.querySelector('td:first-child').textContent = start + index + 1;
    });
  }

  function renderPagination() {
    const totalPages = Math.ceil(allRows.length / itemsPerPage);
    const pagination = document.getElementById('reviewPagination');

    if (totalPages <= 1) {
      pagination.style.display = 'none';
      return;
    }

    pagination.style.display = 'flex';
    pagination.innerHTML = '';

    const prevLi = document.createElement('li');
    prevLi.className = `page-item ${currentPage === 1 ? 'disabled' : ''}`;
    prevLi.innerHTML = `<a class="page-link" href="#" onclick="changePage(${currentPage - 1}); return false;">Previous</a>`;
    pagination.appendChild(prevLi);

    for (let i = 1; i <= totalPages; i++) {
      if (i === 1 || i === totalPages || (i >= currentPage - 2 && i <= currentPage + 2)) {
        const li = document.createElement('li');
        li.className = `page-item ${i === currentPage ? 'active' : ''}`;
        li.innerHTML = `<a class="page-link" href="#" onclick="changePage(${i}); return false;">${i}</a>`;
        pagination.appendChild(li);
      } else if (i === currentPage - 3 || i === currentPage + 3) {
        const li = document.createElement('li');
        li.className = 'page-item disabled';
        li.innerHTML = '<a class="page-link" href="#">...</a>';
        pagination.appendChild(li);
      }
    }

    const nextLi = document.createElement('li');
    nextLi.className = `page-item ${currentPage === totalPages ? 'disabled' : ''}`;
    nextLi.innerHTML = `<a class="page-link" href="#" onclick="changePage(${currentPage + 1}); return false;">Next</a>`;
    pagination.appendChild(nextLi);
  }

  function changePage(page) {
    const totalPages = Math.ceil(allRows.length / itemsPerPage);
    if (page < 1 || page > totalPages) return;
    renderPage(page);
    renderPagination();
  }

  document.addEventListener('DOMContentLoaded', initPagination);
</script>

<?php
require "./layouts/footer.php";
?>

