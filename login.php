<?php
require_once 'auth.php';
require_once 'includes/helpers.php';
if (isLoggedIn()) {
  header("Location: index.php");
  exit();
}

$errors = [];
$formData = ['email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $formData['email'] = strtolower(trim($_POST['email'] ?? ''));
  $password = $_POST['password'] ?? '';

  if (empty($formData['email'])) {
    $errors['email'] = 'Email is required';
  } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address';
  }

  if (empty($password)) {
    $errors['password'] = 'Password is required';
  }
  if (empty($errors)) {
    $user = authenticate($formData['email'], $password);
    if ($user) {
      $_SESSION['user_id'] = $user['user_id'];
      $_SESSION['role'] = $user['role'];
      $_SESSION['name'] = $user['name'];

      if ($user['role'] === 'system_admin') {
        header("Location: admin_create_category.php");
      } elseif ($user['role'] === 'shop_owner') {
        header("Location: shop_owner_shops.php");
      } else {
        header("Location: index.php");
      }
      exit();
    } else {
      $errors['general'] = 'Invalid email or password. Please try again.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign in • DayTrip Planner</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --matcha: #7fb77e;
      --matcha-dark: #4f8050;
      --ink: #0f0f0f;
      --slate: #4d5550;
      --pure: #ffffff;
      --shell: #eff6ef;
      --error-red: #dc2626;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      font-family: 'Poppins', sans-serif;
      background: linear-gradient(135deg, rgba(127, 183, 126, 0.2), rgba(255, 255, 255, 0.95));
      color: var(--ink);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px;
    }

    .card {
      width: 100%;
      max-width: 420px;
      background: var(--pure);
      border-radius: 28px;
      padding: 42px;
      box-shadow: 0 30px 60px rgba(15, 23, 42, 0.15);
    }

    h1 {
      margin: 0 0 10px;
      font-size: 32px;
      font-weight: 700;
    }

    p {
      margin: 0;
      color: var(--slate);
    }

    .form-group {
      margin-top: 24px;
    }

    label {
      display: block;
      margin-bottom: 6px;
      font-weight: 600;
    }

    input[type="email"],
    input[type="password"] {
      width: 100%;
      padding: 14px 16px;
      border-radius: 16px;
      border: 1px solid rgba(71, 84, 103, 0.25);
      font-size: 15px;
      font-family: inherit;
      transition: border 0.2s ease, box-shadow 0.2s ease;
    }

    input.error {
      border-color: var(--error-red);
    }

    input:focus {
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
      padding: 14px 18px;
      margin-top: 26px;
      font-weight: 600;
      font-size: 16px;
      background: linear-gradient(135deg, var(--matcha-dark), var(--matcha));
      color: var(--pure);
      cursor: pointer;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 18px 30px rgba(79, 128, 80, 0.35);
    }

    .links {
      margin-top: 18px;
      text-align: center;
      font-size: 14px;
    }

    .links a {
      color: var(--matcha-dark);
      font-weight: 600;
      text-decoration: none;
    }

    .alert {
      margin-top: 20px;
      padding: 12px 14px;
      border-radius: 14px;
      font-size: 14px;
      background: rgba(239, 68, 68, 0.12);
      color: #b91c1c;
    }
  </style>
</head>

<body>

  <div class="card">
    <h1>Sign in</h1>
    <p>Access your account - works for all users, shop owners, and administrators.</p>

    <?php if (isset($errors['general'])): ?>
      <div class="alert"><?php echo e($errors['general']); ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
      <div class="form-group">
        <label for="email">Email</label>
        <input
          type="email"
          id="email"
          name="email"
          value="<?php echo e($formData['email']); ?>"
          class="<?php echo isset($errors['email']) ? 'error' : ''; ?>"
          autofocus>
        <?php if (isset($errors['email'])): ?>
          <span class="field-error"><?php echo e($errors['email']); ?></span>
        <?php endif; ?>
      </div>

      <div class="form-group">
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

      <button type="submit" class="btn-primary">Sign in</button>
    </form>

    <div class="links">
      New here? <a href="register.php">Create an account</a> or <a href="register.php?type=shop_owner">Register your shop</a>
    </div>

    <div class="links">
      <a href="index.php">Back to homepage</a>
    </div>
  </div>

</body>

</html>