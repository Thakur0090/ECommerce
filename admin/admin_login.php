<?php
require '../includes/config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);
    require '../classes/User.php';
    $userObj = new User($pdo);
    $user    = $userObj->getByEmail($email);

    if ($user && $user['is_admin'] && password_verify($password, $user['password'])) {
        $_SESSION['admin'] = $user;
        header("Location: admin_index.php");
        exit;
    } else {
        $error = "Invalid admin credentials.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Login</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
  body {
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
    background: #f0f2f5;
    color: #333;
  }
  .admin-container {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100vh;
  }
  .admin-card {
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    width: 100%;
    max-width: 400px;
  }
  /* Updated header styling */
  .admin-header {
    background: #333;
    padding: 1rem;
    border-radius: 8px 8px 0 0;
  }
  .admin-header h2 {
    margin: 0;
    font-size: 1.8rem;
    text-align: center;
    color: #fff;
  }
  .admin-form {
    padding: 2rem 1.5rem 1.5rem;
  }
  .admin-form label {
    display: block;
    margin-bottom: .5rem;
    font-weight: bold;
    color: #555;
  }
  .admin-form input {
    width: 100%;
    padding: .75rem;
    margin-bottom: 1rem;
    border: 1px solid #ccc;
    border-radius: 4px;
    font-size: 1rem;
    box-sizing: border-box;
  }
  .error {
    background: #fdecea;
    color: #b71c1c;
    border: 1px solid #f5c6cb;
    padding: .75rem;
    border-radius: 4px;
    text-align: center;
    margin-bottom: 1rem;
  }
  .admin-form .btn-save {
    width: 100%;
    padding: .75rem;
    font-size: 1rem;
  }
</style>

</head>
<body>
  <div class="admin-container">
    <div class="admin-card">
      <header class="admin-header">
        <h2>Admin Login</h2>
      </header>

      <?php if (!empty($error)): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="admin_login.php" class="admin-form">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" required autofocus>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required>

        <button type="submit" class="btn btn-save">Login</button>
      </form>
    </div>
  </div>
</body>
</html>
