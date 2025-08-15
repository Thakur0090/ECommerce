<?php
require 'includes/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'classes/Product.php';

/* 1) Validate input & load product BEFORE any HTML output */
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($productId <= 0) {
    header('Location: index.php', true, 302);
    exit;
}

$productObj = new Product($pdo);
$product    = $productObj->getById($productId);

/* If product not found, we’ll render a simple message after header */
$notFound = !$product;

/* 2) Handle Add-to-Cart BEFORE output (PRG pattern) */
if (!$notFound && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    $quantity = max(1, $quantity);

    // Init cart structure
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Increment quantity
    if (!isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId] = 0;
    }
    $_SESSION['cart'][$productId] += $quantity;

    // Redirect to avoid form resubmission
    header('Location: cart.php?added=1', true, 303);
    exit;
}

/* 3) Safe to output HTML now */
require 'includes/header.php';
?>

<div class="container" style="max-width: 1000px; margin: 20px auto;">
  <?php if ($notFound): ?>
    <div class="product-item" style="padding:20px; text-align:center;">
      <h2>Product not found</h2>
      <p>The item you’re looking for doesn’t exist or was removed.</p>
      <a class="btn" href="index.php">Back to Products</a>
    </div>
  <?php else: ?>
    <h2 style="margin: 10px 0 16px;"><?php echo htmlspecialchars($product['name']); ?></h2>

    <div class="product-detail" style="display:grid; grid-template-columns: 1fr 1.2fr; gap:24px; align-items:start;">
      <div>
        <img
          src="assets/images/<?php echo htmlspecialchars($product['image']); ?>"
          alt="<?php echo htmlspecialchars($product['name']); ?>"
          style="width:100%; max-width:520px; border-radius:12px; object-fit:cover;"
        />
      </div>

      <div>
        <p style="opacity:.9; margin-bottom:12px;">
          <?php echo nl2br(htmlspecialchars($product['description'])); ?>
        </p>

        <p class="product-price" style="font-size:1.25rem; font-weight:700; color:#28a745; margin: 6px 0 16px;">
          $<?php echo number_format((float)$product['price'], 2); ?>
        </p>

        <form method="POST" action="product.php?id=<?php echo urlencode((string)$productId); ?>">
          <label for="quantity" style="font-weight:600; margin-right:8px;">Quantity:</label>
          <input
            type="number"
            id="quantity"
            name="quantity"
            value="1"
            min="1"
            style="width:90px; padding:8px 10px; border-radius:8px; border:1px solid #ddd; margin-right:10px;"
          />
          <button type="submit" class="btn">Add to Cart</button>
        </form>

        <div style="margin-top:16px;">
          <a href="index.php" class="btn" style="background:#6c757d;">Back</a>
          <a href="cart.php" class="btn" style="background:#198754;">Go to Cart</a>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
