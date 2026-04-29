<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$isShopOwner = isset($currentUser) && ($currentUser['role'] ?? '') === 'shop_owner';
?>
<style>
  .sidebar {
    position: fixed;
    top: 56px;
    left: 0;
    height: calc(100vh - 56px);
    width: 250px;
    z-index: 1020;
    transition: transform 0.3s ease-in-out;
    overflow-y: auto;
  }

  .sidebar .nav-link {
    padding: 10px 15px;
    border-radius: 5px;
    transition: all 0.2s;
  }

  .sidebar .nav-link:hover {
    background-color: rgba(255, 255, 255, 0.1);
  }

  .sidebar .nav-link.active {
    font-weight: 600;
  }

  .sidebar-toggle {
    position: fixed;
    top: 70px;
    left: 10px;
    z-index: 1025;
    width: 45px;
    height: 45px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    transition: opacity 0.3s, visibility 0.3s;
  }

  .sidebar-toggle.hidden {
    opacity: 0;
    visibility: hidden;
  }

  .sidebar-overlay {
    position: fixed;
    top: 56px;
    left: 0;
    width: 100%;
    height: calc(100% - 56px);
    background-color: rgba(0, 0, 0, 0.5);
    z-index: 1015;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.3s ease-in-out, visibility 0.3s ease-in-out;
  }

  .sidebar-overlay.show {
    opacity: 1;
    visibility: visible;
  }

  @media (min-width: 992px) {
    .sidebar {
      transform: translateX(0);
    }

    body {
      margin-left: 250px;
    }

    .sidebar-toggle,
    .sidebar-overlay,
    .sidebar-header {
      display: none !important;
    }
  }

  @media (max-width: 991.98px) {
    .sidebar {
      transform: translateX(-100%);
      box-shadow: 5px 0 15px rgba(0, 0, 0, 0.3);
    }

    .sidebar.show {
      transform: translateX(0);
    }

    body {
      margin-left: 0;
    }

    main {
      margin-top: 70px !important;
    }

    .sidebar-header {
      display: none !important;
    }
  }
</style>
<?php if ($isShopOwner): ?>
  <!-- Mobile Toggle Button -->
  <button class="sidebar-toggle btn btn-dark d-lg-none" id="sidebarToggle" type="button">
    <i class="fas fa-bars"></i>
  </button>

  <!-- Sidebar Overlay (mobile) -->
  <div class="sidebar-overlay" id="sidebarOverlay"></div>

  <!-- Sidebar -->
  <div class="sidebar bg-dark text-white" id="shopOwnerSidebar">
    <div class="sidebar-header d-flex justify-content-between align-items-center p-3 d-lg-none">
      <h5 class="mb-0">Menu</h5>
      <button class="btn btn-link text-white p-0" id="sidebarClose">
        <i class="fas fa-times fa-lg"></i>
      </button>
    </div>
    <div class="p-3">
      <h5 class="text-center mb-4 d-none d-lg-block">
        <i class="fas fa-store-alt me-2"></i>Shop Owner
      </h5>
      <ul class="nav flex-column">
        <li class="nav-item mb-2">
          <a href="shop_owner_shops.php" class="nav-link text-white <?= $currentPage === 'shop_owner_shops.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-store me-2"></i> My Shops
          </a>
        </li>
        <li class="nav-item mb-2">
          <a href="shop_owner_products.php" class="nav-link text-white <?= $currentPage === 'shop_owner_products.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-box me-2"></i> Products
          </a>
        </li>
        <li class="nav-item mb-2">
          <a href="shop_owner_reviews.php" class="nav-link text-white <?= $currentPage === 'shop_owner_reviews.php' ? 'active bg-primary' : '' ?>">
            <i class="fas fa-star me-2"></i> Reviews
          </a>
        </li>
        <li class="nav-item mb-2">
          <a href="logout.php" class="nav-link text-danger">
            <i class="fas fa-sign-out-alt me-2"></i> Logout
          </a>
        </li>
      </ul>
    </div>
  </div>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const sidebar = document.getElementById('shopOwnerSidebar');
      const toggle = document.getElementById('sidebarToggle');
      const overlay = document.getElementById('sidebarOverlay');
      const close = document.getElementById('sidebarClose');

      function openSidebar() {
        sidebar.classList.add('show');
        overlay.classList.add('show');
        toggle.classList.add('hidden');
        document.body.style.overflow = 'hidden';
      }

      function closeSidebar() {
        sidebar.classList.remove('show');
        overlay.classList.remove('show');
        toggle.classList.remove('hidden');
        document.body.style.overflow = '';
      }

      if (toggle) toggle.addEventListener('click', openSidebar);
      if (overlay) overlay.addEventListener('click', closeSidebar);
      if (close) close.addEventListener('click', closeSidebar);

      window.addEventListener('resize', function() {
        if (window.innerWidth >= 992) {
          closeSidebar();
        }
      });

      sidebar.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function() {
          if (window.innerWidth < 992) {
            closeSidebar();
          }
        });
      });
    });
  </script>
<?php endif; ?>