<?php
// checkout.php (premium UI + CSRF + CAD tax + order create)
// NOTE: Demo payment — do NOT store raw PANs. Use PCI-compliant tokenization in production.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'includes/config.php';
require 'classes/Product.php';
require 'classes/Order.php';

// 1) Must be logged in
if (empty($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// 2) Cart must not be empty
if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    require 'includes/header.php';
    echo "<div class='container' style='max-width:900px;margin:20px auto'><div class='alert' style='background:#fff3f3;border:1px solid #ffd0d0;padding:12px;border-radius:12px;'>Your cart is empty.</div><p><a href='index.php' class='btn'>Go to products</a></p></div>";
    require 'includes/footer.php';
    exit;
}

$user       = $_SESSION['user'];
$productObj = new Product($pdo);
$orderObj   = new Order($pdo);

$errors = [];
$success = "";

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Province-aware CAD tax (defaults to ON)
$CURRENCY = 'CAD';
$province = strtoupper($_SESSION['checkout_province'] ?? ($user['province'] ?? 'ON'));
$rates = [
  'ON'=>0.13,'BC'=>0.12,'AB'=>0.05,'QC'=>0.14975,'MB'=>0.12,'SK'=>0.11,
  'NB'=>0.15,'NL'=>0.15,'NS'=>0.15,'PE'=>0.15,'NT'=>0.05,'NU'=>0.05,'YT'=>0.05
];
$TAX_RATE = $rates[$province] ?? 0.13;

// Build cart summary (from DB for trusted pricing)
function buildCartSummary($productObj) {
    $sum = 0.0; $count = 0; $lines = [];
    foreach ($_SESSION['cart'] as $pid => $qty) {
        $pid = (int)$pid; $qty = max(1, (int)$qty);
        $p = $productObj->getById($pid);
        if (!$p) continue;
        $price = (float)$p['price'];
        $line  = $price * $qty;
        $sum  += $line;
        $count += $qty;
        $lines[] = ['id'=>$pid, 'name'=>$p['name'], 'price'=>$price, 'qty'=>$qty, 'line'=>$line, 'image'=>$p['image'] ?? ''];
    }
    return [$sum, $count, $lines];
}

// 3) Handle POST (BEFORE output)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = "Invalid request. Please refresh and try again.";
    }

    // Update user info (optional)
    $name    = trim($_POST['name']    ?? '');
    $phone   = trim($_POST['phone']   ?? '');
    $address = trim($_POST['address'] ?? '');
    $provIn  = strtoupper(trim($_POST['province'] ?? ''));
    if ($provIn && isset($rates[$provIn])) {
        $province = $provIn;
        $_SESSION['checkout_province'] = $province;
        $TAX_RATE = $rates[$province];
    }

    if ($name === '' || $phone === '' || $address === '') {
        $errors[] = "Please fill your name, phone, and address.";
    }

    // Payment fields (still simulated)
    $ccnumber = preg_replace('/\D+/', '', $_POST['ccnumber'] ?? '');
    $expiry   = trim($_POST['expiry'] ?? ''); // MM/YY
    $cvv      = trim($_POST['cvv']    ?? '');

    // Server-side validation (client also validates/luhn)
    if (strlen($ccnumber) < 12 || strlen($ccnumber) > 19) {
        $errors[] = "Please enter a valid card number.";
    }
    if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $expiry)) {
        $errors[] = "Expiry must be MM/YY.";
    }
    if (!preg_match('/^\d{3,4}$/', $cvv)) {
        $errors[] = "Invalid CVC.";
    }

    if (empty($errors)) {
        // Update user info in DB
        $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, address = ?, province = ? WHERE id = ?");
        $stmt->execute([$name, $phone, $address, $province, (int)$user['id']]);

        // Refresh session copy
        $_SESSION['user']['name']     = $name;
        $_SESSION['user']['phone']    = $phone;
        $_SESSION['user']['address']  = $address;
        $_SESSION['user']['province'] = $province;

        // Build totals
        [$subTotal, $itemCount, $cartLines] = buildCartSummary($productObj);
        $tax   = ($CURRENCY === 'CAD') ? ($subTotal * $TAX_RATE) : 0.0;
        $total = $subTotal + $tax;

        // Simulate payment success (replace with gateway)
        $payment_successful = true;

        if ($payment_successful) {
            // Create order
            $order_id = $orderObj->createOrder((int)$user['id'], $total);
            foreach ($cartLines as $it) {
                $orderObj->addOrderItem($order_id, $it['id'], $it['qty'], $it['price']);
            }

            // Clear cart + remember province & totals if needed
            unset($_SESSION['cart']);
            $_SESSION['last_order_id']   = $order_id;
            $_SESSION['checkout_total']  = $total;
            $_SESSION['checkout_sub']    = $subTotal;
            $_SESSION['checkout_tax']    = $tax;
            $_SESSION['checkout_province'] = $province;

            header("Location: order_confirmation.php?order_id={$order_id}", true, 302);
            exit;
        } else {
            $errors[] = "Payment failed. Please try again.";
        }
    }
}

// 4) GET or validation errors -> render form
[$subTotal, $itemCount, $cartLines] = buildCartSummary($productObj);
$tax   = ($CURRENCY === 'CAD') ? ($subTotal * $TAX_RATE) : 0.0;
$total = $subTotal + $tax;

// Render
require 'includes/header.php';
?><style>
  :root {
    --accent: #000;               /* pure black */
    --ok: #000;                   /* black for all buttons */
    --muted: #000;                /* no grey — black text */
    --card-bg: #fff;              /* pure white card background */
    --card-border: #000;          /* pure black border */
  }

  .co-wrap {
    width: min(100% - 24px, var(--max-width, 1200px));
    margin: 18px auto 28px;
    display: grid;
    gap: 16px;
    grid-template-columns: 1.4fr 1fr;
  }
  @media (max-width: 980px) {
    .co-wrap { grid-template-columns: 1fr; }
  }

  .glass {
    background: var(--card-bg);
    border: 1px solid var(--card-border);
    border-radius: 16px;
    box-shadow: none;
    overflow: hidden;
  }

  .pad { padding: clamp(16px, 3vw, 22px); }

  .title {
    font-weight: 800;
    font-size: clamp(1.1rem, 2.4vw, 1.5rem);
    color: #000;
    margin-bottom: 10px;
  }

  .row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
  }
  @media (max-width: 560px) {
    .row { grid-template-columns: 1fr; }
  }

  .label {
    display: block;
    font-size: .92rem;
    color: #000;
    margin-bottom: 6px;
  }

  .field { position: relative; }

  .input, textarea {
    width: 100%;
    border: 1px solid #000;
    border-radius: 12px;
    background: #fff;
    outline: none;
    padding: 12px;
    font-size: 15px;
    color: #000;
    transition: box-shadow .2s ease, border-color .2s ease;
  }
  .input:focus, textarea:focus {
    border-color: #000;
    box-shadow: 0 8px 22px rgba(0, 0, 0, .14);
  }

  textarea {
    min-height: 90px;
    resize: vertical;
  }

  .alert {
    background: #fff;
    border: 1px solid #000;
    color: #000;
    border-radius: 12px;
    padding: 10px 12px;
    margin-bottom: 12px;
  }

  .cart-list {
    display: grid;
    gap: 10px;
  }

  .cart-item {
    display: flex;
    gap: 12px;
    align-items: center;
    border: 1px solid #000;
    border-radius: 12px;
    background: #fff;
    padding: 10px;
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
  .muted { color: #000; }

  .sum {
    display: grid;
    gap: 8px;
  }

  .sum-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .sum-total {
    font-weight: 800;
    font-size: 1.08rem;
    color: #000;
  }

  .btn {
    width: 100%;
    border: none;
    cursor: pointer;
    color: #fff;
    background: #000;
    padding: 12px 16px;
    border-radius: 999px;
    font-weight: 800;
    letter-spacing: .3px;
    box-shadow: none;
    transition: transform .12s ease, filter .2s ease;
  }
  .btn:hover { transform: translateY(-1px); filter: brightness(1.05); }
</style>


<div class="co-wrap">
  <!-- Left: Form -->
  <section class="glass pad">
    <h1 class="title">Checkout</h1>

    <?php if (!empty($errors)): ?>
      <div class="alert" role="alert">
        <ul style="margin:0 0 0 18px;">
          <?php foreach ($errors as $e): ?><li><?php echo htmlspecialchars($e); ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" action="checkout.php" id="checkoutForm" autocomplete="off" novalidate>
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

      <h2 class="title" style="font-size:1.05rem;">Your Info</h2>
      <div class="row">
        <div class="field">
          <label class="label" for="name">Name</label>
          <input class="input" id="name" name="name" type="text" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required>
        </div>
        <div class="field">
          <label class="label" for="phone">Phone</label>
          <input class="input" id="phone" name="phone" type="text" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" required>
        </div>
      </div>

      <div class="field">
        <label class="label" for="address">Address</label>
        <textarea id="address" name="address" required><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
      </div>

      <div class="row">
        <div class="field">
          <label class="label" for="province">Province (CA)</label>
          <select id="province" name="province" class="input" style="height:auto;">
            <?php
              $opts = ['ON','QC','BC','AB','MB','SK','NB','NL','NS','PE','NT','NU','YT'];
              foreach ($opts as $opt) {
                $sel = ($province === $opt) ? 'selected' : '';
                echo "<option value='{$opt}' {$sel}>{$opt}</option>";
              }
            ?>
          </select>
        </div>
        <div class="field">
          <label class="label">Country</label>
          <input class="input" value="Canada" disabled>
        </div>
      </div>

      <h2 class="title" style="font-size:1.05rem; margin-top:10px;">Payment</h2>
      <div class="field">
        <label class="label" for="ccnumber">Card Number</label>
        <input class="input" id="ccnumber" name="ccnumber" type="text" inputmode="numeric" placeholder="1234 5678 9012 3456" maxlength="24" required>
        <small class="muted" id="ccHint">We’ll validate the number before submitting.</small>
      </div>

      <div class="row">
        <div class="field">
          <label class="label" for="expiry">Expiry (MM/YY)</label>
          <input class="input" id="expiry" name="expiry" type="text" inputmode="numeric" placeholder="MM/YY" maxlength="5" required>
        </div>
        <div class="field">
          <label class="label" for="cvv">CVC</label>
          <input class="input" id="cvv" name="cvv" type="text" inputmode="numeric" placeholder="123" maxlength="4" required>
        </div>
      </div>

      <button type="submit" class="btn" id="payBtn">Pay <?php echo ($CURRENCY === 'CAD' ? 'C$' : '$') . number_format($total, 2); ?></button>
    </form>
  </section>

  <!-- Right: Order summary -->
  <aside class="glass pad">
    <h2 class="title" style="font-size:1.05rem;">Order Summary</h2>

    <div class="cart-list" style="margin-bottom:10px;">
      <?php foreach ($cartLines as $it): 
        $img = htmlspecialchars($it['image'] ?? '');
        $imgSrc = $img ? "assets/images/{$img}" : "assets/images/placeholder.png"; ?>
        <div class="cart-item">
          <img class="thumb" src="<?php echo $imgSrc; ?>" alt="<?php echo htmlspecialchars($it['name']); ?>" onerror="this.onerror=null;this.src='assets/images/placeholder.png';" />
          <div style="flex:1;">
            <div class="pname"><?php echo htmlspecialchars($it['name']); ?></div>
            <div class="muted">Qty: <?php echo (int)$it['qty']; ?></div>
          </div>
          <div><strong>$<?php echo number_format($it['line'], 2); ?></strong></div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="sum">
      <div class="sum-row"><span class="muted">Items</span><span><?php echo (int)$itemCount; ?></span></div>
      <div class="sum-row"><span class="muted">Subtotal</span><span><?php echo ($CURRENCY === 'CAD' ? 'C$' : '$') . number_format($subTotal, 2); ?></span></div>
      <div class="sum-row"><span class="muted">Tax (<?php echo htmlspecialchars($province); ?> <?php echo number_format($TAX_RATE * 100, 2); ?>%)</span><span><?php echo ($CURRENCY === 'CAD' ? 'C$' : '$') . number_format($tax, 2); ?></span></div>
      <div class="sum-row"><span class="muted">Shipping</span><span>Free</span></div>
      <div class="sum-row sum-total"><span>Total</span><span><?php echo ($CURRENCY === 'CAD' ? 'C$' : '$') . number_format($total, 2); ?></span></div>
    </div>
  </aside>
</div>

<script>
// Light formatting + Luhn on client
(function(){
  const cc = document.getElementById('ccnumber');
  const expiry = document.getElementById('expiry');
  const cvv = document.getElementById('cvv');
  const hint = document.getElementById('ccHint');
  const btn = document.getElementById('payBtn');

  cc.addEventListener('input', () => {
    let v = cc.value.replace(/\D/g,'').slice(0,19);
    cc.value = v.replace(/(\\d{4})(?=\\d)/g, '$1 ').trim();
    updateLuhn(v);
  });
  expiry.addEventListener('input', () => {
    let v = expiry.value.replace(/\\D/g,'').slice(0,4);
    if (v.length >= 3) v = v.slice(0,2) + '/' + v.slice(2);
    expiry.value = v;
  });
  cvv.addEventListener('input', () => {
    cvv.value = cvv.value.replace(/\\D/g,'').slice(0,4);
  });

  function luhn(num){
    let s=0,d=false;
    for(let i=num.length-1;i>=0;i--){
      let n = +num[i];
      if(d){ n*=2; if(n>9)n-=9; }
      s+=n; d=!d;
    }
    return s%10===0;
  }
  function updateLuhn(num){
    if(num.length>=12){
      const ok = luhn(num);
      hint.textContent = ok ? 'Card number looks valid.' : 'Card number is invalid.';
      hint.style.color = ok ? '#2fbf71' : '#a33';
    } else {
      hint.textContent = 'We’ll validate the number before submitting.';
      hint.style.color = '';
    }
  }

  document.getElementById('checkoutForm').addEventListener('submit', (e)=>{
    const num = cc.value.replace(/\\D/g,'');
    if (num.length < 12) { e.preventDefault(); alert('Please enter a valid card number.'); return; }
    if (!/^(0[1-9]|1[0-2])\\/\\d{2}$/.test(expiry.value)) { e.preventDefault(); alert('Expiry must be MM/YY.'); return; }
    if (!/^\\d{3,4}$/.test(cvv.value)) { e.preventDefault(); alert('Invalid CVC.'); return; }
    btn.setAttribute('disabled','disabled');
    btn.textContent = 'Processing…';
  });
})();
</script>

<?php require 'includes/footer.php'; ?>
