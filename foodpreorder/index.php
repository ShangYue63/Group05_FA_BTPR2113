<?php
session_start();
require 'config/db.php';

// 读取可售菜单用于展示
$items = $pdo->query("SELECT * FROM menu_items WHERE available = 1 ORDER BY category, item_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Food Pre-Order & Collection</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="index.php">🍱 FoodPreOrder</a>
    <div class="ms-auto">
      <?php if (isset($_SESSION['user_id'])): ?>
        <a href="admin/dashboard.php" class="btn btn-outline-light btn-sm">Dashboard</a>
        <a href="auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
      <?php else: ?>
        <a href="auth/login.php" class="btn btn-outline-light btn-sm">Login</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<header class="bg-primary text-white text-center py-5">
  <div class="container">
    <h1 class="display-5">Pre-Order Your Meal, Skip the Queue</h1>
    <p class="lead">Order online and collect at your chosen time.</p>
    <a href="<?= isset($_SESSION['user_id']) ? 'customer/order.php' : 'auth/login.php' ?>" class="btn btn-light btn-lg">Order Now</a>
  </div>
</header>

<section class="container py-5">
  <h3 class="mb-4">Today's Menu</h3>
  <div class="row g-3">
    <?php if (empty($items)): ?>
      <p class="text-muted">No menu items available yet.</p>
    <?php else: foreach ($items as $it): ?>
      <div class="col-12 col-sm-6 col-md-4 col-lg-3">
        <div class="card h-100 shadow-sm">
          <div class="card-body">
            <h5 class="card-title"><?= htmlspecialchars($it['item_name']) ?></h5>
            <p class="card-text text-muted mb-1"><?= htmlspecialchars($it['category']) ?></p>
            <p class="fw-bold">RM <?= number_format($it['price'], 2) ?></p>
            <p class="small text-muted">Stock: <?= (int)$it['stock'] ?></p>
          </div>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</section>

<footer class="bg-dark text-white text-center py-3">
  <small>&copy; <?= date('Y') ?> FoodPreOrder System</small>
</footer>
</body>
</html>