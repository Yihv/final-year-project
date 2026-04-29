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

// Get city_id from database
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

// Fetch all categories for filter
$categoriesQuery = "SELECT DISTINCT c.id, c.name 
                    FROM categories c 
                    INNER JOIN shops s ON c.id = s.category_id 
                    WHERE s.is_active = 1 
                    ORDER BY c.name";
$categoriesResult = $mysqli->query($categoriesQuery);
$categories = [];
if ($categoriesResult) {
  $categories = $categoriesResult->fetch_all(MYSQLI_ASSOC);
}

// Fetch all cities for filter
$citiesQuery = "SELECT DISTINCT ci.id, ci.name 
                FROM cities ci 
                INNER JOIN shops s ON ci.id = s.city_id 
                WHERE s.is_active = 1 
                ORDER BY ci.name";
$citiesResult = $mysqli->query($citiesQuery);
$cities = [];
if ($citiesResult) {
  $cities = $citiesResult->fetch_all(MYSQLI_ASSOC);
}

// Fetch all townships for filter
$townshipsQuery = "SELECT DISTINCT t.id, t.name, t.city_id 
                   FROM townships t 
                   INNER JOIN shops s ON t.id = s.township_id 
                   WHERE s.is_active = 1 
                   ORDER BY t.name";
$townshipsResult = $mysqli->query($townshipsQuery);
$townships = [];
if ($townshipsResult) {
  $townships = $townshipsResult->fetch_all(MYSQLI_ASSOC);
}

// Fetch all amenities for filter
$amenitiesQuery = "SELECT DISTINCT a.id, a.name 
                   FROM amenities a 
                   INNER JOIN shop_amenities sa ON a.id = sa.amenity_id 
                   INNER JOIN shops s ON sa.shop_id = s.id 
                   WHERE s.is_active = 1 
                   ORDER BY a.name";
$amenitiesResult = $mysqli->query($amenitiesQuery);
$amenities = [];
if ($amenitiesResult) {
  $amenities = $amenitiesResult->fetch_all(MYSQLI_ASSOC);
}

require_once 'layouts/header.php';
?>

<!-- Header Section -->
<div class="bg-primary bg-gradient text-white py-5" style="margin-top: 56px;">
  <div class="container py-4">
    <h1 class="display-5 fw-bold mb-3">
      <i class="fas fa-store me-2"></i>Browse All Shops
    </h1>
    <p class="lead mb-0">Discover amazing shops in <?= e($userCity ?? 'Myanmar') ?> and beyond</p>
  </div>
</div>

<!-- Filter Section -->
<div class="bg-white shadow-sm sticky-top" style="top: 56px; z-index: 100;">
  <div class="container py-4">
    <!-- Main Filters Row -->
    <div class="row g-3 align-items-center mb-3">
      <div class="col-lg-6">
        <div class="input-group">
          <span class="input-group-text bg-white border-end-0">
            <i class="fas fa-search text-muted"></i>
          </span>
          <input type="text" id="searchInput" class="form-control border-start-0 ps-0"
            placeholder="Search shops or products..." aria-label="Search">
        </div>
      </div>
      <div class="col-lg-3">
        <select id="categoryFilter" class="form-select" aria-label="Filter by category">
          <option value="">All Categories</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?= $category['id'] ?>"><?= e($category['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-lg-3">
        <button id="toggleAdvanced" class="btn btn-outline-primary w-100" type="button" data-mdb-toggle="collapse" data-mdb-target="#advancedFilters">
          <i class="fas fa-filter me-2"></i>More Filters
        </button>
      </div>
    </div>

    <!-- Advanced Filters (Collapsible) -->
    <div class="collapse" id="advancedFilters">
      <div class="row g-3 align-items-center py-3 border-top">
        <div class="col-lg-3">
          <label for="cityFilter" class="form-label small text-muted mb-1">City</label>
          <select id="cityFilter" class="form-select form-select-sm">
            <option value="">All Cities</option>
            <?php foreach ($cities as $city): ?>
              <option value="<?= $city['id'] ?>"><?= e($city['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-lg-3">
          <label for="townshipFilter" class="form-label small text-muted mb-1">Township</label>
          <select id="townshipFilter" class="form-select form-select-sm">
            <option value="">All Townships</option>
            <?php foreach ($townships as $township): ?>
              <option value="<?= $township['id'] ?>" data-city-id="<?= $township['city_id'] ?>">
                <?= e($township['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-lg-4">
          <label class="form-label small text-muted mb-1">Amenities (Multi-select)</label>
          <div class="border rounded p-2" style="max-height: 150px; overflow-y: auto;">
            <?php if (empty($amenities)): ?>
              <small class="text-muted">No amenities available</small>
            <?php else: ?>
              <?php foreach ($amenities as $amenity): ?>
                <div class="form-check mb-1">
                  <input class="form-check-input amenity-checkbox" type="checkbox"
                    id="amenity_<?= $amenity['id'] ?>" value="<?= $amenity['id'] ?>">
                  <label class="form-check-label small" for="amenity_<?= $amenity['id'] ?>">
                    <?= e($amenity['name']) ?>
                  </label>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
        <div class="col-lg-2 d-flex align-items-end">
          <button id="resetFilters" class="btn btn-outline-secondary btn-sm w-100">
            <i class="fas fa-times me-1"></i>Reset All
          </button>
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-2">
      <div id="resultCount" class="text-muted small"></div>
      <div id="activeFilters" class="d-flex gap-2 flex-wrap"></div>
    </div>
  </div>
</div>

<!-- Shops Grid -->
<main class="py-4">
  <div class="container my-4">
    <div id="shopsContainer" class="row g-4">
      <!-- Shops will be loaded here via AJAX -->
    </div>

    <!-- Loading Spinner -->
    <div id="loadingSpinner" class="text-center py-5" style="display: none;">
      <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;">
        <span class="visually-hidden">Loading...</span>
      </div>
      <p class="text-muted">Loading more shops...</p>
    </div>

    <!-- End of Results -->
    <div id="noMoreResults" class="text-center py-4" style="display: none;">
      <i class="fas fa-check-circle text-success mb-2" style="font-size: 2.5rem;"></i>
      <p class="text-muted mb-0">You've reached the end of the list</p>
    </div>
  </div>
</main>

<script>
  let currentPage = 1;
  let isLoading = false;
  let hasMore = true;
  let searchTimeout = null;

  // Load shops function
  function loadShops(reset = false) {
    if (isLoading || (!hasMore && !reset)) return;

    if (reset) {
      currentPage = 1;
      hasMore = true;
      $('#shopsContainer').empty();
      $('#noMoreResults').hide();
    }

    isLoading = true;
    $('#loadingSpinner').show();

    const searchQuery = $('#searchInput').val();
    const categoryId = $('#categoryFilter').val();
    const cityId = $('#cityFilter').val();
    const townshipId = $('#townshipFilter').val();

    // Collect all selected amenities
    const selectedAmenities = [];
    $('.amenity-checkbox:checked').each(function() {
      selectedAmenities.push($(this).val());
    });

    const userLat = <?= json_encode($userLat) ?>;
    const userLon = <?= json_encode($userLon) ?>;

    $.ajax({
      url: 'api/shops.php',
      method: 'GET',
      data: {
        page: currentPage,
        search: searchQuery,
        category: categoryId,
        city_id: cityId,
        township_id: townshipId,
        amenities: selectedAmenities.join(','),
        user_lat: userLat,
        user_lon: userLon
      },
      dataType: 'json',
      success: function(response) {
        isLoading = false;
        $('#loadingSpinner').hide();

        if (response.success) {
          const shops = response.data;

          if (shops.length === 0) {
            if (currentPage === 1) {
              $('#shopsContainer').html(`
                <div class="col-12 text-center py-5">
                  <i class="fas fa-store-slash text-muted mb-3" style="font-size: 4rem;"></i>
                  <h3 class="text-secondary">No shops found</h3>
                  <p class="text-muted">Try adjusting your search or filter criteria</p>
                </div>
              `);
            } else {
              hasMore = false;
              $('#noMoreResults').show();
            }
            updateResultCount(response.total || 0);
            return;
          }

          shops.forEach(shop => {
            const shopCard = createShopCard(shop);
            $('#shopsContainer').append(shopCard);
          });

          currentPage++;
          updateResultCount(response.total || 0);

          if (shops.length < 12) {
            hasMore = false;
            if (currentPage > 2) {
              $('#noMoreResults').show();
            }
          }
        } else {
          console.error('Error loading shops:', response.message);
          if (currentPage === 1) {
            $('#shopsContainer').html(`
              <div class="col-12 text-center py-5">
                <i class="fas fa-exclamation-triangle text-warning mb-3" style="font-size: 4rem;"></i>
                <h3 class="text-secondary">Error loading shops</h3>
                <p class="text-muted">${response.message || 'Please try again later'}</p>
              </div>
            `);
          }
        }
      },
      error: function(xhr, status, error) {
        isLoading = false;
        $('#loadingSpinner').hide();
        console.error('AJAX error:', error);

        if (currentPage === 1) {
          $('#shopsContainer').html(`
            <div class="col-12 text-center py-5">
              <i class="fas fa-exclamation-triangle text-danger mb-3" style="font-size: 4rem;"></i>
              <h3 class="text-secondary">Connection Error</h3>
              <p class="text-muted">Unable to load shops. Please check your connection and try again.</p>
            </div>
          `);
        }
      }
    });
  }

  // Create shop card HTML using Bootstrap classes
  function createShopCard(shop) {
    const bannerImage = shop.logo;
    const location = [shop.city_name, shop.township_name].filter(Boolean).join(' • ');
    const description = shop.description ?
      (shop.description.length > 120 ? shop.description.substring(0, 120) + '...' : shop.description) : '';

    // Format distance
    let distanceHtml = '';
    if (shop.distance_km !== undefined && shop.distance_km !== null) {
      const distance = parseFloat(shop.distance_km);
      if (distance < 1) {
        distanceHtml = `<span class="badge bg-success ms-2"><i class="fas fa-location-arrow me-1"></i>${Math.round(distance * 1000)}m away</span>`;
      } else {
        distanceHtml = `<span class="badge bg-info ms-2"><i class="fas fa-location-arrow me-1"></i>${distance.toFixed(1)}km away</span>`;
      }
    }

    let amenitiesHtml = '';
    if (shop.amenities && shop.amenities.length > 0) {
      amenitiesHtml = '<div class="d-flex flex-wrap gap-2 mb-2">';
      shop.amenities.slice(0, 3).forEach(amenity => {
        amenitiesHtml += `<span class="badge bg-light text-dark border">${escapeHtml(amenity)}</span>`;
      });
      amenitiesHtml += '</div>';
    }

    let statsHtml = '';
    if (shop.avg_rating || shop.review_count || shop.view_count) {
      statsHtml = '<div class="d-flex gap-3 mt-3 pt-3 border-top text-muted small">';
      if (shop.avg_rating) {
        statsHtml += `
          <div class="d-flex align-items-center">
            <i class="fas fa-star text-warning me-1"></i>
            <span>${parseFloat(shop.avg_rating).toFixed(1)}</span>
          </div>
        `;
      }
      if (shop.review_count) {
        statsHtml += `
          <div class="d-flex align-items-center">
            <i class="fas fa-comment text-info me-1"></i>
            <span>${shop.review_count}</span>
          </div>
        `;
      }
      if (shop.view_count) {
        statsHtml += `
          <div class="d-flex align-items-center">
            <i class="fas fa-eye text-secondary me-1"></i>
            <span>${shop.view_count}</span>
          </div>
        `;
      }
      statsHtml += '</div>';
    }

    return `
      <div class="col-md-6 col-lg-4">
        <a href="shop.php?shop=${shop.id}" class="text-decoration-none">
          <div class="card h-100 shadow-sm hover-shadow" style="transition: all 0.3s;">
            <img src="${escapeHtml(bannerImage)}" class="card-img-top" alt="${escapeHtml(shop.name)}" 
                 style="height: 200px; object-fit: cover;">
            <div class="card-body">
              ${shop.category_name ? `<span class="badge bg-primary mb-2">${escapeHtml(shop.category_name)}</span>` : ''}
              ${distanceHtml}
              <h5 class="card-title text-dark fw-bold">${escapeHtml(shop.name)}</h5>
              ${location ? `<p class="text-muted small mb-2"><i class="fas fa-map-marker-alt me-1"></i>${escapeHtml(location)}</p>` : ''}
              ${description ? `<p class="card-text text-secondary small">${escapeHtml(description)}</p>` : ''}
              ${amenitiesHtml}
              ${statsHtml}
            </div>
          </div>
        </a>
      </div>
    `;
  }

  // Update result count
  function updateResultCount(total) {
    if (total > 0) {
      const showing = Math.min((currentPage - 1) * 12, total);
      $('#resultCount').text(`Showing ${showing} of ${total} shops`);
    } else {
      $('#resultCount').text('');
    }
  }

  // Escape HTML to prevent XSS
  function escapeHtml(text) {
    const map = {
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#039;'
    };
    return String(text).replace(/[&<>"']/g, m => map[m]);
  }

  // Search input handler with debounce
  $('#searchInput').on('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(function() {
      loadShops(true);
      updateActiveFilters();
    }, 500);
  });

  // Category filter handler
  $('#categoryFilter').on('change', function() {
    loadShops(true);
    updateActiveFilters();
  });

  // City filter handler - filter townships
  $('#cityFilter').on('change', function() {
    const selectedCityId = $(this).val();

    // Filter township options based on selected city
    if (selectedCityId) {
      $('#townshipFilter option').each(function() {
        const cityId = $(this).data('city-id');
        if (!cityId || cityId == selectedCityId) {
          $(this).show();
        } else {
          $(this).hide();
        }
      });
      // Reset township selection if current selection doesn't match city
      const currentTownship = $('#townshipFilter option:selected');
      if (currentTownship.data('city-id') && currentTownship.data('city-id') != selectedCityId) {
        $('#townshipFilter').val('');
      }
    } else {
      // Show all townships if no city selected
      $('#townshipFilter option').show();
    }

    loadShops(true);
    updateActiveFilters();
  });

  // Township filter handler
  $('#townshipFilter').on('change', function() {
    loadShops(true);
    updateActiveFilters();
  });

  // Amenity checkboxes handler
  $('.amenity-checkbox').on('change', function() {
    loadShops(true);
    updateActiveFilters();
  });

  // Reset filters handler
  $('#resetFilters').on('click', function() {
    $('#searchInput').val('');
    $('#categoryFilter').val('');
    $('#cityFilter').val('');
    $('#townshipFilter').val('');
    $('.amenity-checkbox').prop('checked', false);
    $('#townshipFilter option').show();
    loadShops(true);
    updateActiveFilters();
  });

  // Update active filters badges
  function updateActiveFilters() {
    const activeFiltersContainer = $('#activeFilters');
    activeFiltersContainer.empty();

    const filters = [];

    if ($('#searchInput').val()) {
      filters.push({
        label: 'Search',
        value: $('#searchInput').val(),
        id: 'search'
      });
    }
    if ($('#categoryFilter').val()) {
      filters.push({
        label: 'Category',
        value: $('#categoryFilter option:selected').text(),
        id: 'category'
      });
    }
    if ($('#cityFilter').val()) {
      filters.push({
        label: 'City',
        value: $('#cityFilter option:selected').text(),
        id: 'city'
      });
    }
    if ($('#townshipFilter').val()) {
      filters.push({
        label: 'Township',
        value: $('#townshipFilter option:selected').text(),
        id: 'township'
      });
    }

    // Add each selected amenity as a separate filter badge
    $('.amenity-checkbox:checked').each(function() {
      const amenityId = $(this).val();
      const amenityName = $(this).next('label').text().trim();
      filters.push({
        label: 'Amenity',
        value: amenityName,
        id: 'amenity_' + amenityId
      });
    });

    filters.forEach(filter => {
      activeFiltersContainer.append(`
        <span class="badge bg-light text-dark border">
          <small>${filter.label}: ${filter.value}</small>
          <i class="fas fa-times ms-1 cursor-pointer" onclick="removeFilter('${filter.id}')" style="cursor: pointer;"></i>
        </span>
      `);
    });
  }

  // Remove individual filter
  window.removeFilter = function(filterId) {
    if (filterId.startsWith('amenity_')) {
      // Remove specific amenity checkbox
      const amenityId = filterId.replace('amenity_', '');
      $(`#amenity_${amenityId}`).prop('checked', false);
    } else {
      switch (filterId) {
        case 'search':
          $('#searchInput').val('');
          break;
        case 'category':
          $('#categoryFilter').val('');
          break;
        case 'city':
          $('#cityFilter').val('');
          $('#townshipFilter option').show();
          break;
        case 'township':
          $('#townshipFilter').val('');
          break;
      }
    }
    loadShops(true);
    updateActiveFilters();
  };

  // Infinite scroll
  $(window).on('scroll', function() {
    if ($(window).scrollTop() + $(window).height() > $(document).height() - 500) {
      loadShops();
    }
  });

  // Initial load
  $(document).ready(function() {
    loadShops();

    // Initialize MDB collapse if available
    if (typeof mdb !== 'undefined' && mdb.Collapse) {
      const collapseElement = document.getElementById('advancedFilters');
      if (collapseElement) {
        new mdb.Collapse(collapseElement, {
          toggle: false
        });
      }
    }

    // Fallback: Manual toggle for advanced filters
    $('#toggleAdvanced').on('click', function() {
      $('#advancedFilters').toggleClass('show');
    });
  });

  // Add hover effect to cards
  $('body').on('mouseenter', '.hover-shadow', function() {
    $(this).css('transform', 'translateY(-5px)');
    $(this).addClass('shadow-lg').removeClass('shadow-sm');
  }).on('mouseleave', '.hover-shadow', function() {
    $(this).css('transform', 'none');
    $(this).removeClass('shadow-lg').addClass('shadow-sm');
  });
</script>

<?php
require_once 'layouts/footer.php';
?>