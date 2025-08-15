<?php
// order_confirmation.php (drop-in, with image fallback + CAD tax)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'includes/config.php';
require 'classes/Order.php';
require 'classes/Product.php';

// Validate input early (before output)
if (empty($_GET['order_id']) || !ctype_digit($_GET['order_id'])) {
    http_response_code(400);
    die("No order specified.");
}

$order_id = (int) $_GET['order_id'];
$orderObj = new Order($pdo);
$productObj = new Product($pdo);

$order = $orderObj->getOrderById($order_id);
if (!$order) {
    http_response_code(404);
    die("Order not found.");
}
$items = $orderObj->getOrderItems($order_id);

// Format date safely
$placedAt = $order['order_date'] ?? '';
try {
    $dt = $placedAt ? new DateTime($placedAt) : null;
} catch (Exception $e) {
    $dt = null;
}
$placedAtFormatted = $dt ? $dt->format('F j, Y, g:i A') : htmlspecialchars((string)$placedAt);

// Pull some fields if available
$buyerName  = htmlspecialchars($order['name'] ?? 'Customer');
$orderEmail = htmlspecialchars($order['email'] ?? '');
$orderPhone = htmlspecialchars($order['phone'] ?? '');
$orderAddr  = htmlspecialchars($order['address'] ?? '');

// ---- CAD Tax (province-aware; default ON 13%) ----
$CURRENCY = 'CAD';
$province = strtoupper($order['province'] ?? 'ON');
$rates = [
  'ON'=>0.13,'BC'=>0.12,'AB'=>0.05,'QC'=>0.14975,'MB'=>0.12,'SK'=>0.11,
  'NB'=>0.15,'NL'=>0.15,'NS'=>0.15,'PE'=>0.15,'NT'=>0.05,'NU'=>0.05,'YT'=>0.05
];
$TAX_RATE = $rates[$province] ?? 0.13;

// Now it’s safe to render HTML
require 'includes/header.php';
?>
<style>
  :root {
    --accent: #000;               /* pure black */
    --ok: #000;                   /* black for "ok" buttons */
    --muted: #000;                /* no grey — black text */
    --card-bg: #fff;              /* pure white background */
    --card-border: #000;          /* pure black border */
  }

  .confirm-wrap {
    width: min(100% - 24px, var(--max-width, 1200px));
    margin: 18px auto 28px;
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 16px;
  }
  @media (max-width: 980px) {
    .confirm-wrap { grid-template-columns: 1fr; }
  }

  .glass {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 16px;
    box-shadow: none;
  }

  .pad { padding: clamp(16px, 3vw, 22px); }

  .title {
    font-weight: 800;
    font-size: clamp(1.2rem, 2.4vw, 1.6rem);
    color: #000;
    margin-bottom: 6px;
  }

  .muted { color: #000; }

  .success-banner {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 12px;
    margin-bottom: 10px;
    background: #fff;
    border: 1px solid #000;
    color: #000;
  }

  .summary {
    display: grid;
    gap: 8px;
    margin-top: 8px;
  }

  .row-between {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .total {
    font-weight: 800;
    font-size: 1.05rem;
    color: #000;
  }

  .items-card { overflow: hidden; }

  table.order-items {
    width: 100%;
    border-collapse: collapse;
  }
  .order-items thead th {
    text-align: left;
    padding: 10px 12px;
    font-weight: 700;
    font-size: .94rem;
    background: #000;
    color: #fff;
  }
  .order-items tbody td {
    padding: 10px 12px;
    border-top: 1px solid #000;
    vertical-align: middle;
  }

  .pcol {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .thumb {
    width: 56px;
    height: 56px;
    border-radius: 10px;
    object-fit: cover;
    background: #fff;
    border: 1px solid #000;
  }

  .pname { font-weight: 700; }

  @media (max-width: 760px) {
    .order-items thead { display: none; }
    .order-items,
    .order-items tbody,
    .order-items tr,
    .order-items td {
      display: block;
      width: 100%;
    }
    .order-items tr {
      border-top: 1px solid #000;
      padding: 10px 0;
    }
    .order-items tbody td {
      border: none;
      padding: 6px 12px;
    }
    .row-right { text-align: left; }
  }

  .actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 12px;
  }

  .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 14px;
    border: none;
    border-radius: 999px;
    cursor: pointer;
    color: #fff;
    background: #000;
    box-shadow: none;
    font-weight: 700;
    transition: transform .12s ease, filter .2s ease;
    text-decoration: none;
  }
  .btn:hover { transform: translateY(-1px); filter: brightness(1.05); }

  .btn-ghost {
    background: #fff;
    color: #000;
    border: 1px solid #000;
  }

  .btn-green {
    background: #000;
    color: #fff;
  }

  .address {
    white-space: pre-line;
    background: #fff;
    border: 1px solid #000;
    border-radius: 10px;
    padding: 10px 12px;
    color: #000;
  }
</style>


<div class="confirm-wrap">
  <!-- Left: Items -->
  <section class="glass pad items-card">
    <div class="success-banner" role="status" aria-live="polite">
      <strong>✓ Order Confirmed</strong>
      <span class="muted">Thanks for your purchase, <?php echo $buyerName; ?>!</span>
    </div>

    <h1 class="title">Order #<?php echo (int)$order_id; ?></h1>
    <div class="muted" style="margin-bottom:10px;">Placed on <?php echo $placedAtFormatted; ?></div>

    <table class="order-items">
      <thead>
        <tr>
          <th>Product</th>
          <th>Qty</th>
          <th>Unit Price</th>
          <th class="row-right">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php
          $subTotal = 0.0;

          foreach ($items as $it):
            $pname = htmlspecialchars($it['product_name'] ?? 'Product');
            $qty   = (int)($it['quantity'] ?? 1);
            $price = (float)($it['price'] ?? 0);
            $line  = $qty * $price;
            $subTotal += $line;

            // Image: use from items if present; otherwise fallback to Product lookup
            $img = (string)($it['image'] ?? '');
            if ($img === '' && !empty($it['product_id'])) {
                $p = $productObj->getById((int)$it['product_id']);
                if ($p && !empty($p['image'])) { $img = $p['image']; }
            }
            $imgSrc = $img ? "assets/images/{$img}" : "assets/images/placeholder.png";
        ?>
          <tr>
            <td>
              <div class="pcol">
                <img class="thumb" src="<?php echo $imgSrc; ?>" alt="<?php echo $pname; ?>"
                     onerror="this.onerror=null;this.src='assets/images/placeholder.png';" />
                <div class="pname"><?php echo $pname; ?></div>
              </div>
            </td>
            <td><?php echo $qty; ?></td>
            <td>$<?php echo number_format($price, 2); ?></td>
            <td class="row-right">$<?php echo number_format($line, 2); ?></td>
          </tr>
        <?php endforeach; ?>

        <?php
          // Compute tax + total
          $tax   = ($CURRENCY === 'CAD') ? ($subTotal * $TAX_RATE) : 0.0;
          $total = $subTotal + $tax;
        ?>

        <tr>
          <td colspan="3" class="row-right"><strong>Subtotal:</strong></td>
          <td class="row-right"><strong>$<?php echo number_format($subTotal, 2); ?></strong></td>
        </tr>
        <tr>
          <td colspan="3" class="row-right"><strong>Tax (<?php echo htmlspecialchars($province); ?> <?php echo number_format($TAX_RATE * 100, 2); ?>%):</strong></td>
          <td class="row-right"><strong>$<?php echo number_format($tax, 2); ?></strong></td>
        </tr>
        <tr>
          <td colspan="3" class="row-right"><strong>Total:</strong></td>
          <td class="row-right"><strong>$<?php echo number_format($total, 2); ?></strong></td>
        </tr>
      </tbody>
    </table>

    <div class="actions">
      <a class="btn btn-green" href="invoice.php?order_id=<?php echo (int)$order_id; ?>" target="_blank" rel="noopener">Download Invoice</a>
      <button class="btn" type="button" onclick="window.print()">Print</button>
      <a class="btn btn-ghost" href="index.php">Continue Shopping</a>
    </div>
  </section>

  <!-- Right: Order summary / customer info -->
  <aside class="glass pad">
    <h2 class="title" style="font-size:1.1rem;">Order Summary</h2>
    <div class="summary">
      <div class="row-between"><span class="muted">Order ID</span><span>#<?php echo (int)$order_id; ?></span></div>
      <?php if ($orderEmail): ?>
      <div class="row-between"><span class="muted">Email</span><span><?php echo $orderEmail; ?></span></div>
      <?php endif; ?>
      <?php if ($orderPhone): ?>
      <div class="row-between"><span class="muted">Phone</span><span><?php echo $orderPhone; ?></span></div>
      <?php endif; ?>
      <div class="row-between total"><span>Total Paid</span><span>$<?php echo number_format($subTotal + $tax, 2); ?></span></div>
    </div>

    <?php if ($orderAddr): ?>
      <h3 class="title" style="font-size:1rem; margin-top:12px;">Shipping Address</h3>
      <div class="address"><?php echo $orderAddr; ?></div>
    <?php endif; ?>

    <p class="muted" style="margin-top:12px;">
      A confirmation email has been sent<?php echo $orderEmail ? " to <strong>{$orderEmail}</strong>" : ""; ?>.
    </p>
  </aside>
</div>

<?php require 'includes/footer.php'; ?>
