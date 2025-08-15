<?php
// payment.php (premium, province-aware tax, cart-based summary)
// NOTE: Demo only — do NOT store raw PANs. Use a PCI provider (Stripe/Braintree) with tokenization.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/config.php';
require_once 'classes/Product.php';

// ------------------- Compute order amounts from cart -------------------
$cart = (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) ? $_SESSION['cart'] : [];
$productObj = new Product($pdo);

// Sum from DB prices to avoid tampering
$subTotal = 0.0;
$itemCount = 0;

foreach ($cart as $pid => $qty) {
    $pid = (int)$pid;
    $qty = max(1, (int)$qty);
    $p = $productObj->getById($pid);
    if (!$p) continue;
    $price = (float)$p['price'];
    $subTotal += $price * $qty;
    $itemCount += $qty;
}

// Province-aware CAD taxes (defaults to ON 13%)
$CURRENCY = 'CAD';
$province = strtoupper($_SESSION['checkout_province'] ?? $_SESSION['user']['province'] ?? 'ON');
$rates = [
  'ON'=>0.13,'BC'=>0.12,'AB'=>0.05,'QC'=>0.14975,'MB'=>0.12,'SK'=>0.11,
  'NB'=>0.15,'NL'=>0.15,'NS'=>0.15,'PE'=>0.15,'NT'=>0.05,'NU'=>0.05,'YT'=>0.05
];
$TAX_RATE = $rates[$province] ?? 0.13;

$tax   = ($CURRENCY === 'CAD') ? ($subTotal * $TAX_RATE) : 0.0;
$total = $subTotal + $tax;

// You can also persist this for later:
$_SESSION['checkout_total'] = $total;

// ------------------- CSRF -------------------
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ------------------- Handle POST BEFORE output -------------------
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = "Invalid request. Please refresh and try again.";
    } else {
        // NEVER store PAN. Use gateway tokenization on production.
        $ccnumber = preg_replace('/\D+/', '', $_POST['ccnumber'] ?? '');
        $exp      = trim($_POST['exp'] ?? ''); // MM/YY
        $cvc      = trim($_POST['cvc'] ?? '');
        $name     = trim($_POST['name'] ?? '');
        $zip      = trim($_POST['zip'] ?? '');

        if (strlen($ccnumber) < 12 || strlen($ccnumber) > 19) {
            $error = "Please enter a valid card number.";
        } elseif (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $exp)) {
            $error = "Invalid expiry. Use MM/YY.";
        } elseif (!preg_match('/^\d{3,4}$/', $cvc)) {
            $error = "Invalid CVC.";
        } elseif ($name === '') {
            $error = "Cardholder name is required.";
        } else {
            // Simulate payment success. Replace with gateway call (Stripe/Braintree) using tokenization.
            $payment_successful = true;

            if ($payment_successful) {
                $_SESSION['order_completed'] = true;
                // If your checkout created an order already, store its id in session:
                // $_SESSION['last_order_id'] = $newOrderId;

                $target = 'order_confirmation.php';
                if (!empty($_SESSION['last_order_id']) && ctype_digit((string)$_SESSION['last_order_id'])) {
                    $target .= '?order_id=' . (int)$_SESSION['last_order_id'];
                }
                header("Location: {$target}", true, 302);
                exit;
            } else {
                $error = "Payment failed. Please try again.";
            }
        }
    }
}

// ------------------- Render page -------------------
require 'includes/header.php';
?>
<style>
  :root {
    --accent: #000;               /* pure black */
    --ok: #000;                   /* black for action buttons */
    --muted: #000;                /* no muted grey — pure black text */
    --card-bg: #fff;              /* pure white background */
    --card-border: #000;          /* pure black border */
  }

  .pay-wrap {
    width: min(100% - 24px, var(--max-width, 1200px));
    margin: 18px auto 28px;
    display: grid;
    gap: 16px;
    grid-template-columns: 1.5fr 1fr;
  }
  @media (max-width: 900px) {
    .pay-wrap { grid-template-columns: 1fr; }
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
    font-size: clamp(1.15rem, 2.4vw, 1.5rem);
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

  .field { position: relative; }

  .label {
    display: block;
    font-size: .92rem;
    color: #000;
    margin-bottom: 6px;
  }

  .input {
    width: 100%;
    border: 1px solid #000;
    border-radius: 12px;
    background: #fff;
    outline: none;
    padding: 12px 12px;
    font-size: 15px;
    color: #000;
    transition: box-shadow .2s ease, border-color .2s ease;
  }
  .input:focus {
    border-color: #000;
    box-shadow: none;
  }

  .cc-inline {
    display: grid;
    grid-template-columns: 1fr auto;
    gap: 10px;
    align-items: center;
  }

  .brand {
    padding: 6px 10px;
    border-radius: 10px;
    background: #fff;
    color: #000;
    font-weight: 700;
    min-width: 70px;
    text-align: center;
    border: 1px solid #000;
  }

  .brand-icons {
    display: flex;
    gap: 6px;
    margin-top: 6px;
    opacity: 1;
  }
  .brand-icons span {
    display: inline-flex;
    width: 28px;
    height: 18px;
    border-radius: 4px;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    background: #fff;
    color: #000;
    border: 1px solid #000;
  }

  .hint {
    font-size: .86rem;
    color: #000;
    margin-top: 6px;
  }

  .alert {
    background: #fff;
    border: 1px solid #000;
    color: #000;
    border-radius: 12px;
    padding: 10px 12px;
    margin-bottom: 12px;
  }

  .summary {
    display: grid;
    gap: 8px;
  }

  .sum-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: #000;
  }
  .sum-row .muted {
    color: #000;
  }

  .sum-total {
    font-size: 1.1rem;
    font-weight: 800;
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
  .btn:hover {
    transform: translateY(-1px);
    filter: brightness(1.05);
  }

  .pci-note {
    margin-top: 10px;
    font-size: .85rem;
    color: #000;
  }
</style>


<div class="pay-wrap">
  <div class="glass pad">
    <h1 class="title">Secure Payment</h1>
    <?php if ($error): ?>
      <div class="alert" role="alert"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form id="payForm" method="post" action="payment.php" novalidate autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

      <div class="field">
        <label class="label" for="name">Cardholder Name</label>
        <input class="input" id="name" name="name" type="text" placeholder="Jane M. Doe" required autocomplete="cc-name">
      </div>

      <div class="field">
        <label class="label" for="ccnumber">Card Number</label>
        <div class="cc-inline">
          <input class="input" id="ccnumber" name="ccnumber" type="text" inputmode="numeric" placeholder="1234 5678 9012 3456" required autocomplete="cc-number" maxlength="24">
          <span class="brand" id="brand">Card</span>
        </div>
        <div class="brand-icons" aria-hidden="true">
          <span>VISA</span><span>MC</span><span>AMEX</span><span>DISC</span>
        </div>
        <div class="hint" id="luhnHint">We’ll validate the number before submitting.</div>
      </div>

      <div class="row">
        <div class="field">
          <label class="label" for="exp">Expiry (MM/YY)</label>
          <input class="input" id="exp" name="exp" type="text" inputmode="numeric" placeholder="MM/YY" required autocomplete="cc-exp" maxlength="5">
        </div>
        <div class="field">
          <label class="label" for="cvc">CVC</label>
          <input class="input" id="cvc" name="cvc" type="text" inputmode="numeric" placeholder="123" required autocomplete="cc-csc" maxlength="4">
        </div>
      </div>

      <div class="field">
        <label class="label" for="zip">ZIP / Postal Code</label>
        <input class="input" id="zip" name="zip" type="text" placeholder="12345" autocomplete="postal-code">
      </div>

      <button type="submit" class="btn" id="payBtn">
        Pay <?php echo ($CURRENCY === 'CAD' ? 'C$' : '$') . number_format($total, 2); ?>
      </button>

      <p class="pci-note">
        We don’t store card details. Use a PCI-compliant provider (Stripe, Braintree, etc.) and tokenize card data on the client.
      </p>
    </form>
  </div>

  <aside class="glass pad">
    <h2 class="title" style="font-size:1.1rem;">Order Summary</h2>
    <div class="summary">
      <div class="sum-row"><span class="muted">Items</span><span><?php echo (int)$itemCount; ?></span></div>
      <div class="sum-row"><span class="muted">Subtotal</span><span><?php echo ($CURRENCY === 'CAD' ? 'C$' : '$') . number_format($subTotal, 2); ?></span></div>
      <div class="sum-row"><span class="muted">Tax (<?php echo htmlspecialchars($province); ?> <?php echo number_format($TAX_RATE*100, 2); ?>%)</span><span><?php echo ($CURRENCY === 'CAD' ? 'C$' : '$') . number_format($tax, 2); ?></span></div>
      <div class="sum-row"><span class="muted">Shipping</span><span>Free</span></div>
      <div class="sum-row sum-total"><span>Total</span><span><?php echo ($CURRENCY === 'CAD' ? 'C$' : '$') . number_format($total, 2); ?></span></div>
    </div>
  </aside>
</div>

<script>
(function(){
  const cc = document.getElementById('ccnumber');
  const exp = document.getElementById('exp');
  const cvc = document.getElementById('cvc');
  const brand = document.getElementById('brand');
  const hint = document.getElementById('luhnHint');
  const form = document.getElementById('payForm');
  const btn = document.getElementById('payBtn');

  // Format card number (groups of 4)
  cc.addEventListener('input', () => {
    let v = cc.value.replace(/\D/g,'').slice(0,19);
    cc.value = v.replace(/(\d{4})(?=\d)/g, '$1 ').trim();
    detectBrand(v);
    updateLuhn(v);
  });

  // MM/YY mask
  exp.addEventListener('input', () => {
    let v = exp.value.replace(/\D/g,'').slice(0,4);
    if (v.length >= 3) v = v.slice(0,2) + '/' + v.slice(2);
    exp.value = v;
  });

  // CVC numeric only
  cvc.addEventListener('input', () => {
    cvc.value = cvc.value.replace(/\D/g,'').slice(0,4);
  });

  function detectBrand(num){
    let b = 'Card';
    if (/^4/.test(num)) b = 'VISA';
    else if (/^5[1-5]/.test(num) || /^2(2[2-9]|[3-6]\\d|7[01])/.test(num)) b = 'MC';
    else if (/^3[47]/.test(num)) b = 'AMEX';
    else if (/^6(?:011|5)/.test(num)) b = 'DISC';
    brand.textContent = b;
  }

  function luhnCheck(num){
    let sum = 0, dbl = false;
    for (let i=num.length-1; i>=0; i--){
      let d = parseInt(num[i],10);
      if (dbl){ d*=2; if (d>9) d-=9; }
      sum += d; dbl = !dbl;
    }
    return (sum % 10) === 0;
  }

  function updateLuhn(num){
    if (num.length >= 12) {
      const ok = luhnCheck(num);
      hint.textContent = ok ? 'Card number looks valid.' : 'Card number is invalid.';
      hint.style.color = ok ? '#2fbf71' : '#a33';
    } else {
      hint.textContent = 'We’ll validate the number before submitting.';
      hint.style.color = '';
    }
  }

  form.addEventListener('submit', (e) => {
    const num = cc.value.replace(/\\D/g,'');
    if (num.length < 12 || !luhnCheck(num)) {
      e.preventDefault();
      alert('Please enter a valid card number.');
      return;
    }
    if (!/^(0[1-9]|1[0-2])\\/\\d{2}$/.test(exp.value)) {
      e.preventDefault();
      alert('Please enter expiry as MM/YY.');
      return;
    }
    if (!/^\\d{3,4}$/.test(cvc.value)) {
      e.preventDefault();
      alert('Please enter a valid CVC.');
      return;
    }
    btn.setAttribute('disabled','disabled');
    btn.textContent = 'Processing…';
  });
})();
</script>

<?php require 'includes/footer.php'; ?>
