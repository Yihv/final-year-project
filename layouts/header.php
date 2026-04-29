<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DayTrip Planner</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"
        rel="stylesheet" />
    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css?family=Roboto:300,400,500,700&display=swap"
        rel="stylesheet" />
    <!-- MDB -->
    <link
        href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/9.2.0/mdb.min.css"
        rel="stylesheet" />
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <!-- custom css -->
    <link rel="stylesheet" href="./assets/css/styles.css">

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
</head>

<body>
    <?php
    $usesSidebar = isLoggedIn() && (isAdmin($currentUser['role']) || isOwner($currentUser['role']));
    ?>

    <!-- Navbar -->
    <nav class="navbar <?= $usesSidebar ? '' : 'navbar-expand-lg' ?> bg-body-tertiary fixed-top shadow-sm">
        <div class="container<?= $usesSidebar ? '-fluid px-4' : '' ?>">
            <?php if ($usesSidebar): ?>
                <a class="navbar-brand mx-lg-0" href="index.php">
                    <i class="fas fa-map-marked-alt text-success me-2"></i>
                    DayTrip Planner
                </a>
                <div class="dropdown">
                    <a
                        data-mdb-dropdown-init
                        class="dropdown-toggle d-flex align-items-center hidden-arrow"
                        href="#"
                        id="navbarDropdownMenuAvatar"
                        role="button"
                        aria-expanded="false">
                        <img
                            src="https://mdbootstrap.com/img/new/avatars/2.jpg"
                            class="rounded-circle"
                            height="36"
                            alt="Avatar"
                            loading="lazy" />
                    </a>
                    <ul
                        class="dropdown-menu dropdown-menu-end"
                        aria-labelledby="navbarDropdownMenuAvatar">
                        <li class="px-3 py-2">
                            <small class="text-muted">Signed in as</small>
                            <div class="fw-bold"><?= e($currentUser['name'] ?? 'User') ?></div>
                            <span class="badge bg-<?= isAdmin($currentUser['role']) ? 'danger' : 'primary' ?> mt-1">
                                <?= isAdmin($currentUser['role']) ? 'Admin' : 'Shop Owner' ?>
                            </span>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <a class="dropdown-item text-danger" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            <?php else: ?>
                <!-- Navbar brand -->
                <a class="navbar-brand" href="index.php">
                    <i class="fas fa-map-marked-alt text-success me-2"></i>
                    DayTrip Planner
                </a>

                <!-- Toggle button for mobile -->
                <button
                    data-mdb-collapse-init
                    class="navbar-toggler"
                    type="button"
                    data-mdb-target="#navbarSupportedContent"
                    aria-controls="navbarSupportedContent"
                    aria-expanded="false"
                    aria-label="Toggle navigation">
                    <i class="fas fa-bars"></i>
                </button>

                <!-- Collapsible wrapper -->
                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <!-- Left links -->
                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <i class="fas fa-home me-1"></i> Home
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="shop_list.php">
                                <i class="fas fa-store me-1"></i> Shops
                            </a>
                        </li>
                        <?php if (isLoggedIn()): ?>
                            <li class="nav-item">
                                <a class="nav-link" href="visit.php">
                                    <i class="fas fa-route me-1"></i> Visit
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>

                    <!-- Right elements -->
                    <div class="d-flex align-items-center flex-column flex-lg-row">
                        <?php if (isLoggedIn()): ?>
                            <!-- Regular User - Show username and logout -->
                            <span class="me-3 mb-2 mb-lg-0 text-muted d-none d-lg-inline">
                                <i class="fas fa-user me-1"></i> <?= e($currentUser['username'] ?? 'User') ?>
                            </span>
                            <a class="btn btn-outline-danger btn-sm" href="logout.php">
                                <i class="fas fa-sign-out-alt me-1"></i> Logout
                            </a>
                        <?php else: ?>
                            <!-- Guest User -->
                            <a class="btn btn-outline-success me-2 mb-2 mb-lg-0" href="login.php">
                                <i class="fas fa-sign-in-alt me-1"></i> Login
                            </a>
                            <a class="btn btn-success" href="register.php">
                                <i class="fas fa-user-plus me-1"></i> Register
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                <!-- Collapsible wrapper -->
            <?php endif; ?>

        </div>
        <!-- Container wrapper -->
    </nav>