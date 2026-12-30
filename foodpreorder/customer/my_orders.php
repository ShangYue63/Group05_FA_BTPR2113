<?php
session_start();
require '../config/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }

$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My Orders</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand" href="../index.php">🍱 FoodPreOrder</a>
    <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
  </div>
</nav>
<div class="container">
  <h3>My Orders</h3>
  <div class="table-responsive">
  <table class="table table-bordered bg-white">
    <thead class="table-dark"><tr><th>Order #</th><th>Date</th><th>Pickup</th><th>Status</th><th>Total</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
      <tr>
        <td><?= $o['order_id'] ?></td>
        <td><?= $o['order_date'] ?></td>
        <td><?= $o['pickup_time'] ?></td>
        <td><span class="badge bg-secondary"><?= $o['status'] ?></span></td>
        <td>RM <?= number_format($o['total'], 2) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
</body>
</html>