<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helpers
function active($file) {
    return basename($_SERVER['PHP_SELF']) === $file ? 'is-active' : '';
}

// Cart count (supports [id => N] and [id => ['quantity'=>N]])
$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cartCount += is_array($item) ? (int)($item['quantity'] ?? 1) : (int)$item;
    }
}

$isUser   = isset($_SESSION['user']);
$isAdmin  = isset($_SESSION['admin']);
$userName = $isUser ? ($_SESSION['user']['name'] ?? 'Account') : ($isAdmin ? 'Admin' : null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta http-equiv="x-ua-compatible" content="ie=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="color-scheme" content="light dark" />
  <meta name="theme-color" content="#111214" />

  <title>E-Commerce Website</title>
  <meta name="description" content="Shop quality products at great prices. Fast checkout, secure payments, and daily deals." />
  <link rel="canonical" href="https://www.example.com/" />

  <!-- Preconnects (faster fonts) -->
  <link rel="preconnect" href="https://fonts.googleapis.com" crossorigin />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />

  <!-- Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet" />

  <!-- Styles -->
  <link rel="stylesheet" href="assets/css/style.css?v=3" />

<link rel="stylesheet" href="assets/css/style.css?v=22" />
<script src="assets/js/header.js?v=22" defer></script>

  
  <!-- Favicons (optional) -->
  <link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon-32.png" />
  <link rel="icon" type="image/png" sizes="16x16" href="assets/images/favicon-16.png" />
  <link rel="apple-touch-icon" href="assets/images/apple-touch-icon.png" />
  <link rel="manifest" href="/site.webmanifest" />

  <!-- Header JS (handles mobile drawer) -->
  <script src="assets/js/header.js" defer></script>

  <noscript>
    <style>
      /* Keep nav visible if JS is disabled */
      #primary-nav { position: static !important; transform: none !important; opacity: 1 !important; }
    </style>
  </noscript>
</head>

<body>
  <header class="site-header">
    <div class="nav-inner">
      <!-- Brand -->
      <a href="index.php" class="brand" aria-label="Go to Home">
        <span class="brand-logo" aria-hidden="true">
          <!-- Grayscale animated SVG cart -->
          <svg class="logo-svg" width="34" height="34" viewBox="0 0 64 64" fill="none" role="img" aria-hidden="true">
            <defs>
              <!-- grayscale gradient to match your theme -->
              <linearGradient id="g1" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%"  stop-color="#111111"/>
                <stop offset="100%" stop-color="#6a6a6a"/>
              </linearGradient>
            </defs>
            <!-- cart body -->
            <path d="M10 12h6l6 28h24l6-18H24"
                  stroke="url(#g1)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"
                  class="cart-stroke"/>
            <!-- wheels -->
            <circle cx="28" cy="48" r="4" fill="url(#g1)" class="wheel wheel-left"/>
            <circle cx="46" cy="48" r="4" fill="url(#g1)" class="wheel wheel-right"/>
            <!-- sparkle -->
            <g class="sparkle">
              <circle cx="50" cy="12" r="1.2" fill="#ffffff"/>
              <circle cx="54" cy="16" r="0.9" fill="#ffffff"/>
              <circle cx="48" cy="17" r="0.7" fill="#ffffff"/>
            </g>
          </svg>
        </span>
        <span class="brand-text">E-Commerce</span>
      </a>

      <!-- Hamburger -->
      <button class="nav-toggle" aria-label="Toggle navigation" aria-controls="primary-nav" aria-expanded="false">
        <span class="bar"></span><span class="bar"></span><span class="bar"></span>
      </button>

      <!-- Nav Links -->
      <nav id="primary-nav" class="nav-links" role="navigation">
        <a class="nav-link <?php echo active('index.php'); ?>" href="index.php">Home</a>
        <a class="nav-link" href="index.php#products">Products</a>

        <a class="nav-link cart-link <?php echo active('cart.php'); ?>" href="cart.php" aria-label="View Cart">
          Cart <span class="badge" aria-label="Items in cart"><?php echo (int)$cartCount; ?></span>
        </a>

        <?php if ($isUser): ?>
          <div class="nav-group">
            <span class="greet">Hi, <?php echo htmlspecialchars($userName); ?></span>
            <a class="btn-link" href="logout.php">Logout</a>
          </div>
        <?php elseif ($isAdmin): ?>
          <div class="nav-group">
            <a class="nav-link <?php echo active('admin_index.php'); ?>" href="admin_index.php">Admin Panel</a>
            <a class="btn-link" href="admin_logout.php">Logout</a>
          </div>
        <?php else: ?>
          <div class="nav-group">
            <a class="btn-link <?php echo active('login.php'); ?>" href="login.php">Login</a>
            <a class="btn-cta <?php echo active('register.php'); ?>" href="register.php">Register</a>
          </div>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main class="page-main">
