<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}

require '../includes/config.php';
require '../classes/User.php';

$userObj = new User($pdo);

// 1) Delete
if (isset($_GET['delete'])) {
    $userObj->delete((int)$_GET['delete']);
    header("Location: manage_users.php");
    exit;
}

// 2) Edit?
$editUser = null;
if (isset($_GET['edit'])) {
    $editUser = $userObj->getById((int)$_GET['edit']);
    if (!$editUser) die("User not found.");
}

// 3) Create / Update
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $address  = trim($_POST['address']);
    $phone    = trim($_POST['phone']);
    $email    = trim($_POST['email']);
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;
    $password = trim($_POST['password']);

    $isUpdate = !empty($_POST['user_id']);

    if ($isUpdate) {
        $userObj->update(
            (int)$_POST['user_id'],
            $name, $address, $phone, $email,
            $is_admin,
            $password ?: null
        );
    } else {
        if (empty($password)) {
            $error = "Password is required for new users.";
        } else {
            $userObj->create($name, $password, $address, $phone, $email, $is_admin);
        }
    }

    if (!$error) {
        header("Location: manage_users.php");
        exit;
    }
}

// 4) Fetch all
$users = $userObj->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Users</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <style>
    /* ============================
       Admin — High-End Black & White
       Non-destructive: only styles UI.
    ============================ */
    :root{
      --bg:#fff; --text:#000; --accent:#000; --border:#000;
      --radius:16px; --radius-sm:12px; --speed:.24s;
      --max:1200px; --pad:clamp(16px,3vw,28px);
    }
    html,body{background:var(--bg); color:var(--text); font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif; line-height:1.55}
    img{display:block; max-width:100%; height:auto}

    .admin-container{ width:min(100% - 24px, var(--max)); margin:28px auto 44px; }

    /* Header */
    h2{
      display:inline-block; padding:12px 16px; margin:0 0 14px;
      border:1px solid var(--border); border-radius:var(--radius);
      font-weight:800;
    }

    /* Back button row */
    .toolbar{ margin:10px 0 16px; }

    /* Buttons (universal, inversion hover) */
    .btn{
      display:inline-flex; align-items:center; justify-content:center; gap:8px;
      padding:10px 16px; border:1px solid var(--accent);
      color:#fff; background:var(--accent); text-decoration:none; cursor:pointer;
      border-radius:999px; font-weight:700; transition: all var(--speed);
    }
    .btn:hover{ background:#fff; color:#000; transform:translateY(-2px) }
    .btn-add, .btn-save, .btn-edit{ /* same base */ }
    .btn-cancel{ background:#fff; color:#000 }
    .btn-cancel:hover{ background:#000; color:#fff }
    .btn-delete{ border-style:dashed }
    .btn-delete:hover{ border-style:solid }

    /* Form Card */
    .admin-form{
      background:#fff; border:1px solid var(--border); border-radius:var(--radius);
      padding: var(--pad); margin: 18px 0 24px;
    }
    .admin-form h3{ font-size: clamp(1.05rem,2vw,1.3rem); margin:0 0 12px; font-weight:800 }
    .admin-form p.error{ margin:0 0 10px; padding:10px 12px; border:1px solid var(--border); border-radius:12px }

    .admin-form label{ display:block; font-weight:700; margin-bottom:12px }
    .admin-form input[type="text"],
    .admin-form input[type="email"],
    .admin-form input[type="password"]{
      width:100%; margin-top:6px;
      border:1px solid var(--border); border-radius:12px; background:#fff;
      color:#000; padding:12px; font-size:15px; transition: background var(--speed), color var(--speed);
    }
    .admin-form input:focus{
      outline:none; background:#000; color:#fff;
    }
    .admin-form input[type="checkbox"]{ transform: translateY(2px); margin-right:6px }

    /* Table */
    .admin-table{ width:100%; border-collapse:collapse; margin-top:10px; overflow:hidden; border-radius:var(--radius) }
    .admin-table thead th{
      text-align:left; font-weight:800; font-size:.95rem; padding:12px 14px;
      background:#000; color:#fff; border:1px solid var(--border);
    }
    .admin-table td{ border:1px solid var(--border); padding:12px 14px; vertical-align:middle }
    .admin-table tbody tr{ transition: background var(--speed), color var(--speed), transform var(--speed) }
    .admin-table tbody tr:hover{ background:#000; color:#fff; transform: translateY(-1px) }

    /* Responsive table */
    @media (max-width: 760px){
      .admin-table thead{ display:none }
      .admin-table, .admin-table tbody, .admin-table tr, .admin-table td{ display:block; width:100% }
      .admin-table tr{ border:1px solid var(--border); border-radius:var(--radius-sm); margin-bottom:10px }
      .admin-table td{ border:none; border-top:1px solid var(--border) }
      .admin-table td:first-child{ border-top:none }
    }
  </style>
</head>
<body>
  <div class="admin-container">
    <h2>Manage Users</h2>

    <div class="toolbar">
      <a href="admin_index.php" class="btn btn-add">&larr; Back to Admin Panel</a>
    </div>

    <form method="POST" action="manage_users.php" class="admin-form">
      <h3><?php echo $editUser ? 'Edit' : 'Add'; ?> User</h3>

      <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
      <?php endif; ?>

      <input type="hidden" name="user_id" value="<?= $editUser['id'] ?? '' ?>">

      <label>
        Name:
        <input type="text" name="name" required
               value="<?= htmlspecialchars($editUser['name'] ?? '') ?>">
      </label>

      <label>
        Address:
        <input type="text" name="address" required
               value="<?= htmlspecialchars($editUser['address'] ?? '') ?>">
      </label>

      <label>
        Phone:
        <input type="text" name="phone" required
               value="<?= htmlspecialchars($editUser['phone'] ?? '') ?>">
      </label>

      <label>
        Email:
        <input type="email" name="email" required
               value="<?= htmlspecialchars($editUser['email'] ?? '') ?>">
      </label>

      <label>
        Password:
        <?php if ($editUser): ?>
          <small>(leave blank to keep current)</small>
        <?php endif; ?>
        <input type="password" name="password" <?= $editUser ? '' : 'required' ?>>
      </label>

      <label>
        <input type="checkbox" name="is_admin"
               <?= ($editUser['is_admin'] ?? 0) ? 'checked' : '' ?>>
        Is Admin
      </label>

      <button type="submit" class="btn btn-save">
        <?= $editUser ? 'Update User' : 'Create User' ?>
      </button>
      <?php if ($editUser): ?>
        <a href="manage_users.php" class="btn btn-cancel">Cancel</a>
      <?php endif; ?>
    </form>

    <h3 style="font-weight:800; margin: 4px 0 10px;">Existing Users</h3>
    <table class="admin-table">
      <thead>
        <tr>
          <th>ID</th><th>Name</th><th>Address</th><th>Phone</th>
          <th>Email</th><th>Admin?</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= $u['id'] ?></td>
          <td><?= htmlspecialchars($u['name']) ?></td>
          <td><?= htmlspecialchars($u['address']) ?></td>
          <td><?= htmlspecialchars($u['phone']) ?></td>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td><?= $u['is_admin'] ? 'Yes' : 'No' ?></td>
          <td>
            <a href="manage_users.php?edit=<?= $u['id'] ?>" class="btn btn-edit">Edit</a>
            <a href="manage_users.php?delete=<?= $u['id'] ?>"
               class="btn btn-delete"
               onclick="return confirm('Delete this user?');">
              Delete
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</body>
</html>
