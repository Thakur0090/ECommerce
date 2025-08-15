<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Panel</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    /* Container to center and pad content */
    .admin-container {
      max-width: 900px;
      margin: 2rem auto;
      padding: 0 1rem;
    }

    /* Header styling */
    .admin-header {
      text-align: center;
      margin-bottom: 2rem;
      background: #333;           /* dark background */
      padding: 1rem;
      border-radius: 8px;
    }
    .admin-header h2 {
      font-size: 2rem;
      color: #fff;                /* white text */
      margin: 0;
    }

    /* Nav button bar */
    .admin-nav {
      display: flex;
      justify-content: center;
      gap: 1rem;
      margin-bottom: 3rem;
    }
  </style>
</head>
<body>
  <div class="admin-container">
    <header class="admin-header">
      <h2>Welcome to the Admin Panel</h2>
    </header>

    <nav class="admin-nav">
      <a href="manage_products.php" class="btn btn-add">Manage Products</a>
      <a href="manage_users.php"   class="btn btn-add">Manage Users</a>
      <a href="admin_logout.php"   class="btn btn-delete">Logout</a>
    </nav>

    <main>
      <p style="text-align:center; color:#555;">
        Use the buttons above to go to your product and user management screens.
      </p>
    </main>
  </div>
</body>
</html>
