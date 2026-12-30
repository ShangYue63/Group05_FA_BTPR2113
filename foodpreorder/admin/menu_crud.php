<?php
session_start();
require '../config/db.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$msg = '';

// CREATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $name = trim($_POST['item_name'] ?? '');
    $price = $_POST['price'] ?? '';
    $category = trim($_POST['category'] ?? '');
    $stock = $_POST['stock'] ?? 0;

    if ($name === '' || !is_numeric($price) || $price <= 0 || !is_numeric($stock) || $stock < 0) {
        $msg = '<div class="alert alert-danger">Invalid input. Name, positive price and non-negative stock required.</div>';
    } else {
        $stmt = $pdo->prepare("INSERT INTO menu_items (item_name, price, category, stock) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $price, $category, $stock]);
        $msg = '<div class="alert alert-success">Item created successfully.</div>';
    }
}

// UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    $id = (int)$_POST['item_id'];
    $name = trim($_POST['item_name'] ?? '');
    $price = $_POST['price'] ?? '';
    $category = trim($_POST['category'] ?? '');
    $stock = $_POST['stock'] ?? 0;

    if ($name === '' || !is_numeric($price) || $price <= 0 || !is_numeric($stock) || $stock < 0) {
        $msg = '<div class="alert alert-danger">Invalid input. Update failed.</div>';
    } else {
        $stmt = $pdo->prepare("UPDATE menu_items SET item_name=?, price=?, category=?, stock=? WHERE item_id=?");
        $stmt->execute([$name, $price, $category, $stock, $id]);
        $msg = '<div class="alert alert-success">Item updated successfully.</div>';
    }
}

// DELETE（confirm 在前端）
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM menu_items WHERE item_id = ?");
    $stmt->execute([(int)$_GET['delete']]);
    $msg = '<div class="alert alert-success">Item deleted.</div>';
}

// 取要编辑的记录
$edit = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE item_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch();
}

// READ
$items = $pdo->query("SELECT * FROM menu_items ORDER BY item_id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Menu Management</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand" href="dashboard.php">← Dashboard</a>
    <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
  </div>
</nav>

<div class="container">
  <h3 class="mb-3">Menu Management</h3>
  <?= $msg ?>

  <?php if ($edit): ?>
  <!-- Edit form -->
  <div class="card mb-4 border-warning">
    <div class="card-body">
      <h5>Edit Item #<?= $edit['item_id'] ?></h5>
      <form method="POST" class="row g-2">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="item_id" value="<?= $edit['item_id'] ?>">
        <div class="col-md-3"><input name="item_name" class="form-control" value="<?= htmlspecialchars($edit['item_name']) ?>" required></div>
        <div class="col-md-2"><input name="price" type="number" step="0.01" class="form-control" value="<?= $edit['price'] ?>" required></div>
        <div class="col-md-2"><input name="category" class="form-control" value="<?= htmlspecialchars($edit['category']) ?>"></div>
        <div class="col-md-2"><input name="stock" type="number" class="form-control" value="<?= $edit['stock'] ?>"></div>
        <div class="col-md-3">
          <button class="btn btn-warning">Save Changes</button>
          <a href="menu_crud.php" class="btn btn-secondary">Cancel</a>
        </div>
      </form>
    </div>
  </div>
  <?php else: ?>
  <!-- Create form -->
  <form method="POST" class="row g-2 mb-4">
    <input type="hidden" name="action" value="create">
    <div class="col-md-3"><input name="item_name" class="form-control" placeholder="Item name" required></div>
    <div class="col-md-2"><input name="price" type="number" step="0.01" class="form-control" placeholder="Price" required></div>
    <div class="col-md-2"><input name="category" class="form-control" placeholder="Category"></div>
    <div class="col-md-2"><input name="stock" type="number" class="form-control" placeholder="Stock"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Add Item</button></div>
  </form>
  <?php endif; ?>

  <div class="table-responsive">
  <table class="table table-bordered bg-white">
    <thead class="table-dark"><tr><th>ID</th><th>Name</th><th>Price</th><th>Category</th><th>Stock</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr>
        <td><?= $it['item_id'] ?></td>
        <td><?= htmlspecialchars($it['item_name']) ?></td>
        <td>RM <?= number_format($it['price'], 2) ?></td>
        <td><?= htmlspecialchars($it['category']) ?></td>
        <td><?= $it['stock'] ?></td>
        <td>
          <a class="btn btn-sm btn-warning" href="?edit=<?= $it['item_id'] ?>">Edit</a>
          <a class="btn btn-sm btn-danger" href="?delete=<?= $it['item_id'] ?>"
             onclick="return confirm('Delete this item?')">Delete</a>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
</body>
</html>