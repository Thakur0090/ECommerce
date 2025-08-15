<?php
// login.php (drop-in)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'includes/config.php';
require 'classes/User.php';

$email = $password = "";
$errors = [];

/* CSRF token */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* Handle POST BEFORE any HTML output (prevents "headers already sent") */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF check
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $errors[] = "Invalid request. Please try again.";
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($email === '')    { $errors[] = "Email is required."; }
        if ($password === '') { $errors[] = "Password is required."; }

        if (!$errors) {
            $userObj = new User($pdo);
            $user    = $userObj->getByEmail($email); // must use prepared statements

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'    => $user['id'],
                    'name'  => $user['name'],
                    'email' => $user['email']
                ];
                // Optionally unset csrf here if you want one-time tokens
                // unset($_SESSION['csrf_token']);
                header('Location: index.php', true, 302);
                exit;
            } else {
                $errors[] = "Invalid email or password.";
            }
        }
    }
}

/* Now it's safe to render HTML */
require 'includes/header.php';
?><style>
  :root {
    --auth-accent: #000;                  /* pure black */
    --auth-bg: #fff;                      /* pure white background */
    --auth-border: #000;                  /* solid black border */
    --auth-shadow: none;                  /* no color shadow */
    --auth-text: var(--primary-text, #000);
  }

  .auth-wrap {
    min-height: calc(100vh - 140px);
    display: grid;
    place-items: center;
    padding: clamp(24px, 4vw, 48px) 16px;
    position: relative;
    isolation: isolate;
  }

  /* remove colored blobs */
  .auth-wrap::before,
  .auth-wrap::after { display: none; }

  .auth-card {
    width: min(520px, 100%);
    background: var(--auth-bg);
    border: 1px solid var(--auth-border);
    border-radius: 20px;
    padding: clamp(20px, 3.2vw, 30px);
    position: relative;
    overflow: hidden;
  }

  /* remove animated color border */
  .auth-card::before { display: none; }

  .auth-head {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    margin-bottom: 14px;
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
    margin-bottom: 12px;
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

  .form-group { margin-bottom: 14px; }

  .field {
    position: relative;
    display: flex;
    align-items: center;
    background: #fff;
    border: 1px solid #000;
    border-radius: 999px;
    padding: 10px 14px 10px 42px;
    transition: box-shadow .2s ease, border-color .2s ease, background .2s ease;
  }
  .field:focus-within {
    border-color: #000;
    background: #fff;
    box-shadow: none;
  }
  .field .icon {
    position: absolute;
    left: 14px;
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

  .auth-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-top: 10px;
    color: #000;
    font-size: .92rem;
  }
  .auth-meta a {
    color: #000;
    text-decoration: none;
  }
  .auth-meta a:hover {
    text-decoration: underline;
  }

  .legal {
    text-align: center;
    font-size: .85rem;
    color: #000;
    margin-top: 8px;
  }

  @media (max-width: 520px) {
    .auth-card {
      padding: 18px;
      border-radius: 18px;
    }
  }
</style>

<section class="auth-wrap">
  <div class="auth-card" role="region" aria-label="Login form">
    <div class="auth-head">
      <span class="auth-logo">
        <!-- tiny cart icon -->
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
          <path d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM6.31 6h14.36a1 1 0 0 1 .95 1.3l-1.88 5.63a2 2 0 0 1-1.88 1.37H7.17a2 2 0 0 1-1.88-1.38L2.38 5H2V3.5h2c.87 0 1.64.55 1.91 1.38L6.31 6Z"/>
        </svg>
      </span>
      <h1 class="auth-title">Welcome back</h1>
    </div>
    <p class="auth-sub">Sign in to continue shopping</p>

    <?php if (!empty($errors)): ?>
      <div class="alert" role="alert">
        <ul>
          <?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form id="loginForm" method="POST" action="login.php" novalidate>
      <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

      <div class="form-group">
        <label for="email" class="visually-hidden">Email</label>
        <div class="field">
          <span class="icon">📧</span>
          <input
            id="email"
            class="input"
            type="email"
            name="email"
            placeholder="Email address"
            value="<?php echo htmlspecialchars($email); ?>"
            required
            autocomplete="email"
          />
        </div>
      </div>

      <div class="form-group">
        <label for="password" class="visually-hidden">Password</label>
        <div class="field">
          <span class="icon">🔒</span>
          <input
            id="password"
            class="input"
            type="password"
            name="password"
            placeholder="Password"
            required
            autocomplete="current-password"
          />
          <button type="button" class="toggle-pass" aria-label="Show password" id="togglePass">Show</button>
        </div>
      </div>

      <button type="submit" class="btn-auth" id="submitBtn">
        <span class="btn-text">Login</span>
      </button>

      <div class="auth-meta">
        <div>
          <input type="checkbox" id="remember" style="vertical-align:middle;">
          <label for="remember">Remember me</label>
        </div>
        <a href="forgot.php">Forgot password?</a>
      </div>

      <p class="legal">Don’t have an account? <a href="register.php"><strong>Register</strong></a></p>
    </form>
  </div>
</section>

<script>
  // Show/Hide password
  const pass = document.getElementById('password');
  const toggle = document.getElementById('togglePass');
  toggle.addEventListener('click', () => {
    const show = pass.type === 'password';
    pass.type = show ? 'text' : 'password';
    toggle.textContent = show ? 'Hide' : 'Show';
    toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  });

  // Lightweight client validation + loading state
  const form = document.getElementById('loginForm');
  const btn  = document.getElementById('submitBtn');
  form.addEventListener('submit', (e) => {
    const email = document.getElementById('email');
    const pwd   = document.getElementById('password');
    if (!email.value.trim() || !pwd.value.trim()) {
      e.preventDefault();
      alert('Please fill in both email and password.');
      return;
    }
    btn.setAttribute('disabled', 'disabled');
    btn.querySelector('.btn-text').textContent = 'Signing in…';
  });
</script>

<?php require 'includes/footer.php'; ?>
