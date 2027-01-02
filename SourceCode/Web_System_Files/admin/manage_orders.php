<?php
require __DIR__ . '/../config/db.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php'); exit;
}
$message = '';
$error = '';
$allowed = ['pending','preparing','ready','completed','cancelled'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    if (!$id || !in_array($status, $allowed, true)) {
        $error = 'Invalid order or status selected.';
    } else {
        try {
            $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE order_id = ?');
            $stmt->execute([$status, $id]);
            $message = $stmt->rowCount() ? 'Order status updated successfully.' : 'No change was made to this order.';
        } catch (PDOException $e) {
            $error = 'Unable to update the order. Please try again.';
        }
    }
}
$filter = $_GET['status'] ?? 'all';
if ($filter !== 'all' && !in_array($filter, $allowed, true)) $filter = 'all';
$sql = 'SELECT o.order_id,o.order_date,o.pickup_time,o.total,o.status,o.payment_method,u.name,u.email
        FROM orders o LEFT JOIN users u ON u.user_id=o.user_id';
$params = [];
if ($filter !== 'all') { $sql .= ' WHERE o.status = ?'; $params[] = $filter; }
$sql .= ' ORDER BY o.order_date DESC';
$stmt = $pdo->prepare($sql); $stmt->execute($params); $orders = $stmt->fetchAll();
$counts = array_fill_keys($allowed, 0);
foreach ($pdo->query('SELECT status,COUNT(*) AS total FROM orders GROUP BY status')->fetchAll() as $r) {
    if (isset($counts[$r['status']])) $counts[$r['status']] = (int)$r['total'];
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Manage Orders | FoodPreOrder Admin</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><style>
body{background:#f4f6fa}.sidebar{background:#17212d;min-height:calc(100vh - 56px)}.sidebar a{color:#d9e1ea;text-decoration:none;display:block;padding:12px 15px;border-radius:8px}.sidebar a:hover,.sidebar a.active{background:#0d6efd;color:#fff}.panel{border:0;border-radius:14px;box-shadow:0 4px 16px #14233a0d}.status-card{border:0;border-radius:12px}
</style></head><body>
<nav class="navbar navbar-dark bg-dark"><div class="container-fluid px-4"><a class="navbar-brand fw-semibold" href="dashboard.php">🍴 FoodPreOrder Admin</a><div class="d-flex align-items-center gap-3 text-white"><span>Admin: <?=e($_SESSION['name']??'Admin')?></span><a class="btn btn-outline-light btn-sm" href="../auth/logout.php">Logout</a></div></div></nav>
<div class="container-fluid"><div class="row"><aside class="col-md-2 sidebar p-3"><a href="dashboard.php">▦ &nbsp; Dashboard</a><a href="menu_crud.php">☷ &nbsp; Manage Menu</a><a class="active" href="manage_orders.php">▤ &nbsp; Manage Orders</a><a href="../index.php">⌂ &nbsp; View Website</a></aside>
<main class="col-md-10 p-4"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4"><div><h2 class="fw-bold mb-1">Manage Orders</h2><p class="text-secondary mb-0">Review customer orders and update their progress.</p></div><a class="btn btn-outline-primary" href="dashboard.php">← Back to Dashboard</a></div>
<?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<div class="row g-3 mb-4"><?php foreach($counts as $st=>$n):?><div class="col-6 col-lg"><div class="card status-card shadow-sm"><div class="card-body"><div class="text-secondary small"><?=e(ucfirst($st))?></div><div class="fs-3 fw-bold"><?=$n?></div></div></div></div><?php endforeach;?></div>
<div class="card panel"><div class="card-body"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h4 class="mb-0">Customer Orders</h4><form method="get" class="d-flex align-items-center gap-2"><label for="status" class="small text-secondary">Filter:</label><select id="status" name="status" class="form-select form-select-sm" onchange="this.form.submit()"><option value="all" <?=$filter==='all'?'selected':''?>>All orders</option><?php foreach($allowed as $st):?><option value="<?=$st?>" <?=$filter===$st?'selected':''?>><?=e(ucfirst($st))?></option><?php endforeach;?></select></form></div>
<div class="table-responsive"><table class="table table-hover align-middle"><thead class="table-light"><tr><th>Order ID</th><th>Customer</th><th>Order Date</th><th>Pickup Time</th><th>Payment</th><th>Total</th><th>Current Status</th><th>Update Status</th></tr></thead><tbody>
<?php if(!$orders):?><tr><td colspan="8" class="text-center text-secondary py-5">No orders found for this filter.</td></tr><?php else:foreach($orders as $o):?><tr><td class="fw-semibold">ORD-<?=str_pad((string)$o['order_id'],3,'0',STR_PAD_LEFT)?></td><td><?=e($o['name']??'Unknown')?><div class="small text-secondary"><?=e($o['email']??'')?></div></td><td><?=e($o['order_date'])?></td><td><?=e($o['pickup_time'])?></td><td><?=e($o['payment_method']??'Pay at counter')?></td><td class="fw-semibold">RM <?=number_format((float)$o['total'],2)?></td><td><span class="badge text-bg-<?=['pending'=>'warning','preparing'=>'info','ready'=>'success','completed'=>'secondary','cancelled'=>'danger'][$o['status']]??'secondary'?>"><?=e(ucfirst($o['status']))?></span></td><td><form method="post" class="d-flex gap-1"><?=csrf_field()?><input type="hidden" name="order_id" value="<?=$o['order_id']?>"><select name="status" class="form-select form-select-sm"><?php foreach($allowed as $st):?><option value="<?=$st?>" <?=$st===$o['status']?'selected':''?>><?=e(ucfirst($st))?></option><?php endforeach;?></select><button class="btn btn-sm btn-primary">Save</button></form></td></tr><?php endforeach;endif;?>
</tbody></table></div></div></div></main></div></div></body></html>