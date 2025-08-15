<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}

require '../includes/config.php';
require '../classes/Product.php';

$productObj = new Product($pdo);

// 1) Handle deletion
if (isset($_GET['delete'])) {
    $productObj->delete((int)$_GET['delete']);
    header("Location: manage_products.php");
    exit;
}

// 2) Load for editing if requested
$editProduct = null;
if (isset($_GET['edit'])) {
    $editProduct = $productObj->getById((int)$_GET['edit']);
    if (!$editProduct) {
        die("Product not found.");
    }
}

// 3) Handle form submission (create or update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price       = (float)$_POST['price'];
    $category    = trim($_POST['category']);
    $isUpdate    = !empty($_POST['product_id']);

    // Prepare upload directory
    $uploadDir = __DIR__ . '/../assets/images/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Determine image filename
    $imageName = '';
    if (!empty($_FILES['image']['tmp_name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext       = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $imageName = uniqid('prod_', true) . '.' . $ext;
        move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $imageName);
    } elseif ($isUpdate) {
        $existing  = $productObj->getById((int)$_POST['product_id']);
        $imageName = $existing['image'];
    }

    // Call create() or update()
    if ($isUpdate) {
        $productObj->update(
            (int)$_POST['product_id'],
            $name,
            $description,
            $price,
            $imageName,
            $category
        );
    } else {
        $productObj->create(
            $name,
            $description,
            $price,
            $imageName,
            $category
        );
    }

    header("Location: manage_products.php");
    exit;
}

// 4) Fetch all products for display
$products = $productObj->readAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Products</title>
  <link rel="stylesheet" href="../assets/css/style.css">

  <!-- High-End Admin Theme (Pure Black & White) -->
  <style>
    :root{
      --bg:#fff; --text:#000; --accent:#000; --border:#000;
      --radius:16px; --radius-sm:12px; --speed:.24s;
      --max:1200px; --pad:clamp(16px,3vw,28px);
    }
    html,body{background:var(--bg); color:var(--text); font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif; line-height:1.55}
    img{display:block; max-width:100%; height:auto}

    /* Container */
    .admin-container{ width:min(100% - 24px, var(--max)); margin: 28px auto 44px; }

    /* Header */
    .admin-header{
      display:flex; align-items:center; justify-content:space-between;
      padding:18px 20px; margin-bottom:14px;
      border:1px solid var(--border); border-radius:var(--radius);
    }
    .admin-header h2{font-size:clamp(1.2rem,2.2vw,1.6rem); font-weight:800}

    /* Buttons — universal inversion hover */
    .btn{
      display:inline-flex; align-items:center; justify-content:center; gap:8px;
      padding:10px 16px; border:1px solid var(--accent);
      color:#fff; background:var(--accent); text-decoration:none; cursor:pointer;
      border-radius:999px; font-weight:700; transition: all var(--speed);
    }
    .btn:hover{ background:#fff; color:#000; transform:translateY(-2px) }
    .btn-cancel{ background:#fff; color:#000 }
    .btn-cancel:hover{ background:#000; color:#fff }
    .btn-save, .btn-edit{ /* visually same (black) for B/W theme */ }
    .btn-delete{ background:#000; color:#fff; border-style: dashed }
    .btn-delete:hover{ background:#fff; color:#000; border-style: solid }

    /* Card / Form */
    .admin-form{
      background:#fff; border:1px solid var(--border); border-radius:var(--radius);
      padding: var(--pad); margin: 18px 0 22px;
    }
    .admin-form h3{ font-size: clamp(1.05rem,2vw,1.3rem); margin-bottom: 12px; font-weight:800 }

    .admin-form label{ display:block; font-weight:700; margin-bottom:12px }
    .admin-form input[type="text"],
    .admin-form input[type="number"],
    .admin-form textarea,
    .admin-form input[type="file"]{
      width:100%; margin-top:6px;
      border:1px solid var(--border); border-radius:12px; background:#fff;
      color:#000; padding:12px; font-size:15px; transition: background var(--speed), color var(--speed);
    }
    .admin-form input:focus,
    .admin-form textarea:focus{
      outline:none; background:#000; color:#fff;
    }

    /* Table */
    .admin-table{ width:100%; border-collapse:collapse; margin-top:10px; overflow:hidden; border-radius:var(--radius) }
    .admin-table thead th{
      text-align:left; font-weight:800; font-size:.95rem; padding:12px 14px;
      background:#000; color:#fff; border:1px solid var(--border);
    }
    .admin-table td{ border:1px solid var(--border); padding:12px 14px; vertical-align:middle }
    .admin-table tbody tr{ transition: background var(--speed), color var(--speed), transform var(--speed) }
    .admin-table tbody tr:hover{ background:#000; color:#fff; transform: translateY(-1px) }
    .admin-table img{ border:1px solid var(--border); border-radius:10px }

    /* Helper spacing */
    .admin-container > p{ margin: 10px 0 16px }

    /* Responsive */
    @media (max-width: 760px){
      .admin-header{ padding:14px 16px }
      .admin-form{ padding: clamp(14px, 3vw, 18px) }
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
    <header class="admin-header">
      <h2>Manage Products</h2>
    </header>

    <!-- Back to Admin Panel button -->
    <p>
      <a href="admin_index.php" class="btn btn-cancel">
        &larr; Back to Admin Panel
      </a>
    </p>

    <form method="POST" action="manage_products.php"
          enctype="multipart/form-data"
          class="admin-form">
      <h3><?php echo $editProduct ? 'Edit' : 'Add'; ?> Product</h3>
      <input type="hidden" name="product_id"
             value="<?php echo $editProduct['id'] ?? ''; ?>">

      <label>
        Name:
        <input type="text" name="name" required
               value="<?php echo htmlspecialchars($editProduct['name'] ?? ''); ?>">
      </label>

      <label>
        Description:
        <textarea name="description" rows="4"><?php
          echo htmlspecialchars($editProduct['description'] ?? '');
        ?></textarea>
      </label>

      <label>
        Price:
        <input type="number" step="0.01" name="price" required
               value="<?php echo isset($editProduct)
                   ? number_format($editProduct['price'], 2)
                   : ''; ?>">
      </label>

      <label>
        Category:
        <input type="text" name="category"
               value="<?php echo htmlspecialchars($editProduct['category'] ?? ''); ?>">
      </label>

      <?php if (!empty($editProduct['image'])): ?>
        <label>
          Current Image:
          <img src="../assets/images/<?php
               echo htmlspecialchars($editProduct['image']);
             ?>"
               alt="Current Image"
               style="max-width:120px;border:1px solid #000;border-radius:10px;margin-top:8px;">
        </label>
      <?php endif; ?>

      <label>
        <?php echo $editProduct ? 'Change' : 'Upload'; ?> Image:
        <input type="file" name="image" accept="image/*">
      </label>

      <button type="submit" class="btn btn-save">
        <?php echo $editProduct ? 'Update Product' : 'Add Product'; ?>
      </button>
      <?php if ($editProduct): ?>
        <a href="manage_products.php" class="btn btn-cancel">Cancel</a>
      <?php endif; ?>
    </form>

    <h3 style="font-weight:800; margin: 4px 0 10px;">Product List</h3>
    <table class="admin-table">
      <thead>
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Image</th>
          <th>Price</th>
          <th>Category</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($products as $p): ?>
        <tr>
          <td><?php echo $p['id']; ?></td>
          <td><?php echo htmlspecialchars($p['name']); ?></td>
          <td>
            <?php if ($p['image']): ?>
              <img src="../assets/images/<?php
                   echo htmlspecialchars($p['image']);
                 ?>"
                   alt="<?php echo htmlspecialchars($p['name']); ?>"
                   style="max-width:80px;">
            <?php endif; ?>
          </td>
          <td>$<?php echo number_format($p['price'], 2); ?></td>
          <td><?php echo htmlspecialchars($p['category']); ?></td>
          <td class="row-flex">
            <a href="manage_products.php?edit=<?php echo $p['id']; ?>"
               class="btn btn-edit">Edit</a>
            <a href="manage_products.php?delete=<?php echo $p['id']; ?>"
               class="btn btn-delete"
               onclick="return confirm('Delete this product?');">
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
