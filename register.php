<?php
// register.php (drop-in, premium UI + secure flow)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'includes/config.php';
require 'classes/User.php';

$name = $address = $phone = $email = $password = "";
$errors = [];
$success = "";

/* CSRF token */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* Handle POST BEFORE any HTML output */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = "Invalid request. Please try again.";
    } else {
        // Inputs
        $name     = trim($_POST['name'] ?? '');
        $address  = trim($_POST['address'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        // Validation
        if ($name === '')                     $errors[] = "Name is required.";
        if ($email === '')                    $errors[] = "Email is required.";
        if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
        if ($password === '')                 $errors[] = "Password is required.";
        if ($password && strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";

        if (!$errors) {
            $userObj = new User($pdo);

            // Email uniqueness
            if ($userObj->getByEmail($email)) {
                $errors[] = "Email already registered.";
            } else {
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // Create user (expects hashed password as 2nd arg)
                if ($userObj->create($name, $hashedPassword, $address, $phone, $email)) {
                    $success = "Registration successful. Please <a href='login.php'><strong>login</strong></a>.";
                    // Optionally clear form fields after success
                    $name = $address = $phone = $email = $password = "";
                    // You can also redirect:
                    // header('Location: login.php?registered=1', true, 303); exit;
                } else {
                    $errors[] = "Registration failed. Please try again.";
                }
            }
        }
    }
}

/* Now safe to render HTML */
require 'includes/header.php';
?>
<style>
  :root {
    --auth-accent: #000;                 /* pure black */
    --auth-bg: #fff;                     /* pure white */
    --auth-border: #000;                 /* black border */
    --auth-shadow: none;                 /* no colored shadow */
    --auth-text: #000;                   /* black text */
  }

  .auth-wrap {
    min-height: calc(100vh - 140px);
    display: grid;
    place-items: center;
    padding: clamp(24px, 4vw, 48px) 16px;
    position: relative;
    isolation: isolate;
  }

  /* Remove floating color blobs */
  .auth-wrap::before,
  .auth-wrap::after {
    display: none;
  }

  .auth-card {
    width: min(560px, 100%);
    background: var(--auth-bg);
    border: 1px solid var(--auth-border);
    border-radius: 20px;
    backdrop-filter: blur(14px);
    box-shadow: var(--auth-shadow);
    padding: clamp(20px, 3.2vw, 30px);
    position: relative;
    overflow: hidden;
  }

  /* Remove gradient animated border */
  .auth-card::before {
    display: none;
  }

  .auth-head {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-bottom: 12px;
  }

  .auth-logo {
    width: 38px;
    height: 38px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    background: #000;
    border-radius: 12px;
  }

  .auth-title {
    font-weight: 800;
    font-size: clamp(1.2rem, 2vw, 1.6rem);
    color: #000;
  }

  .auth-sub {
    text-align: center;
    color: #000;
    margin-bottom: 10px;
  }

  .alert {
    background: #fff;
    border: 1px solid #000;
    color: #000;
    border-radius: 12px;
    padding: 10px 12px;
    margin: 10px 0 16px;
  }
  .alert ul {
    margin: 0;
    padding-left: 18px;
  }
  .alert-success {
    background: #fff;
    border: 1px solid #000;
    color: #000;
  }

  .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
  }
  @media (max-width: 560px) {
    .form-row { grid-template-columns: 1fr; }
  }

  .form-group { margin-bottom: 12px; }

  .label {
    display: block;
    font-size: .92rem;
    margin-bottom: 6px;
    color: #000;
  }

  .field {
    position: relative;
    display: flex;
    align-items: center;
    background: #fff;
    border: 1px solid #000;
    border-radius: 12px;
    padding: 10px 12px 10px 40px;
    transition: box-shadow .2s ease, border-color .2s ease, background .2s ease;
  }
  .field:focus-within {
    border-color: #000;
    background: #fff;
    box-shadow: none;
  }

  .icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    pointer-events: none;
    opacity: 1;
    color: #000;
  }

  .input {
    border: none;
    outline: none;
    background: transparent;
    width: 100%;
    font-size: 15px;
    color: var(--auth-text);
  }

  .toggle-pass {
    background: none;
    border: none;
    cursor: pointer;
    color: #000;
    font-weight: 600;
    padding: 6px 8px;
    border-radius: 10px;
  }
  .toggle-pass:hover {
    background: #000;
    color: #fff;
  }

  .meter {
    height: 8px;
    border-radius: 999px;
    background: #fff;
    border: 1px solid #000;
    overflow: hidden;
    margin-top: 6px;
  }
  .meter > span {
    display: block;
    height: 100%;
    width: 0%;
    background: #000;
    transition: width .25s ease, background .25s ease;
    border-radius: 999px;
  }

  .btn-auth {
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
  .btn-auth:hover {
    transform: translateY(-1px);
    filter: brightness(1.05);
  }
  .btn-auth[disabled] {
    opacity: .7;
    cursor: not-allowed;
  }

  .legal {
    text-align: center;
    font-size: .85rem;
    color: #000;
    margin-top: 10px;
  }
</style>


<section class="auth-wrap">
  <div class="auth-card" role="region" aria-label="Registration form">
    <div class="auth-head">
      <span class="auth-logo">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
          <path d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM6.31 6h14.36a1 1 0 0 1 .95 1.3l-1.88 5.63a2 2 0 0 1-1.88 1.37H7.17a2 2 0 0 1-1.88-1.38L2.38 5H2V3.5h2c.87 0 1.64.55 1.91 1.38L6.31 6Z"/>
        </svg>
      </span>
      <h1 class="auth-title">Create your account</h1>
    </div>
    <p class="auth-sub">Join us and start shopping smarter</p>

    <?php if (!empty($errors)): ?>
      <div class="alert" role="alert">
        <ul>
          <?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
      <div class="alert alert-success" role="status">
        <?php echo $success; ?>
      </div>
    <?php endif; ?>

    <form id="registerForm" method="POST" action="register.php" novalidate>
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

      <div class="form-group">
        <label class="label" for="name">Name</label>
        <div class="field">
          <span class="icon">👤</span>
          <input class="input" id="name" type="text" name="name" placeholder="Your full name"
                 value="<?php echo htmlspecialchars($name); ?>" required autocomplete="name" />
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="label" for="email">Email</label>
          <div class="field">
            <span class="icon">📧</span>
            <input class="input" id="email" type="email" name="email" placeholder="you@example.com"
                   value="<?php echo htmlspecialchars($email); ?>" required autocomplete="email" />
          </div>
        </div>

        <div class="form-group">
          <label class="label" for="phone">Phone (optional)</label>
          <div class="field">
            <span class="icon">📱</span>
            <input class="input" id="phone" type="text" name="phone" placeholder="+1 234 567 890"
                   value="<?php echo htmlspecialchars($phone); ?>" autocomplete="tel" />
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="label" for="address">Address (optional)</label>
        <div class="field">
          <span class="icon">🏠</span>
          <input class="input" id="address" type="text" name="address" placeholder="Street, City, Country"
                 value="<?php echo htmlspecialchars($address); ?>" autocomplete="street-address" />
        </div>
      </div>

      <div class="form-group">
        <label class="label" for="password">Password</label>
        <div class="field">
          <span class="icon">🔒</span>
          <input class="input" id="password" type="password" name="password" placeholder="At least 6 characters"
                 required autocomplete="new-password" />
          <button type="button" class="toggle-pass" id="togglePass" aria-label="Show password">Show</button>
        </div>
        <div class="meter" aria-hidden="true"><span id="meterBar"></span></div>
        <small id="meterText" style="display:block; color:#6a6a78; margin-top:6px;">Strength: —</small>
      </div>

      <button type="submit" class="btn-auth" id="submitBtn">
        <span class="btn-text">Create account</span>
      </button>

      <p class="legal">Already have an account? <a href="login.php"><strong>Login</strong></a></p>
    </form>
  </div>
</section>

<script>
  // Show/Hide password
  const pass   = document.getElementById('password');
  const toggle = document.getElementById('togglePass');
  toggle.addEventListener('click', () => {
    const show = pass.type === 'password';
    pass.type = show ? 'text' : 'password';
    toggle.textContent = show ? 'Hide' : 'Show';
    toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  });

  // Password strength meter (very light heuristic)
  const meterBar  = document.getElementById('meterBar');
  const meterText = document.getElementById('meterText');
  function strength(pw){
    let s = 0;
    if (pw.length >= 6) s++;
    if (pw.length >= 10) s++;
    if (/[A-Z]/.test(pw)) s++;
    if (/[0-9]/.test(pw)) s++;
    if (/[^A-Za-z0-9]/.test(pw)) s++;
    return Math.min(s,5);
  }
  pass.addEventListener('input', () => {
    const s = strength(pass.value);
    const widths = ['0%','25%','45%','65%','85%','100%'];
    const labels = ['—','Very weak','Weak','Okay','Strong','Very strong'];
    const colors = ['#ddd','#ff5a5a','#ff8a4d','#f2c94c','#2fbf71','#28a745'];
    meterBar.style.width = widths[s];
    meterBar.style.background = colors[s];
    meterText.textContent = 'Strength: ' + labels[s];
  });

  // Simple client-side validation + loading state
  const form = document.getElementById('registerForm');
  const btn  = document.getElementById('submitBtn');
  form.addEventListener('submit', (e) => {
    const required = ['name','email','password'].map(id => document.getElementById(id));
    if (required.some(el => !el.value.trim())) {
      e.preventDefault();
      alert('Please fill in Name, Email, and Password.');
      return;
    }
    btn.setAttribute('disabled','disabled');
    btn.querySelector('.btn-text').textContent = 'Creating…';
  });
</script>

<?php require 'includes/footer.php'; ?>
