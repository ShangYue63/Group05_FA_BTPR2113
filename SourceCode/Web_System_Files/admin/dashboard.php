<?php
session_start();
require '../config/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }

$menuCount  = $pdo->query("SELECT COUNT(*) FROM menu_items")->fetchColumn();
$orderCount = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$userCount  = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$pending    = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="dashboard.php">FoodPreOrder Admin</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link active" href="dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="menu_crud.php">Menu Management</a></li>
        <li class="nav-item"><a class="nav-link" href="#">Orders</a></li>
        <li class="nav-item"><a class="nav-link" href="../customer/my_orders.php">My Orders</a></li>
      </ul>
      <span class="navbar-text text-white me-3">Hi, <?= htmlspecialchars($_SESSION['name']) ?></span>
      <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
  </div>
</nav>

<div class="container py-4">
  <h3 class="mb-4">Overview</h3>
  <div class="row g-3">
    <div class="col-6 col-md-3">
      <div class="card text-bg-primary"><div class="card-body">
        <h6>Menu Items</h6><h2><?= $menuCount ?></h2></div></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card text-bg-success"><div class="card-body">
        <h6>Total Orders</h6><h2><?= $orderCount ?></h2></div></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card text-bg-warning"><div class="card-body">
        <h6>Pending</h6><h2><?= $pending ?></h2></div></div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card text-bg-secondary"><div class="card-body">
        <h6>Users</h6><h2><?= $userCount ?></h2></div></div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>