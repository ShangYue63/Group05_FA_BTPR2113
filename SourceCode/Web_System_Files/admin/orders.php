<?php
require __DIR__ . '/../config/db.php';
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$allowedStatuses = ['pending', 'preparing', 'ready', 'completed', 'cancelled'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';
    if ($orderId < 1 || !in_array($newStatus, $allowedStatuses, true)) {
        $error = 'Invalid order or status selected.';
    } else {
        $update = $pdo->prepare('UPDATE orders SET status = ? WHERE order_id = ?');
        $update->execute([$newStatus, $orderId]);
        $message = $update->rowCount() >= 0 ? 'Order status saved successfully.' : 'No order was updated.';
    }
}

$search = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? 'all';
if ($statusFilter !== 'all' && !in_array($statusFilter, $allowedStatuses, true)) $statusFilter = 'all';

$sql = 'SELECT o.order_id, o.order_date, o.pickup_time, o.total, o.payment_method, o.status,
               u.name AS customer_name, u.email AS customer_email
        FROM orders o INNER JOIN users u ON u.user_id = o.user_id
        WHERE 1=1';
$params = [];
if ($statusFilter !== 'all') {
    $sql .= ' AND o.status = ?';
    $params[] = $statusFilter;
}
if ($search !== '') {
    $sql .= ' AND (CAST(o.order_id AS CHAR) LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
    $term = '%' . $search . '%';
    array_push($params, $term, $term, $term);
}
$sql .= ' ORDER BY o.order_date DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$itemStmt = $pdo->prepare('SELECT item_name, quantity, unit_price, subtotal FROM order_items WHERE order_id = ? ORDER BY order_item_id');
$itemsByOrder = [];
foreach ($orders as $order) {
    $itemStmt->execute([$order['order_id']]);
    $itemsByOrder[$order['order_id']] = $itemStmt->fetchAll();
}

$countRows = $pdo->query("SELECT status, COUNT(*) AS amount FROM orders GROUP BY status")->fetchAll();
$counts = array_fill_keys($allowedStatuses, 0);
foreach ($countRows as $row) $counts[$row['status']] = (int)$row['amount'];
$badgeClass = ['pending'=>'warning','preparing'=>'info','ready'=>'success','completed'=>'secondary','cancelled'=>'danger'];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Orders | FoodPreOrder Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{background:#f4f6fa;color:#202833}.sidebar{background:#17212d;min-height:calc(100vh - 56px)}
.sidebar a{color:#d9e1ea;text-decoration:none;display:block;padding:12px 15px;border-radius:8px}
.sidebar a:hover,.sidebar a.active{background:#0d6efd;color:#fff}
.panel{border:0;border-radius:14px;box-shadow:0 4px 16px #14233a0d}
.stat-number{font-size:1.65rem;font-weight:700}.order-items{min-width:260px}
@media(max-width:767px){.sidebar{min-height:auto}.content{padding:1rem!important}}
</style>
</head>
<body>
<nav class="navbar navbar-dark bg-dark">
 <div class="container-fluid px-4">
  <a class="navbar-brand fw-semibold" href="dashboard.php">🍴 FoodPreOrder Admin</a>
  <div class="d-flex align-items-center gap-3 text-white"><span>Admin: <?=e($_SESSION['name'] ?? 'Admin')?></span><a class="btn btn-outline-light btn-sm" href="../auth/logout.php">Logout</a></div>
 </div>
</nav>
<div class="container-fluid"><div class="row">
<aside class="col-md-2 sidebar p-3">
 <a href="dashboard.php">▦ &nbsp; Dashboard</a>
 <a href="menu_crud.php">☷ &nbsp; Manage Menu</a>
 <a class="active" href="orders.php">▤ &nbsp; Manage Orders</a>
 <a href="../index.php">⌂ &nbsp; View Website</a>
</aside>
<main class="col-md-10 content p-4">
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
  <div><h2 class="fw-bold mb-1">Manage Orders</h2><p class="text-secondary mb-0">View customer orders and update their progress.</p></div>
  <a class="btn btn-outline-secondary" href="dashboard.php">← Back to Dashboard</a>
 </div>
 <?php if($message):?><div class="alert alert-success"><?=e($message)?></div><?php endif;?>
 <?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
 <div class="row g-3 mb-4">
  <?php foreach(['pending'=>'Pending','preparing'=>'Preparing','ready'=>'Ready','completed'=>'Completed','cancelled'=>'Cancelled'] as $key=>$label):?>
  <div class="col-6 col-lg"><div class="card panel"><div class="card-body py-3"><div class="text-secondary small"><?=e($label)?></div><div class="stat-number"><?=$counts[$key]?></div></div></div></div>
  <?php endforeach;?>
 </div>
 <div class="card panel"><div class="card-body">
  <form method="get" class="row g-2 align-items-end mb-3">
   <div class="col-md-6"><label class="form-label" for="q">Search orders or customers</label><input class="form-control" id="q" name="q" value="<?=e($search)?>" placeholder="Order number, customer name or email"></div>
   <div class="col-md-3"><label class="form-label" for="status">Filter by status</label><select class="form-select" id="status" name="status"><option value="all">All statuses</option><?php foreach($allowedStatuses as $st):?><option value="<?=e($st)?>" <?=$statusFilter===$st?'selected':''?>><?=e(ucfirst($st))?></option><?php endforeach;?></select></div>
   <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary flex-grow-1">Search / Filter</button><a class="btn btn-outline-secondary" href="orders.php">Reset</a></div>
  </form>
  <div class="d-flex justify-content-between align-items-center mb-2"><h5 class="mb-0">Customer Orders</h5><span class="text-secondary small"><?=count($orders)?> result(s)</span></div>
  <div class="table-responsive">
   <table class="table table-hover align-middle">
    <thead class="table-light"><tr><th>Order</th><th>Customer</th><th>Order Date</th><th>Pickup Time</th><th>Items</th><th>Payment</th><th>Total</th><th>Status</th><th>Update Status</th></tr></thead>
    <tbody>
    <?php if(!$orders):?><tr><td colspan="9" class="text-center text-secondary py-5">No orders match your search.</td></tr>
    <?php else: foreach($orders as $o):?>
     <tr>
      <td class="fw-semibold">ORD-<?=str_pad((string)$o['order_id'],3,'0',STR_PAD_LEFT)?></td>
      <td><?=e($o['customer_name'])?><div class="small text-secondary"><?=e($o['customer_email'])?></div></td>
      <td><?=e($o['order_date'])?></td><td><?=e($o['pickup_time'])?></td>
      <td class="order-items">
       <?php if(empty($itemsByOrder[$o['order_id']])):?><span class="text-secondary">Item details unavailable</span>
       <?php else:?><details><summary><?=count($itemsByOrder[$o['order_id']])?> item type(s) – View details</summary><ul class="mb-0 mt-2 ps-3"><?php foreach($itemsByOrder[$o['order_id']] as $it):?><li><?=e($it['item_name'])?> × <?= (int)$it['quantity']?> <span class="text-secondary">(RM <?=number_format((float)$it['subtotal'],2)?>)</span></li><?php endforeach;?></ul></details><?php endif;?>
      </td>
      <td><?=e($o['payment_method'] ?? 'Pay at counter')?></td>
      <td class="fw-semibold">RM <?=number_format((float)$o['total'],2)?></td>
      <td><span class="badge text-bg-<?=$badgeClass[$o['status']] ?? 'secondary'?>"><?=e(ucfirst($o['status']))?></span></td>
      <td><form method="post" class="d-flex gap-1"><?=csrf_field()?><input type="hidden" name="order_id" value="<?=$o['order_id']?>"><select class="form-select form-select-sm" name="status" aria-label="Order status"><?php foreach($allowedStatuses as $st):?><option value="<?=e($st)?>" <?=$o['status']===$st?'selected':''?>><?=e(ucfirst($st))?></option><?php endforeach;?></select><button class="btn btn-sm btn-outline-primary">Save</button></form></td>
     </tr>
    <?php endforeach; endif;?>
    </tbody>
   </table>
  </div>
 </div></div>
</main></div></div>
</body></html>