<?php
require __DIR__ . '/../config/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) $_SESSION['cart'] = [];
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); $action = $_POST['action'] ?? ''; $id = (int)($_POST['item_id'] ?? 0);
    if ($action === 'remove') unset($_SESSION['cart'][$id]);
    elseif ($action === 'update') {
        $qty = filter_var($_POST['quantity'] ?? 0, FILTER_VALIDATE_INT);
        if ($qty === false || $qty < 0) $message = 'Enter a valid quantity.';
        elseif ($qty === 0) unset($_SESSION['cart'][$id]);
        else $_SESSION['cart'][$id] = $qty;
    }
    header('Location: cart.php'); exit;
}
$rows=[]; $total=0;
if ($_SESSION['cart']) {
    $ids=array_keys($_SESSION['cart']); $marks=implode(',',array_fill(0,count($ids),'?'));
    $stmt=$pdo->prepare("SELECT item_id,item_name,price,stock,available FROM menu_items WHERE item_id IN ($marks)");
    $stmt->execute($ids);
    foreach($stmt->fetchAll() as $item) {
        $qty=(int)$_SESSION['cart'][$item['item_id']]; $subtotal=$qty*(float)$item['price'];
        $rows[]=$item+['quantity'=>$qty,'subtotal'=>$subtotal]; $total += $subtotal;
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Your Cart | FoodPreOrder</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><style>.thumb{width:88px;height:72px;object-fit:cover;border-radius:9px}</style></head><body class="bg-light"><nav class="navbar navbar-dark bg-dark"><div class="container"><a class="navbar-brand" href="../index.php">🍱 FoodPreOrder</a><a class="btn btn-outline-light btn-sm" href="order.php">Continue Shopping</a></div></nav><main class="container py-4"><h2 class="mb-4">🛒 Your Cart</h2><?php if(!$rows):?><div class="card"><div class="card-body text-center py-5"><h5>Your cart is empty</h5><p class="text-secondary">Add some delicious items to get started.</p><a class="btn btn-primary" href="order.php">Browse Menu</a></div></div><?php else:?><div class="row g-4"><div class="col-lg-8"><div class="card"><div class="card-body"><?php foreach($rows as $r):?><div class="d-flex align-items-center gap-3 py-3 border-bottom"><img class="thumb" src="<?=e(menu_image_url($r['item_name']))?>" alt="<?=e($r['item_name'])?>"><div class="flex-grow-1"><strong><?=e($r['item_name'])?></strong><div class="text-secondary small">RM <?=number_format((float)$r['price'],2)?></div></div><form method="post" class="d-flex gap-2"><?=csrf_field()?><input type="hidden" name="action" value="update"><input type="hidden" name="item_id" value="<?=$r['item_id']?>"><input class="form-control" style="width:82px" type="number" min="0" max="<?=$r['stock']?>" name="quantity" value="<?=$r['quantity']?>"><button class="btn btn-outline-secondary btn-sm">Update</button></form><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="remove"><input type="hidden" name="item_id" value="<?=$r['item_id']?>"><button class="btn btn-outline-danger btn-sm" aria-label="Remove">🗑</button></form></div><?php endforeach;?></div></div></div><div class="col-lg-4"><div class="card"><div class="card-body"><h5>Order Summary</h5><div class="d-flex justify-content-between my-3"><span>Subtotal</span><strong>RM <?=number_format($total,2)?></strong></div><hr><div class="d-flex justify-content-between fs-5"><strong>Total</strong><strong>RM <?=number_format($total,2)?></strong></div><a class="btn btn-primary w-100 mt-3" href="checkout.php">Proceed to Checkout</a></div></div></div></div><?php endif;?></main></body></html>