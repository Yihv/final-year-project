<?php
require_once "env.php";
loadEnv();
$host = getenv('DB_HOST');
$user = getenv('DB_USER');
$pass = getenv('DB_PASS');
$db   = getenv('DB_NAME');

$mysqli = new mysqli($host, $user, $pass);

if ($mysqli->connect_error) {
  die("Connection failed: " . $mysqli->connect_error);
}

$mysqli->query("DROP DATABASE IF EXISTS {$db}");
echo "Database dropped!\n";

$sql = "CREATE DATABASE IF NOT EXISTS {$db} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if (!$mysqli->query($sql)) {
  die("Database creation failed: " . $mysqli->error);
}
echo "Database created successfully!\n";

if (!$mysqli->select_db($db)) {
  die("Cannot select DB: " . $mysqli->error);
}
echo "Database selected successfully!\n";

$mysqli->query("SET FOREIGN_KEY_CHECKS = 1");

$sql = "CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(191) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('system_admin', 'shop_owner', 'end_user') NOT NULL DEFAULT 'end_user',
    profile_image VARCHAR(255) NULL,
    phone VARCHAR(20) NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB";

if (!$mysqli->query($sql)) {
  die("Users table creation failed: " . $mysqli->error);
}
echo "Users table created successfully!\n";

$sql = "CREATE TABLE IF NOT EXISTS categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    description TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB";

if (!$mysqli->query($sql)) {
  die("Categories table creation failed: " . $mysqli->error);
}
echo "Categories table created successfully!\n";

$sql = "CREATE TABLE IF NOT EXISTS cities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB";

if (!$mysqli->query($sql)) {
  die("Cities table creation failed: " . $mysqli->error);
}
echo "Cities table created successfully!\n";

$sql = "CREATE TABLE IF NOT EXISTS townships (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    city_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE CASCADE
) ENGINE=InnoDB";

if (!$mysqli->query($sql)) {
  die("Townships table creation failed: " . $mysqli->error);
}
echo "Townships table created successfully!\n";

$sql = "CREATE TABLE IF NOT EXISTS amenities (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            icon VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB";
if (!$mysqli->query($sql)) {
  die("Amenities table creation failed: " . $mysqli->error);
}
echo "Amenities table created successfully!\n";

$sql = "CREATE TABLE IF NOT EXISTS shops (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    city_id BIGINT UNSIGNED NOT NULL,
    township_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    address VARCHAR(255) NOT NULL,
    phone VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    logo VARCHAR(255) DEFAULT NULL,
    banner VARCHAR(255) NOT NULL,
    opening_hours VARCHAR(100) NULL,
    closing_hours VARCHAR(100) NULL,
    opening_days VARCHAR(100) NULL,
    closing_days VARCHAR(100) NULL,
    website VARCHAR(255) NULL,
    latitude DECIMAL(10, 8) NULL,
    longitude DECIMAL(11, 8) NULL,
    entrance_fee DECIMAL(10, 2) NULL,
    average_rating DECIMAL(3, 2) DEFAULT 0,
    total_ratings INT DEFAULT 0,
    view_count INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    FOREIGN KEY (city_id) REFERENCES cities(id) ON DELETE CASCADE,
    FOREIGN KEY (township_id) REFERENCES townships(id) ON DELETE CASCADE,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB";

if (!$mysqli->query($sql)) {
  die("Shops table creation failed: " . $mysqli->error);
}
echo "Shops table created successfully!\n";

// shop amenities
$sql = "CREATE TABLE IF NOT EXISTS shop_amenities (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shop_id BIGINT UNSIGNED NOT NULL,
    amenity_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    FOREIGN KEY (amenity_id) REFERENCES amenities(id) ON DELETE CASCADE
) ENGINE=InnoDB";

if (!$mysqli->query($sql)) {
  die("Shop amenities table creation failed: " . $mysqli->error);
}
echo "Shop amenities table created successfully!\n";

$sql = "CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shop_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    price DECIMAL(10, 2) NOT NULL,
    image VARCHAR(255) NULL,
    view_count INT DEFAULT 0,
    is_top_sell BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
) ENGINE=InnoDB";

if (!$mysqli->query($sql)) {
  die("Products table creation failed: " . $mysqli->error);
}
echo "Products table created successfully!\n";

$sql = "CREATE TABLE IF NOT EXISTS shop_images (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shop_id BIGINT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_primary BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
) ENGINE=InnoDB";

if (!$mysqli->query($sql)) {
  die("Shop images table creation failed: " . $mysqli->error);
}
echo "Shop images table created successfully!\n";

$sql = "CREATE TABLE IF NOT EXISTS user_shop_visits (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    shop_id BIGINT UNSIGNED NOT NULL,
    visit_count INT DEFAULT 1,
    last_visited DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_shop (user_id, shop_id)
) ENGINE=InnoDB";

if (!$mysqli->query($sql)) {
  die("User shop visits table creation failed: " . $mysqli->error);
}
echo "User shop visits table created successfully!\n";

$sql = "CREATE TABLE IF NOT EXISTS user_product_views (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    view_count INT DEFAULT 1,
    last_viewed DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (user_id, product_id)
) ENGINE=InnoDB";

if (!$mysqli->query($sql)) {
  die("User product views table creation failed: " . $mysqli->error);
}
echo "User product views table created successfully!\n";

$sql = "CREATE TABLE IF NOT EXISTS reviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    shop_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB";

if (!$mysqli->query($sql)) {
  die("Reviews table creation failed: " . $mysqli->error);
}
echo "Reviews table created successfully!\n";

echo "Adding indexes for performance...\n";

$indexes = [
  // Users table indexes
  "CREATE INDEX idx_users_role ON users(role)",
  "CREATE INDEX idx_users_is_active ON users(is_active)",

  // Shops table indexes
  "CREATE INDEX idx_shops_category_id ON shops(category_id)",
  "CREATE INDEX idx_shops_city_id ON shops(city_id)",
  "CREATE INDEX idx_shops_township_id ON shops(township_id)",
  "CREATE INDEX idx_shops_owner_id ON shops(owner_id)",
  "CREATE INDEX idx_shops_is_active ON shops(is_active)",
  "CREATE INDEX idx_shops_view_count ON shops(view_count)",
  "CREATE INDEX idx_shops_latitude_longitude ON shops(latitude, longitude)",

  // Products table indexes
  "CREATE INDEX idx_products_shop_id ON products(shop_id)",
  "CREATE INDEX idx_products_is_active ON products(is_active)",
  "CREATE INDEX idx_products_is_top_sell ON products(is_top_sell)",
  "CREATE INDEX idx_products_view_count ON products(view_count)",

  // Reviews table indexes
  "CREATE INDEX idx_reviews_shop_id ON reviews(shop_id)",
  "CREATE INDEX idx_reviews_user_id ON reviews(user_id)",
  "CREATE INDEX idx_reviews_rating ON reviews(rating)",

  // Townships table indexes
  "CREATE INDEX idx_townships_city_id ON townships(city_id)",

  // Shop images table indexes
  "CREATE INDEX idx_shop_images_shop_id ON shop_images(shop_id)",
  "CREATE INDEX idx_shop_images_is_primary ON shop_images(is_primary)",

  // User shop visits table indexes
  "CREATE INDEX idx_user_shop_visits_user_id ON user_shop_visits(user_id)",
  "CREATE INDEX idx_user_shop_visits_shop_id ON user_shop_visits(shop_id)",
  "CREATE INDEX idx_user_shop_visits_last_visited ON user_shop_visits(last_visited)",

  // User product views table indexes
  "CREATE INDEX idx_user_product_views_user_id ON user_product_views(user_id)",
  "CREATE INDEX idx_user_product_views_product_id ON user_product_views(product_id)",
  "CREATE INDEX idx_user_product_views_last_viewed ON user_product_views(last_viewed)",
];

foreach ($indexes as $index) {
  if (!$mysqli->query($index)) {
    echo "Index creation warning: " . $mysqli->error . "\n";
  }
}

echo "Adding unique constraints...\n";

$uniqueConstraints = [
  "ALTER TABLE townships ADD UNIQUE KEY unique_city_township (city_id, name)",
  "ALTER TABLE reviews ADD UNIQUE KEY unique_user_shop_review (shop_id, user_id)"
];

foreach ($uniqueConstraints as $constraint) {
  if (!$mysqli->query($constraint)) {
    echo "Unique constraint warning: " . $mysqli->error . "\n";
  }
}

// ==================== INSERT SAMPLE DATA ====================
echo "Inserting sample data...\n";

$cities = [
  "INSERT INTO cities (name) VALUES ('Mandalay')",
  "INSERT INTO cities (name) VALUES ('Yangon')",
  "INSERT INTO cities (name) VALUES ('Naypyidaw')"
];

foreach ($cities as $city) {
  if (!$mysqli->query($city)) {
    echo "Sample city insertion warning: " . $mysqli->error . "\n";
  }
}

$townships = [
  // Mandalay Townships
  "INSERT INTO townships (city_id, name) VALUES (1, 'Aung Myay Thazan')",
  "INSERT INTO townships (city_id, name) VALUES (1, 'Chan Aye Thazan')",
  "INSERT INTO townships (city_id, name) VALUES (1, 'Chan Mya Thazi')",
  "INSERT INTO townships (city_id, name) VALUES (1, 'Maha Aung Myay')",
  "INSERT INTO townships (city_id, name) VALUES (1, 'Pyi Gyi Tagon')",
  "INSERT INTO townships (city_id, name) VALUES (1, 'Amarapura')",
  "INSERT INTO townships (city_id, name) VALUES (1, 'Patheingyi')",
  "INSERT INTO townships (city_id, name) VALUES (1, 'Mahlaing')",
  "INSERT INTO townships (city_id, name) VALUES (1, 'Madaya')",
  "INSERT INTO townships (city_id, name) VALUES (1, 'Singu')",
  "INSERT INTO townships (city_id, name) VALUES (1, 'Tada-U')",
  "INSERT INTO townships (city_id, name) VALUES (1, 'Ngazun')",
  // Yangon Townships
  "INSERT INTO townships (city_id, name) VALUES (2, 'Ahlone')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Bahan')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Dagon')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Hlaing')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Kamayut')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Kyauktada')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Kyimyindaing')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Lanmadaw')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Latha')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Pabedan')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Sanchaung')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Botataung')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Dawbon')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Mingala Taungnyunt')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Thingangyun')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Yankin')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Thakayta')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Hlaingthaya')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Insein')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Mingaladon')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Shwepyitha')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Mayangone')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'North Okkalapa')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'South Okkalapa')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Pazundaung')",
  "INSERT INTO townships (city_id, name) VALUES (2, 'Tamwe')",
  // Naypyidaw Townships
  "INSERT INTO townships (city_id, name) VALUES (3, 'Ottarathiri')",
  "INSERT INTO townships (city_id, name) VALUES (3, 'Pobbathiri')",
  "INSERT INTO townships (city_id, name) VALUES (3, 'Tatkone')",
  "INSERT INTO townships (city_id, name) VALUES (3, 'Zeyarthiri')",
  "INSERT INTO townships (city_id, name) VALUES (3, 'Dekkhinathiri')",
  "INSERT INTO townships (city_id, name) VALUES (3, 'Pyinmana')",
  "INSERT INTO townships (city_id, name) VALUES (3, 'Lewe')",
  "INSERT INTO townships (city_id, name) VALUES (3, 'Zabuthiri')",
  "INSERT INTO townships (city_id, name) VALUES (3, 'Poppat')"
];

foreach ($townships as $township) {
  if (!$mysqli->query($township)) {
    echo "Sample township insertion warning: " . $mysqli->error . "\n";
  }
}

$categories = [
  "INSERT INTO categories (name, description) VALUES ('Restaurants', 'Food and dining establishments')",
  "INSERT INTO categories (name, description) VALUES ('Coffee Shop', 'Cafes and coffee houses')",
  "INSERT INTO categories (name, description) VALUES ('Electronics', 'Electronic devices and gadgets')",
  "INSERT INTO categories (name, description) VALUES ('Fashion', 'Clothing and accessories')",
  "INSERT INTO categories (name, description) VALUES ('Books', 'Bookstores and reading materials')",
  "INSERT INTO categories (name, description) VALUES ('Groceries', 'Supermarkets and grocery stores')",
  "INSERT INTO categories (name, description) VALUES ('Health & Beauty', 'Pharmacies and beauty products')"
];

foreach ($categories as $category) {
  if (!$mysqli->query($category)) {
    echo "Sample category insertion warning: " . $mysqli->error . "\n";
  }
}

$hashedPassword = password_hash('password', PASSWORD_DEFAULT);
$adminUser = "INSERT INTO users (name, email, password, role) 
              VALUES ('Admin User', 'admin@gmail.com', '{$hashedPassword}', 'system_admin')";

if (!$mysqli->query($adminUser)) {
  echo "Admin user creation warning: " . $mysqli->error . "\n";
}

// Insert sample shop owner users
$shopOwner1 = "INSERT INTO users (name, email, password, role) 
               VALUES ('John Shop Owner', 'john.owner@gmail.com', '{$hashedPassword}', 'shop_owner')";
if (!$mysqli->query($shopOwner1)) {
  echo "Shop owner 1 creation warning: " . $mysqli->error . "\n";
}

$shopOwner2 = "INSERT INTO users (name, email, password, role) 
               VALUES ('Sarah Restaurant Owner', 'sarah.owner@gmail.com', '{$hashedPassword}', 'shop_owner')";
if (!$mysqli->query($shopOwner2)) {
  echo "Shop owner 2 creation warning: " . $mysqli->error . "\n";
}

// Insert sample end users (customers)
$customer1 = "INSERT INTO users (name, email, password, role) 
              VALUES ('Customer One', 'customer1@gmail.com', '{$hashedPassword}', 'end_user')";
if (!$mysqli->query($customer1)) {
  echo "Customer 1 creation warning: " . $mysqli->error . "\n";
}

$customer2 = "INSERT INTO users (name, email, password, role) 
              VALUES ('Customer Two', 'customer2@gmail.com', '{$hashedPassword}', 'end_user')";
if (!$mysqli->query($customer2)) {
  echo "Customer 2 creation warning: " . $mysqli->error . "\n";
}

echo "Sample data inserted successfully!\n";

// ==================== INSERT SAMPLE SHOPS WITH LOCATIONS ====================
echo "Inserting sample shops...\n";

$shops = [
  // Mandalay shops
  "INSERT INTO shops (owner_id, category_id, city_id, township_id, name, address, phone, banner, description, latitude, longitude) 
   VALUES (2, 1, 1, 1, 'Shan Noodle House', '123 Main Street', '09123456789', 'banner1.jpg', 'Best shan noodles in town', 21.9162, 96.1956)",

  "INSERT INTO shops (owner_id, category_id, city_id, township_id, name, address, phone, banner, description, latitude, longitude) 
   VALUES (3, 2, 1, 2, 'Coffee Culture Cafe', '456 Downtown Ave', '09987654321', 'banner2.jpg', 'Premium coffee and pastries', 21.9145, 96.1892)",

  // Yangon shops
  "INSERT INTO shops (owner_id, category_id, city_id, township_id, name, address, phone, banner, description, latitude, longitude) 
   VALUES (2, 1, 2, 13, 'Golden Fork Restaurant', '789 Bogyoke Road', '09111222333', 'banner3.jpg', 'Traditional Burmese cuisine', 16.8661, 96.1951)",

  "INSERT INTO shops (owner_id, category_id, city_id, township_id, name, address, phone, banner, description, latitude, longitude) 
   VALUES (3, 2, 2, 14, 'Espresso Station', '321 Sule Street', '09444555666', 'banner4.jpg', 'Specialty coffee shop', 16.8703, 96.1956)",
];

foreach ($shops as $shop) {
  if (!$mysqli->query($shop)) {
    echo "Sample shop insertion warning: " . $mysqli->error . "\n";
  }
}

echo "Sample shops inserted successfully!\n";

// ==================== INSERT SAMPLE PRODUCTS ====================
echo "Inserting sample products...\n";

$products = [
  "INSERT INTO products (shop_id, name, description, price, is_top_sell) VALUES (1, 'Shan Noodles', 'Delicious shan noodles with homemade sauce', 3500, 1)",
  "INSERT INTO products (shop_id, name, description, price) VALUES (1, 'Mohinga', 'Traditional burmese fish rice noodles', 2500)",
  "INSERT INTO products (shop_id, name, description, price) VALUES (1, 'Tea Leaf Salad', 'Fresh tea leaf salad with groundnuts', 4000)",
  "INSERT INTO products (shop_id, name, description, price, is_top_sell) VALUES (2, 'Espresso', 'Strong italian style espresso', 2000, 1)",
  "INSERT INTO products (shop_id, name, description, price) VALUES (2, 'Cappuccino', 'Creamy cappuccino with fresh milk', 2500)",
  "INSERT INTO products (shop_id, name, description, price) VALUES (2, 'Iced Coffee', 'Cold refreshing iced coffee', 2200)",
];

foreach ($products as $product) {
  if (!$mysqli->query($product)) {
    echo "Sample product insertion warning: " . $mysqli->error . "\n";
  }
}

// ==================== INSERT SAMPLE USER SHOP VISITS ====================
echo "Inserting sample user shop visits...\n";

$userShopVisits = [
  "INSERT INTO user_shop_visits (user_id, shop_id, visit_count) VALUES (4, 1, 5)",
  "INSERT INTO user_shop_visits (user_id, shop_id, visit_count) VALUES (4, 2, 3)",
  "INSERT INTO user_shop_visits (user_id, shop_id, visit_count) VALUES (5, 1, 2)",
  "INSERT INTO user_shop_visits (user_id, shop_id, visit_count) VALUES (5, 2, 7)",
];

foreach ($userShopVisits as $visit) {
  if (!$mysqli->query($visit)) {
    echo "Sample user shop visit insertion warning: " . $mysqli->error . "\n";
  }
}

// ==================== INSERT SAMPLE USER PRODUCT VIEWS ====================
echo "Inserting sample user product views...\n";

$userProductViews = [
  "INSERT INTO user_product_views (user_id, product_id, view_count) VALUES (4, 1, 3)",
  "INSERT INTO user_product_views (user_id, product_id, view_count) VALUES (4, 2, 2)",
  "INSERT INTO user_product_views (user_id, product_id, view_count) VALUES (4, 4, 5)",
  "INSERT INTO user_product_views (user_id, product_id, view_count) VALUES (5, 1, 1)",
  "INSERT INTO user_product_views (user_id, product_id, view_count) VALUES (5, 4, 4)",
  "INSERT INTO user_product_views (user_id, product_id, view_count) VALUES (5, 5, 2)",
];

foreach ($userProductViews as $view) {
  if (!$mysqli->query($view)) {
    echo "Sample user product view insertion warning: " . $mysqli->error . "\n";
  }
}

echo "Sample data inserted successfully!\n";

$mysqli->close();
