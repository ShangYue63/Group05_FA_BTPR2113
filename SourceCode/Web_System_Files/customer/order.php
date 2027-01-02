<?php
require __DIR__ . '/../config/db.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) $_SESSION['cart'] = [];
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['item_id'] ?? 0);
    $qty = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
    $stmt = $pdo->prepare('SELECT item_id,item_name,stock,available FROM menu_items WHERE item_id=?');
    $stmt->execute([$id]); $item = $stmt->fetch();
    if (!$item || !$item['available'] || (int)$item['stock'] < 1) $message = 'This item is currently unavailable.';
    elseif ($qty === false || $qty < 1 || $qty > (int)$item['stock']) $message = 'Please enter a valid quantity within available stock.';
    else {
        $newQty = (int)($_SESSION['cart'][$id] ?? 0) + $qty;
        if ($newQty > (int)$item['stock']) $message = 'Your cart quantity exceeds available stock.';
        else { $_SESSION['cart'][$id] = $newQty; $message = $item['item_name'] . ' added to your cart.'; }
    }
}
$items = $pdo->query('SELECT item_id,item_name,price,category,stock FROM menu_items WHERE available=1 AND stock>0 ORDER BY FIELD(category,"Drinks","Rice","Western"),item_name')->fetchAll();
$cartCount = array_sum($_SESSION['cart']);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Menu & Order | FoodPreOrder</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><style>
body{background:#f5f7fb}.top-hero{background:linear-gradient(120deg,#0866e8,#2787ff);color:white}.food-photo{height:175px;width:100%;object-fit:cover}.food-card{border:0;border-radius:14px;overflow:hidden;box-shadow:0 4px 18px #15294b12}.food-card .card-body{padding:16px}
</style></head><body><nav class="navbar navbar-dark bg-dark"><div class="container"><a class="navbar-brand fw-semibold" href="../index.php">🍱 FoodPreOrder</a><div class="d-flex gap-2"><a class="btn btn-outline-light btn-sm" href="cart.php">🛒 Cart (<?= (int)$cartCount ?>)</a><a class="btn btn-outline-light btn-sm" href="my_orders.php">My Orders</a><a class="btn btn-outline-light btn-sm" href="../auth/logout.php">Logout</a></div></div></nav>
<header class="top-hero py-4"><div class="container text-center"><h1 class="fw-bold">🛒 Place Your Pre-Order</h1><p class="mb-0">Choose your favourite food and add it to your cart.</p></div></header>
<main class="container py-4"><?php if($message):?><div class="alert alert-info alert-dismissible fade show"><?=e($message)?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>
<?php if(!$items):?><div class="alert alert-info">There are currently no food items available. Please check back later.</div><?php else:?><div class="row g-4"><?php foreach($items as $it):?><div class="col-12 col-sm-6 col-lg-4 col-xl-3"><article class="card food-card h-100"><img class="food-photo" src="<?=e(menu_image_url($it['item_name']))?>" alt="<?=e($it['item_name'])?>"><div class="card-body d-flex flex-column"><h5 class="fw-semibold"><?=e($it['item_name'])?></h5><p class="text-secondary mb-1"><?=e($it['category'])?></p><div class="fw-bold fs-5 mb-1">RM <?=number_format((float)$it['price'],2)?></div><small class="text-secondary mb-3">Stock: <?= (int)$it['stock'] ?></small><form method="post" class="mt-auto"><?=csrf_field()?><input type="hidden" name="item_id" value="<?=$it['item_id']?>"><div class="input-group"><input class="form-control" type="number" name="quantity" min="1" max="<?=$it['stock']?>" value="1" aria-label="Quantity"><button class="btn btn-primary">Add to Cart</button></div></form></div></article></div><?php endforeach;?></div><?php endif;?></main><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>