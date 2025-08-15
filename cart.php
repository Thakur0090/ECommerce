<?php
// cart.php (auto-save quantities; no Update button)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'includes/config.php';
require 'classes/Product.php';

$productObj = new Product($pdo);

$cart = (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? $_SESSION['cart'] : [];
$cart_count = array_sum(array_map('intval', $cart));

require 'includes/header.php';
?>
<style>
  :root {
    --accent: #000;             /* pure black */
    --ok: #000;                 /* black for "ok" actions */
    --muted: #000;              /* no grey — pure black */
    --card-bg: rgba(255, 255, 255, 1); /* pure white cards */
    --card-border: #000;        /* black border */
  }

  .cart-wrap {
    width: min(100% - 24px, var(--max-width, 1200px));
    margin: 18px auto 26px;
  }

  .cart-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 12px;
  }

  .cart-title {
    font-weight: 800;
    font-size: clamp(1.2rem, 2.4vw, 1.6rem);
    background: #000;
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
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
    background: var(--accent);
    box-shadow: none;
    font-weight: 700;
    transition: transform .12s ease, filter .2s ease;
  }
  .btn:hover { transform: translateY(-1px); filter: brightness(1.05); }

  .btn-ghost {
    background: #fff;
    color: #000;
    border: 1px solid #000;
  }

  .btn-okay {
    background: #000;
    color: #fff;
  }

  .btn-remove {
    background: #000;
    color: #fff;
  }

  .cart-card {
    background: #fff;
    border: 1px solid #000;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: none;
  }

  .cart-table {
    width: 100%;
    border-collapse: collapse;
  }
  .cart-table thead th {
    text-align: left;
    padding: 12px 14px;
    font-weight: 700;
    font-size: .95rem;
    background: #000;
    color: #fff;
  }
  .cart-table tbody td {
    padding: 12px 14px;
    vertical-align: middle;
    border-top: 1px solid #000;
  }

  .product-col {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .thumb {
    width: 64px;
    height: 64px;
    border-radius: 10px;
    object-fit: cover;
    background: #fff;
    border: 1px solid #000;
  }

  .pname { font-weight: 700; }
  .muted { color: #000; font-size: .92rem; }

  .qty {
    display: inline-flex;
    align-items: center;
    border: 1px solid #000;
    border-radius: 999px;
    overflow: hidden;
    background: #fff;
  }
  .qty input {
    width: 64px;
    text-align: center;
    border: none;
    outline: none;
    padding: 8px 6px;
    font-weight: 700;
    background: transparent;
    color: #000;
  }
  .qty button {
    width: 32px;
    height: 32px;
    border: none;
    cursor: pointer;
    background: #000;
    color: #fff;
    font-weight: 800;
    transition: transform .1s ease;
  }
  .qty button:hover { background: #000; }
  .qty button:active { transform: scale(.96); }

  .text-right { text-align: right; }
  .cart-total-row td {
    background: #000;
    color: #fff;
    font-weight: 800;
  }

  .totals-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    padding: 12px 14px;
    background: #fff;
    border-top: 1px solid #000;
  }

  .grand {
    font-size: 1.05rem;
    font-weight: 800;
    color: #000;
  }

  .empty {
    text-align: center;
    padding: 26px 14px;
    background: #fff;
    border: 1px dashed #000;
    border-radius: 16px;
    color: #000;
  }

  @media (max-width: 760px) {
    .cart-table thead { display: none; }
    .cart-table, .cart-table tbody, .cart-table tr, .cart-table td { display: block; width: 100%; }
    .cart-table tr {
      border-top: 1px solid #000;
      padding: 10px 0;
    }
    .cart-table tbody td { border: none; padding: 6px 14px; }
    .text-right { text-align: left; }
    .product-col { gap: 10px; }
    .thumb { width: 56px; height: 56px; }
    .totals-footer { padding: 10px 12px; }
  }
</style>

<div class="cart-wrap">
  <div class="cart-head">
    <h2 class="cart-title">Your Shopping Cart</h2>
    <div class="cart-action-bar">
      <a class="btn btn-ghost" href="index.php">← Back to Products</a>
      <button class="btn btn-okay" type="button" onclick="location.href='checkout.php'">Proceed to Checkout</button>
    </div>
  </div>

  <?php if (empty($cart)): ?>
    <div class="empty">
      <h3 style="margin-bottom:6px;">Your cart is empty</h3>
      <p class="muted" style="margin-bottom:12px;">Browse products and add your favorites.</p>
      <a class="btn" href="index.php">Start shopping</a>
    </div>
  <?php else: ?>
    <div class="cart-card">
      <table class="cart-table" id="cartTable">
        <thead>
          <tr>
            <th>Product</th>
            <th>Quantity</th>
            <th>Unit Price</th>
            <th class="text-right">Subtotal</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php
          $total = 0.0;
          foreach ($cart as $product_id => $quantity):
              $pid = (int)$product_id;
              $quantity = max(1, (int)$quantity);
              $product  = $productObj->getById($pid);
              if (!$product) { continue; }
              $name   = htmlspecialchars($product['name'] ?? 'Item');
              $img    = htmlspecialchars($product['image'] ?? '');
              $imgSrc = $img ? "assets/images/{$img}" : "assets/images/placeholder.png";
              $price  = (float)($product['price'] ?? 0);
              $subtotal = $price * $quantity;
              $total += $subtotal;
        ?>
          <tr data-pid="<?php echo $pid; ?>" data-unit="<?php echo number_format($price, 2, '.', ''); ?>">
            <td>
              <div class="product-col">
                <img class="thumb" src="<?php echo $imgSrc; ?>" alt="<?php echo $name; ?>"
                     onerror="this.onerror=null;this.src='assets/images/placeholder.png';" />
                <div>
                  <div class="pname"><?php echo $name; ?></div>
                  <div class="muted">ID: <?php echo $pid; ?></div>
                </div>
              </div>
            </td>
            <td>
              <div class="qty">
                <button type="button" class="dec" aria-label="Decrease quantity">−</button>
                <input type="number" value="<?php echo $quantity; ?>" min="1" inputmode="numeric" pattern="[0-9]*" />
                <button type="button" class="inc" aria-label="Increase quantity">+</button>
              </div>
            </td>
            <td>$<?php echo number_format($price, 2); ?></td>
            <td class="text-right row-subtotal">$<?php echo number_format($subtotal, 2); ?></td>
            <td>
              <button type="button" class="btn btn-remove remove-item" data-pid="<?php echo $pid; ?>">Remove</button>
            </td>
          </tr>
        <?php endforeach; ?>
          <tr class="cart-total-row">
            <td colspan="3" class="text-right"><strong>Total:</strong></td>
            <td colspan="2" id="grandTotal">$<?php echo number_format($total, 2); ?></td>
          </tr>
        </tbody>
      </table>

      <div class="totals-footer">
        <div class="muted">Items: <strong id="itemCount"><?php echo (int)$cart_count; ?></strong></div>
        <div class="cart-action-bar">
          <!-- Update button intentionally removed -->
          <button type="button" class="btn btn-okay" onclick="location.href='checkout.php'">Proceed to Checkout</button>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
(function(){
  const table = document.getElementById('cartTable');
  const grandEl = document.getElementById('grandTotal');
  const countEl = document.getElementById('itemCount');

  function fmt(n){ return Number(n||0).toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}); }

  function updateHeaderBadge(count){
    // If your header has a badge: <span class="badge">X</span>
    const badge = document.querySelector('.cart-link .badge, .badge');
    if (badge) badge.textContent = count;
  }

  function recalcTotals(){
    let grand = 0, items = 0;
    document.querySelectorAll('#cartTable tbody tr[data-pid]').forEach(row=>{
      const unit = Number(row.getAttribute('data-unit'));
      const qty  = Math.max(1, Number(row.querySelector('input[type="number"]').value||1));
      grand += unit * qty; items += qty;
    });
    if (grandEl) grandEl.textContent = '$' + fmt(grand);
    if (countEl) countEl.textContent = items;
    updateHeaderBadge(items);
  }

  function saveQty(pid, qty){
    return fetch('update_cart.php', {
      method: 'POST',
      headers: {'Content-Type':'application/x-www-form-urlencoded'},
      body: `pid=${encodeURIComponent(pid)}&qty=${encodeURIComponent(qty)}`
    }).then(r=>r.json()).then(j=>{
      if (j && j.status === 'success') updateHeaderBadge(j.cart_count);
      return j;
    }).catch(console.error);
  }

  function recalcRow(row){
    const unit = Number(row.getAttribute('data-unit'));
    const input = row.querySelector('input[type="number"]');
    const qty = Math.max(1, Number(input.value||1));
    const sub = unit * qty;
    row.querySelector('.row-subtotal').textContent = '$' + fmt(sub);
    recalcTotals();
    const pid = row.getAttribute('data-pid');
    saveQty(pid, qty);
  }

  if (table){
    table.addEventListener('click', (e)=>{
      const row = e.target.closest('tr[data-pid]');
      if (!row) return;

      // +/- quantity
      if (e.target.classList.contains('inc') || e.target.classList.contains('dec')) {
        const input = row.querySelector('input[type="number"]');
        if (!input) return;
        if (e.target.classList.contains('inc')) input.value = Number(input.value||1) + 1;
        if (e.target.classList.contains('dec')) input.value = Math.max(1, Number(input.value||1) - 1);
        recalcRow(row);
      }

      // remove item
      if (e.target.classList.contains('remove-item')) {
        const pid = e.target.getAttribute('data-pid');
        saveQty(pid, 0).then(()=>{
          row.remove();
          // remove total row if needed and rebuild
          recalcTotals();
          if (!document.querySelector('#cartTable tbody tr[data-pid]')) {
            // Redirect to self to show empty state
            location.reload();
          }
        });
      }
    });

    table.addEventListener('input', (e)=>{
      if (e.target.matches('input[type="number"]')) {
        e.target.value = e.target.value.replace(/[^\d]/g,'') || 1;
        const row = e.target.closest('tr[data-pid]');
        if (row) recalcRow(row);
      }
    });
  }
})();
</script>

<?php require 'includes/footer.php'; ?>
