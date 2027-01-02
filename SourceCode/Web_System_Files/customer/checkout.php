<?php
require __DIR__ . '/../config/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }
if (empty($_SESSION['cart'])) { header('Location: order.php'); exit; }
$error='';
$ids=array_keys($_SESSION['cart']); $marks=implode(',',array_fill(0,count($ids),'?'));
$stmt=$pdo->prepare("SELECT item_id,item_name,price,stock,available FROM menu_items WHERE item_id IN ($marks)"); $stmt->execute($ids); $items=$stmt->fetchAll();
$total=0; foreach($items as $it) $total+=(int)$_SESSION['cart'][$it['item_id']]*(float)$it['price'];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $pickupRaw=$_POST['pickup_time']??''; $method=$_POST['payment_method']??'';
 $allowed=['Online Banking',"Touch 'n Go eWallet",'Pay at Counter'];
 $pickup=DateTime::createFromFormat('Y-m-d\TH:i',$pickupRaw);
 if(!$pickup||$pickup<=new DateTime()) $error='Please select a valid future pickup time.';
 elseif(!in_array($method,$allowed,true)) $error='Please select a payment method.';
 else try {
  $pdo->beginTransaction(); $lines=[]; $grand=0;
  foreach($_SESSION['cart'] as $id=>$qty){
   $q=$pdo->prepare('SELECT item_id,item_name,price,stock,available FROM menu_items WHERE item_id=? FOR UPDATE');$q->execute([(int)$id]);$it=$q->fetch();
   if(!$it||!$it['available']||(int)$qty<1||(int)$qty>(int)$it['stock']) throw new RuntimeException('Stock changed for an item in your cart. Please update your cart.');
   $sub=(int)$qty*(float)$it['price'];$grand+=$sub;$lines[]=['item'=>$it,'qty'=>(int)$qty,'subtotal'=>$sub];
  }
  $q=$pdo->prepare("INSERT INTO orders(user_id,pickup_time,total,payment_method,status) VALUES(?,?,?,?, 'pending')");
  $q->execute([$_SESSION['user_id'],$pickup->format('Y-m-d H:i:s'),$grand,$method]);$orderId=(int)$pdo->lastInsertId();
  $ins=$pdo->prepare('INSERT INTO order_items(order_id,item_id,item_name,quantity,unit_price,subtotal) VALUES(?,?,?,?,?,?)');
  $upd=$pdo->prepare('UPDATE menu_items SET stock=stock-? WHERE item_id=?');
  foreach($lines as $line){$it=$line['item'];$ins->execute([$orderId,$it['item_id'],$it['item_name'],$line['qty'],$it['price'],$line['subtotal']]);$upd->execute([$line['qty'],$it['item_id']]);}
  $pdo->commit();$_SESSION['cart']=[];header('Location: confirmation.php?id='.$orderId);exit;
 } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Checkout | FoodPreOrder</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head><body class="bg-light"><nav class="navbar navbar-dark bg-dark"><div class="container"><a class="navbar-brand" href="../index.php">🍱 FoodPreOrder</a><a class="btn btn-outline-light btn-sm" href="cart.php">Back to Cart</a></div></nav><main class="container py-4" style="max-width:900px"><h2 class="mb-4">Checkout</h2><?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?><div class="row g-4"><div class="col-lg-7"><div class="card"><div class="card-body p-4"><h5 class="mb-3">Order Details</h5><?php foreach($items as $it):$q=(int)$_SESSION['cart'][$it['item_id']];?><div class="d-flex justify-content-between border-bottom py-2"><span><?=e($it['item_name'])?> × <?=$q?></span><strong>RM <?=number_format($q*(float)$it['price'],2)?></strong></div><?php endforeach;?><div class="d-flex justify-content-between fs-5 mt-3"><strong>Total</strong><strong>RM <?=number_format($total,2)?></strong></div></div></div></div><div class="col-lg-5"><form method="post" class="card"><div class="card-body p-4"><?=csrf_field()?><h5 class="mb-3">Pickup & Payment</h5><label class="form-label">Pickup Time</label><input class="form-control mb-3" type="datetime-local" name="pickup_time" min="<?=date('Y-m-d\TH:i',time()+300)?>" required><label class="form-label">Select Payment Method</label><div class="form-check mb-2"><input class="form-check-input" type="radio" name="payment_method" value="Online Banking" id="bank" required><label class="form-check-label" for="bank">Online Banking</label></div><div class="form-check mb-2"><input class="form-check-input" type="radio" name="payment_method" value="Touch 'n Go eWallet" id="tng"><label class="form-check-label" for="tng">Touch 'n Go eWallet</label></div><div class="form-check mb-3"><input class="form-check-input" type="radio" name="payment_method" value="Pay at Counter" id="counter"><label class="form-check-label" for="counter">Pay at Counter</label></div><div class="alert alert-warning small">Demo checkout: payment selection is recorded, but no real payment is processed.</div><button class="btn btn-primary btn-lg w-100">Place Order</button></div></form></div></div></main></body></html>