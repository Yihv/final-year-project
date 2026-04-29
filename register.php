<?php
require_once 'auth.php';
require_once 'includes/helpers.php';

if (isLoggedIn()) {
  header("Location: index.php");
  exit();
}

$registerType = $_GET['type'] ?? 'user';
$errors = []; // Array to store individual field errors
$success = '';
$formData = []; // Store form data to repopulate fields

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $registerType = $_POST['register_type'] ?? 'user';

  // Get form data
  $formData['email'] = trim($_POST['email'] ?? '');
  $formData['password'] = $_POST['password'] ?? '';
  $formData['confirm_password'] = $_POST['confirm_password'] ?? '';
  $formData['phone'] = trim($_POST['phone'] ?? '');

  if ($registerType === 'shop_owner') {
    $formData['name'] = trim($_POST['owner_name'] ?? '');
  } else {
    $formData['name'] = trim($_POST['name'] ?? '');
  }

  // Validate each field individually

  // Name validation
  if (empty($formData['name'])) {
    $errors['name'] = 'Name is required';
  } elseif (strlen($formData['name']) < 2) {
    $errors['name'] = 'Name must be at least 2 characters';
  }

  // Email validation
  if (empty($formData['email'])) {
    $errors['email'] = 'Email is required';
  } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address';
  } else {
    // Check if email already exists
    $mysqli = getDB();
    $checkEmail = $mysqli->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
    $checkEmail->bind_param("s", $formData['email']);
    $checkEmail->execute();
    if ($checkEmail->get_result()->num_rows > 0) {
      $errors['email'] = 'This email is already registered';
    }
  }

  // Phone validation (if provided)
  if (!empty($formData['phone'])) {
    // Check if phone already exists
    $mysqli = getDB();
    $checkPhone = $mysqli->prepare("SELECT id FROM users WHERE phone = ? AND phone != '' LIMIT 1");
    $checkPhone->bind_param("s", $formData['phone']);
    $checkPhone->execute();
    if ($checkPhone->get_result()->num_rows > 0) {
      $errors['phone'] = 'This phone number is already registered';
    }
  }

  // Password validation
  if (empty($formData['password'])) {
    $errors['password'] = 'Password is required';
  } elseif (strlen($formData['password']) < 6) {
    $errors['password'] = 'Password must be at least 6 characters';
  }

  // Confirm password validation
  if (empty($formData['confirm_password'])) {
    $errors['confirm_password'] = 'Please confirm your password';
  } elseif ($formData['password'] !== $formData['confirm_password']) {
    $errors['confirm_password'] = 'Passwords do not match';
  }

  // If no errors, register the user
  if (empty($errors)) {
    $userData = [
      'name' => $formData['name'],
      'email' => $formData['email'],
      'password' => $formData['password'],
      'phone' => $formData['phone'],
      'role' => $registerType === 'shop_owner' ? 'shop_owner' : 'end_user'
    ];

    $result = registerUser($userData);

    if ($result['success']) {
      $success = 'Registration successful! You can now <a href="login.php" style="color: #2f6f37; font-weight: 600;">sign in</a>.';
      // Clear form data
      $formData = [];
    } else {
      $errors['general'] = $result['error'];
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $registerType === 'shop_owner' ? 'Register your shop' : 'Create account'; ?> • DayTrip Planner</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --matcha: #7fb77e;
      --matcha-dark: #4f8050;
      --ink: #0f0f0f;
      --slate: #465047;
      --pure: #ffffff;
      --shell: #eff6ef;
      --error-red: #dc2626;
      --error-bg: #fee2e2;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, rgba(127, 183, 126, 0.18), rgba(255, 255, 255, 0.95));
      color: var(--ink);
    }

    .navbar {
      background: rgba(255, 255, 255, 0.95);
      padding: 18px 0;
      box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
    }

    .navbar a {
      text-decoration: none;
      font-weight: 600;
      color: var(--matcha-dark);
    }

    .wrapper {
      max-width: 640px;
      margin: 60px auto;
      background: var(--pure);
      border-radius: 32px;
      padding: 48px;
      box-shadow: 0 40px 70px rgba(15, 23, 42, 0.12);
    }

    h1 {
      margin-top: 0;
      font-size: 32px;
    }

    p.lead {
      color: var(--slate);
      margin-top: 0;
      margin-bottom: 12px;
    }

    .type-selector {
      display: flex;
      gap: 12px;
      margin-bottom: 24px;
      background: var(--shell);
      padding: 8px;
      border-radius: 16px;
    }

    .type-selector a {
      flex: 1;
      padding: 12px 18px;
      text-align: center;
      text-decoration: none;
      border-radius: 12px;
      font-weight: 600;
      color: var(--slate);
      transition: all 0.2s ease;
    }

    .type-selector a.active {
      background: var(--matcha-dark);
      color: var(--pure);
    }

    .grid {
      display: grid;
      gap: 18px;
    }

    .form-field {
      position: relative;
    }

    label {
      display: block;
      font-weight: 600;
      margin-bottom: 6px;
    }

    input[type="text"],
    input[type="email"],
    input[type="tel"],
    input[type="password"],
    textarea,
    select {
      width: 100%;
      padding: 14px 16px;
      border-radius: 16px;
      border: 1px solid rgba(71, 84, 103, 0.25);
      font-family: inherit;
      font-size: 15px;
      transition: border 0.2s ease, box-shadow 0.2s ease;
    }

    input.error {
      border-color: var(--error-red);
    }

    textarea {
      min-height: 110px;
      resize: vertical;
    }

    input:focus,
    textarea:focus,
    select:focus {
      border-color: var(--matcha-dark);
      box-shadow: 0 0 0 3px rgba(127, 183, 126, 0.25);
      outline: none;
    }

    input.error:focus {
      border-color: var(--error-red);
      box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15);
    }

    .field-error {
      display: block;
      color: var(--error-red);
      font-size: 13px;
      margin-top: 6px;
      font-weight: 500;
    }

    .btn-primary {
      width: 100%;
      border: none;
      border-radius: 18px;
      padding: 16px;
      font-size: 16px;
      font-weight: 600;
      background: linear-gradient(135deg, var(--matcha-dark), var(--matcha));
      color: var(--pure);
      margin-top: 10px;
      cursor: pointer;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 20px 35px rgba(79, 128, 80, 0.35);
    }

    .alert {
      margin-bottom: 18px;
      padding: 14px 16px;
      border-radius: 16px;
      font-size: 14px;
    }

    .alert.error {
      background: rgba(239, 68, 68, 0.12);
      color: #b91c1c;
    }

    .alert.success {
      background: rgba(127, 183, 126, 0.15);
      color: #2f6f37;
    }

    .footer-link {
      margin-top: 16px;
      text-align: center;
      font-size: 14px;
    }

    .footer-link a {
      color: var(--matcha-dark);
      text-decoration: none;
      font-weight: 600;
    }
  </style>
</head>

<body>

  <nav class="navbar">
    <div class="container" style="width:90%; margin:0 auto; display:flex; justify-content:space-between; align-items:center;">
      <a href="index.php">DayTrip Planner</a>
      <div style="display:flex; gap:18px;">
        <a href="login.php">Login</a>
        <a href="page.php" style="color:#333;">Categories</a>
      </div>
    </div>
  </nav>

  <div class="wrapper">
    <h1><?php echo $registerType === 'shop_owner' ? 'Register your shop' : 'Create account'; ?></h1>
    <p class="lead"><?php echo $registerType === 'shop_owner' ? 'Join the map so viewers can discover your cafe, restaurant, hotel, or hangout.' : 'Sign up to explore shops, leave reviews, and plan your day trips.'; ?></p>

    <div class="type-selector">
      <a href="register.php?type=user" class="<?php echo $registerType === 'user' ? 'active' : ''; ?>">Regular User</a>
      <a href="register.php?type=shop_owner" class="<?php echo $registerType === 'shop_owner' ? 'active' : ''; ?>">Shop Owner</a>
    </div>

    <?php if (isset($errors['general'])): ?>
      <div class="alert error"><?php echo e($errors['general']); ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert success"><?php echo $success; ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php?type=<?php echo e($registerType); ?>">
      <input type="hidden" name="register_type" value="<?php echo e($registerType); ?>">

      <?php if ($registerType === 'user'): ?>
        <!-- Regular User Registration -->
        <div class="grid">
          <div class="form-field">
            <label for="name">Full Name</label>
            <input
              type="text"
              id="name"
              name="name"
              value="<?php echo e($formData['name'] ?? ''); ?>"
              class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
            <?php if (isset($errors['name'])): ?>
              <span class="field-error"><?php echo e($errors['name']); ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="email">Email</label>
            <input
              type="email"
              id="email"
              name="email"
              value="<?php echo e($formData['email'] ?? ''); ?>"
              class="<?php echo isset($errors['email']) ? 'error' : ''; ?>">
            <?php if (isset($errors['email'])): ?>
              <span class="field-error"><?php echo e($errors['email']); ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="phone">Phone (optional)</label>
            <input
              type="tel"
              id="phone"
              name="phone"
              value="<?php echo e($formData['phone'] ?? ''); ?>"
              class="<?php echo isset($errors['phone']) ? 'error' : ''; ?>">
            <?php if (isset($errors['phone'])): ?>
              <span class="field-error"><?php echo e($errors['phone']); ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="password">Password</label>
            <input
              type="password"
              id="password"
              name="password"
              class="<?php echo isset($errors['password']) ? 'error' : ''; ?>">
            <?php if (isset($errors['password'])): ?>
              <span class="field-error"><?php echo e($errors['password']); ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="confirm_password">Confirm Password</label>
            <input
              type="password"
              id="confirm_password"
              name="confirm_password"
              class="<?php echo isset($errors['confirm_password']) ? 'error' : ''; ?>">
            <?php if (isset($errors['confirm_password'])): ?>
              <span class="field-error"><?php echo e($errors['confirm_password']); ?></span>
            <?php endif; ?>
          </div>
        </div>
      <?php else: ?>
        <!-- Shop Owner Registration -->
        <div class="grid">
          <div class="form-field">
            <label for="owner_name">Owner Name</label>
            <input
              type="text"
              id="owner_name"
              name="owner_name"
              value="<?php echo e($formData['name'] ?? ''); ?>"
              class="<?php echo isset($errors['name']) ? 'error' : ''; ?>">
            <?php if (isset($errors['name'])): ?>
              <span class="field-error"><?php echo e($errors['name']); ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="email">Email</label>
            <input
              type="email"
              id="email"
              name="email"
              value="<?php echo e($formData['email'] ?? ''); ?>"
              class="<?php echo isset($errors['email']) ? 'error' : ''; ?>">
            <?php if (isset($errors['email'])): ?>
              <span class="field-error"><?php echo e($errors['email']); ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="phone">Phone (optional)</label>
            <input
              type="tel"
              id="phone"
              name="phone"
              value="<?php echo e($formData['phone'] ?? ''); ?>"
              class="<?php echo isset($errors['phone']) ? 'error' : ''; ?>">
            <?php if (isset($errors['phone'])): ?>
              <span class="field-error"><?php echo e($errors['phone']); ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="password">Password</label>
            <input
              type="password"
              id="password"
              name="password"
              class="<?php echo isset($errors['password']) ? 'error' : ''; ?>">
            <?php if (isset($errors['password'])): ?>
              <span class="field-error"><?php echo e($errors['password']); ?></span>
            <?php endif; ?>
          </div>

          <div class="form-field">
            <label for="confirm_password">Confirm Password</label>
            <input
              type="password"
              id="confirm_password"
              name="confirm_password"
              class="<?php echo isset($errors['confirm_password']) ? 'error' : ''; ?>">
            <?php if (isset($errors['confirm_password'])): ?>
              <span class="field-error"><?php echo e($errors['confirm_password']); ?></span>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <button type="submit" class="btn-primary"><?php echo $registerType === 'shop_owner' ? 'Create Shop Profile' : 'Create Account'; ?></button>
    </form>

    <div class="footer-link">
      Already have an account? <a href="login.php">Sign in</a>
    </div>
  </div>

</body>

</html>