<?php
session_start();
require '../config/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pickup = $_POST['pickup_time'] ?? '';
    $quantities = $_POST['qty'] ?? [];   // item_id => qty

    // 验证取货时间
    if (empty($pickup)) {
        $msg = '<div class="alert alert-danger">Please choose a pickup time.</div>';
    } elseif (strtotime($pickup) < time()) {
        $msg = '<div class="alert alert-danger">Pickup time must be in the future.</div>';
    } else {
        // 收集有效项
        $lines = [];
        $total = 0;
        foreach ($quantities as $itemId => $qty) {
            $qty = (int)$qty;
            if ($qty <= 0) continue;
            $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE item_id = ? AND available = 1");
            $stmt->execute([(int)$itemId]);
            $item = $stmt->fetch();
            if (!$item) continue;
            if ($qty > $item['stock']) {
                $msg = '<div class="alert alert-danger">Not enough stock for ' . htmlspecialchars($item['item_name']) . '.</div>';
                break;
            }
            $subtotal = $qty * $item['price'];
            $lines[] = ['item_id' => $itemId, 'qty' => $qty, 'subtotal' => $subtotal];
            $total += $subtotal;
        }

        if ($msg === '' && empty($lines)) {
            $msg = '<div class="alert alert-danger">Please select at least one item.</div>';
        } elseif ($msg === '') {
            try {
                $pdo->beginTransaction();
                // 写 orders
                $stmt = $pdo->prepare("INSERT INTO orders (user_id, pickup_time, total, status) VALUES (?, ?, ?, 'pending')");
                $stmt->execute([$_SESSION['user_id'], $pickup, $total]);
                $orderId = $pdo->lastInsertId();

                // 写 order_items + 扣库存
                $ins = $pdo->prepare("INSERT INTO order_items (order_id, item_id, quantity, subtotal) VALUES (?, ?, ?, ?)");
                $upd = $pdo->prepare("UPDATE menu_items SET stock = stock - ? WHERE item_id = ?");
                foreach ($lines as $l) {
                    $ins->execute([$orderId, $l['item_id'], $l['qty'], $l['subtotal']]);
                    $upd->execute([$l['qty'], $l['item_id']]);
                }
                $pdo->commit();
                $msg = '<div class="alert alert-success">Order #' . $orderId . ' placed! Total RM ' . number_format($total, 2) . '</div>';
            } catch (Exception $e) {
                $pdo->rollBack();
                $msg = '<div class="alert alert-danger">Order failed: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
        }
    }
}

$items = $pdo->query("SELECT * FROM menu_items WHERE available = 1 AND stock > 0 ORDER BY category, item_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pre-Order</title>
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
  <h3 class="mb-3">Place Your Pre-Order</h3>
  <?= $msg ?>
  <form method="POST">
    <div class="row g-3">
      <?php foreach ($items as $it): ?>
      <div class="col-12 col-md-6 col-lg-4">
        <div class="card h-100">
          <div class="card-body">
            <h5><?= htmlspecialchars($it['item_name']) ?></h5>
            <p class="text-muted mb-1"><?= htmlspecialchars($it['category']) ?></p>
            <p class="fw-bold">RM <?= number_format($it['price'], 2) ?></p>
            <p class="small text-muted">Stock: <?= $it['stock'] ?></p>
            <label class="form-label small">Quantity</label>
            <input type="number" name="qty[<?= $it['item_id'] ?>]" class="form-control"
                   min="0" max="<?= $it['stock'] ?>" value="0">
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="my-4" style="max-width:320px;">
      <label class="form-label">Pickup Time</label>
      <input type="datetime-local" name="pickup_time" class="form-control" required>
    </div>
    <button class="btn btn-primary btn-lg mb-5">Place Order</button>
  </form>
</div>
</body>
</html>